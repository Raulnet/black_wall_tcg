<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Play\AdditionalCost;

/**
 * **« *If you paid the additional cost, choose … INSTEAD* »** (task-183, `Conscription`) — une
 * désignation que la DÉCISION de payer remplace, lue AVANT la compilation.
 *
 * ```
 * 355.1.a.   This includes the choice of whether or not to pay an Optional Additional Cost.
 * 356.2.b.1. Some Optional Costs … must be paid only if the player made the choice to pay them in
 *            step 2.
 * 356.4.f.1. An optional additional cost was "paid" if the player made the decision to pay it.
 * ```
 *
 * <a id="une-decision-de-letape-2"></a>
 * ## Les deux décisions sont prises à la MÊME étape, donc la seconde lit la première
 *
 * Une cible se désigne à l'étape 2 du Process of Play (355), et c'est aussi à l'étape 2 que le
 * joueur décide de payer un coût additionnel optionnel (355.1.a). « *Choose an enemy unit with 3 [M]
 * or less. If you paid the additional cost, choose ANY enemy unit instead* » ne pose donc pas deux
 * questions mais UNE, dont la population dépend d'une décision déjà inscrite sur l'item
 * (`choices['additional']`, {@see AdditionalCost::Card} `#declare-vaut-paye`).
 *
 * **Ce n'est PAS un `conditional` de résolution** : l'{@see \App\Plugin\Riftbound\Game\Effect\Condition\AdditionalCostWasPaid}
 * se lit quand l'item résout, alors qu'ici la cible doit être choisie AVANT (355.15 — elle ne
 * change plus ensuite). La compilation étant une fonction pure de (`cardId`, choix figés), la
 * réécriture se fait sur l'artefact, avec les choix : payé, la désignation conditionnelle prend la
 * place de la première ; décliné, elle disparaît.
 *
 * <a id="la-meme-liaison"></a>
 * ## La forme lue : la MÊME liaison, redésignée
 *
 * La grammaire écrit l'« *instead* » comme un `conditional(paid_additional_cost)` dont le `then` est
 * un `choose` portant le **même** `bindingId` qu'un `choose` antérieur de la séquence — c'est ce
 * qui dit que l'un remplace l'autre, et la seule forme réécrite. Tout autre `conditional` sur le
 * coût payé reste le pas de résolution qu'il était.
 */
final class PaidCostChoiceShape
{
    /** L'identifiant de condition de la 356.4.f.1, celui que le compilateur lit déjà. */
    private const PAID = 'paid_additional_cost';

    /**
     * Les capacités, l'« *instead* » d'une désignation résolu par la décision de l'étape 2.
     *
     * @param array<int|string, mixed> $abilities
     * @param array<string, mixed>     $choices   355.15 — les choix figés de l'item
     *
     * @return array<int|string, mixed>
     */
    public static function rewrite(array $abilities, array $choices): array
    {
        $paid = ($choices[AdditionalCost::Card->value] ?? null) === true;

        foreach ($abilities as $index => $ability) {
            if (!is_array($ability) || ($ability['kind'] ?? null) !== 'spell_effect'
                || !is_array($ability['effect'] ?? null) || ($ability['effect']['kind'] ?? null) !== 'sequence'
                || !is_array($ability['effect']['steps'] ?? null)
            ) {
                continue;
            }

            $abilities[$index]['effect']['steps'] = self::rewriteSteps(array_values($ability['effect']['steps']), $paid);
        }

        return $abilities;
    }

    /**
     * @param list<mixed> $steps
     *
     * @return list<mixed>
     */
    private static function rewriteSteps(array $steps, bool $paid): array
    {
        $designations = [];

        foreach ($steps as $rank => $step) {
            if (!is_array($step)) {
                continue;
            }

            $binding = self::designatedBinding($step);

            if ($binding !== null) {
                $designations[$binding] ??= $rank;

                continue;
            }

            $then = $step['then'] ?? null;

            if (($step['kind'] ?? null) !== 'conditional' || ($step['else'] ?? null) !== null
                || ($step['condition']['kind'] ?? null) !== 'named'
                || ($step['condition']['conditionId'] ?? null) !== self::PAID
                || !is_array($then)
            ) {
                continue;
            }

            $rebound = self::designatedBinding($then);

            if ($rebound === null || !array_key_exists($rebound, $designations)) {
                continue;
            }

            // 356.4.f.1 — payé, la désignation de la branche REMPLACE la première ; décliné, la
            // première reste et la branche n'a rien à faire. Dans les deux cas le rang disparaît.
            if ($paid) {
                $steps[$designations[$rebound]] = $then;
            }

            unset($steps[$rank]);
        }

        return array_values($steps);
    }

    /**
     * La liaison qu'un nœud `choose` désigne, ou `null`.
     *
     * @param array<mixed> $node
     */
    private static function designatedBinding(array $node): ?string
    {
        $binding = $node['target']['bindingId'] ?? null;

        return ($node['kind'] ?? null) === 'choose' && is_string($binding) ? $binding : null;
    }
}
