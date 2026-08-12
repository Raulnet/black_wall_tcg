<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Cleanup;

use App\Plugin\Riftbound\Game\Boardgame;

/**
 * Le Cleanup (règles 318-324) — **le point d'accroche, nommé et vide**, que la task-05 remplira.
 *
 * <a id="vide"></a>
 * ## Pourquoi une méthode qui ne fait rien mérite d'exister
 *
 * Parce que la 319 dit **où** elle est appelée, et que c'est la seule partie de la règle que cette
 * tranche peut établir avec certitude. Le Process of Play (353) rend un Cleanup Outstanding six
 * fois quand on joue une unité — l'item est ajouté (319.3), l'état se ferme (319.1), l'item est
 * finalisé (319.4), il quitte la Chain (319.5), l'unité entre sur le plateau (319.6), des runes
 * changent de statut (319.7) — et ces six endroits sont **exactement** ce qu'on saurait le moins
 * bien retrouver plus tard, une fois la 323 écrite et le processus oublié.
 *
 * C'est le même arbitrage que les deux tâches vides du tour (`TurnTaskId::hasProducer()`) : ce que
 * ça coûte est un appel sans effet, ce que ça achète est une perte visible plutôt qu'un trou.
 *
 * <a id="ce-qui-manque"></a>
 * ## Ce que la 323 demande, et ce qui l'empêche
 *
 * | Étape | Ce qu'elle fait | Ce qui la débloque |
 * |---|---|---|
 * | 323.1 | victoire à `Points >= Victory Score` | **écrite ailleurs** : `Boardgame::checkVictoryCondition()`, appelée par le Scoring Step. La task-05 la fera passer par ici plutôt que d'en écrire une seconde |
 * | 323.2 | désignations Attacker/Defender | le Combat (task-06) |
 * | 323.3/3a/3b | Lethal Damage, Deathknell, morts | les dégâts et l'exécuteur d'effets (task-04) |
 * | 323.4 | perte de contrôle d'un Battlefield inoccupé | les unités **à** un Battlefield (task-06) |
 * | 323.5 | rappel des permanents mal placés | idem |
 * | 323.6 à 323.10a | Showdown et Combat, Staged et Contested | task-06 |
 *
 * **La 322 non plus n'est pas ici** : « répéter jusqu'à ce qu'un Cleanup ne change plus rien » est
 * le point fixe que la task-05 doit écrire, et un point fixe sur une fonction vide serait une
 * boucle qui ne tourne jamais — donc une preuve de rien. La récursion arrive avec ce qui la nourrit.
 *
 * **Une seule classe et pas une par déclencheur** : la 323 décrit *un* Cleanup, dont les étapes ne
 * dépendent pas de ce qui l'a rendu Outstanding. Le déclencheur ne sert qu'à dire d'où l'on vient
 * — ce qui compte pour un journal et pour la 324 (les Special Cleanups), pas pour le travail fait.
 */
final readonly class Cleanup
{
    /**
     * 319 — un Cleanup devient Outstanding, et il est effectué immédiatement.
     *
     * Ne fait rien, exprès (`#vide`). Les paramètres sont là parce que l'appel est le livrable :
     * un point d'accroche sans le plateau ni la raison serait à réécrire entièrement.
     *
     * **Idempotent par vacuité, et ça ne durera pas.** Appeler ce Cleanup six fois ou une fois est
     * aujourd'hui indiscernable ; la 322 le rendra observable, et c'est pour ça que les six appels
     * sont écrits à leur place plutôt que regroupés en un seul « à la fin ».
     */
    public function becomesOutstanding(Boardgame $game, CleanupTrigger $trigger): void
    {
    }
}
