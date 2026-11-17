<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Move\MoveCard;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\PendingRequest;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 4.6.2.1, 7.1.4.1.1 — ONE damage dealt to a seat's Leader, as a battle deals it (and, later, an effect: 4.6.2).
 *
 * <a id="un-degat"></a>
 * « Au moment où il est déterminé que des dégâts vont être infligés »:
 * - **no Life left** (7.1.4.1.1.1): nothing moves, and the event is KEPT on the seat —
 *   `SeatState::$leaderDamagedWithoutLife` — for the rule processing (9.2.1.1, fiche 2.6) to read and end the game.
 *   This class declares no end: the state stays a game in progress until that rule exists;
 * - **one Life or more** (7.1.4.1.1.2, 3.10.2): the TOP card of the Life (index 0) leaves the Life, and — the place of
 *   the `trigger` request — if it has a [Déclenchement] its owner may activate (`DefenderChoices::hasTrigger()`, fiche
 *   3.3), the request is posed to that seat, about that card, which stays on top of the Life until the answer moves it
 *   (to the hand, 10.1.5.2, or to no zone, 10.1.5.3). Otherwise it is added to the hand (`Move/MoveCard`), face down.
 *
 * Two damages or more ([Double attaque], 7.1.4.1.1.3, 4.6.2.2) repeat this once per damage; fiche 3.3 writes the
 * repetition.
 */
#[Draft]
final readonly class LeaderDamage
{
    public function __construct(private DefenderChoices $choices)
    {
    }

    public function deal(GameState $state, int $seat): GameState
    {
        $side = $state->seat($seat);
        $top = $side->zone(ZoneKind::Life)->cards[0] ?? null;
        if (null === $top) {
            return $state->withSeat($side->withLeaderDamagedWithoutLife());
        }
        if ($this->choices->hasTrigger($state, $seat, $top->id)) {
            return $state->withPending(new PendingRequest($seat, RequestKind::Trigger, [$top->id]));
        }

        return $state->withSeat(MoveCard::to($side, $top->id, ZoneKind::Life, ZoneKind::Hand, $state->turn));
    }
}
