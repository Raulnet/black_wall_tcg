<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Decision\Naming\NamingView;
use App\Plugin\Riftbound\Game\Decision\Naming\OfferedName;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\NameInstruction;
use App\Plugin\Riftbound\Game\Effect\NamingVocabulary;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Play\SuspendedResolution;
use App\Plugin\Riftbound\Game\RefusalCode;
use Doctrine\ORM\EntityManagerInterface;

/**
 * **762 / 763 — la question de l'arrêt `naming` : les TROIS énumérateurs, l'offre, la question servie
 * et la vue CPU** (task-204, la SEPTIÈME source du genre `choice`).
 *
 * <a id="trois-enumerateurs"></a>
 * ## Quatre énumérateurs, et aucune saisie libre
 *
 * | Vocabulaire | Ce qui est offert | Ordre |
 * |---|---|---|
 * | `spell_name` (762) | les NOMS distincts de toutes les cartes de sort du CORPUS, sans jeton (762.2) — la règle dit « *a card that is legal in the Format* », pas la main ni le deck | alphabétique |
 * | `tag` (763.1) | tout le vocabulaire de `TagVocabulary` | alphabétique d'`originId` |
 * | `other_friendly_unit` (355.5) | les autres unités amies du Board, par le lecteur unique `EffectExecutor::otherFriendlyUnits()` | celui du Board |
 * | `card_type` (760 / 103.3, task-228) | les trois types qu'une carte du Main Deck porte — unité, gear, sort (`MAIN_DECK_TYPES`) | celui de la 103.3 |
 *
 * **La question va au siège qui NOMME, pas toujours au contrôleur** : « *Choose an opponent. They guess a card
 * type* » la sert au joueur désigné (`PlayCard` `#nommer`, `EffectStep::actingSeat()`), et la vue CPU de ce siège-là
 * y répond — la stance de `ModeQuestion` `#a-un-autre-siege`.
 *
 * Le corpus se lit EN BASE (les noms et les classifications que `riftbound:game:create` a importés),
 * une fois par processus. **Le vocabulaire des sorts est long** (~260 noms) : c'est une remontée d'écran
 * consignée dans `.agent/plateau.md` (`#nommer-dans-un-long-vocabulaire`), pas une décision de moteur.
 *
 * <a id="un-seul-lecteur"></a>
 * ## Un seul lecteur pour l'offre, la question, la vue et la validation
 *
 * `outstanding()` est le point de lecture que les quatre consomment : un identifiant hors de sa liste
 * est refusé (`valueFor()`), donc l'écran ne peut rien servir que `POST /action` refuserait.
 * L'identifiant porte un RANG dans l'énumération (`name:{étape}:{k}`) et jamais la valeur : un nom
 * de sort porte des espaces, des apostrophes et des virgules.
 */
final class RiftboundNamingChoice
{
    public const NAME = 'name';

    /**
     * 760 / 103.3 (task-228) — les types qu'une carte du Main Deck porte (« *Units, Gear, and Spells* »), dans l'ordre
     * de la 103.3 : la devinette porte sur le dessus du Main Deck, et un type qu'aucune carte n'y porte (rune,
     * Battlefield, légende, 141.1) serait une offre que le fait ne peut jamais satisfaire (⚖️ n°4, option A).
     */
    private const MAIN_DECK_TYPES = [['unit', 'Unit'], ['gear', 'Gear'], ['spell', 'Spell']];

