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
 * is the ONE card of the seat that was in its hand and is in its Character area after; any other reading — a Stage
 * ([below](#jouer-un-lieu)), an Event in the trash, a sixth Character kept in the hand while the discard is asked
 * (3.7.6.1) — answers null and the step stays `partial`. The card leaves a hand the other seat does not see: the move
 * carries `revealed`, its place name there, for that seat only ([`StepNames::revealed()`](StepNames.php#revele)). What
 * its placing opens — a `[Jouée]` effect, a window of another card — resolves in the following ranks
 * (`PlayEffects::played()` only queues).
 *
 * <a id="jouer-un-lieu"></a>
 * **The fact `play_card` of a Stage** (6.5.3.1, 2.7.4, 3.8.3, 3.8.5.1, one-piece E5/4.17) serves, in that order, the
 * payment — the same `don` as a Character's —, the Stage in place, if the seat had one, going to the trash —
 * `move {card, from: stage, to: trash, faceDown: false}`, a public card named by its identity to every reader —, then
 * the new one placed: `move {card, from: hand, to: stage, faceDown: false}`, `revealed` as a Character's. The card is
 * the ONE card of the seat that was in its hand and is in its Stage area after; the one replaced is the card of the
 * Stage area before, which must be in the trash after. The effects of a Stage stay the following ranks' (ADR 0419).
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
            'play_card' => self::playCharacter($before, $after, $fact->seat)
                ?? self::playStage($before, $after, $fact->seat),
            default => null,
        };
    }

    /** @return list<StepMove>|null [above](#jouer-un-personnage) — null unless one card went from hand to Character */
    private static function playCharacter(GameState $before, GameState $after, int $seat): ?array
    {
        $placed = self::placed($before, $after, $seat, ZoneKind::Character);
        $paid = self::payment($before, $after, $seat);
        if (null === $placed || null === $paid) {
            return null;
        }

        return [...$paid, self::fromHand($placed, $seat, ZoneKind::Character, $before, $after)];
    }

    /** @return list<StepMove>|null [above](#jouer-un-lieu) — null unless one card went from hand to Stage */
    private static function playStage(GameState $before, GameState $after, int $seat): ?array
    {
        $placed = self::placed($before, $after, $seat, ZoneKind::Stage);
        $paid = self::payment($before, $after, $seat);
        if (null === $placed || null === $paid) {
            return null;
        }
        $replaced = [];
        foreach ($before->seat($seat)->zone(ZoneKind::Stage)->ids() as $old) {
            if (!in_array($old, $after->seat($seat)->zone(ZoneKind::Trash)->ids(), true)) {
                return null;
            }
            $where = ['seat' => $seat, 'zone' => ZoneKind::Stage->value];
            $whence = ['seat' => $seat, 'zone' => ZoneKind::Trash->value];
            $replaced[] = StepMove::card($old, $where, $whence, false, $before, $after);
        }

        return [...$paid, ...$replaced, self::fromHand($placed, $seat, ZoneKind::Stage, $before, $after)];
    }

    /** The ONE card of `$seat` that was in its hand before and is in `$zone` after, else null. */
    private static function placed(GameState $before, GameState $after, int $seat, ZoneKind $zone): ?string
    {
        $placed = array_values(array_intersect(
            $before->seat($seat)->zone(ZoneKind::Hand)->ids(),
            $after->seat($seat)->zone($zone)->ids(),
        ));

        return 1 === count($placed) ? $placed[0] : null;
    }

    /**
     * The payment of a card played: one `don` from active to rested, `count` the DON!! the seat rested between the two
     * states — none for a cost of zero —, null when fewer are rested after.
     *
     * @return list<StepMove>|null
     */
    private static function payment(GameState $before, GameState $after, int $seat): ?array
    {
        $paid = count($after->seat($seat)->donsIn(DonState::Rested)) - count($before->seat($seat)->donsIn(
            DonState::Rested,
        ));
        if (0 > $paid) {
            return null;
        }

        return 0 === $paid ? [] : [StepMove::plain(StepMoveKind::Don, [
            'seat' => $seat,
            'count' => $paid,
            'from' => StepTally::place(DonState::Active),
            'to' => StepTally::place(DonState::Rested),
            'card' => null,
        ])];
    }

    /** The card placed from the hand into `$zone`, revealed to the seat that did not see it there. */
    private static function fromHand(
        string $card,
        int $seat,
        ZoneKind $zone,
        GameState $before,
        GameState $after,
    ): StepMove {
        $where = ['seat' => $seat, 'zone' => ZoneKind::Hand->value];

        return StepMove::revealed($card, $where, ['seat' => $seat, 'zone' => $zone->value], $before, $after);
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
