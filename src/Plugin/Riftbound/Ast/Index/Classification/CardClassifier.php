<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index\Classification;

use App\Plugin\Riftbound\Ast\Index\NodeEffect;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\DeckBuild\RiftboundGroupResolver;

/**
 * **De l'artefact CardAst d'une carte et de ses champs à sa {@see CardClassification}** — guideline §4 : l'index
 * général est « *dérivé de l'AST sans le modifier* ». Pur : un artefact, les champs de la carte, les dictionnaires, et
 * rien d'autre ; comme `InteractionIndexBuilder`, **il n'ajoute aucune connaissance de carte** — aucun `cardId`
 * n'est nommé ici. Les dictionnaires sont lus une fois, au constructeur.
 *
 * <a id="noeud-d-effet"></a>
 * ## Un nœud d'effet, et ses quatre axes
 *
 * Un nœud d'effet est un nœud dont l'effet ({@see NodeEffect}) est un `id` d'`EffectDictionary.json`, trouvé par la
 * descente partagée depuis la racine ({@see ArtifactNodeWalk}) : `abilities` et `effectTextAbilities` sans les
 * nommer. Chacun rend une {@see ClassifiedEffect}, ou rien :
 *
 * - **la famille** par {@see EffectFamily::ofEffect()} — la seule table effet → famille, lue, jamais recopiée ; un
 *   effet de `EffectFamily#non-classes` n'a pas d'entrée (`ClassifiedEffect#jamais-unclassified`) ;
 * - **la cadence** par {@see Cadence::ofAbilityKind()} sur le genre de la capacité la plus proche du nœud — la
 *   lecture de `ResourceSourceReader` et de `ReplaceablePowerReader` (le dernier cadre d'ability du chemin). Un
 *   genre de `Cadence#sans-cadence` (`additional_cost`, `alternate_play_cost`…) ne rend pas d'entrée ;
 * - **le côté** par `Side#regle-du-builder` (`#cote`) ;
 * - **la vitesse** par `Speed#etats-du-tour` (`#vitesse`).
 *
 * <a id="cout"></a>
 * **Un coût n'est pas un effet** (203 : « *Costs must be paid in order to get their linked Effect* ») : un nœud
 * atteint par une arête de coût ({@see self::COST_EDGES}) — le `exhaust` d'une capacité activée, le `kill` d'un
 * « *you may kill a unit you control to…* » — n'a pas d'entrée, quel que soit son effet.
 *
 * <a id="cote"></a>
 * ## Le côté — la règle d'`InteractionIndexBuilder`, et `either` est une réponse
 *
 * Dans l'ordre, et le premier qui tranche l'emporte : le filtre de contrôleur de la cible (`target.filter.controller`
 * : `friendly` → `self`, `enemy` → `opponent` ; 355.9.b, 188), puis le propriétaire d'une zone que le nœud nomme
 * ({@see self::ZONE_FIELDS}, `owner.role` : `controller` → `self`, `all_opponents` → `opponent` ; 127). Tout le reste
 * sort en `either`, **jamais `self` par défaut** — `InteractionIndexBuilder::SIDE_EITHER`.
 *
 * <a id="vitesse"></a>
 * ## La vitesse — des mots-clés de permission de la carte, et de la capacité
 *
 * La carte : les `KeywordAbilityNode` de tête de sa section `abilities` (`keywordId` : `action` 806, `reaction` 813,
 * `quick_draw` 819.1.b). La capacité : ses `permissiveKeywordIds`. L'effet prend **la plus rapide des deux**, chaque
 * vitesse étant inclusive de la précédente (813.1.b) ; aucune → `neutral_open` (310.1.a). Les mots-clés de
 * `effectTextAbilities` ne comptent pas : l'Effect Text (136) est le texte que la carte donne, pas son moment de jeu.
 *
 * <a id="non-classee"></a>
 * ## Une carte non classée, et le tag d'une légende
 *
 * Les sources viennent de {@see ResourceSourceReader}, la puissance remplaçable de {@see ReplaceablePowerReader}
 * (avec la médiane passée telle quelle ; une énergie non imprimée se lit comme la médiane, jamais sous elle). Une
 * carte **sans entrée d'effet et sans source** est non classée ({@see CardClassification::isUnclassified()}) : une
 * réponse, jamais une levée — un effet `unclassified` ne fait pas à lui seul une carte non classée, il n'a juste pas
 * d'entrée.
 *
 * `championTag` : le tag d'une **légende** (103.3.a.2) par {@see RiftboundGroupResolver::tags()}, et `null` pour toute
 * autre carte. Une légende à plusieurs tags (un tag de champion et un tag de région, `yordle,kennen`) rend `null` :
 * rien dans la carte ne dit lequel est celui du champion, et le deviner serait une connaissance ajoutée.
 */
