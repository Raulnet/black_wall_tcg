<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Core\Session\Exception\SessionActionRefusedException;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Play\ShownOffNote;
use App\Plugin\Riftbound\Game\Play\SuspendedResolution;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\RefusalCode;

/**
 * **832.1.c — ce qu'un siège peut MONTRER, et la note de ce qu'il montre** (task-224) : l'énumérateur unique de
 * l'arrêt `show_off` ({@see SuspensionStage} `#show-off`), pour l'offre, la question servie, la vue CPU et la
 * réponse — `#jamais-deux-listes` posé sur une question de plus.
 *
 * ```
 * 832.1.c.   Show Off is functionally short for "As you play [me/this], you may reveal [Object] from your hand
 *            and/or pick [Object] from among friendly game objects on the board."
 * 832.1.c.3. If [Object] is a set …, that set can be composed of Game Objects on the board as well as Cards in hand
 * 355.7.     … If a card Picks one or more specific Game Objects, Players, or zones, they are not Targeted.
 * 425.1.     Revealing is the act of presenting a card to all players from a zone that one or more players do not
 *            have access to the information of.
 * ```
 *
 * <a id="deux-parts"></a>
 * ## UNE question, DEUX parts de population (⚖️ n°1 de la task-224)
 *
 * Les cartes de la MAIN du contrôleur que l'« *[Object]* » admet, et les objets AMIS du Board qu'il admet — la
 * contrainte compilée (`RiftboundEffectCompiler::showOffsOf()`) lue dans les deux zones par le lecteur qui balaie
 * sans cibler (`RiftboundTargetView::matching()`, 355.10.d : un « *pick* » n'est pas un « *choose* », donc aucun
 * surcoût de `[Deflect]` ni aucune restriction de ciblage ne s'y oppose). Sur le Board, « *a card* » se lit en
 * PERMANENTS (Unit, Gear) — ce que le balayage du Board atteint ; une rune ou une Legend n'y sont pas offertes, et
 * c'est un écart nommé de la task-224. Une seule réponse par instance : un objet, ou `decline` (toujours offert,
 * `#jamais-auto-repondu`).
 *
 * <a id="la-note"></a>
 * ## La note se prend ICI, à la réponse — et `Game/` l'applique (ADR 0065)
 *
 * La Might COURANTE (710, `UnitMight`), le coût imprimé (Energy ; Power, domaines et `[A]` confondus) et les types :
 * ce que les instructions liées du corpus relisent ({@see ShownOffNote} `#ce-qui-se-note`). `PlayCard` ne lit aucun
 * corpus (§7.3), donc il reçoit la note faite.
 */
