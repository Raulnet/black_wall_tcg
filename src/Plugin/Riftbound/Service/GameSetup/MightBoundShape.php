<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Play\MightBound;
use App\Plugin\Riftbound\Game\Play\MightComparison;

/**
 * <a id="pourquoi"></a>
 * **« *a unit with 3 [M] or less* », « *with less Might than me* »** — la forme d'une borne de
 * Might, lue une fois pour ses trois appelants.
 *
 * ```
 * 355.9.b. … a unit is a valid target for a spell that refers to a … "unit with Might 4 or greater"
 *          only if it meets the appropriate criteria.
 * 708.     A Unit "is Mighty" as long as its Might is 5 or greater.
 * 710.     Units on the board are evaluated according to their CURRENT Might.
 * 711.     Units in Non-Board Zones are evaluated according to their PRINTED Might.
 * ```
 *
 * <a id="trois-appelants"></a>
 * ## Trois familles de refus, une seule grammaire
 *
 * | Appelant | Ce qu'il refuse sous | Carte du corpus |
 * |---|---|---|
 * | `RiftboundEffectCompiler::requirement()` | `targeting_effect: kill:filter:…` | `Sandshifter` |
 * | {@see PassiveAbility} `restrictedPopulation()` | `unsupported_ability: static:permission:target:filter:…` | `Alpha Wildclaw`, `Vilemaw` |
 * | {@see CountedPopulationShape} | `unsupported_node: …:count:filter:…` | `Kadregrin` (par la 708) |
 *
 * Les trois posent la même question — « quelle Might cette clause exige-t-elle ? » — et la lire
 * trois fois aurait fait trois grammaires à tenir d'accord. Ce que le lecteur partagé ne sait pas
 * est **sous quel nom** refuser, d'où {@see UnreadableMightBound}.
 *
 * <a id="jamais-un-cout"></a>
 * ## Il ne lit QUE la Might, et le champ en porte deux autres
 *
 * `filter.statComparisons` porte aussi `energy_cost` et `power_cost`, que
 * `RiftboundEffectCompiler::targetCostBound()` lit pour une carte HORS du Board (`#le-plafond-de-cout`).
 * Les deux lectures ne se rencontrent jamais, et la 711 dit pourquoi : un coût imprimé est immuable
 * et lisible au Trash, une Might courante n'existe que sur le Board. Une comparaison de coût qui
 * arrive ici est donc refusée **par le nom de sa stat**, ce qui la garde comptée.
 */
final class MightBoundShape
{
    /** 708 — « *Mighty* », le seul prédicat NOMMÉ qui soit une borne de Might. */
    public const MIGHTY = 'is_mighty';

    private const MIGHT = 'might';

    /**
     * La borne qu'un filtre exige, ou `null` quand il n'en exige aucune.
     *
     * **UNE comparaison, jamais deux** : un second `statComparison` sur une Might décrirait un
     * « et » que le corpus n'écrit nulle part (ses seuls doublons sont des couples
     * `energy_cost` + `power_cost`, que l'autre lecteur prend en entier).
     *
     * @param array<string, mixed> $filter   le `filter` d'un nœud de cible
     * @param array<string, int>   $bindings 359.3.e.14 — les liaisons connues, pour un « *than it* »
     * @param bool                 $relative la borne peut-elle nommer un objet plutôt qu'un nombre ?
     *                                       `false` pour une POPULATION, dont le balayage ne reçoit
     *                                       aucun référent ({@see
     *                                       \App\Plugin\Riftbound\Game\Effect\Condition\BoardPopulation}
     *                                       `#la-might-est-optionnelle-et-son-absence-leve`)
     *
     * @throws UnreadableMightBound
     */
    public static function read(
        array $filter,
        array $bindings = [],
        bool $relative = true,
    ): ?MightBound {
        $comparisons = is_array($filter['statComparisons'] ?? null) ? $filter['statComparisons'] : [];

        if ($comparisons === []) {
            return null;
        }

        if (count($comparisons) !== 1) {
            throw new UnreadableMightBound('statComparisons:multiple');
        }

        $comparison = $comparisons[array_key_first($comparisons)];
        $comparison = is_array($comparison) ? $comparison : [];

        self::assertLeftIsTheCandidateMight($comparison);

        $written = is_string($comparison['operator'] ?? null) ? $comparison['operator'] : 'malformed';
        $operator = MightComparison::tryFrom($written);

        // 708 — `greater_than_or_equal` n'entre pas par une comparaison écrite : aucune carte du
        // corpus n'en écrit sur une Might, et la seule qui l'exprimerait est « *Mighty* », qui vit
        // dans `namedConditions` et passe par {@see mighty()}.
        if ($operator === null || $operator === MightComparison::AtLeast) {
            throw new UnreadableMightBound('statComparisons:might:' . $written);
        }

        return new MightBound($operator, ...self::boundOf($comparison, $bindings, $relative));
    }

