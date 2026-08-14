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
 * <a id="un-seul"></a>
 * **Un seul `case`, et l'autre est nommé.** La 324.1 en cite deux : le Combat Cleanup (466, la
 * Resolution Step d'un Combat) et l'End of Turn Cleanup (317). Le premier suppose le Combat
 * (task-06), donc il n'est pas ici — un `case` que rien n'invoque serait une place inatteignable
 * de plus dans le `match` de chaque appelant.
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

    /** La règle qui invoque ce Special Cleanup. */
    public function rule(): string
    {
        return match ($this) {
            self::EndOfTurn => '317.2.a',
        };
    }
}
