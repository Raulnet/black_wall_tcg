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
 *   `SeatState::$leaderDamagedWithoutLife` — which the rule processing (9.2.1.1, `End/RuleProcessing`) reads at the
 *   next step and turns into the end of the game. This class declares no end;
 * - **the attacker has [Exil]** (`banish`, 10.1.3.1): the TOP card of the Life is trashed « au lieu qu'elle soit
 *   ajoutée à sa main », on top of the trash (3.5.2), and « l'effet [Déclenchement] n'est pas activé »: no request;
 * - **one Life or more** (7.1.4.1.1.2, 3.10.2): the TOP card of the Life (index 0) leaves the Life, and — when it has a
 *   [Déclenchement] its owner may activate (`DefenderChoices::hasTrigger()`) — the `trigger` request is posed to that
 *   seat, about that card, which stays on top of the Life until the answer moves it (to the hand, 10.1.5.2, or to no
 *   zone, 10.1.5.3, `Battle/TriggerApplier`). Otherwise it is added to the hand (`Move/MoveCard`), face down.
 *
 * Two damages or more ([Double attaque], 7.1.4.1.1.3, 4.6.2.2) call this once per damage: `DamageStep` counts them.
 */
#[Draft]
final readonly class LeaderDamage
{
    public function __construct(private DefenderChoices $choices)
    {
    }

    public function deal(GameState $state, int $seat, bool $banish = false): GameState
    {
        $side = $state->seat($seat);
        $top = $side->zone(ZoneKind::Life)->cards[0] ?? null;
        if (null === $top) {
            return $state->withSeat($side->withLeaderDamagedWithoutLife());
        }
        if ($banish) {
            return $state->withSeat(MoveCard::to($side, $top->id, ZoneKind::Life, ZoneKind::Trash, $state->turn));
        }
        if ($this->choices->hasTrigger($state, $seat, $top->id)) {
            return $state->withPending(new PendingRequest($seat, RequestKind::Trigger, [$top->id]));
        }

        return $state->withSeat(MoveCard::to($side, $top->id, ZoneKind::Life, ZoneKind::Hand, $state->turn));
    }
}