    /**
     * <a id="la-somme"></a>
     * **355.11 — « *with TOTAL Might 4 or less* »** (`Fox-Fire`, task-161) : la borne d'un GROUPE,
     * que `read()` refuse par construction (`#assertLeftIsTheCandidateMight`). `null` quand le filtre
     * ne porte aucune agrégation ; une seule forme est lue — la somme des Might courantes (710) des
     * objets filtrés, « *or less* » ou « *less than* » une constante —, tout le reste lève par son nom.
     *
     * @param array<string, mixed> $filter le `filter` d'un nœud de cible
     *
     * @throws UnreadableMightBound
     */
    public static function readTotal(array $filter): ?int
    {
        $comparisons = is_array($filter['statComparisons'] ?? null) ? $filter['statComparisons'] : [];
        $sums = array_values(array_filter(
            $comparisons,
            static fn (mixed $c): bool => is_array($c) && ($c['left']['aggregation'] ?? null) !== null,
        ));

        if ($sums === []) {
            return null;
        }

        $comparison = $sums[0];
        $left = is_array($comparison['left'] ?? null) ? $comparison['left'] : [];

        if (count($comparisons) !== 1 || ($left['aggregation'] ?? null) !== 'sum'
            || ($left['stat'] ?? null) !== self::MIGHT
            || ($left['of']['reference']['role'] ?? null) !== 'filtered_object'
        ) {
            throw new UnreadableMightBound('statComparisons:sum');
        }

        $right = is_array($comparison['right'] ?? null) ? $comparison['right'] : [];
        $amount = ($right['kind'] ?? null) === 'constant' && is_int($right['amount'] ?? null) ? $right['amount'] : null;

        return match (true) {
            $amount === null => throw new UnreadableMightBound('statComparisons:sum:bound'),
            ($comparison['operator'] ?? null) === 'less_than_or_equal' => $amount,
            ($comparison['operator'] ?? null) === 'less_than' && $amount > 0 => $amount - 1,
            default => throw new UnreadableMightBound('statComparisons:sum:operator'),
        };
    }

    /**
     * **708** — « *Mighty* » est exactement « Might ≥ 5 », donc il entre par le MÊME champ que
     * « *3 [M] or less* » plutôt que par un prédicat à lui.
     *
     * C'est ce qui fait qu'un compte de Mighty et un filtre de cible se lisent au même endroit —
     * et c'est aussi ce qui permet à ⚖️ n°3 de refuser un montant de PASSIVE dont la population
     * lirait une Might : il suffit de regarder si la contrainte en porte une.
     */
    public static function mighty(): MightBound
    {
        return MightBound::mighty();
    }

