<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\Condition\AllOf;
use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Effect\Condition\PlayerXpAtLeast;
use App\Plugin\Riftbound\Game\Effect\Condition\PlayerXpBelow;

/**
 * **824.1.b.1 — la condition d'un `[Level N]`, lue une seule fois pour les DEUX familles qui en
 * portent une.**
 *
 * ```
 * 824.1.a.   It is formatted as "[Level [N][>] [Text]".
 * 824.1.b.1. It is functionally short for "While you have [N] or more XP, this card gains '[Text]'."
 * 824.1.c.   As long as the controlling player has [N] XP, then the Dependent Ability will be Active.
 * 824.1.d.   The Dependent Ability will be Inactive as soon as the controlling player has less than
 *            [N] XP.
 * ```
 *
 * <a id="la-grammaire-a-desucre"></a>
 * ## Zéro artefact ne porte `keywordId: level`, et c'est ce qui rend cette classe nécessaire
 *
 * La grammaire **désucre** le mot-clef exactement comme la 824.1.b.1 l'écrit : chaque `[Level N]`
 * devient un `static` dont la `condition` compare l'XP du contrôleur à une constante, et dont le
 * corps est le `[Text]`. Il n'y a donc rien à reconnaître par un identifiant de mot-clef — la forme
 * de la **condition** est la seule signature du niveau, et c'est elle que cette classe lit.
 *
 * <a id="deux-lecteurs"></a>
 * ## Deux consommateurs, une lecture — le motif d'`EmpoweredAbility` `#un-seul-lecteur`
 *
 * | Qui | Ce qu'il en fait |
 * |---|---|
 * | `CostModifierShape::predicateFor()` | la condition d'une passive de **COÛT** (356.4, `Concentrate`) |
 * | `LevelAbility` | la condition d'un accord **CONTINU** (477, `Wuju Master`) |
 *
 * Les deux lisent le **même** nœud et doivent en tirer le **même** prédicat, sans quoi une carte
 * dont le niveau baisse le prix et monte la Might appliquerait ses deux moitiés à deux seuils
 * différents. C'est `#jamais-deux-listes` posé sur une condition.
 *
 * <a id="le-refus-porte-son-prefixe"></a>
 * ## Le refus porte le préfixe de sa FAMILLE, comme `ContinuousGrantShape` `#le-prefixe`
 *
 * `static:cost_modifier:condition:xp:right:stat_ref` et `static:level:condition:…` disent la même
 * chose de deux familles, et `riftbound:effects:coverage` doit pouvoir les compter séparément.
 */
final class XpConditionShape
{
    /** La caractéristique lue — celle du JOUEUR (729), jamais d'un objet (731). */
    public const STAT = 'xp';

    /** 824.1.b.1 — « *you* » : le contrôleur, que l'artefact écrit `determiner: self`. */
    private const CONTROLLER = 'self';

    private const AT_LEAST = 'greater_than_or_equal';

    private const BELOW = 'less_than';

    /**
     * **Cette condition est-elle celle d'un `[Level N]` ?** — la question de routage, et elle ne
     * lève jamais.
     *
     * Elle répond `true` dès qu'une comparaison de la condition lit l'XP, **y compris** dans une
     * forme que `predicateFor()` refusera ensuite : c'est ce qui garantit qu'un Level malformé se
     * compte sous `static:level:*` et non sous la famille voisine, où personne ne le chercherait.
     * C'est la stance d'`EmpoweredAbility::isDependentAbility()`, qui reconnaît la Dependent Ability
     * avant de savoir si son `[Text]` est applicable.
     *
     * @param mixed $condition
     */
    public static function isXpCondition(mixed $condition): bool
    {
        if (!is_array($condition)) {
            return false;
        }

        if (($condition['kind'] ?? null) === 'logical') {
            foreach (is_array($condition['conditions'] ?? null) ? $condition['conditions'] : [] as $member) {
                if (self::isXpCondition($member)) {
                    return true;
                }
            }

            return false;
        }

        $left = $condition['left'] ?? null;

        return is_array($left)
            && ($left['kind'] ?? null) === 'stat_ref'
            && ($left['stat'] ?? null) === self::STAT;
    }

    /**
     * **Le prédicat que cette condition pose au plateau**, ou un refus NOMMÉ.
     *
     * @throws EffectNotCompilable
     */
    public static function predicateFor(mixed $condition, string $prefix): BoardPredicate
    {
        if (!is_array($condition)) {
            throw self::refuse($prefix, 'shape');
        }

        return ($condition['kind'] ?? null) === 'logical'
            ? self::conjunctionOf($condition, $prefix)
            : self::comparisonOf($condition, $prefix);
    }