    /** @var list<string>|null les noms de sorts du corpus, lus une fois */
    private ?array $spellNames = null;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly EffectExecutor $effects,
        private readonly PrintedCharacteristics $printed,
        private readonly UnitMight $might,
    ) {
    }

    public static function actionId(int $stepIndex, int $rank): string
    {
        return sprintf('%s:%d:%d', self::NAME, $stepIndex, $rank);
    }

    /**
     * L'arrêt ouvert et ses valeurs offertes, ou `null` quand aucun nommage n'est attendu.
     *
     * @return array{suspended: SuspendedResolution, vocabulary: NamingVocabulary, actions: list<array{id: string, type: string, rule: string, stepIndex: int, value: string, label: string}>}|null
     */
    public function outstanding(Boardgame $board, CompiledEffect $effect, ChainItem $item): ?array
    {
        $suspended = $board->suspendedResolution();

        if ($suspended === null || $suspended->isAnswered() || !$suspended->stage->asksForAName()) {
            return null;
        }

        $naming = $effect->steps[$suspended->stepIndex]->effect ?? null;

        if (!$naming instanceof NameInstruction) {
            return null;
        }

        $actions = [];

        foreach ($this->options($board, $item, $naming->vocabulary, $suspended->seatIndex) as $rank => [$value, $label]) {
            $actions[] = [
                'id' => self::actionId($suspended->stepIndex, $rank),
                'type' => AwaitingKind::Choice->value,
                'rule' => $naming->vocabulary->rule(),
                'stepIndex' => $suspended->stepIndex,
                'value' => $value,
                'label' => $label,
            ];
        }

        return $actions === [] ? null : ['suspended' => $suspended, 'vocabulary' => $naming->vocabulary, 'actions' => $actions];
    }

    /**
     * La valeur que cet identifiant nomme, ou un refus nommé (`#un-seul-lecteur`).
     *
     * @param list<array{id: string, value: string}> $actions
     *
     * @throws SessionActionRefusedException
     */
    public function valueFor(string $actionId, array $actions): string
    {
        foreach ($actions as $action) {
            if ($action['id'] === $actionId) {
                return $action['value'];
            }
        }

        throw new SessionActionRefusedException(
            sprintf('"%s" is not a value that may be named right now.', $actionId),
            '762',
            RefusalCode::ActionNotOffered->value,
        );
    }

    /**
     * **La question servie** — servie aux DEUX sièges : un vocabulaire du corpus ou du Board est de
     * l'Information Publique (107.1.d), et la valeur nommée l'est aussi une fois nommée. Aucune entrée
     * ne porte d'`id` : le navigateur compose `name:{stepIndex}:{rank}`.
     *
     * @param array{suspended: SuspendedResolution, vocabulary: NamingVocabulary, actions: list<array{id: string, type: string, rule: string, stepIndex: int, value: string, label: string}>} $outstanding
     *
     * @return array{stepIndex: int, sourceInstanceId: string, vocabulary: string, rule: string, options: list<array{rank: int, value: string, label: string}>}
     */
    public function detail(array $outstanding): array
    {
        $options = [];

        foreach ($outstanding['actions'] as $rank => $action) {
            $options[] = ['rank' => $rank, 'value' => $action['value'], 'label' => $action['label']];
        }

        return [
            'stepIndex' => $outstanding['suspended']->stepIndex,
            'sourceInstanceId' => $outstanding['suspended']->sourceInstanceId(),
            'vocabulary' => $outstanding['vocabulary']->value,
            'rule' => $outstanding['vocabulary']->rule(),
            'options' => $options,
        ];
    }

    /**
     * **La vue CPU** (ADR 0065) : chaque valeur avec sa lecture PUBLIQUE, du point de vue du siège qui
     * nomme ({@see OfferedName::$reading}).
     *
     * @param array{suspended: SuspendedResolution, vocabulary: NamingVocabulary, actions: list<array{id: string, type: string, rule: string, stepIndex: int, value: string, label: string}>} $outstanding
     */
    public function viewFor(array $outstanding, Boardgame $board): NamingView
    {
        $seat = $outstanding['suspended']->seatIndex;
        $vocabulary = $outstanding['vocabulary'];
        $readings = $this->readings($board, $vocabulary, $seat);

        return new NamingView(
            $seat,
            $outstanding['suspended']->stepIndex,
            $vocabulary,
            array_map(
                static fn (array $action): OfferedName => new OfferedName($action['id'], $action['value'], $readings[$action['value']] ?? 0),
                $outstanding['actions'],
            ),
        );
    }

    /**
     * `#trois-enumerateurs` — les valeurs offertes, `[valeur, libellé]` dans l'ordre de l'offre.
     *
     * @return list<array{0: string, 1: string}>
     */
    public function options(Boardgame $board, ChainItem $item, NamingVocabulary $vocabulary, int $seatIndex): array
    {
        return match ($vocabulary) {
            NamingVocabulary::SpellName => array_map(static fn (string $name): array => [$name, $name], $this->spellNames()),
            NamingVocabulary::Tag => $this->tags(),
            NamingVocabulary::OtherFriendlyUnit => $this->otherFriendlyUnits($board, $item, $seatIndex),
            NamingVocabulary::CardType => self::MAIN_DECK_TYPES,
        };
    }

    /**
     * **762 / 762.2 — les noms distincts des cartes de sort du corpus, jamais celui d'un jeton.**
     *
     * @return list<string>
     */
    public function spellNames(): array
    {
        if ($this->spellNames !== null) {
            return $this->spellNames;
        }

        $tokens = $this->entityManager->createQueryBuilder()
            ->select('t.id')
            ->from(CardRiftbound::class, 't')
            ->join('t.classifications', 'tc')
            ->where('tc.originId = :token')
            ->getDQL();

        /** @var list<string|null> $names */
        $names = $this->entityManager->createQueryBuilder()
            ->select('DISTINCT c.name')
            ->from(CardRiftbound::class, 'c')
            ->join('c.classifications', 'cl')
            ->where('cl.originId = :spell')
            ->andWhere(sprintf('c.id NOT IN (%s)', $tokens))
            ->setParameter('spell', 'spell')
            ->setParameter('token', 'token')
            ->orderBy('c.name')
            ->getQuery()
            ->getSingleColumnResult();

        return $this->spellNames = array_values(array_filter(
            $names,
            static fn (?string $name): bool => $name !== null && $name !== '',
        ));
    }

    /**
     * 763.1 — tout le vocabulaire des tags, `[originId, étiquette]`, par `originId`.
     *
     * @return list<array{0: string, 1: string}>
     */
    private function tags(): array
    {
        $labels = TagVocabulary::labelsByOriginId();
        ksort($labels);
        $tags = [];

        foreach ($labels as $originId => $label) {
            $tags[] = [(string) $originId, $label];
        }

        return $tags;
    }

    /**
     * 355.5 — les autres unités amies, `[instanceId, nom]`, par le lecteur unique de l'exécuteur.
     *
     * @return list<array{0: string, 1: string}>
     */
    private function otherFriendlyUnits(Boardgame $board, ChainItem $item, int $seatIndex): array
    {
        $source = $board->findCard($item->sourceInstanceId());

        if ($source === null) {
            return [];
        }

        return array_map(
            fn (CardInstance $unit): array => [$unit->instanceId, $this->printed->nameOf($unit) ?? $unit->cardId],
            $this->effects->otherFriendlyUnits($board, $source, $seatIndex),
        );
    }

    /**
     * La lecture publique de chaque valeur (`OfferedName::$reading`), clefée par valeur.
     *
     * @return array<string, int>
     */
    private function readings(Boardgame $board, NamingVocabulary $vocabulary, int $seatIndex): array
    {
        $readings = [];

        foreach ($board->players() as $index => $player) {
            if ($index === $seatIndex) {
                continue;
            }

            // 108.2.d — le Trash d'un adversaire est public : les sorts qu'il y a montrés.
            if ($vocabulary === NamingVocabulary::SpellName) {
                foreach ($player->trash->cards() as $card) {
                    $name = $this->printed->nameOf($card);
                    $readings[(string) $name] = ($readings[(string) $name] ?? 0) + 1;
                }
            }
        }

        // 108.2.d / 760 (task-228) — un type deviné se lit sur ce que les autres sièges ont MONTRÉ : les types des
        // cartes de leur Trash, public, la trace de ce que leur Main Deck contient.
        if ($vocabulary === NamingVocabulary::CardType) {
            foreach ($board->players() as $index => $player) {
                if ($index === $seatIndex) {
                    continue;
                }

                foreach ($player->trash->cards() as $card) {
                    foreach ($this->printed->cardTypesOf($card) as $type) {
                        $readings[$type] = ($readings[$type] ?? 0) + 1;
                    }
                }
            }
        }

        if ($vocabulary === NamingVocabulary::Tag) {
            foreach ($this->unitsOnTheBoard($board) as $unit) {
                if ($unit->controllerIndex() === $seatIndex) {
                    continue;
                }

                foreach ($this->printed->tagsOf($unit) as $tag) {
                    $readings[$tag] = ($readings[$tag] ?? 0) + 1;
                }
            }
        }

        if ($vocabulary === NamingVocabulary::OtherFriendlyUnit) {
            foreach ($this->unitsOnTheBoard($board) as $unit) {
                $readings[$unit->instanceId] = max(0, $this->might->of($board, $unit) ?? 0);
            }
        }

        return $readings;
    }

    /** @return list<CardInstance> les unités du Board, toutes Locations */
    private function unitsOnTheBoard(Boardgame $board): array
    {
        $units = [];

        foreach ($board->players() as $player) {
            foreach ($player->base->cards() as $card) {
                $units[] = $card;
            }
        }

        foreach ($board->battlefields() as $battlefield) {
            foreach ($battlefield->units->cards() as $card) {
                $units[] = $card;
            }
        }

        return array_values(array_filter(
            $units,
            fn (CardInstance $card): bool => in_array('unit', $this->printed->cardTypesOf($card), true),
        ));
    }
}