final readonly class RiftboundShowOffChoice
{
    /** Le préfixe des réponses : `show_off:{rang}:{instanceId}` et `show_off:{rang}:decline`. */
    public const SHOW_OFF = 'show_off';

    public const DECLINE = 'decline';

    /** 133.3 — les CLASSIFICATIONS que la note garde ; `cardTypesOf()` rend aussi les tags, qu'aucune condition ne lit ici. */
    private const CARD_TYPES = ['unit', 'gear', 'spell', 'rune', 'legend', 'battlefield'];

    /** `#deux-parts` — « *a card* » sur le Board : ses permanents (133.4.a.2). */
    private const BOARD_TYPES = ['unit', 'gear'];

    public function __construct(
        private RiftboundEffectCompiler $effects,
        private RiftboundTargetView $view,
        private RiftboundHandView $hands,
        private UnitMight $might,
        private PrintedCharacteristics $printed,
    ) {
    }

    /**
     * Les contraintes des instances de `[Show Off]` de la carte, dans l'ordre d'impression (832.2).
     *
     * @return list<TargetRequirement>
     */
    public function instancesOf(string $cardId): array
    {
        return $this->effects->showOffsOf($cardId);
    }

    /**
     * La question ouverte, ou `null` quand rien n'attend.
     *
     * @return array{suspended: SuspendedResolution, item: ChainItem, actions: list<array{id: string, type: string, rule: string, stepIndex: int, instanceId: string|null, cardId: string|null, name: string|null, zone: string|null}>}|null
     */
    public function outstanding(Boardgame $board): ?array
    {
        $suspended = $board->suspendedResolution();
        $item = $board->chain()->oldestPending();

        if ($suspended === null || $suspended->isAnswered() || !$suspended->stage->asksToShowOff()
            || $item === null || $item->instanceId === null
        ) {
            return null;
        }

        $source = $board->findCard($item->instanceId);
        $requirement = $source === null ? null : ($this->instancesOf($source->cardId)[$suspended->stepIndex] ?? null);

        if ($requirement === null) {
            throw new \LogicException('Rule 832.1.c.2: a Show Off step is open on a card that has no such instance.');
        }

        $rank = $suspended->stepIndex;
        $actions = [];

        foreach ([['hand', $requirement], ['board', $this->onTheBoard($requirement)]] as [$zone, $part]) {
            $cards = $this->view->matching($board, $suspended->seatIndex, $part, $item->instanceId);

            foreach ($this->hands->describe($cards) as $position => $card) {
                // 355.8 — une réponse après laquelle une instruction n'aurait aucune cible légale n'est pas offerte
                // (`#la-355-8-apres-le-montre`).
                if (!$this->keepsItsTargets($board, $suspended->seatIndex, $source, $rank, $this->noteOf($board, $cards[$position]))) {
                    continue;
                }

                $actions[] = $this->action($rank, (string) $card['instanceId'], (string) $card['cardId'], (string) $card['name'], $zone);
            }
        }

        $actions[] = $this->action($rank, null, null, null, null);

        return ['suspended' => $suspended, 'item' => $item, 'actions' => $actions];
    }

    /**
     * L'objet qu'une réponse nomme, ou `null` pour `decline` — l'appartenance à l'offre est vérifiée ici.
     *
     * @param list<array{id: string, instanceId: string|null}> $actions
     *
     * @throws SessionActionRefusedException
     */
    public function instanceFor(string $actionId, array $actions): ?string
    {
        foreach ($actions as $action) {
            if ($action['id'] === $actionId) {
                return $action['instanceId'];
            }
        }

        throw new SessionActionRefusedException(
            sprintf('"%s" is not an offered Show Off answer.', $actionId),
            '832.1.c',
            RefusalCode::ActionNotOffered->value,
        );
    }

    /** `#la-note` — ce que la 832.1.d.1 fige de cet objet, à l'instant où il est montré. */
    public function noteOf(Boardgame $board, CardInstance $card): ShownOffNote
    {
        $cost = $this->printed->printedCostOf($card);

        return new ShownOffNote(
            $card->instanceId,
            $this->might->of($board, $card),
            $cost->energy,
            $cost->power + $cost->anyPower,
            array_values(array_intersect($this->printed->cardTypesOf($card), self::CARD_TYPES)),
        );
    }

    /**
     * La question servie par `awaiting.detail` : la part du Board aux deux sièges (107.1.d), la part de la main au
     * seul siège attendu (108.7 — révéler la montre quand on la RÉVÈLE, 425.1, pas quand on hésite).
     *
     * @param array{suspended: SuspendedResolution, item: ChainItem, actions: list<array{id: string, type: string, rule: string, stepIndex: int, instanceId: string|null, cardId: string|null, name: string|null, zone: string|null}>} $outstanding
     *
     * @return array{stepIndex: int, sourceInstanceId: string, candidates: list<array{instanceId: string, cardId: string, name: string, zone: string}>}
     */
    public function detail(array $outstanding, bool $seesTheHand): array
    {
        $candidates = [];

        foreach ($outstanding['actions'] as $action) {
            if ($action['instanceId'] === null || ($action['zone'] === 'hand' && !$seesTheHand)) {
                continue;
            }

            $candidates[] = [
                'instanceId' => $action['instanceId'],
                'cardId' => (string) $action['cardId'],
                'name' => (string) $action['name'],
                'zone' => (string) $action['zone'],
            ];
        }

        return [
            'stepIndex' => $outstanding['suspended']->stepIndex,
            'sourceInstanceId' => $outstanding['suspended']->sourceInstanceId(),
            'candidates' => $candidates,
        ];
    }

    /**
     * <a id="la-355-8-apres-le-montre"></a>
     * **355.8 — montrer cet objet laisse-t-il une cible légale à chaque instruction qui en demande une ?**
     * « *If you showed off a unit, deal damage … TO A UNIT* » (`Primordial Roar`) : montrer décide que l'instruction
     * existe (`ShownOffBranchShape`), et sa cible se choisit ensuite (355.5). Une unité révélée de la main sur un
     * Board sans unité ferait un item qu'aucun choix ne finalise ; la réponse n'est donc pas offerte — la stance d'un
     * mode injouable (`RiftboundModeChoice` `#un-mode-injouable-nest-pas-offert`). Décliner reste toujours offert.
     */
    private function keepsItsTargets(Boardgame $board, int $seat, CardInstance $source, int $rank, ShownOffNote $note): bool
    {
        $compilation = $this->effects->compile($source->cardId, [ChainItem::SHOWN_OFF_PREFIX . ':' . $rank => $note->jsonSerialize()]);

        foreach ($compilation->effect?->targetRequirements($board, $seat) ?? [] as $requirement) {
            if (!$requirement->mayDesignateNone()
                && $this->view->legalFor($board, $seat, $requirement, null, null, payingCardId: $source->cardId) === []
            ) {
                return false;
            }
        }

        return true;
    }

    /** `#deux-parts` — la même contrainte, lue parmi les objets AMIS du Board. */
    private function onTheBoard(TargetRequirement $hand): TargetRequirement
    {
        return new TargetRequirement(...array_merge(get_object_vars($hand), [
            'zone' => null,
            'controller' => TargetController::Friendly,
            'cardTypeIds' => $hand->cardTypeIds === [] ? self::BOARD_TYPES : $hand->cardTypeIds,
        ]));
    }

    /**
     * @return array{id: string, type: string, rule: string, stepIndex: int, instanceId: string|null, cardId: string|null, name: string|null, zone: string|null}
     */
    private function action(int $rank, ?string $instanceId, ?string $cardId, ?string $name, ?string $zone): array
    {
        return [
            'id' => self::SHOW_OFF . ':' . $rank . ':' . ($instanceId ?? self::DECLINE),
            'type' => self::SHOW_OFF,
            'rule' => $instanceId === null ? '832.1.c.2' : '832.1.c',
            'stepIndex' => $rank,
            'instanceId' => $instanceId,
            'cardId' => $cardId,
            'name' => $name,
            'zone' => $zone,
        ];
    }
}
