<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Effect\DerivedStat;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Play\ActivationDiscount;
use App\Plugin\Riftbound\Game\Play\CostDirection;
use App\Plugin\Riftbound\Game\Play\CostModifier;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;

/**
 * **356.4 / 403 — la remise qu'une capacité ACTIVÉE imprime sur son propre coût**, ou un refus
 * qui nomme ce qui bloque.
 *
 * ```
 * 356.4.a. Discounts may be applied by the card being played or by any other card or effect.
 * 356.4.b. Discounts may say that cards "cost [amount] less" or that one or more of their costs
 *          are "reduced by [amount]."
 * 356.6.   Energy and Power costs can't be reduced below 0.
 * 399.     Playing or activating Abilities follows the same steps of playing cards.
 * 403.     3. Determine Total Cost.
 * ```
 *
 * <a id="pourquoi-pas-costmodifiershape"></a>
 * ## Le jumeau de {@see CostModifierShape}, et ce qui interdisait de le lui confier
 *
 * Les deux lisent un nœud `cost_modifier` et rendent un {@see CostModifier} ; ce qui les sépare
 * n'est pas la grammaire mais **où le nœud est écrit et sous quel nom son refus doit sortir** :
 *
 * | | {@see CostModifierShape} | celle-ci |
 * |---|---|---|
 * | ce qu'elle remise | le coût d'une carte **jouée** (353) | le coût d'une capacité **activée** (399) |
 * | où le nœud vit | `abilities[].modifier` d'une passive `static` | `abilities[].costModifiers[]` d'une `activated` |
 * | `appliesTo` | `own_play_cost` / `matching_play_cost` | `ability_activation_cost`, et rien d'autre |
 * | où vit la condition | sur la **capacité** (131.4) | sur le **pas**, ce que l'autre refuse par son nom (`step_condition`) |
 * | le refus | `unsupported_ability: static:cost_modifier:…` | `unsupported_ability: activated:cost_modifier:…` |
 *
 * C'est la stance de `CostModifierShape::stepsOf()` mot pour mot — « *recopiée plutôt que partagée
 * pour une raison de refus* » — appliquée à un lecteur entier plutôt qu'à dix lignes : une fonction
 * commune aurait dû recevoir son préfixe **et** l'endroit où chercher sa condition, c'est-à-dire
 * les deux seules choses qui distinguent les deux familles.
 *
 * <a id="la-population-est-partagee"></a>
 * ## Ce qui EST partagé est la population comptée, et elle l'est avec la task-101
 *
 * « *[1] less for each friendly unit with [Temporary]* » (`Bashful Bloom`) décrit exactement la
 * population que {@see DerivedAmountShape} lit déjà pour « *+1 [M] for each other friendly unit
 * with [Temporary]* » (`Petal Pixie`) — mot-clef imprimé compris. Le lecteur est donc celui-là
 * ({@see DerivedAmountShape::populationIn()}) et jamais une troisième description de « ce que le
 * Board contient ».
 *
 * **Il lit PLUS que `CostModifierShape::countedBy()`**, qui s'arrête au type et au contrôleur, et
 * c'est une asymétrie **mesurée** et non un oubli : aucune passive du corpus ne compte un mot-clef,
 * et les deux cartes qui en comptent un sont toutes deux des capacités.
 *
 * <a id="deux-formes-un-lecteur"></a>
 * ## DEUX formes de montant, et ce qui les sépare est l'ÉTAPE où le nombre existe
 *
 * Six remises du corpus écrivent un montant imprimé — `[1]` par occurrence, ou `[3]` sous
 * condition — et se chiffrent du seul plateau. `Hextech Gauntlets` (unl-188-219) lit une
 * **caractéristique de la cible** (« *reduced by the Might of the unit you choose* »), donc son
 * montant ne se connaît qu'une fois la désignation faite (402.2, puis 403) : les deux voyagent
 * dans un {@see ActivationDiscount}, dont la seconde forme ne porte que la RECETTE.
 *
 * **Le `bindingId` dit un RANG de pas, jamais un objet** : la table de la 355.15 est clefée par le
 * rang de l'instruction qui désigne, et pour un `attach` c'est `attachTo` qui porte la cible
 * ({@see \App\Plugin\Riftbound\Game\Effect\ExecutableEffect} `#deux-selecteurs`). Un binding
 * que la capacité ne déclare nulle part est refusé par son nom plutôt que supposé valoir 0.
 */
