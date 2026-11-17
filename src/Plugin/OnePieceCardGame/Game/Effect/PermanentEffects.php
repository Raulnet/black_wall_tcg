<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Effect;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Modification;

/**
 * 8.1.3.3 — THE ENTRY POINT through which the derived values ask the PERMANENT effects of the cards in play.
 *
 * <a id="permanents"></a>
 * A permanent effect never resolves and leaves nothing in the state: it « affecte le jeu de manière constante tant
 * qu'il est valide » (8.1.3.3), valid while its conditions hold (8.1.3.3.2, 8.1.3.3.4), in the order of 8.1.3.3.5 when
 * permanents modify one another. So it is READ, at each read of a power or a cost, in the artefact of the card that
 * carries it — never stored. `Battle/CurrentPower` and `Play/CurrentCost` ask here; reading an artefact is the
 * executor's (fiche 3.2), which implements this port. Until then `NoPermanentEffects` answers nothing.
 */
#[Draft]
interface PermanentEffects
{
    /**
     * The modifications the permanent effects valid NOW give to `$card`, wherever they come from.
     *
     * @return list<Modification>
     */
    public function on(GameState $state, CardInstance $card): array;
}
