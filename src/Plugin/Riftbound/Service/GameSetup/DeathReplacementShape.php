<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Play\TargetState;
use App\Plugin\Riftbound\Game\Replacement\DeathReplacement;
use App\Plugin\Riftbound\Game\Replacement\ReplacementInstruction;

/**
 * **Ce qu'un nœud `would_instead` du CardAst dit, et ce qu'il ne dit pas** (370) — le lecteur
 * unique, et le seul endroit qui NOMME ce que cette famille refuse.
 *
 * La forme de {@see DelayedAbilityShape} `#un-seul-namer` et de {@see CostModifierShape} : une
 * classe statique qui rend un objet du `Game/` ou lève un refus **préfixé**, de sorte que
 * `riftbound:effects:coverage` groupe les chantiers de la 370 sous un seul mot et les distingue
 * par leur détail.
 *
 * <a id="deux-consommateurs"></a>
 * ## Deux consommateurs, une lecture
 *
 * | Qui | Ce qu'il en fait |
 * |---|---|
 * | `RiftboundEffectCompiler::assertStaticAbility()` | accepte la carte, ou refuse **par le nom** |
 * | `RiftboundPrintedCharacteristics::deathReplacements()` | rend le Replacement au registre, à chaque mort |
 *
 * C'est le motif de `PassiveAbility` `#un-seul-lecteur` mot pour mot : une forme qui passe le
 * compilateur est exactement une forme que le point d'interception sait appliquer.
 *
 * <a id="lévénement-decide"></a>
 * ## `event` décide, et cette tranche n'en lit qu'UN
 *
 * Le corpus écrit trois événements sous ce nœud — `die` (7 cartes), `be_dealt_damage` (la
 * prévention de la 438, `Counter Strike`) et les formes que la 116 a rangées ailleurs. Cette
 * classe ne lit que **`die`** : chaque événement a son propre **site d'interception**, et écrire
 * les autres ici demanderait de les intercepter depuis un endroit qui n'existe pas. Ils gardent
 * donc leur refus, **sous le nom de l'événement** — la stance d'`EntryStateShape` `#le-nom`.
 *
 * <a id="le-corps-continue-la-phrase"></a>
 * ## Le corps d'un Replacement peut déborder du nœud — mesuré sur `Zhonya's Hourglass`
 *
 * « *The next time a friendly unit would die, kill this instead. **Recall that unit exhausted.*** »
 * produit une `sequence` de DEUX pas : le `would_instead` (dont le `replacement` est le seul
 * `kill`) et, à côté, une `action` `recall` qui référence la liaison posée par le premier. La
 * seconde phrase fait partie de ce qui arrive à la place — elle parle de l'unité qui allait mourir
 * et n'a aucun sens autrement — donc les pas qui **suivent** le `would_instead` sont lus comme la
 * suite de son corps. Les lire comme une passive continue aurait recallé une unité à chaque
 * lecture de Might.
 *
 * <a id="loptionnel-est-refuse"></a>
 * ## Un Replacement OPTIONNEL est une QUESTION, posée au point d'interception (task-160)
 *
 * « *you may pay X … instead* » (371.2, `The Boss`) se lit comme l'obligatoire, plus un coût
 * ({@see ReplacementBodyShape} `#loptionnel`) : le contrôleur du Replacement décide AU MOMENT DE
 * L'ÉVÉNEMENT (371.2.a), et le moteur ne répond jamais à sa place. L'ancre garde son nom d'avant la
 * task-160, où la forme était refusée sous `would_instead:die:optional`.
 *
 * **Un coût peut être le KILL d'une unité amie** (204.3 dans 371.2, task-229 : « *Once each turn, if I would die, you
 * may kill a friendly unit to heal me, exhaust me, and recall me instead* ») : la question sert alors une réponse
 * `accept` par unité que le coût peut tuer (`ReplacementCost` `#tuer-une-unite-amie` — jamais la source), et la
 * décision nomme l'unité (`ReplacementChoices` `#lunite-tuee`). Le sujet `self` est la population « la source
 * seule » (`#la-source-seule`), et « *Once each turn* » une fréquence relue au registre du tour (371.1).
 *
 * <a id="la-pile-ne-suffit-pas"></a>
 * ## La question ne se pose pas au milieu du Cleanup — elle se pose AVANT le pas rejoué
 *
 * Aucune frame ne saurait reprendre une mort au milieu du Cleanup (les 29 sites que la task-124 a
 * comptés, la position dans `toFixedPoint()`, celle de l'appelant). Le point d'interception lève
 * donc {@see \App\Plugin\Riftbound\Game\Replacement\ReplacementChoiceRequired}, le pas est
 * abandonné, la question posée, et le MÊME pas rejoué une fois la décision retenue — la « file de
 * décisions demandées avant le Cleanup » que la task-124 nommait
 * ({@see \App\Plugin\Riftbound\Game\Replacement\ReplacementChoices} `#rejouer-le-pas`,
 * [ADR 0098](../../../../../docs/adr/0098-schema-1-67-le-remplacement-optionnel-et-les-buffs-depenses-pour-payer.md)).
 * `Altar of Blood` (task-187) y entre : « *during combat* » est l'état de l'objet (`DeathReplacement`
 * `#en-combat`) et « *its controller may pay* » nomme le joueur qui choisit (`#son-controleur-choisit`).
 */
