<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Effect;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Modification;

/**
 * 1.3.6 — the value a `Count` gives NOW: « +1000 power for every 4 cards in your trash » is counted at each read, never
 * frozen when the effect resolved.
 *
 * A modification carrying a Count (`Modification::$count`) names the Count node of its source card's artefact; the
 * port returns the SIGNED value the modification gives at `$state` (a `power_decrease` by a Count is negative).
 * Counting a selector is the executor's (fiche 3.2), which implements this port; until then `NoCountedValues` refuses.
 */
#[Draft]
interface CountedValues
{
    public function of(GameState $state, Modification $modification): int;
}
