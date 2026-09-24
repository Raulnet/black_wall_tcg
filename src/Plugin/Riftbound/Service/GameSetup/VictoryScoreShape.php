<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * **194.3 / 194.3.a — « *Increase the points needed to win the game by 1* »** (`Aspirant's Climb`,
 * ogn-276-298, task-159).
 *
 * ```
 * 194.3.   The Victory Score is 8 points by default.
 * 194.3.a. Some game modes or card effects may alter the Victory Score.
 * 194.2.   A player wins the game if, in a cleanup, they have points greater than or equal to the
 *          Victory Score and more points than any other player.
 * ```
 *
 * <a id="derive-jamais-stocke"></a>
 * ## Une passive, relue à chaque question — jamais un nombre posé
 *
 * Le Victory Score du Mode reste le seul nombre que le plateau porte (`Boardgame::$victoryScore`) ;
 * ce que cette passive ajoute se relit de l'artefact à chaque lecture par
 * {@see \App\Plugin\Riftbound\Game\Layers\VictoryScore}, qui somme les passives des cartes du Board.
 * Une source qui quitte le Board cesse d'ajouter sans qu'aucun chemin ait à retirer quoi que ce
 * soit (363), donc aucun schéma ne monte.
 *
 * Une seule forme est lue — une hausse constante, sans condition ; toute autre garde un refus nommé.
 */
final class VictoryScoreShape
{
    private const PREFIX = 'static:victory_score_modifier';

    /** @param array<string, mixed> $ability */
    public static function isVictoryScoreModifier(array $ability): bool
    {
        $modifier = $ability['modifier'] ?? null;

        return ($ability['kind'] ?? null) === 'static'
            && is_array($modifier)
            && ($modifier['kind'] ?? null) === 'victory_score_modifier';
    }

    /**
     * La hausse que la passive écrit, ou un refus qui nomme ce qu'elle demanderait d'autre.
     *
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    public static function increaseIn(array $ability): int
    {
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];
        $amount = is_array($modifier['amount'] ?? null) ? $modifier['amount'] : [];

        if (($ability['condition'] ?? null) !== null) {
            throw self::refuse('condition');
        }

        if (($modifier['operation'] ?? null) !== 'increase') {
            throw self::refuse('operation:' . (is_string($modifier['operation'] ?? null) ? $modifier['operation'] : 'none'));
        }

        if (($amount['kind'] ?? null) !== 'constant' || !is_int($amount['amount'] ?? null) || $amount['amount'] < 0) {
            throw self::refuse('amount');
        }

        return $amount['amount'];
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX . ':' . $detail);
    }
}