    /**
     * 355.9.b / 710 — la gauche décrit la candidate elle-même, et rien d'autre.
     *
     * @param array<string, mixed> $comparison
     *
     * @throws UnreadableMightBound
     */
    private static function assertLeftIsTheCandidateMight(array $comparison): void
    {
        $left = is_array($comparison['left'] ?? null) ? $comparison['left'] : [];
        $stat = is_string($left['stat'] ?? null) ? $left['stat'] : 'malformed';

        // 355.13 — une AGRÉGATION (`sum`) parle d'une sélection multiple (« *total Might 4 or
        // less* »), pas d'une candidate : la lire par candidate serait strictement plus strict que
        // la carte, ce que le `$comment` du schéma dit lui-même.
        if (($left['kind'] ?? null) !== 'stat_ref'
            || $stat !== self::MIGHT
            || ($left['aggregation'] ?? null) !== null
            || ($left['of']['reference']['role'] ?? null) !== 'filtered_object'
        ) {
            throw new UnreadableMightBound('statComparisons:' . $stat);
        }
    }

    /**
     * **355.9.b / 359.3.f.1 / 359.3.e.14 — à QUOI la clause compare**, dans les trois formes que le
     * corpus écrit ({@see MightBound} `#trois-bornes`).
     *
     * @param array<string, mixed> $comparison
     * @param array<string, int>   $bindings
     *
     * @return array{constant?: int, ofSource?: bool, ofStep?: int, offset?: int}
     *
     * @throws UnreadableMightBound
     */
    private static function boundOf(array $comparison, array $bindings, bool $relative): array
    {
        $right = is_array($comparison['right'] ?? null) ? $comparison['right'] : [];
        $kind = is_string($right['kind'] ?? null) ? $right['kind'] : 'malformed';

        if ($kind === 'constant' && is_int($right['amount'] ?? null)) {
            return ['constant' => $right['amount']];
        }

        // <a id="une-marge"></a>
        // « *Might up to 1 more than the killed unit* » (`Baited Hook`, task-158) : la Might d'un
        // référent PLUS une constante positive — {@see MightBound} `#une-marge`. Toute autre
        // arithmétique garde son refus (`bound:binary`).
        if ($kind === 'binary' && ($right['op'] ?? null) === 'add'
            && ($right['right']['kind'] ?? null) === 'constant'
            && is_int($right['right']['amount'] ?? null) && $right['right']['amount'] > 0
            && is_array($right['left'] ?? null) && ($right['left']['kind'] ?? null) === 'stat_ref'
        ) {
            $bound = self::boundOf(['right' => $right['left']], $bindings, $relative);

            if (!isset($bound['constant'])) {
                return [...$bound, 'offset' => $right['right']['amount']];
            }
        }

        if (!$relative) {
            // Une population n'a aucun référent : le balayage ne reçoit ni source ni table de
            // cibles, donc une borne relative y serait une comparaison à rien.
            throw new UnreadableMightBound('statComparisons:might:bound:relative');
        }

        if ($kind !== 'stat_ref'
            || ($right['stat'] ?? null) !== self::MIGHT
            || ($right['aggregation'] ?? null) !== null
        ) {
            throw new UnreadableMightBound('statComparisons:might:bound:' . $kind);
        }

        $reference = is_array($right['of']['reference'] ?? null) ? $right['of']['reference'] : [];
        $role = is_string($reference['role'] ?? null) ? $reference['role'] : 'none';

        // 359.3.f.1 — « *than me* » : la source de la capacité, que les deux lecteurs de plateau
        // reçoivent déjà.
        if ($role === 'self') {
            return ['ofSource' => true];
        }

        // 359.3.e.14 — « *than it* » : l'objet désigné à un rang antérieur. Le RANG voyage, jamais
        // l'objet — la stance de `RiftboundEffectCompiler::boundToStep()`.
        $bindingId = $role === 'target_binding' && is_string($reference['targetBindingId'] ?? null)
            ? $reference['targetBindingId']
            : null;
        $step = $bindingId === null ? null : ($bindings[$bindingId] ?? null);

        if ($step === null) {
            throw new UnreadableMightBound('statComparisons:might:bound:' . $role);
        }

        return ['ofStep' => $step];
    }
}