final class ActivationDiscountShape
{
    /** Le préfixe de refus de cette famille, celui que `riftbound:effects:coverage` groupe. */
    public const PREFIX = 'activated:cost_modifier';

    /** 403 — la seule portée qu'un modificateur écrit sur une capacité puisse avoir. */
    private const SCOPE = 'ability_activation_cost';

    /**
     * La remise que cette capacité activée imprime, ou `null` quand elle n'en imprime aucune.
     *
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    public static function discountIn(array $ability, PrintedCharacteristics $printed): ?ActivationDiscount
    {
        $modifiers = $ability['costModifiers'] ?? null;

        if (!is_array($modifiers) || $modifiers === []) {
            return null;
        }

        if (count($modifiers) !== 1) {
            // 356.4.c.1 laisse l'ordre libre entre deux remises, donc deux nœuds ne seraient pas
            // difficiles à appliquer — ils seraient difficiles à **nommer** : le refus d'un seul
            // des deux doit rester lisible. Zéro occupant au corpus, nommé plutôt que supposé.
            throw self::refuse('several');
        }

        $step = $modifiers[array_key_first($modifiers)];

        return self::modifierOf(is_array($step) ? $step : [], $ability, $printed);
    }

    /**
     * @param array<string, mixed> $step
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    private static function modifierOf(array $step, array $ability, PrintedCharacteristics $printed): ActivationDiscount
    {
        if (($step['kind'] ?? null) !== 'cost_modifier') {
            $kind = $step['kind'] ?? null;

            throw self::refuse('step:' . (is_string($kind) ? $kind : 'shape'));
        }

        $scope = $step['appliesTo'] ?? null;

        if ($scope !== self::SCOPE) {
            // Une capacité qui remiserait le coût d'une CARTE ou celui d'une AUTRE capacité est une
            // passive de la 356.4.a, pas un prix qu'on détermine à l'étape 3 de son propre process.
            throw self::refuse('appliesTo:' . (is_string($scope) ? $scope : 'none'));
        }

        foreach (['appliesToFilter', 'appliesToKeywordId', 'appliesToOrdinal', 'linkedCostBinding', 'duration'] as $field) {
            if (($step[$field] ?? null) !== null) {
                throw self::refuse(self::detailFor($field));
            }
        }

        if (($step['reductionIsChoice'] ?? null) === true) {
            // « *cost [1] or [A] less* » — c'est le joueur qui tranche quelle composante baisse, et
            // aucune attente de ce moteur ne pose cette question au moment du calcul du coût.
            throw self::refuse('reduction:choice');
        }

        $written = is_string($step['direction'] ?? null) ? $step['direction'] : 'none';
        $direction = CostDirection::tryFrom($written);

        if ($direction === null) {
            throw self::refuse('direction:' . $written);
        }

        $stat = self::statOf($step['reductionPerMatch'] ?? null, $ability);

        if ($stat !== null) {
            // 359.3.f.4 — le montant est une RECETTE : rien d'autre du nœud ne s'applique, et les
            // trois champs qui pourraient le modifier sont refusés juste au-dessus.
            return $stat;
        }

        [$energy, $power, $domain] = self::amountOf($step['reductionPerMatch'] ?? null);

        return ActivationDiscount::ofModifier(new CostModifier(
            $direction,
            $energy,
            $power,
            $domain,
            self::minimumOf($step['minimumCost'] ?? null, $direction),
            // 356.4.a — « *the card being played* », première moitié : la remise ne vaut que pour
            // le coût de la capacité qui la porte, donc `appliesTo` est NUL et le résolveur ne lui
            // demande jamais à quoi elle s'applique ({@see CostModifier} `#deux-sources`).
            null,
            self::countedBy($step['countedBy'] ?? null),
            self::conditionOf($step['condition'] ?? null, $printed),
        ));
    }

    /**
     * **359.3.f.4 / 710 — « *reduced by the Might of the unit you choose* »**, ou `null` quand le
     * montant n'est pas une caractéristique.
     *
     * Ce qui est lu est le **rang du pas** qui désigne l'objet (355.15) : le nœud nomme un
     * `bindingId`, et le rang est celui de la capacité qui le déclare — ici l'unique instruction de
     * l'`[Equip]` (818.1.b.1, « *that choice is a Target* »). Le chercher plutôt que de le supposer
     * `0` est ce qui empêche une remise de lire la Might d'un objet qu'aucun pas ne désigne.
     *
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    private static function statOf(mixed $amount, array $ability): ?ActivationDiscount
    {
        if (!is_array($amount) || ($amount['kind'] ?? null) !== 'stat_ref') {
            return null;
        }

        $written = is_string($amount['stat'] ?? null) ? $amount['stat'] : 'malformed';
        $stat = DerivedStat::tryFrom($written);

        // {@see DerivedStat} `#une-seule-valeur` — `energy_cost` ne se lit qu'en résolution.
        if ($stat !== DerivedStat::Might) {
            // `energy_cost` nomme une carte DÉFAUSSÉE, lue sur le rang d'une RÉSOLUTION et jamais
            // sur une remise d'activation ({@see DerivedStat} `#une-seule-valeur`).
            throw self::refuse('amount:stat_ref:' . $written);
        }

        $of = is_array($amount['of'] ?? null) ? $amount['of'] : [];
        $reference = is_array($of['reference'] ?? null) ? $of['reference'] : [];
        $binding = ($reference['role'] ?? null) === 'target_binding'
            && is_string($reference['targetBindingId'] ?? null)
            ? $reference['targetBindingId']
            : null;

        if ($binding === null) {
            // 359.3.f.1 — « *my Might* » lirait la SOURCE, que la 356.4 ne fait pas payer : aucun
            // occupant au corpus, refusé par le nom du rôle plutôt que rabattu sur la source.
            $role = is_string($reference['role'] ?? null) ? $reference['role'] : 'none';

            throw self::refuse('amount:stat_ref:' . $written . ':' . $role);
        }

        $rank = self::rankOf($binding, $ability);

        if ($rank === null) {
            throw self::refuse('amount:stat_ref:binding:unbound');
        }

        return ActivationDiscount::ofChosenStat($stat, $rank);
    }

    /**
     * **355.15 — le rang du pas qui DÉSIGNE l'objet que ce binding nomme**, ou `null`.
     *
     * L'effet d'une capacité activée est aplati en pas par le compilateur, et le rang cherché ici
     * est celui de l'instruction dont un champ de cible porte ce `bindingId` — `target` partout,
     * `attachTo` pour un `attach` ({@see \App\Plugin\Riftbound\Game\Effect\ExecutableEffect}
     * `#deux-selecteurs`). **Zéro occupant hors d'un effet à un seul pas** : le corpus n'écrit cette
     * forme que sur l'`[Equip]` d'`Hextech Gauntlets`, donc la boucle ne visite qu'un nœud.
     *
     * @param array<string, mixed> $ability
     */
    private static function rankOf(string $binding, array $ability): ?int
    {
        $effect = $ability['effect'] ?? null;
        $steps = is_array($effect) && ($effect['kind'] ?? null) === 'sequence' && is_array($effect['steps'] ?? null)
            ? array_values($effect['steps'])
            : [$effect];

        foreach ($steps as $rank => $step) {
            if (!is_array($step)) {
                continue;
            }

            foreach (['target', 'attachTo'] as $field) {
                $selector = $step[$field] ?? null;

                if (is_array($selector) && ($selector['bindingId'] ?? null) === $binding) {
                    return $rank;
                }
            }
        }

        return null;
    }

