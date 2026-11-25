<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Phase;
use App\Plugin\OnePieceCardGame\Game\State\SeatState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * The facts of the Main phase (6.5) — read in the two states, never in the engine (one-piece E5/4.10). Each fiche of
 * an action adds its fact here; a fact this class does not know answers null and stays `partial`.
 *
 * <a id="donner"></a>
 * **The fact `give_don`** (6.5.5.1, 6.5.5.3) serves ONE move, `don {seat, count, from: active, to: given, card}`: the
 * kind of the start of a turn (E5/4.8), no new field. `card` is the one Leader or Character of the seat whose given
 * DON!! grew between the two states, `count` by how much — the DON!! given by THIS fact, never the total the card now
 * holds. The DON!! are interchangeable (3.9.2): the move carries a count, and `StepTally` checks that the active ones
 * of the cost area fell by as many. Any other difference — two cards that received, a DON!! from elsewhere than the
 * active ones — makes the step `partial` (`StepMoves::covers()`).
 *
 * <a id="jouer-un-personnage"></a>
 * **The fact `play_card` of a Character** (6.5.3.1, 2.7.2, 3.7.3, 3.7.5) serves, in that order, the payment —
 * `don {seat, count, from: active, to: rested, card: null}`, `count` the DON!! the seat rested between the two states,
 * none for a cost of zero — then the card placed: `move {card, from: hand, to: character, faceDown: false}`. The card
 * is the ONE card of the seat that was in its hand and is in its Character area after; any other reading — a Stage,
 * an Event in the trash, a sixth Character kept in the hand while the discard is asked (3.7.6.1) — answers null and
 * the step stays `partial`. The card leaves a hand the other seat does not see: the move carries `revealed`, its place
 * name there, for that seat only ([`StepNames::revealed()`](StepNames.php#revele)). What its placing opens — a
 * `[Jouée]` effect, a window of another card — resolves in the following ranks (`PlayEffects::played()` only queues).
 */
final class MainSteps
{
    /** @return list<StepMove>|null the moves of a fact of the Main phase, null when the two states are not it */
    public static function fact(GameState $before, GameState $after, StepFact $fact): ?array
    {
        if (Phase::Main !== $before->phase || Phase::Main !== $after->phase || $after->turn !== $before->turn
            || $fact->seat !== $before->activeSeat) {
            return null;
        }

        return match ($fact->kind) {
            'give_don' => self::giveDon($before->seat($fact->seat), $after->seat($fact->seat)),
            'play_card' => self::playCharacter($before, $after, $fact->seat),
            default => null,
        };
    }

    /** @return list<StepMove>|null [above](#jouer-un-personnage) — null unless one card went from hand to Character */
    private static function playCharacter(GameState $before, GameState $after, int $seat): ?array
    {
        [$was, $is] = [$before->seat($seat), $after->seat($seat)];
        $placed = array_values(array_intersect(
            $was->zone(ZoneKind::Hand)->ids(),
            $is->zone(ZoneKind::Character)->ids(),
        ));
        $paid = count($is->donsIn(DonState::Rested)) - count($was->donsIn(DonState::Rested));
        if (1 !== count($placed) || 0 > $paid) {
            return null;
        }
        $moves = 0 === $paid ? [] : [StepMove::plain(StepMoveKind::Don, [
            'seat' => $seat,
            'count' => $paid,
            'from' => StepTally::place(DonState::Active),
            'to' => StepTally::place(DonState::Rested),
            'card' => null,
        ])];
        $where = ['seat' => $seat, 'zone' => ZoneKind::Hand->value];
        $whence = ['seat' => $seat, 'zone' => ZoneKind::Character->value];

        return [...$moves, StepMove::revealed($placed[0], $where, $whence, $before, $after)];
    }

    /** @return list<StepMove>|null [above](#donner) — null unless exactly one card of the seat received */
    private static function giveDon(SeatState $before, SeatState $after): ?array
    {
        $moves = [];
        foreach ([...$after->zone(ZoneKind::Leader)->ids(), ...$after->zone(ZoneKind::Character)->ids()] as $card) {
            $count = count($after->donsGivenTo($card)) - count($before->donsGivenTo($card));
            if (0 < $count) {
                $moves[] = StepMove::plain(StepMoveKind::Don, [
                    'seat' => $after->seat,
                    'count' => $count,
                    'from' => StepTally::place(DonState::Active),
                    'to' => StepTally::place(DonState::Given),
                    'card' => $card,
                ]);
            }
        }

        return 1 === count($moves) ? $moves : null;
    }
}
