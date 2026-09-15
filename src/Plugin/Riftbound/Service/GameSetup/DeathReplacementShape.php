<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Play\TargetState;
use App\Plugin\Riftbound\Game\Replacement\DeathReplacement;
use App\Plugin\Riftbound\Game\Replacement\ReplacementInstruction;
use App\Plugin\Riftbound\Game\Replacement\ReplacementObject;
use App\Plugin\Riftbound\Game\Replacement\ReplacementVerb;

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
 * prévention de la 437, `Counter Strike`) et les formes que la 116 a rangées ailleurs. Cette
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
 * ## ⚠️ Un Replacement OPTIONNEL est refusé par son nom, et ce n'est pas un trou de lecture
 *
 * Quatre des sept cartes écrivent « *you may pay X … instead* » (371.2) : `The Boss` ×3 et
 * `Altar of Blood`. Leur corps se lit parfaitement — c'est la **question** qui manque, et elle se
 * poserait hors de toute résolution, au moment où le Cleanup constate des Lethal Damage (323.5).
 * La tranche 2 de la task-120 l'a cadrée puis **arrêtée**, en nommant la **pile de continuations**
 * comme ce qui la débloquerait. Les accepter en les appliquant **toujours** ferait payer un coût
 * que personne n'a accepté ; les accepter en ne les appliquant **jamais** rendrait la carte jouable
 * en promettant un texte inerte.
 *
 * <a id="la-pile-ne-suffit-pas"></a>
 * ## ⚠️ La pile EST écrite, et elle ne suffit pas — mesuré par la task-124 T3
 *
 * `Boardgame::$continuations` existe depuis le schéma 1.49 (ADR 0070), et `ContinuationKind` porte
 * déjà la valeur `combat_cleanup`. Ce que la task-124 a mesuré au code est que **la frame que la
 * 466.1 demanderait n'en est pas une** — trois choses qu'aucun enregistrement unique ne porte, et
 * chacune vérifiée plutôt que supposée (`docs/tasks/task-124-la-pile-de-continuations.md`
 * § « Tranche 3 ») :
 *
 * - **QUEL appelant reprendre.** `Cleanup::becomesOutstanding()` et `invokeSpecial()` sont invoqués
 *   depuis **29 sites** (`PlayCard` ×18, `CombatProcess` ×4, `AddAbilities` ×4, `StandardMove`,
 *   `ExpireTurn`, `RiftboundTurnEngine`), chacun une ligne au milieu d'une méthode qui **continue
 *   après**. Une frame `combat_cleanup` ne couvre qu'un de ces 29 — et « *would die* » de
 *   `The Boss` n'est pas borné au Combat, donc l'accepter ne serait juste que sur une fraction de
 *   son texte : « silencieusement faux » partout ailleurs ;
 * - **OÙ dans le Cleanup.** `replaceDeaths()` vit dans `sequence()`, dans la boucle de point fixe
 *   de `toFixedPoint()` (322), dans `perform()` et son garde de réentrance. Reprendre demande le
 *   **numéro d'itération** et les **sept accumulateurs** du `CleanupReport` — dont `recalled`, que
 *   `resolveCombat()` relit pour le « *No Result* » de la 466.3.d. Rejouer le Cleanup à zéro ne les
 *   retrouve pas : la 323.1 peut conclure et la 323.2 mute des désignations avant qu'on y arrive ;
 * - **OÙ dans l'appelant.** `resolveCombat()` enchaîne 466.3 → 466.5 → 466.7 après la 466.1, et ces
 *   trois-là lisent les unités **restantes**. C'est la position d'un pas du moteur dans sa propre
 *   méthode, et c'est le seul objet de cette liste que la 124 n'a pas écrit.
 *
 * Elles restent donc refusées sous `would_instead:die:optional`, qui nomme exactement le travail —
 * et ce travail n'est plus « la pile » mais **une file de décisions demandées AVANT le Cleanup**,
 * que le Cleanup relirait sans jamais s'interrompre.
 */
final class DeathReplacementShape
{
    private const PREFIX = 'would_instead';

    /** 370 — le seul événement que cette tranche intercepte (`#lévénement-decide`). */
    private const DEATH = 'die';

    /** Les champs de `filter` que cette lecture SAIT honorer ; tout autre non vide refuse. */
    private const READ_FILTERS = ['cardTypeIds', 'controller', 'excludes', 'namedConditions'];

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
     *
     * @return list<DeathReplacement>
     *
     * @throws EffectNotCompilable
     */
    public static function replacementsIn(array $ability): array
    {
        $steps = self::stepsOf($ability);
        $head = $steps[0] ?? null;

        if (!is_array($head)) {
            throw self::refuse('shape');
        }

        // 363 — une passive n'a pas de durée, elle a une condition ; et celle-ci n'en lit aucune.
        // « *If a unit here would die **during combat*** » (`Altar of Blood`) est une CIRCONSTANCE
        // et non une population : elle demande un prédicat sur l'état de la partie (464), que le
        // registre ne sait pas évaluer. Refusée par son nom, avec le `scope` qui la porte.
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

        if (($head['condition'] ?? null) !== null) {
            throw self::refuse(self::DEATH.':condition');
        }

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

        [$friendlyOnly, $excludesSource, $states] = self::population($subject);

        $body = self::body($head, array_slice($steps, 1), $binding);

        // 141.1 — `population()` a déjà refusé toute autre classification : le booléen est donc
        // toujours vrai, et il est écrit plutôt que supposé pour que le jour où la famille
        // s'ouvrira à un Gear, la lecture et le registre bougent ensemble.
        return [new DeathReplacement($body, $friendlyOnly, unitsOnly: true, excludesSource: $excludesSource, states: $states)];
    }

