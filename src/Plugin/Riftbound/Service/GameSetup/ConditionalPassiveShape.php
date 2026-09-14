<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * **363 — une passive dont le « *if* » est écrit DANS son modificateur**, déballée une fois pour
 * ses deux appelants.
 *
 * ```
 * 363.  Passive Abilities are Abilities that apply as long as their source is on the board.
 * 131.4 … re-evaluated whenever the cost is computed.
 * ```
 *
 * <a id="deux-endroits-une-condition"></a>
 * ## La grammaire écrit la condition d'une passive à DEUX endroits
 *
 * | Où | Ce que la carte dit | Qui la lit |
 * |---|---|---|
 * | `ability.condition` | « *While I'm at a battlefield, …* » — un `While` en TÊTE | {@see PassiveAbility}`::conditionOf()`, {@see CostModifierShape}`::predicateFor()` |
 * | un nœud `conditional` DANS `ability.modifier` | « *…. If I'm [Empowered], they have +2 instead* » — une seconde phrase | **celui-ci** |
 *
 * Les deux disent la même chose au règlement et rien ne les distingue une fois lues, donc ce
 * lecteur ne rend que le couple (condition, pas enveloppé) et laisse ses appelants poser le
 * prédicat exactement là où ils posaient déjà celui de la tête. **Le motif opaque
 * `static:conditional` — 6 cartes sous un mot — disparaît** au profit de refus qui nomment chacun
 * leur travail.
 *
 * <a id="replaces-previous"></a>
 * ## `replacesPrevious` — « *…, they have +2 **instead*** »
 *
 * La grammaire pose ce drapeau quand la seconde phrase **remplace** la première au lieu de s'y
 * ajouter : `Rage Amplifier` donne +1, et +2 (jamais +3) quand elle est Empowered. Ce n'est pas un
 * champ de plus sur un accord — c'est une **condition sur le pas précédent**, que l'appelant écrit
 * en niant celle-ci ({@see PassiveAbility} `#un-montant-conditionnel`) : deux accords qui ne
 * peuvent pas être vrais ensemble disent exactement ce que la carte imprime, et ne demandent ni
 * champ ni schéma.
 *
 * <a id="pas-de-else"></a>
 * ## Un `else` est refusé par son nom, et il n'a aucun occupant
 *
 * Un « *sinon* » explicite demanderait de poser DEUX accords dont l'un porte la négation de
 * l'autre — ce que `replacesPrevious` fait déjà pour la forme que le corpus écrit. Le laisser
 * passer en l'ignorant appliquerait la moitié de la carte.
 */
final class ConditionalPassiveShape
{
    public const KIND = 'conditional';

    /** Ce pas est-il une phrase conditionnelle ? — sinon, l'appelant le lit comme avant. */
    public static function wraps(mixed $step): bool
    {
        return is_array($step) && ($step['kind'] ?? null) === self::KIND;
    }

    /**
     * Le pas enveloppé, le nœud de condition et le drapeau de remplacement.
     *
     * Le détail d'un refus est rendu **nu** et l'appelant le préfixe, le contrat de refus que les
     * lecteurs partagés suivent tous ({@see UnreadableExistence} `#pourquoi-pas-effectnotcompilable`).
     *
     * @param array<string, mixed> $step
     *
     * @return array{array<string, mixed>, array<string, mixed>, bool} le pas, la condition, `instead`
     *
     * @throws UnreadableExistence
     */
    public static function unwrap(array $step): array
    {
        if (($step['else'] ?? null) !== null) {
            // `#pas-de-else`.
            throw new UnreadableExistence(self::KIND.':else');
        }

        $then = $step['then'] ?? null;

        if (!is_array($then)) {
            throw new UnreadableExistence(self::KIND.':then:shape');
        }

        if (self::wraps($then)) {
            // Une condition sous une condition demanderait de dire si les deux se cumulent ou si
            // la seconde remplace la première ; aucune carte du corpus n'en écrit.
            throw new UnreadableExistence(self::KIND.':then:nested');
        }

        $condition = $step['condition'] ?? null;

        if (!is_array($condition)) {
            // Une phrase conditionnelle sans condition n'est pas une passive inconditionnelle :
            // c'est une forme que la grammaire n'a pas su écrire, et l'ignorer appliquerait la
            // carte tout le temps.
            throw new UnreadableExistence(self::KIND.':condition:none');
        }

        return [$then, $condition, ($step['replacesPrevious'] ?? null) === true];
    }
}
