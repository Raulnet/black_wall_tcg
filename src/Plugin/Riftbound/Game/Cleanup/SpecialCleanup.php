<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Cleanup;

/**
 * Un **Special Cleanup** (règle 324) — un Cleanup ordinaire, plus ce que la sous-section qui
 * l'invoque y insère.
 *
 * ```
 * 324.   Special Cleanups are Cleanup steps invoked at specific times that have additional steps
 *        not present in a normal Cleanup.
 * 324.1. When a Special Cleanup is invoked, the unique steps added will be inserted and defined by
 *        the sub-section that invokes it.
 * 324.2. If events during a Special Cleanup require another Cleanup, a normal Cleanup is invoked,
 *        not another iteration of the Special Cleanup.
 * ```
 *
 * <a id="324-2"></a>
 * **La 324.2 est la seule subtilité, et elle est structurelle** : le point fixe de la 322 fait
 * tourner le Special Cleanup **une fois**, et les itérations suivantes sont des Cleanups
 * ordinaires. Sans ça, un tour dont l'Expiration Step tue une unité viderait les Rune Pools deux
 * fois — ce qui ne se verrait sur aucun plateau d'aujourd'hui, et se verrait sur le premier qui
 * produirait de l'Energy pendant sa fin de tour.
 *
 * <a id="les-deux"></a>
 * **Les deux `case` que la 324.1 cite existent depuis la task-06** : l'End of Turn Cleanup (317) et
 * le Combat Cleanup (466.1.a), qui a attendu d'avoir un invocateur — un `case` que rien n'invoque
 * serait une place inatteignable de plus dans le `match` de chaque appelant.
 */
enum SpecialCleanup: string
{
    /**
     * 317.2.a — l'Expiration Step de l'Ending Phase invoque un « Ending Special Cleanup ».
     *
     * Trois étapes insérées, et **la numérotation du règlement dit où** : 3c, 3d et 3e viennent
     * juste après 3b (323.5, le Kill) et juste avant 4 (323.6). Ce n'est pas un détail de mise en
     * page — soigner les unités (3c) après les avoir tuées (3b) est ce qui fait qu'une unité à
     * Lethal Damage meurt vraiment en fin de tour au lieu d'être soignée d'abord.
     *
     * ```
     * 317.2.b. Insert "3c. Heal all Units."
     * 317.2.c. Insert "3d. All 'this turn' effects expire simultaneously."
     * 317.2.d. Insert "3e. Each player's Rune Pool empties. Any unspent Energy and Power are lost."
     * ```
     */
    case EndOfTurn = 'end_of_turn';

    /**
     * 466.1.a — le Resolution Step d'un Combat invoque un « Combat Special Cleanup ».
     *
     * Deux étapes insérées, **à la même place que celles de fin de tour** (entre 3b et 4), et la
     * seconde est la règle qui décide de l'issue d'un assaut :
     *
     * ```
     * 466.1.a.1. Insert "3c. Heal all Units."
     * 466.1.a.2. Insert "3d. Recall Attackers present at the Battlefield if Defenders are still
     *            present."
     * ```
     *
     * **Le 3c est le même soin que celui de fin de tour** (317.2.b), et la 143.3.b.2 le confirme
     * depuis l'autre bout : les dégâts sont soignés « *at two specific times* », la fin de tour et
     * un Combat Cleanup. Un Combat ne laisse donc **aucune blessure** derrière lui — ce qui n'a
     * l'air d'un détail que jusqu'à ce qu'on réalise que sans lui, deux Combats successifs sur le
     * même battlefield cumuleraient leurs dégâts et tueraient tout le monde au second.
     *
     * Le 3d, lui, vit dans `CombatProcess::recallRepelledAttackers()` et non dans `Cleanup` : il a
     * besoin de savoir qui est Attacker, ce qui est une donnée du Combat et pas du plateau.
     */
    case Combat = 'combat';

    /** La règle qui invoque ce Special Cleanup. */
    public function rule(): string
    {
        return match ($this) {
            self::EndOfTurn => '317.2.a',
            self::Combat => '466.1.a',
        };
    }
}
