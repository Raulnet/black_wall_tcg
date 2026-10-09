<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

/**
 * **Combien de temps un effet actif s'applique** — les deux durées que ce moteur sache porter, et
 * la seule des deux qui ait une fin écrite.
 *
 * ```
 * 317.2.c. Insert "3d. All 'this turn' effects expire simultaneously."
 * ```
 *
 * <a id="deux-et-pas-quatre"></a>
 * ## Deux `case` là où le corpus en écrit cinq
 *
 * Le CardAst porte `this_turn` (177 nœuds), `permanent` (226), `while_condition` (6),
 * `until_turn` (2) et `while_attached` (2). Les trois dernières ne sont pas des durées d'une autre
 * longueur mais des durées d'une autre **nature** : elles se réévaluent, donc elles demandent que
 * quelque chose relise leur condition à chaque lecture, ce que rien ne porte. Le compilateur les
 * refuse par leur nom (`modifier:duration:while_condition`, `modifier:duration:until_turn`) plutôt
 * que de les ranger sous `permanent`, qui les rendrait éternelles en silence.
 *
 * @see ActiveEffect                                    ce qui la porte
 * @see \App\Plugin\Riftbound\Game\Cleanup\Cleanup      la sous-étape 3d qui en retire une (317.2.c)
 */
enum EffectDuration: string
{
    /**
     * **317.2.c** — « *All "this turn" effects expire simultaneously.* »
     *
     * « Simultanément » est ce que la sous-étape 3d rend vrai sans effort : elle retire **tous** les
     * effets de cette durée en un geste, donc aucun ne peut voir l'expiration d'un autre. Un
     * retrait un par un rendrait le même plateau et serait une seconde façon de lire la règle.
     */
    case ThisTurn = 'this_turn';

    /**
     * Sans fin écrite — l'effet s'applique tant que sa cible est sur le Board.
     *
     * **Ce n'est pas « pour toujours »**, et la nuance est la 124.1 : un objet qui franchit la
     * ligne Board / Non-Board cesse de porter ses Temporary Modifications, donc un `permanent`
     * tombe avec l'unité qu'il vise (`Cleanup` `#effets-tombes`). Aucune règle ne le retire
     * autrement, et c'est ce qui le distingue de la durée ci-dessus.
     */
    case Permanent = 'permanent';

    /**
     * <a id="this-combat"></a>
     * **468.7.c** — « *All "this combat" effects expire simultaneously.* » (task-159, schéma 1.66,
     * `Fortified Position`). Retirés en un geste à la fin du Combat, après que les désignations sont
     * tombées (`CombatProcess::resolveCombat()`), par le même `expireActiveEffects()` que la 3d du
     * Cleanup de fin de tour. Un snapshot pris en plein Combat les porte, d'où la version.
     */
    case ThisCombat = 'this_combat';

    /**
     * <a id="tant-que-la-source"></a>
     * **391.5.b — « *until I leave the board* »** (task-169, schéma 1.73) : la fenêtre dure tant que
     * la SOURCE de l'effet est sur le Board. Retiré par le Cleanup quand elle n'y est plus
     * (`Cleanup` `#rendre-le-controle`), jamais par la 3d.
     */
    case WhileSourceOnBoard = 'while_source_on_board';

    /** La règle qui la termine, ou `null` quand rien ne la termine. */
    public function expiryRule(): ?string
    {
        return match ($this) {
            self::ThisTurn => '317.2.c',
            self::Permanent => null,
            self::ThisCombat => '468.7.c',
            self::WhileSourceOnBoard => '391.5.b',
        };
    }
}
