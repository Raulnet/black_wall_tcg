<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Index\Classification;

use App\Plugin\Riftbound\Ast\Index\EffectZoneMap;
use App\Plugin\Riftbound\Ast\Index\NodeEffect;
use App\Plugin\Riftbound\Ast\Index\TriggerListening;

/**
 * **Les sources de ressources d'une carte, lues dans son artefact CardAst** — l'artefact entier, par nœud et jamais
 * par section (`InteractionIndexBuilder#effect-text` : « *un index qui décide par nœud ne peut pas rater une
 * section* »), d'où une descente depuis la RACINE qui voit `abilities` et `effectTextAbilities` sans les nommer.
 * Pur et sans état : les deux dictionnaires sont lus une fois, au constructeur.
 *
 * <a id="noeud-de-ressource"></a>
 * ## Un nœud de ressource, et ce qu'il devient
 *
 * Un nœud de ressource est un nœud dont l'effet ({@see NodeEffect}) est un effet `type: RESOURCE` de
 * `EffectDictionary.json` — `add_resource` (430.1), `channel` (431.1), `gain_xp` (730.1) aujourd'hui. Chacun rend
 * **soit** une {@see ResourceSource}, **soit** un motif de non-lecture compté dans {@see ResourceSourceReading} —
 * jamais une source par défaut. Les cinq axes se lisent ainsi :
 *
 * - **la forme** depuis l'effet, ses paramètres et sa zone (`ResourceForm#cas`) : `add_resource` ne remplit
 *   aucune zone de cartes (`EffectZoneMap`, 430.1 : le Rune Pool), `channel` remplit la `base` (431.1) ; un nœud
 *   qui écrit lui-même une zone (`toZone`, `fromZone`) n'est pas lu ;
 * - **le déclencheur et la durabilité** depuis le genre de la capacité la plus proche et sa cadence
 *   (`ResourceDurability#cadence`) : `activated` → `activated` / `recurring` (376) ; `spell_effect` → `on_play`
 *   (420 : le sort se joue), `one_shot` si la forme va dans la réserve, `permanent` sinon ; `static` → `static` /
 *   `permanent` (363) ; `triggered` → `#evenement` ;
 * - **la condition** recopiée par sa clef : le pointeur du seul champ `condition` non nul entre la capacité et le
 *   nœud (celui d'un `static` qui porte une capacité, d'un `triggered`, d'un `conditional`), et pour un `on_event` le
 *   pointeur du `trigger` (382) ;
 * - **la restriction** depuis `useRestriction.purposes` de la capacité la plus proche (`ResourceRestriction#cas`).
 *
 * <a id="chemin"></a>
 * ## Le chemin entre la capacité et le nœud — une liste fermée
 *
 * Seules les arêtes de {@see self::EDGES} portent l'effet sans en changer le sens : un `sequence`, un coût
 * optionnel (`cost_gated`, 383.3), un `optional`, la branche `then` d'un `conditional`, l'action principale d'un
 * `shortfall`, un `for_each` (la quantité n'est pas un axe). Toute autre arête est un motif nommé par elle-même —
 * `choice.modes` (355.3 : un mode parmi d'autres n'est pas une source acquise), `replacement.replacement` (367 : un
 * remplacement modifie un autre événement), `delayed_ability.ability` et `delayed.appliedEffect` (390 : un seul
 * déclenchement, plus tard), `modifier.grantedAbility` (la capacité appartient à d'autres objets),
 * `for_each_choice.effect` (le choix d'un adversaire). Un genre de tête sans cadence (`Cadence#sans-cadence`) n'a
 * aucune arête dans la liste.
 *
 * **Le joueur qui agit doit être le contrôleur** : la source d'une capacité est ce qu'elle ajoute au revenu de son
 * contrôleur (`ResourceSource`). Un nœud dont `source` nomme un autre joueur (`each_player`, `event_param`…) n'est
 * pas lu — aucun des cinq axes ne dit pour qui.
 *
 * <a id="evenement"></a>
 * ## L'événement d'un `triggered`
 *
 * - `card_played` du sujet `self` → `on_play` (420), comme un sort ;
 * - `beginning_phase_started` sous la référence `controller` → `on_awaken` / `recurring` (315) ;
 * - tout autre événement → `on_event` (382), dont la durabilité dépend de ce que l'événement **revient** : un
 *   événement de {@see self::ONCE_FOR_ITSELF} sur le sujet `self` ne se produit qu'une fois par objet — l'objet qui
 *   quitte le plateau en devient un nouveau (124) — et se lit comme un `one_shot` ; sur un autre sujet, ou pour un
 *   événement de {@see self::RECURRING}, il revient : `recurring`. Un événement d'aucune des deux listes n'est pas
 *   lu.
 *
 * Les `filters` d'un déclencheur ne se lisent que sur un `on_event`, que son pointeur de `trigger` recouvre
 * ({@see self::filtersRecur()}) ; sur un `on_play` ou un `on_awaken`, qui n'en ont pas, ils ne sont pas lus. Un
 * déclencheur à `alternatives` n'est pas lu, ni un `on_event` qui porte EN PLUS une condition : la source n'a qu'un
 * pointeur, et celui d'un `on_event` désigne son `trigger`.
 */