    /**
     * Le montant par occurrence, en composantes (`#le-montant-est-constant`).
     *
     * @return array{0: int, 1: int, 2: string|null}
     *
     * @throws EffectNotCompilable
     */
    private static function amountOf(mixed $amount): array
    {
        if (!is_array($amount) || ($amount['kind'] ?? null) !== 'resource') {
            $kind = is_array($amount) ? ($amount['kind'] ?? null) : null;

            throw self::refuse('amount:' . (is_string($kind) ? $kind : 'shape'));
        }

        $value = is_int($amount['amount'] ?? null) ? $amount['amount'] : 0;
        $resource = $amount['resource'] ?? null;
        $domain = is_string($amount['domain'] ?? null) ? $amount['domain'] : null;

        if ($resource === 'energy') {
            return [$value, 0, null];
        }

        if ($resource !== 'power') {
            throw self::refuse('amount:resource:' . (is_string($resource) ? $resource : 'none'));
        }

        return [0, $value, $domain];
    }

    /**
     * 356.4.e — le plancher de CETTE remise, en Energy. La stance de `CostModifierShape` : c'est la
     * seule composante que le corpus plafonne, et un plancher sur une surtaxe s'appliquerait à
     * l'envers ({@see CostModifier} le refuse aussi, une couche plus bas).
     *
     * @throws EffectNotCompilable
     */
    private static function minimumOf(mixed $minimum, CostDirection $direction): ?int
    {
        if ($minimum === null) {
            return null;
        }

        if ($direction === CostDirection::Increase) {
            throw self::refuse('minimum:on_increase');
        }

        if (!is_array($minimum) || ($minimum['resource'] ?? null) !== 'energy') {
            $resource = is_array($minimum) ? ($minimum['resource'] ?? null) : null;

            throw self::refuse('minimum:' . (is_string($resource) ? $resource : 'shape'));
        }

        return is_int($minimum['amount'] ?? null) ? $minimum['amount'] : 0;
    }