final readonly class CardClassifier
{
    /** `#cout` — les arêtes `kind.clef` par lesquelles un nœud est payé et non résolu (203). */
    public const COST_EDGES = ['activated.costs', 'cost_gated.cost'];

    /** `#cote` — les zones qu'un nœud nomme après `target.zone`, dans l'ordre où leur propriétaire tranche le côté. */
    public const ZONE_FIELDS = ['fromZone', 'toZone', 'destination'];

    /** @var list<string> */
    private array $effectIds;

    /** @var list<string> */
    private array $abilityKinds;

    private NodeEffect $nodeEffect;

    public function __construct(
        string $effectDictionaryPath,
        private ResourceSourceReader $resources,
        private ReplaceablePowerReader $replaceablePower,
        private RiftboundGroupResolver $groups,
    ) {
        $payload = json_decode((string) file_get_contents($effectDictionaryPath), true);
        $effects = \is_array($payload) && \is_array($payload['effects'] ?? null) ? $payload['effects'] : [];

        $effectIds = [];
        foreach ($effects as $effect) {
            if (\is_array($effect) && \is_string($effect['id'] ?? null)) {
                $effectIds[] = $effect['id'];
            }
        }

        $abilityKinds = Cadence::WITHOUT_CADENCE;
        foreach (Cadence::cases() as $cadence) {
            $abilityKinds = [...$abilityKinds, ...$cadence->abilityKinds()];
        }

        $this->effectIds = $effectIds;
        $this->abilityKinds = $abilityKinds;
        $this->nodeEffect = new NodeEffect();
    }

    /**
     * @param array<string, mixed> $artifact un artefact CardAst entier, celui de `$card`
     *
     * @throws \InvalidArgumentException un artefact qui n'est pas celui de la carte, une carte sans code public
     */
    public function classify(array $artifact, CardRiftbound $card, int $corpusMedianEnergy): CardClassification
    {
        $cardId = $artifact['cardId'] ?? null;
        if (!\is_string($cardId) || $cardId !== $card->getOriginId()) {
            throw new \InvalidArgumentException(sprintf(
                'The artifact of "%s" is not the one of card "%s".',
                \is_string($cardId) ? $cardId : 'null',
                (string) $card->getOriginId(),
            ));
        }

        return new CardClassification(
            $cardId,
            (string) $card->getPublicCode(),
            $card->getEnergy(),
            $card->getPower(),
            $card->getMight(),
            $this->effects($artifact),
            $this->resources->read($artifact)->sources,
            $this->replaceablePower->read(
                $artifact,
                $card->getEnergy() ?? $corpusMedianEnergy,
                $card->getPower(),
                $card->getMight(),
                $corpusMedianEnergy,
            ),
            $this->championTag($card),
        );
    }

    /**
     * Une entrée par nœud d'effet lisible, dans l'ordre de la descente — `#noeud-d-effet`.
     *
     * @param array<string, mixed> $artifact
     *
     * @return list<ClassifiedEffect>
     */
    private function effects(array $artifact): array
    {
        $cardSpeed = $this->fastest(Speed::NeutralOpen, $this->cardKeywordIds($artifact));
        $isEffect = fn (array $node): bool => \in_array($this->nodeEffect->of($node), $this->effectIds, true);

        $entries = [];
        foreach (ArtifactNodeWalk::targets($artifact, $isEffect) as $hit) {
            $family = EffectFamily::ofEffect((string) $this->nodeEffect->of($hit['node']));
            $ability = $this->nearestAbility($hit['frames']);
            $cadence = null === $ability ? null : Cadence::ofAbilityKind((string) $ability['kind']);
            if (EffectFamily::Unclassified === $family || null === $cadence || self::isPaid($hit['frames'])) {
                continue;
            }

            $permissive = \is_array($ability['permissiveKeywordIds'] ?? null) ? $ability['permissiveKeywordIds'] : [];
            $entries[] = new ClassifiedEffect(
                $family,
                $cadence,
                self::side($hit['node']),
                $this->fastest($cardSpeed, $permissive),
            );
        }

        return $entries;
    }

    /**
     * La capacité la plus proche du nœud : le dernier cadre dont le `kind` est un genre de `Cadence#genre`.
     *
     * @param list<array{pointer: string, node: array<string, mixed>, key: string}> $frames
     *
     * @return array<string, mixed>|null
     */
    private function nearestAbility(array $frames): ?array
    {
        foreach (array_reverse($frames) as $frame) {
            if (\in_array($frame['node']['kind'] ?? null, $this->abilityKinds, true)) {
                return $frame['node'];
            }
        }

        return null;
    }

    /**
     * `#cout` — une arête de coût sur le chemin.
     *
     * @param list<array{pointer: string, node: array<string, mixed>, key: string}> $frames
     */
    private static function isPaid(array $frames): bool
    {
        foreach ($frames as $frame) {
            $kind = $frame['node']['kind'] ?? null;
            if (\in_array((\is_string($kind) ? $kind : '') . '.' . $frame['key'], self::COST_EDGES, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * `#cote`.
     *
     * @param array<string, mixed> $node
     */
    private static function side(array $node): Side
    {
        $target = \is_array($node['target'] ?? null) ? $node['target'] : [];
        $filter = \is_array($target['filter'] ?? null) ? $target['filter'] : [];
        $byController = match ($filter['controller'] ?? null) {
            'friendly' => Side::Own,
            'enemy' => Side::Opponent,
            default => null,
        };
        if (null !== $byController) {
            return $byController;
        }

        $zones = [$target['zone'] ?? null];
        foreach (self::ZONE_FIELDS as $field) {
            $zones[] = $node[$field] ?? null;
        }
        foreach ($zones as $zone) {
            $owner = \is_array($zone) && \is_array($zone['owner'] ?? null) ? $zone['owner'] : [];
            $byOwner = match ($owner['role'] ?? null) {
                'controller' => Side::Own,
                'all_opponents' => Side::Opponent,
                default => null,
            };
            if (null !== $byOwner) {
                return $byOwner;
            }
        }

        return Side::Either;
    }

    /**
     * Les mots-clés des `KeywordAbilityNode` de tête de la section `abilities` — `#vitesse`.
     *
     * @param array<string, mixed> $artifact
     *
     * @return list<mixed>
     */
    private function cardKeywordIds(array $artifact): array
    {
        $keywordIds = [];
        foreach (\is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [] as $ability) {
            if (\is_array($ability) && 'keyword' === ($ability['kind'] ?? null)) {
                $keywordIds[] = $ability['keywordId'] ?? null;
            }
        }

        return $keywordIds;
    }

    /**
     * La plus rapide de `$floor` et des vitesses que ces mots-clés donnent (813.1.b : chacune inclut la précédente).
     *
     * @param array<mixed> $keywordIds
     */
    private function fastest(Speed $floor, array $keywordIds): Speed
    {
        $order = Speed::cases();
        $fastest = $floor;
        foreach ($order as $speed) {
            $grants = [] !== array_intersect($speed->keywordIds(), array_filter($keywordIds, '\is_string'));
            if ($grants && array_search($speed, $order, true) > array_search($fastest, $order, true)) {
                $fastest = $speed;
            }
        }

        return $fastest;
    }

    /** `#non-classee` — le tag d'une légende qui n'en porte qu'un, `null` sinon. */
    private function championTag(CardRiftbound $card): ?string
    {
        if (RiftboundGroupResolver::LEGEND !== $this->groups->deduce($card)) {
            return null;
        }
        $tags = $this->groups->tags($card);

        return 1 === \count($tags) ? $tags[0] : null;
    }
}