    /**
     * **355.9.b / 740.1.a — QUI peut mourir**, lu comme le filtre d'une restriction de passive et
     * pour la même raison : c'est la même phrase du même corpus.
     *
     * @param array<string, mixed> $subject
     *
     * @return array{0: bool|null, 1: bool, 2: list<TargetState>}
     *
     * @throws EffectNotCompilable
     */
    private static function population(array $subject): array
    {
        // 355.9.a — une zone hors Board n'a pas de mort à remplacer (428.2.a) ; la lire ferait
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

        return [$friendlyOnly, $excludes !== null, self::states($filter)];
    }

    /**
     * **Les états BINAIRES que l'objet doit porter** — « *a **buffed** unit you control* »
     * (`The Boss`, 704).
     *
     * Le vocabulaire est celui d'une **cible** ({@see TargetState}, task-76) et pas un second : ce
     * sont les seuls prédicats nommés que le plateau STOCKE et qu'aucune couche de la 477 ne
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
     * @param array<string, mixed> $head      le nœud `would_instead`
     * @param list<mixed>          $trailing  les pas de la `sequence` qui le suivent
     *
     * @return list<ReplacementInstruction>
     *
     * @throws EffectNotCompilable
     */
    private static function body(array $head, array $trailing, string $binding): array
    {
        $replacement = $head['replacement'] ?? null;

        if (!is_array($replacement)) {
            throw self::refuse(self::DEATH.':replacement:none');
        }

        $nodes = ($replacement['kind'] ?? null) === 'sequence'
            ? (is_array($replacement['steps'] ?? null) ? $replacement['steps'] : [])
            : [$replacement];

        $body = [];

        foreach ([...$nodes, ...$trailing] as $node) {
            $body[] = self::instruction($node, $binding);
        }

        if ($body === []) {
            throw self::refuse(self::DEATH.':replacement:empty');
        }

        return $body;
    }

    /**
     * **Un pas du corps** — son verbe, puis l'objet qu'il vise.
     *
     * @throws EffectNotCompilable
     */
    private static function instruction(mixed $node, string $binding): ReplacementInstruction
    {
        if (!is_array($node)) {
            throw self::refuse(self::DEATH.':replacement:shape');
        }

        $kind = $node['kind'] ?? null;

        // 371.2 — « *you may pay …* » : la question que la tranche 2 a arrêtée
        // (`#loptionnel-est-refuse`). Nommée AVANT le verbe, parce que le corps se lit très bien et
        // que ce n'est pas lui qui manque.
        if ($kind === 'cost_gated' || ($node['optional'] ?? null) === true) {
            throw self::refuse(self::DEATH.':optional');
        }

        if ($kind !== 'action') {
            throw self::refuse(self::DEATH.':replacement:'.(is_string($kind) ? $kind : 'shape'));
        }

        $effectId = $node['effectId'] ?? null;
        $verb = is_string($effectId) ? ReplacementVerb::tryFrom($effectId) : null;

        if ($verb === null) {
            throw self::refuse(self::DEATH.':effect:'.(is_string($effectId) ? $effectId : 'none'));
        }

        // Un montant sur un de ces cinq verbes n'a aucun occupant, et le lire à moitié soignerait
        // un nombre de dégâts au lieu de tous (418).
        if (($node['amount'] ?? null) !== null) {
            throw self::refuse(self::DEATH.':'.$verb->value.':amount');
        }

        return new ReplacementInstruction(
            $verb,
            self::object($node, $binding, $verb),
            ($node['enterExhausted'] ?? null) === true,
        );
    }

    /**
     * **Sur quoi ce pas agit** — la source, ou l'objet dont la mort est remplacée
     * ({@see ReplacementObject}).
     *
     * @param array<string, mixed> $node
     *
     * @throws EffectNotCompilable
     */
    private static function object(array $node, string $binding, ReplacementVerb $verb): ReplacementObject
    {
        $target = $node['target'] ?? null;
        $reference = is_array($target) ? ($target['reference'] ?? null) : null;
        $role = is_array($reference) ? ($reference['role'] ?? null) : null;

        if ($role === 'self') {
            return ReplacementObject::Source;
        }

        if ($role === 'target_binding' && ($reference['targetBindingId'] ?? null) === $binding) {
            return ReplacementObject::DyingObject;
        }

        return throw self::refuse(
            self::DEATH.':'.$verb->value.':target:'.(is_string($role) ? $role : 'none'),
        );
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