final class DeathReplacementShape
{
    private const PREFIX = 'would_instead';

    /** 370 — le seul événement que cette tranche intercepte (`#lévénement-decide`). */
    private const DEATH = 'die';

    /** Les champs de `filter` que cette lecture SAIT honorer ; tout autre non vide refuse. */
    private const READ_FILTERS = ['cardTypeIds', 'controller', 'excludes', 'namedConditions'];

    /** 359.3.f.1 — « *here* », écrit en prédicat par la grammaire. */
    private const HERE = 'is_at_my_battlefield';

    /** 740.2.c (task-187) — « *during combat* », `DeathReplacement` `#en-combat`. */
    private const IN_COMBAT = 'is_in_combat';

    /** 141.1 — le seul type que le corpus écrive sur cette famille. */
    private const UNIT = 'unit';

    /**
     * **Cette capacité `static` est-elle un Replacement de MORT ?** — l'aiguillage, posé sur le
     * même point que `PassiveAbility::isRestriction()` : le premier pas du modificateur.
     *
     * Il répond `true` pour **tout** `would_instead`, quel que soit son événement, et c'est
     * délibéré : le refus doit porter le nom de l'événement (`#lévénement-decide`), donc c'est
     * `replacementsIn()` qui le nomme et pas ce prédicat qui le laisse filer vers un lecteur de
     * passive amie qui dirait `static:would_instead`.
     *
     * @param array<string, mixed> $ability
     */
    public static function isDeathReplacement(array $ability): bool
    {
        return self::firstStep($ability) !== null;
    }

