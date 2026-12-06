<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis;

/**
 * The turn model of the deck analysis, pure and without any deck — cyberpunk E5/2.2, its game model being
 * `document/deck-analyse/game-model.md`.
 *
 * For a seat ({@see CyberpunkSeat}) and a turn of that seat from 1 to {@see self::HORIZON}, it gives:
 *
 * - the cards SEEN — the kept opening hand of {@see self::OPENING_HAND} (7.9.1) plus one draw per turn (8.6.4),
 *   the first player drawing on his first turn too (ADR 0593): 6 + T for both seats;
 * - the €$ of the Legends — {@see self::LEGENDS} of them, 1 €$ each, face-down or face-up (5.7.2), all readied at
 *   every Start Phase (8.6.3); on the first turn of the first player, his two left-most Legends are spent and do not
 *   ready (7.7.4), so one pays;
 * - the CEILING under the assumption that one card is sold every turn (ADR 0580): the "Sell for Turn" action is
 *   taken once per turn (8.11.1), and a sold card enters the Eddies area face-down and ready (11.12.1.1), paying 1 €$
 *   from the turn it is sold (5.8.1.2, 5.8.1.3) — T Eddies on turn T;
 * - the "one Legend gone to the field on turn D" variant (ADR 0581, ADR 0582): on turn D its €$ still counts — it
 *   may pay its own cost (FAQ Q10) —, and from turn D + 1 one Legend fewer pays. The turn D itself (the first turn
 *   its cost is payable under the ceiling) is chosen by the caller (fiche 2.5), never here.
 *
 * Two facts this model knows it does not count, for `limits.md`:
 *
 * - calling a Legend costs 1 €$ (11.14.1); the call is NOT withdrawn from the table (ADR 0583);
 * - a face-up Legend without a Sell Tag cannot be spent (5.7.2.2), while a face-down one can (5.7.2). The model
 *   calls no Legend, so every Legend stays face-down in it and pays in the table, with or without a Sell Tag.
 *
 * A turn outside 1 to {@see self::HORIZON} is refused: the analysis computes nothing beyond it (ADR 0589).
 */
final readonly class CyberpunkTurnModel
{
    /** The turns the analysis computes, 1 to 10 (ADR 0589). */
    public const int HORIZON = 10;

    /** The opening hand: « Draw 6 cards from the top of your deck » (7.9.1). */
    public const int OPENING_HAND = 6;

    /** The cards drawn at each Start Phase (8.6.4), the first player's first turn included (ADR 0593). */
    public const int DRAW_PER_TURN = 1;

    /** A deck's Legends (7.3), each paying 1 €$ from the Legends area (5.7.2). */
    public const int LEGENDS = 3;

    /** The Legends the first player spends at setup, which do not ready on his starting turn (7.7.4). */
    public const int SPENT_ON_FIRST_TURN = 2;

    /** The "Sell for Turn" action, once per turn (8.11.1) — the one-sale-per-turn assumption (ADR 0580). */
    public const int SALES_PER_TURN = 1;

    public const string RULE_OPENING_HAND = '7.9.1';
    public const string RULE_DRAW = '8.6.4';
    public const string RULE_LEGEND_PAYS = '5.7.2';
    public const string RULE_NO_SELL_TAG = '5.7.2.2';
    public const string RULE_READY = '8.6.3';
    public const string RULE_FIRST_TURN = '7.7.4';
    public const string RULE_SELL_ONCE = '8.11.1';
    public const string RULE_SOLD_READY = '11.12.1.1';

    /**
     * One turn of a seat; `$legendGoneOn` is the turn D a Legend joins the field, `null` when the Legends are kept.
     */
    public function turn(CyberpunkSeat $seat, int $turn, ?int $legendGoneOn = null): CyberpunkTurn
    {
        $this->guard($turn, 'turn');
        if (null !== $legendGoneOn) {
            $this->guard($legendGoneOn, 'turn a Legend joins the field');
        }

        return new CyberpunkTurn(
            $seat,
            $turn,
            self::OPENING_HAND + self::DRAW_PER_TURN * $turn,
            $this->legends($seat, $turn, $legendGoneOn),
            self::SALES_PER_TURN * $turn,
        );
    }

    /**
     * The turns 1 to {@see self::HORIZON} of a seat, in order.
     *
     * @return list<CyberpunkTurn>
     */
    public function table(CyberpunkSeat $seat, ?int $legendGoneOn = null): array
    {
        return array_map(
            fn (int $turn): CyberpunkTurn => $this->turn($seat, $turn, $legendGoneOn),
            range(1, self::HORIZON),
        );
    }

    private function legends(CyberpunkSeat $seat, int $turn, ?int $legendGoneOn): int
    {
        $legends = CyberpunkSeat::First === $seat && 1 === $turn
            ? self::LEGENDS - self::SPENT_ON_FIRST_TURN
            : self::LEGENDS;

        return null !== $legendGoneOn && $turn > $legendGoneOn ? $legends - 1 : $legends;
    }

    private function guard(int $turn, string $what): void
    {
        if ($turn < 1 || $turn > self::HORIZON) {
            throw new \InvalidArgumentException(sprintf(
                'The %s must be between 1 and %d (ADR 0589), %d given.',
                $what,
                self::HORIZON,
                $turn,
            ));
        }
    }
}
