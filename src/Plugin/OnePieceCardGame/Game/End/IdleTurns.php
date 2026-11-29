<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\End;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\State\EndCause;
use App\Plugin\OnePieceCardGame\Game\State\GameState;

/**
 * The draw of six turns passed in a row, three by each player — a rule of the PLATFORM, not of the rulebook
 * (ADR 0462: « Si les 2 joueurs passent leur tour 3 fois de suite (sans rien faire), la partie se termine par un
 * DRAW »). No number of the Règles complètes founds it and none is lent to it (`EndCause::IdleTurns`).
 *
 * <a id="geste-qui-compte"></a>
 * **A gesture that counts** (ADR 0463, point 1) is a fact of the seat whose turn it is that plays a card
 * (`play_card`), declares an attack (`declare_attack`) or activates an effect (`activate_effect`). Nothing else
 * counts: giving DON!! (alone it does not say one played), the Refresh, the Draw and the DON!! of the start of the
 * turn, blocking and countering in the opponent's turn. **Option A, written here and asked** (the decision does not
 * name them): an effect that opens without the player choosing it, a discard imposed by a sixth Character, an answer
 * to the request of an effect (`respond_to_effect`, `order_effects`), a `[Trigger]` activated in the opponent's turn
 * do not count either — none of them is one of the three gestures.
 *
 * <a id="compte-commun"></a>
 * **The count is common** (point 2): a turn is passed when no gesture counted in it; the count is the number of turns
 * passed in a row, of either seat, and the first gesture that counts brings it back to zero. Turns alternate, so six
 * in a row are three by each player. The state stores the one thing nothing re-derives — the last turn a gesture
 * counted (`GameState::$lastGestureTurn`) — and the count is the turn minus it.
 *
 * <a id="quand"></a>
 * **Read at the end of each turn** (`Turn/EndPhase`, 6.6.1.4 « le tour se termine »), once the « Fin de votre tour »
 * effects are resolved: the sixth turn passed ends the game there, a draw, the turn not moved. **A defeat comes
 * first**: the rule processing (`RuleProcessing`, 9.1.2) runs before every step, so a deck emptied or a Leader hit
 * without Life has ended the game before the End phase can read anything — the rulebook's ends before the platform's.
 *
 * <a id="servi"></a>
 * **The count is served to both seats** (point 3), the same for each: `served()`.
 */
#[Draft]
final class IdleTurns
{
    /** Six turns passed in a row end the game. */
    public const int LIMIT = 6;

    /** Three by each player — what the screen warns about (« 2 / 3 tours passés »). */
    public const int SEAT_LIMIT = 3;

    /** @var list<FactKind> */
    private const array GESTURES = [FactKind::PlayCard, FactKind::DeclareAttack, FactKind::ActivateEffect];

    /** [Above](#geste-qui-compte) — whether `$fact`, applied to `$state`, is a gesture that counts. */
    public static function counts(GameState $state, Fact $fact): bool
    {
        return $state->turn > 0 && $fact->seat === $state->activeSeat && in_array($fact->kind, self::GESTURES, true);
    }

    /**
     * The turns passed in a row and ENDED: the turn in progress is not counted until it ends — but for the turn this
     * rule ended the game at, which is the sixth.
     */
    public static function passed(GameState $state): int
    {
        if ($state->turn < 1 || $state->lastGestureTurn === $state->turn) {
            return 0;
        }

        return self::lastEnded($state) - $state->lastGestureTurn;
    }

    /** [Above](#quand) — whether the turn ending now is the sixth passed in a row. */
    public static function endsTheGame(GameState $state): bool
    {
        return $state->turn > 0 && $state->lastGestureTurn !== $state->turn
            && $state->turn - $state->lastGestureTurn >= self::LIMIT;
    }

    /**
     * [Above](#servi) — the count as both seats read it: `turns` passed in a row and its `limit`, the share of each
     * seat (`seats`, seat 0 then 1) and its `seatLimit`. The turn of a seat is known from who played first: the odd
     * turns are his. Zero everywhere before the first turn, and whenever a gesture counted in the turn just ended.
     *
     * @return array{turns: int, limit: int, seats: array{0: int, 1: int}, seatLimit: int}
     */
    public static function served(GameState $state): array
    {
        $turns = self::passed($state);
        $seats = [0, 0];
        $first = $state->firstPlayer;
        $last = self::lastEnded($state);
        for ($turn = $last - $turns + 1; null !== $first && $turn <= $last; ++$turn) {
            $seat = 1 === $turn % 2 ? $first : 1 - $first;
            $seats = 0 === $seat ? [$seats[0] + 1, $seats[1]] : [$seats[0], $seats[1] + 1];
        }

        return ['turns' => $turns, 'limit' => self::LIMIT, 'seats' => $seats, 'seatLimit' => self::SEAT_LIMIT];
    }

    /** The last turn ended: the one before the turn in progress, or the turn this rule ended the game at. */
    private static function lastEnded(GameState $state): int
    {
        return EndCause::IdleTurns === $state->outcome?->cause ? $state->turn : $state->turn - 1;
    }
}