final readonly class ResourceSourceReader
{
    /**
     * Les arêtes `genre.clef` qui portent l'effet produit sans en changer le sens — `#chemin`.
     *
     * @var list<string>
     */
    public const EDGES = [
        'triggered.effect', 'activated.effect', 'spell_effect.effect', 'static.modifier',
        'sequence.steps', 'cost_gated.then', 'optional.effect', 'conditional.then', 'shortfall.action',
        'for_each.effect',
    ];

    /**
     * Les événements qui ne se produisent qu'une fois par objet quand leur sujet est l'objet lui-même (124).
     *
     * @var list<string>
     */
    public const ONCE_FOR_ITSELF = ['card_played', 'left_board', 'permanent_killed'];

    /**
     * Les événements qui reviennent au cours d'une partie, quel que soit leur sujet — chacun lu sur le corpus.
     *
     * @var list<string>
     */
    public const RECURRING = [
        'held', 'conquered', 'combat_won', 'combat_opened', 'move_completed', 'gains_attacker_designation',
        'gains_defender_designation', 'became_mighty', 'attach', 'returned', 'beginning_phase_started',
        'main_phase_started', 'ending_step_started',
    ];

    /** Les genres d'`AbilityNode` de tête (`Cadence#genre`, `Cadence#sans-cadence`). */
    private const ABILITY_KINDS = [
        'triggered', 'activated', 'static', 'replacement', 'spell_effect', ...Cadence::WITHOUT_CADENCE,
    ];

    /** @var list<string> */
    private array $resourceEffects;

    private NodeEffect $nodeEffect;

    public function __construct(string $effectDictionaryPath, private EffectZoneMap $zones)
    {
        $payload = json_decode((string) file_get_contents($effectDictionaryPath), true);
        $effects = \is_array($payload) && \is_array($payload['effects'] ?? null) ? $payload['effects'] : [];

        $resourceEffects = [];
        foreach ($effects as $effect) {
            if (\is_array($effect) && 'RESOURCE' === ($effect['type'] ?? null) && \is_string($effect['id'] ?? null)) {
                $resourceEffects[] = $effect['id'];
            }
        }

        $this->resourceEffects = $resourceEffects;
        $this->nodeEffect = new NodeEffect();
    }

    /** @param array<mixed> $artifact un artefact CardAst entier, tel que `riftbound:ast:generate` l'écrit */
    public function read(array $artifact): ResourceSourceReading
    {
        $sources = [];
        $unread = [];
        $this->visit($artifact, '', [], $sources, $unread);

        return new ResourceSourceReading($sources, $unread);
    }

    /**
     * La descente de `InteractionIndexBuilder::walk()`, qui garde en plus le chemin : un objet est un nœud, une liste
     * n'est qu'un contenant, et chaque nœud traversé laisse un cadre `{pointer, node, key}`.
     *
     * @param array<mixed>                                                            $value
     * @param list<array{pointer: string, node: array<string, mixed>, key: string}> $frames
     * @param list<ResourceSource>                                                    $sources
     * @param list<array{pointer: string, motive: string}>                           $unread
     */
    private function visit(array $value, string $pointer, array $frames, array &$sources, array &$unread): void
    {
        $isNode = [] !== $value && !array_is_list($value);
        if ($isNode && $this->isResourceNode($value)) {
            $read = $this->readNode($value, $frames);
            if ($read instanceof ResourceSource) {
                $sources[] = $read;
            } else {
                $unread[] = ['pointer' => $pointer, 'motive' => $read];
            }

            return;
        }

        foreach ($value as $key => $child) {
            if (!\is_array($child)) {
                continue;
            }
            $key = (string) $key;
            /** @var array<string, mixed> $value */
            $childFrames = $isNode ? [...$frames, ['pointer' => $pointer, 'node' => $value, 'key' => $key]] : $frames;
            $escaped = str_replace(['~', '/'], ['~0', '~1'], $key);
            $this->visit($child, $pointer . '/' . $escaped, $childFrames, $sources, $unread);
        }
    }

    /** @param array<mixed> $node */
    private function isResourceNode(array $node): bool
    {
        /** @var array<string, mixed> $node */
        $effect = $this->nodeEffect->of($node);

        return null !== $effect && \in_array($effect, $this->resourceEffects, true);
    }

    /**
     * Les cinq axes d'un nœud de ressource, ou le motif qui l'empêche d'en rendre un.
     *
     * @param array<mixed>                                                            $node
     * @param list<array{pointer: string, node: array<string, mixed>, key: string}> $frames
     */
    private function readNode(array $node, array $frames): ResourceSource|string
    {
        $form = $this->form($node);
        $actor = self::at($node, 'source');
        $abilities = array_keys(array_filter(
            $frames,
            static fn (array $frame): bool => \in_array($frame['node']['kind'] ?? null, self::ABILITY_KINDS, true),
        ));
        if (\is_string($form) || [] === $abilities) {
            return \is_string($form) ? $form : 'no_ability';
        }
        if (null !== $actor && 'controller' !== self::at($actor, 'role')) {
            return 'actor:' . self::label(self::at($actor, 'role'));
        }

        $path = \array_slice($frames, $abilities[0]);
        foreach ($path as $frame) {
            $edge = self::label($frame['node']['kind'] ?? null) . '.' . $frame['key'];
            if (!\in_array($edge, self::EDGES, true)) {
                return $edge;
            }
        }
        $conditions = array_values(array_map(
            static fn (array $frame): string => $frame['pointer'] . '/condition',
            array_filter($path, static fn (array $frame): bool => \is_array($frame['node']['condition'] ?? null)),
        ));
        if (\count($conditions) > 1) {
            return 'conditions:' . \count($conditions);
        }

        return $this->source($frames[$abilities[\count($abilities) - 1]], $form, $conditions[0] ?? null);
    }

    /**
     * Le déclencheur, la durabilité, la condition et la restriction, lus sur la capacité la plus proche.
     *
     * @param array{pointer: string, node: array<string, mixed>, key: string} $ability
     */
    private function source(array $ability, ResourceForm $form, ?string $condition): ResourceSource|string
    {
        $timing = match ($ability['node']['kind'] ?? null) {
            'activated' => [ResourceTrigger::Activated, ResourceDurability::Recurring],
            'spell_effect' => [ResourceTrigger::OnPlay, self::once($form)],
            'static' => [ResourceTrigger::Static, ResourceDurability::Permanent],
            'triggered' => $this->triggered($ability['node'], $form),
            default => 'ability:' . self::label($ability['node']['kind'] ?? null),
        };
        if (\is_string($timing)) {
            return $timing;
        }
        if (ResourceTrigger::OnEvent === $timing[0]) {
            if (null !== $condition) {
                return 'on_event:condition';
            }
            $condition = $ability['pointer'] . '/trigger';
        }
        $restriction = self::restriction($ability['node']['useRestriction'] ?? null);
        if (\is_string($restriction)) {
            return $restriction;
        }

        try {
            return new ResourceSource($timing[0], $form, $timing[1], $condition, $restriction);
        } catch (\InvalidArgumentException) {
            return 'incoherent:' . $timing[0]->value . ':' . $form->value . ':' . $timing[1]->value;
        }
    }

    /**
     * `#evenement` — le déclencheur et la durabilité d'un `triggered`.
     *
     * @param array<string, mixed> $ability
     *
     * @return array{ResourceTrigger, ResourceDurability}|string
     */
    private function triggered(array $ability, ResourceForm $form): array|string
    {
        $trigger = $ability['trigger'] ?? null;
        if (!\is_array($trigger)) {
            return 'trigger:missing';
        }
        $alternatives = self::at($trigger, 'alternatives');
        if (\is_array($alternatives) && [] !== $alternatives) {
            return 'trigger:alternatives';
        }
        $filters = self::at($trigger, 'filters');
        $filters = \is_array($filters) ? $filters : [];

        $events = TriggerListening::events($trigger);
        $itself = 'self' === self::at(self::at($trigger, 'subject'), 'object');
        $role = self::at(self::at($trigger, 'reference'), 'role');
        $timing = match (true) {
            ['card_played'] === $events && $itself => [ResourceTrigger::OnPlay, self::once($form)],
            ['beginning_phase_started'] === $events && 'controller' === $role => [
                ResourceTrigger::OnAwaken, ResourceDurability::Recurring,
            ],
            default => null,
        };
        if (null !== $timing) {
            // Ni l'un ni l'autre n'a de pointeur vers son `trigger` : un filtre y serait perdu.
            return [] === $filters ? $timing : 'trigger_filter:' . $timing[0]->value;
        }

        $recurs = self::eventsRecur($events, $itself);
        $filtered = self::filtersRecur($filters);
        if (\is_string($recurs) || \is_string($filtered)) {
            return \is_string($recurs) ? $recurs : (string) $filtered;
        }

        return [ResourceTrigger::OnEvent, $recurs && $filtered ? ResourceDurability::Recurring : self::once($form)];
    }

    /**
     * `#evenement` — si tous les événements reviennent (`true`), aucun (`false`), ou le motif qui l'empêche.
     *
     * @param list<string> $events
     */
    private static function eventsRecur(array $events, bool $itself): bool|string
    {
        $recurs = null;
        foreach ($events as $event) {
            $eventRecurs = self::recurs($event, $itself);
            if (null === $eventRecurs || (null !== $recurs && $recurs !== $eventRecurs)) {
                return 'event:' . (null === $eventRecurs ? $event : 'mixed');
            }
            $recurs = $eventRecurs;
        }

        return $recurs ?? 'trigger:no_event';
    }

    /**
     * Les filtres d'un `on_event`, que son pointeur de `trigger` recouvre : `matches_filter` restreint l'événement
     * sans changer s'il revient ; `ordinal_occurrence` (383.1, « *the first time* ») revient chaque tour sous
     * `this_turn` et ne revient pas sous `this_game`. Tout autre filtre n'est pas lu.
     *
     * @param array<mixed> $filters
     */
    private static function filtersRecur(array $filters): bool|string
    {
        $recurs = true;
        foreach ($filters as $filter) {
            $kind = self::label(self::at($filter, 'kind'));
            $scope = self::label(self::at($filter, 'scope'));
            if ('ordinal_occurrence' === $kind && \in_array($scope, ['this_turn', 'this_game'], true)) {
                $recurs = $recurs && 'this_turn' === $scope;
            } elseif ('matches_filter' !== $kind) {
                return 'trigger_filter:' . $kind;
            }
        }

        return $recurs;
    }

    /**
     * `ResourceForm#cas` — la forme depuis l'effet, ses paramètres et la zone que `EffectZoneMap` lui donne.
     *
     * @param array<mixed> $node
     */
    private function form(array $node): ResourceForm|string
    {
        /** @var array<string, mixed> $node */
        $effect = (string) $this->nodeEffect->of($node);
        if (null !== ($node['toZone'] ?? null) || null !== ($node['fromZone'] ?? null)) {
            return 'zone:declared';
        }

        return match ($effect) {
            'add_resource' => $this->added($node),
            'channel' => $this->channelled($node),
            // 730.1 — marquée sur le joueur.
            'gain_xp' => ResourceForm::Xp,
            default => 'form:' . $effect,
        };
    }

    /**
     * 430.1 — le Rune Pool, qui n'est pas une zone de cartes : Energy (163.1), Power d'un domaine (163.2.a) ou
     * universel (163.2.b).
     *
     * @param array<string, mixed> $node
     */
    private function added(array $node): ResourceForm|string
    {
        if (null !== $this->zones->fills('add_resource')) {
            return 'zone:add_resource';
        }
        $resource = $node['resource'] ?? null;
        $domain = $node['domain'] ?? null;

        return match (true) {
            'energy' === $resource => ResourceForm::Energy,
            'power' === $resource && \is_string($domain) => ResourceForm::PowerDomain,
            'power' === $resource && null === $domain => ResourceForm::PowerUniversal,
            default => 'resource:' . self::label($resource),
        };
    }

    /**
     * 431.1 — sur le plateau ; prête par défaut (431.2.a), épuisée quand l'effet le dit (431.2).
     *
     * @param array<string, mixed> $node
     */
    private function channelled(array $node): ResourceForm|string
    {
        if ('base' !== $this->zones->fills('channel')) {
            return 'zone:channel';
        }

        return true === ($node['enterExhausted'] ?? null) ? ResourceForm::RuneExhausted : ResourceForm::RuneReady;
    }

    /** `ResourceRestriction#cas` — depuis `useRestriction.purposes`, une fenêtre comptée non lue. */
    private static function restriction(mixed $useRestriction): ResourceRestriction|string
    {
        $purposes = self::at($useRestriction, 'purposes');
        if (!\is_array($purposes) || [] === $purposes) {
            return ResourceRestriction::None;
        }

        $types = [];
        foreach ($purposes as $purpose) {
            $cardTypes = self::at($purpose, 'cardTypeIds');
            if (null !== self::at($purpose, 'window') || !\is_array($cardTypes) || [] === $cardTypes) {
                return 'restriction:' . (null !== self::at($purpose, 'window') ? 'window' : 'no_type');
            }
            foreach ($cardTypes as $cardType) {
                $types[self::label($cardType)] = true;
            }
        }
        $types = array_keys($types);

        return match ($types) {
            ['spell'] => ResourceRestriction::SpellsOnly,
            ['unit'] => ResourceRestriction::UnitsOnly,
            default => ResourceRestriction::NamedType,
        };
    }

    /** `#evenement` — si l'événement revient, `null` s'il n'est dans aucune des deux listes. */
    private static function recurs(string $event, bool $itself): ?bool
    {
        if (\in_array($event, self::ONCE_FOR_ITSELF, true)) {
            return !$itself;
        }

        return \in_array($event, self::RECURRING, true) ? true : null;
    }

    /** `ResourceDurability#cadence`, dernière ligne : la réserve se vide (316.3), une rune ou de l'XP restent. */
    private static function once(ResourceForm $form): ResourceDurability
    {
        return $form->isPooled() ? ResourceDurability::OneShot : ResourceDurability::Permanent;
    }

    private static function at(mixed $value, string $key): mixed
    {
        return \is_array($value) ? ($value[$key] ?? null) : null;
    }

    private static function label(mixed $value): string
    {
        return \is_scalar($value) ? (string) $value : 'null';
    }
}
