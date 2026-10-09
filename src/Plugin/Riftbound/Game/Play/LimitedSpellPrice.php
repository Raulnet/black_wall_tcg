<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **420.3.b / 356 / 358.2 — le pool couvre-t-il le prix d'un SORT qu'une résolution fait jouer ?**
 * (task-175).
 *
 * Le seul calcul de ce prix, et il a deux lecteurs : le geste qui pose le sort
 * (`PlayCard` `#un-sort-joue-en-resolution`, qui ne joue rien quand le pool ne couvre pas — 420.3.c) et
 * l'offre d'un lot (`PoolCandidates` `#moins-que-la-carte`), qui ne sert pas un sort que le geste
 * refuserait : une offre doit être vraie. Le Total Cost vient de son site unique (`CostResolver`
 * `#le-total-cost`), avec les termes de l'instruction (356.1.b) et l'origine de la carte.
 */
final readonly class LimitedSpellPrice
{
    public function __construct(
        private CostResolver $costs,
        private PlayDestinations $playDestinations,
    ) {
    }

    public function covered(Boardgame $game, int $seatIndex, CardInstance $spell, LimitedPlay $play, ZoneId $from): bool
    {
        $total = $this->costs->totalFor(
            $game,
            $seatIndex,
            $this->playDestinations->printedCostOf($spell),
            $spell,
            limited: $play->cost,
            playedFrom: $from,
        );
        $player = $game->player($seatIndex);
        $payable = Payable::playing($this->playDestinations->cardTypesOf($spell), $game->showdown() !== null);

        return $total->coveredBy($player->spendableEnergy($payable), $player->spendablePower($payable));
    }
}