    /**
     * **370 — ce que cette passive met à la place d'une mort, et de qui**, ou un refus qui nomme
     * ce qu'elle demanderait d'autre.
     *
     * @param array<string, mixed> $ability
     * @param int                  $abilityIndex 377.2.b / 371.1 — le rang de la capacité dans le Rules Text, la clef
     *                                           du registre du tour quand elle ne s'applique qu'un nombre de fois
     *
     * @return list<DeathReplacement>
     *
     * @throws EffectNotCompilable
     */
    public static function replacementsIn(array $ability, int $abilityIndex = 0): array
    {
        $steps = self::stepsOf($ability);
        $head = $steps[0] ?? null;

        if (!is_array($head)) {
            throw self::refuse('shape');
        }

        // 363 — une passive n'a pas de durée, elle a une condition ; et celle-ci n'en lit aucune.
        // « *during combat* » (`Altar of Blood`) est lu sur l'OBJET depuis la task-187
        // (`DeathReplacement` `#en-combat`) ; une condition de capacité garde son refus nommé.
        if (($ability['condition'] ?? null) !== null) {
            throw self::refuse('capability_condition');
        }

        $event = $head['event'] ?? null;

        if ($event !== self::DEATH) {
            throw self::refuse(is_string($event) ? $event : 'none');
        }

        if (($head['scope'] ?? null) !== null) {
            throw self::refuse(self::DEATH.':scope:'.(is_string($head['scope']) ? $head['scope'] : 'shape'));
        }

        // 370.4 / 373.2 (task-169) — `#moins-de-might-que-moi` : la seule condition lue.
        $belowSourceMight = self::belowSourceMight($head['condition'] ?? null, $head['subject']['bindingId'] ?? null);

        $subject = $head['subject'] ?? null;

        if (!is_array($subject)) {
            throw self::refuse(self::DEATH.':subject:none');
        }

        $binding = $subject['bindingId'] ?? null;

        if (!is_string($binding)) {
            // 370.1.a — sans liaison, aucun pas du corps ne peut nommer l'objet qui allait mourir,
            // et « *heal it* » n'aurait pas de référent.
            throw self::refuse(self::DEATH.':subject:unbound');
        }

        // <a id="la-source-seule"></a>
        // 370 (task-229) — « *if I would die* » (`Mordekaiser, Twice Slain`) : la population est la SOURCE seule,
        // et rien d'autre ne se lit sur elle (`DeathReplacement` `#population`).
        $sourceOnly = ($subject['reference']['role'] ?? null) === 'self';

        [$friendlyOnly, $excludesSource, $states, $here, $inCombat] = $sourceOnly
            ? self::sourcePopulation($subject)
            : self::population($subject);

        // 371 / 371.1 (task-229) — « *Once each turn* » : un nombre d'événements par tour, relu au registre.
        $usesPerTurn = self::usesPerTurn($head['useRestriction'] ?? null);

        [$body, $optionalCost] = self::body($head, array_slice($steps, 1), $binding);
        $replacement = is_array($head['replacement'] ?? null) ? $head['replacement'] : [];

        // 141.1 — `population()` a déjà refusé toute autre classification : le booléen est donc
        // toujours vrai, et il est écrit plutôt que supposé pour que le jour où la famille
        // s'ouvrira à un Gear, la lecture et le registre bougent ensemble.
        return [new DeathReplacement(
            $body,
            $friendlyOnly,
            unitsOnly: true,
            excludesSource: $excludesSource,
            atSourceLocation: $here,
            states: $states,
            // 371.2 (task-160) — `#loptionnel-est-refuse`, devenu une question.
            optionalCost: $optionalCost,
            belowSourceMight: $belowSourceMight,
            // 190.6.c (task-187) — « *ITS CONTROLLER may pay* » (`DeathReplacement` `#son-controleur-choisit`).
            chosenByTheObjectsController: $optionalCost !== null
                && ReplacementBodyShape::paidByTheObjectsController($replacement, $binding),
            inCombat: $inCombat,
            sourceOnly: $sourceOnly,
            usesPerTurn: $usesPerTurn,
            abilityIndex: $abilityIndex,
        )];
    }

    /**
     * `#la-source-seule` — un sujet `self` ne porte aucun filtre : tout ce qu'il en écrirait d'autre n'a aucun
     * occupant et refuse par son nom.
     *
     * @param array<string, mixed> $subject
     *
     * @return array{0: null, 1: false, 2: list<TargetState>, 3: false, 4: false}
     *
     * @throws EffectNotCompilable
     */
    private static function sourcePopulation(array $subject): array
    {
        $filter = $subject['filter'] ?? [];

        if (($subject['zone'] ?? null) !== null || (is_array($filter) && array_filter($filter) !== [])) {
            throw self::refuse(self::DEATH.':subject:self:filter');
        }

        return [null, false, [], false, false];
    }

    /**
     * **371 / 371.1 — « *Once each turn* »** (task-229) : le nombre d'événements de ce tour auxquels le Replacement
     * peut s'appliquer, `null` sans limite. La forme de `TokenCopyReplacementShape` pour Zilean ; toute autre
     * fréquence garde son refus nommé.
     *
     * @throws EffectNotCompilable
     */
    private static function usesPerTurn(mixed $restriction): ?int
    {
        if ($restriction === null) {
            return null;
        }

        $frequency = is_array($restriction) ? ($restriction['frequency'] ?? null) : null;

        if ($frequency !== 'once_per_turn' || ($restriction['purposes'] ?? null) !== null
            || ($restriction['condition'] ?? null) !== null
        ) {
            throw self::refuse(self::DEATH.':use_restriction:'.(is_string($frequency) ? $frequency : 'shape'));
        }

        return 1;
    }