    /**
     * « *for each …* » — la population dont le compte multiplie le montant (`#la-population-est-partagee`).
     *
     * **`allowsMight` vaut `true`, et ce n'est pas une commodité** : la borne de
     * {@see DerivedAmountShape} `#la-borne-de-la-476` interdit à un montant de **passive** de lire
     * une Might, parce qu'il est relu à chaque passe du point fixe de la 476. Un coût n'est pas une
     * couche — il se détermine une fois, à l'étape 3 — donc rien ne s'y relance. Zéro occupant au
     * corpus : aucune remise d'activation ne compte « *Mighty* ».
     *
     * @throws EffectNotCompilable
     */
    private static function countedBy(mixed $counted): ?TargetRequirement
    {
        if ($counted === null) {
            return null;
        }

        $kind = is_array($counted) ? ($counted['kind'] ?? null) : null;

        if ($kind !== 'count') {
            // `event_count` demande un compteur par tour que le registre de la 1.35 porte sans
            // lecteur ici ; `tag_coverage_count` demande de compter des TAGS distincts, que
            // `AffectedObjects` ne sait pas décrire.
            throw self::refuse('countedBy:' . (is_string($kind) ? $kind : 'shape'));
        }

        try {
            return DerivedAmountShape::populationIn(
                is_array($counted['of'] ?? null) ? $counted['of'] : [],
                allowsMight: true,
            );
        } catch (UnreadableDerivedAmount $refusal) {
            throw self::refuse('countedBy:' . $refusal->detail);
        }
    }

    /**
     * 131.4 — ce que la remise exige du Board, relu **à chaque calcul de coût**.
     *
     * « *costs [3] less if you control 4 or fewer runes* » (`Baccai Sandspinner`) est un COMPTE sur
     * le Board, lu par le lecteur partagé des trois autres familles ({@see ExistenceConditionShape}
     * `#trois-appelants`) — la quatrième. La condition vit sur le **pas** et non sur la capacité :
     * une `activated` porte déjà une `useRestriction` (377.2.b), qui décide si la capacité est
     * activable et jamais ce qu'elle coûte, donc les deux ne pouvaient pas partager un champ.
     *
     * @throws EffectNotCompilable
     */
    private static function conditionOf(
        mixed $condition,
        PrintedCharacteristics $printed,
    ): ?BoardPredicate {
        if ($condition === null) {
            return null;
        }

        if (!ExistenceConditionShape::reads(is_array($condition) ? $condition : null)) {
            $kind = is_array($condition) ? ($condition['kind'] ?? null) : null;

            throw self::refuse('condition:' . (is_string($kind) ? $kind : 'shape'));
        }

        try {
            return ExistenceConditionShape::read(is_array($condition) ? $condition : [], $printed);
        } catch (UnreadableExistence $refusal) {
            throw self::refuse('condition:existence:' . $refusal->detail);
        }
    }

    /** Le détail d'un champ que ce lecteur n'honore pas — en `snake_case`, comme les autres. */
    private static function detailFor(string $field): string
    {
        return match ($field) {
            'appliesToFilter' => 'appliesTo:filter',
            'appliesToKeywordId' => 'appliesTo:keyword',
            'appliesToOrdinal' => 'ordinal',
            'linkedCostBinding' => 'linked_cost_binding',
            default => 'duration',
        };
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX . ':' . $detail);
    }
}
