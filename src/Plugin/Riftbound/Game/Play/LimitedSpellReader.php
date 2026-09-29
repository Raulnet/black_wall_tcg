<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;

/**
 * **419.3 / 355.8 — un SORT qu'une résolution fait jouer peut-il être POSÉ ?** (task-161,
 * `Kai'Sa, Evolutionary`).
 *
 * ```
 * 419.3.b. Treat all steps of Play as normal, except as noted by the game effect creating this
 *          Limited Play Effect.
 * 419.3.c. If there are no eligible cards to Play when instructed to Play in this manner, then
 *          nothing happens and resolution continues.
 * 355.8.   In order to put a spell or ability on the chain, valid choices must be made for all
 *          targets.
 * ```
 *
 * La question se répond dans le CORPUS (le texte du sort est-il exécutable, ses cibles ont-elles
 * une candidate), que `Game/` ne lit pas (§7.3) : elle arrive par ce contrat, la forme de
 * {@see \App\Plugin\Riftbound\Game\Delayed\DelayedAbilityReader}. Un sort que la réponse refuse
 * n'est pas joué — la 419.3.c, et jamais un item Pending que personne ne pourrait finir.
 */
interface LimitedSpellReader
{
    public function playable(Boardgame $game, int $seatIndex, CardInstance $spell): bool;
}