    /**
     * <a id="moins-de-might-que-moi"></a>
     * **370.4 / 373.2 — « *If another unit you control here would die, IF IT HAS LESS MIGHT THAN
     * ME, instead …* »** (`Soraka, Wanderer`, task-169) : la Might de l'objet qui allait mourir
     * comparée à celle de la SOURCE, strictement. C'est la seule condition que ce lecteur sache
     * évaluer — deux Might courantes, lues par le point d'interception au moment de l'événement
     * (370.1.c) ; toute autre forme garde le refus `die:condition`.
     *
     * @throws EffectNotCompilable
     */
    private static function belowSourceMight(mixed $condition, mixed $binding): bool
    {
        if ($condition === null) {
            return false;
        }

        $bound = ['role' => 'target_binding', 'targetBindingId' => $binding];

        if (!is_array($condition) || ($condition['kind'] ?? null) !== 'comparison'
            || ($condition['operator'] ?? null) !== 'less_than'
            || !self::mightOf($condition['left'] ?? null, $bound)
            || !self::mightOf($condition['right'] ?? null, ['role' => 'self'])
        ) {
            throw self::refuse(self::DEATH.':condition');
        }

        return true;
    }

    /**
     * Le côté d'une comparaison est-il la Might COURANTE de l'objet que `$reference` nomme ?
     *
     * @param array<string, mixed> $reference
     */
    private static function mightOf(mixed $side, array $reference): bool
    {
        return is_array($side) && ($side['kind'] ?? null) === 'stat_ref' && ($side['stat'] ?? null) === 'might'
            && ($side['aggregation'] ?? null) === null
            && ($side['of']['reference'] ?? null) === $reference;
    }

    /**
     * **355.9.b / 740.1.a — QUI peut mourir**, lu comme le filtre d'une restriction de passive et
     * pour la même raison : c'est la même phrase du même corpus.
     *
     * @param array<string, mixed> $subject
     *
     * @return array{0: bool|null, 1: bool, 2: list<TargetState>, 3: bool, 4: bool}
     *
     * @throws EffectNotCompilable
     */
    private static function population(array $subject): array
    {
        // 355.9.a — une zone hors Board n'a pas de mort à remplacer (429.2.a) ; la lire ferait
        // porter la population sur des cartes que le registre ne balaie pas.
        if (($subject['zone'] ?? null) !== null) {
            throw self::refuse(self::DEATH.':subject:zone');
        }

        $filter = $subject['filter'] ?? null;

        if (!is_array($filter)) {
            throw self::refuse(self::DEATH.':filter:none');
        }

        foreach ($filter as $field => $value) {
            if (!in_array($field, self::READ_FILTERS, true) && ($value ?? []) !== [] && $value !== null) {
                throw self::refuse(self::DEATH.':filter:'.(is_string($field) ? $field : 'shape'));
            }
        }

        $types = is_array($filter['cardTypeIds'] ?? null) ? $filter['cardTypeIds'] : [];

        // 141.1 — « *a unit* ». Une population sans type décrirait n'importe quel Game Object, ce
        // que le corpus n'écrit pas ici, et l'appliquer remplacerait la mort d'un gear.
        if ($types !== [self::UNIT]) {
            throw self::refuse(self::DEATH.':filter:type:'.(count($types) === 1 && is_string($types[0]) ? $types[0] : 'none'));
        }

        $controller = $filter['controller'] ?? null;
        $friendlyOnly = match ($controller) {
            null => null,
            'friendly' => true,
            'enemy' => false,
            default => throw self::refuse(
                self::DEATH.':filter:controller:'.(is_string($controller) ? $controller : 'shape'),
            ),
        };

        $excludes = $filter['excludes'] ?? null;

        // « *another unit you control* » — la seule forme d'exclusion qu'un Replacement écrive.
        if ($excludes !== null && (!is_array($excludes) || ($excludes['role'] ?? null) !== 'self')) {
            throw self::refuse(self::DEATH.':filter:excludes');
        }

        // 359.3.f.1 (task-169) — « *another unit you control HERE* » (`Soraka, Wanderer`) : la Location
        // de la source, que `DeathReplacements::reaches()` compare déjà. Retiré des états avant
        // `states()`, qui ne lit que le vocabulaire d'une cible.
        $named = is_array($filter['namedConditions'] ?? null) ? $filter['namedConditions'] : [];
        $here = in_array(self::HERE, $named, true);
        // 740.2.c (task-187) — « *during combat* » (`Altar of Blood`, `DeathReplacement` `#en-combat`) :
        // une circonstance de l'objet que le point d'interception relit, retirée avant `states()`.
        $inCombat = in_array(self::IN_COMBAT, $named, true);
        $filter['namedConditions'] = array_values(array_filter(
            $named,
            static fn (mixed $n): bool => $n !== self::HERE && $n !== self::IN_COMBAT,
        ));

        return [$friendlyOnly, $excludes !== null, self::states($filter), $here, $inCombat];
    }