    /**
     * **Le « et » d'une bande de niveau** — `AllOf` `#pas-un-predicat-de-plus`.
     *
     * `or` est refusé par son nom : deux niveaux dont l'un suffirait ne sont pas ce que la 824.1.d
     * décrit, et aucun artefact n'en porte.
     *
     * @param array<string, mixed> $condition
     *
     * @throws EffectNotCompilable
     */
    private static function conjunctionOf(array $condition, string $prefix): BoardPredicate
    {
        $operator = $condition['op'] ?? null;

        if ($operator !== 'and') {
            throw self::refuse($prefix, 'logical:'.(is_string($operator) ? $operator : 'none'));
        }

        $members = is_array($condition['conditions'] ?? null) ? array_values($condition['conditions']) : [];

        if (count($members) < 2) {
            // Une conjonction à un membre est une forme que rien n'écrit, et `AllOf` refuse le vide
            // pour une raison plus forte encore (`AllOf` `#pas-un-predicat-de-plus`).
            throw self::refuse($prefix, 'logical:arity:'.count($members));
        }

        $predicates = [];

        foreach ($members as $member) {
            $predicates[] = self::comparisonOf(is_array($member) ? $member : [], $prefix);
        }

        return new AllOf($predicates);
    }

    /**
     * **824.1.c / 824.1.d — une comparaison de l'XP du contrôleur à une CONSTANTE.**
     *
     * Trois refus, dans l'ordre où ils décident : la sorte du nœud, ce qu'il compare, et à quoi.
     *
     * @param array<string, mixed> $condition
     *
     * @throws EffectNotCompilable
     */
    private static function comparisonOf(array $condition, string $prefix): BoardPredicate
    {
        if (($condition['kind'] ?? null) !== 'comparison') {
            $kind = $condition['kind'] ?? null;

            throw self::refuse($prefix, is_string($kind) ? $kind : 'shape');
        }

        self::assertReadsControllerXp($condition['left'] ?? null, $prefix);

        $right = $condition['right'] ?? null;

        // Un `right` DÉRIVÉ — l'XP comparé au Might d'une unité, au compte d'une zone — demanderait
        // au prédicat de lire ce que d'autres effets changent, c'est-à-dire la dépendance de la
        // 478-479 que `LayersResolver` `#snapshotting` nomme comme sans producteur. **Mesuré** :
        // aucun des 29 nœuds de Level du corpus n'en porte, les 29 comparent à une constante.
        if (!is_array($right) || ($right['kind'] ?? null) !== 'constant' || !is_int($right['amount'] ?? null)) {
            $kind = is_array($right) ? ($right['kind'] ?? null) : null;

            throw self::refuse($prefix, 'right:'.(is_string($kind) ? $kind : 'shape'));
        }

        $operator = $condition['operator'] ?? null;

        return match ($operator) {
            self::AT_LEAST => new PlayerXpAtLeast($right['amount']),
            self::BELOW => new PlayerXpBelow($right['amount']),
            // 824 n'écrit que ces deux bords. Un `equals` ou un `greater_than` dirait un niveau que
            // le règlement ne décrit pas, et l'accepter ferait deviner lequel des deux il vaut.
            default => throw self::refuse($prefix, 'operator:'.(is_string($operator) ? $operator : 'none')),
        };
    }

    /**
     * **Ce que la comparaison lit doit être l'XP du CONTRÔLEUR**, et rien d'autre.
     *
     * `PlayerXpAtLeast` `#le-joueur-et-pas-lobjet` : l'artefact écrit `of: {determiner: self}`, et
     * ce `self`-là est le joueur. Un `of` qui désignerait une autre portée — l'XP de l'adversaire,
     * celui d'un objet visé — poserait la question à quelqu'un que ce prédicat ne sait pas nommer,
     * donc il est refusé plutôt qu'assimilé au contrôleur.
     *
     * @throws EffectNotCompilable
     */
    private static function assertReadsControllerXp(mixed $left, string $prefix): void
    {
        if (!is_array($left) || ($left['kind'] ?? null) !== 'stat_ref') {
            $kind = is_array($left) ? ($left['kind'] ?? null) : null;

            throw self::refuse($prefix, 'left:'.(is_string($kind) ? $kind : 'shape'));
        }

        $stat = $left['stat'] ?? null;

        if ($stat !== self::STAT) {
            throw self::refuse($prefix, 'left:stat:'.(is_string($stat) ? $stat : 'none'));
        }

        $of = is_array($left['of'] ?? null) ? $left['of'] : [];

        if (($of['determiner'] ?? null) !== self::CONTROLLER) {
            $determiner = $of['determiner'] ?? null;

            throw self::refuse($prefix, 'left:of:'.(is_string($determiner) ? $determiner : 'none'));
        }

        // 731 — l'XP n'est pas un Game Object : un filtre, une zone ou une liaison sur ce `of`
        // décrirait un objet là où la 729.1 marque une valeur sur un JOUEUR.
        foreach (['filter' => [], 'zone' => null, 'bindingId' => null, 'quantity' => null] as $field => $empty) {
            if (($of[$field] ?? $empty) !== $empty) {
                throw self::refuse($prefix, 'left:of:'.$field);
            }
        }
    }

    private static function refuse(string $prefix, string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, $prefix.$detail);
    }
}