    /**
     * **Les états BINAIRES que l'objet doit porter** — « *a **buffed** unit you control* »
     * (`The Boss`, 704).
     *
     * Le vocabulaire est celui d'une **cible** ({@see TargetState}, task-76) et pas un second : ce
     * sont les seuls prédicats nommés que le plateau STOCKE et qu'aucune couche de la 479 ne
     * recalcule. Un `lacksNamedConditions` n'a aucun occupant et refuse par son nom, en tombant
     * dans le contrôle de `READ_FILTERS`.
     *
     * @param array<string, mixed> $filter
     *
     * @return list<TargetState>
     *
     * @throws EffectNotCompilable
     */
    private static function states(array $filter): array
    {
        $states = [];

        foreach (is_array($filter['namedConditions'] ?? null) ? $filter['namedConditions'] : [] as $named) {
            $state = is_string($named) ? TargetState::tryFrom($named) : null;

            $states[] = $state ?? throw self::refuse(
                self::DEATH.':filter:state:'.(is_string($named) ? $named : 'shape'),
            );
        }

        return $states;
    }

    /**
     * **370.1.b — ce qui arrive à la place**, dans l'ordre du texte (`#le-corps-continue-la-phrase`).
     *
     * La grammaire est lue par {@see ReplacementBodyShape} `#deux-appelants`, partagée avec le
     * Replacement RETARDÉ de la 391.3 : la même phrase, deux façons de décider qu'elle s'applique.
     * Ce qui reste ici est le NOM du refus.
     *
     * @param array<string, mixed> $head      le nœud `would_instead`
     * @param list<mixed>          $trailing  les pas de la `sequence` qui le suivent
     *
     * @return array{0: list<ReplacementInstruction>, 1: \App\Plugin\Riftbound\Game\Replacement\ReplacementCost|null}
     *
     * @throws EffectNotCompilable
     */
    private static function body(array $head, array $trailing, string $binding): array
    {
        try {
            return ReplacementBodyShape::readOptional($head['replacement'] ?? null, $trailing, $binding);
        } catch (UnreadableReplacementBody $refusal) {
            throw self::refuse(self::DEATH.':'.$refusal->detail);
        }
    }

    /**
     * Le premier pas du modificateur, s'il est un `would_instead` — le point d'aiguillage.
     *
     * @param array<string, mixed> $ability
     *
     * @return array<string, mixed>|null
     */
    private static function firstStep(array $ability): ?array
    {
        $first = self::stepsOf($ability)[0] ?? null;

        return is_array($first) && ($first['kind'] ?? null) === self::PREFIX ? $first : null;
    }

    /**
     * Les pas du modificateur — une `sequence` ou un nœud seul, la forme de
     * `ContinuousGrantShape::stepsOf()`.
     *
     * @param array<string, mixed> $ability
     *
     * @return list<mixed>
     */
    private static function stepsOf(array $ability): array
    {
        $modifier = $ability['modifier'] ?? null;

        if (!is_array($modifier)) {
            return [];
        }

        if (($modifier['kind'] ?? null) !== 'sequence') {
            return [$modifier];
        }

        return is_array($modifier['steps'] ?? null) ? array_values($modifier['steps']) : [];
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX.':'.$detail);
    }
}
