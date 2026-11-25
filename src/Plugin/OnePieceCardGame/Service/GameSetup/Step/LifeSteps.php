<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * The damages a won battle deals to a Leader (7.1.4.1.1.2, 7.1.4.1.1.3, one-piece E5/4.16, E5/4.26) — read in the two
 * states of ONE rank, never in the engine: which Life cards left, in which order, and where each went.
 *
 * <a id="degats"></a>
 * **One damage, one card, the TOP of the Life** (3.10.2): the cards that left are the first ones of the Life before, in
 * its order, and the Life after is what remains. Each goes to its owner's hand (7.1.4.1.1.2) or — the attacker having
 * `[Exil]` — to its trash, face up (10.1.3.1). When the rank ends on a `trigger` request, the card asked is the top of
 * the Life after, still there: it is counted as a damage dealt, with no move (10.1.5.1), and `battle.damages` after says
 * how many are left. **The final blow** (E5/4.28) reads the same: the damage dealt with no Life left is counted with no
 * move, the battle kept at its End step with `damages` 0.
 *
 * **How many**: a damage that resumes a battle must deal exactly `battle.damages`; a battle just compared deals one,
 * or two under `[Double attaque]` (10.1.2.1, the only keyword that deals more) — the count is read in the two states,
 * a pure function, never in the keywords of the attacker. Any other reading — a Life that grew, a card that left from
 * under the top — answers null.
 */
final class LifeSteps
{
    /**
     * @param int|null $left the damages a resumed battle still deals, null for a battle just compared
     *
     * @return list<StepMove>|null
     */
    public static function dealt(GameState $before, GameState $after, int $defender, ?int $left): ?array
    {
        $life = $before->seat($defender)->zone(ZoneKind::Life)->ids();
        $now = $after->seat($defender)->zone(ZoneKind::Life)->ids();
        $taken = count($life) - count($now);
        if ($taken < 0 || array_slice($life, $taken) !== $now) {
            return null;
        }
        $total = null === $after->battle ? $taken : $taken + 1 + (int) $after->battle->damages;
        $expected = null === $left ? [1, 2] : [$left];
        if (!in_array($total, $expected, true)) {
            return null;
        }
        $moves = [];
        foreach (array_slice($life, 0, $taken) as $card) {
            $move = self::taken($before, $after, $defender, $card);
            if (null === $move) {
                return null;
            }
            $moves[] = $move;
        }

        return $moves;
    }

    /** [Above](#degats) — the Life card `$card` to the hand or, under `[Exil]`, to the trash. */
    private static function taken(GameState $before, GameState $after, int $defender, string $card): ?StepMove
    {
        $place = StepPlaces::of($after)[$card] ?? null;
        $zones = [ZoneKind::Hand->value, ZoneKind::Trash->value];
        if (null === $place || $defender !== $place['seat'] || !in_array($place['zone'], $zones, true)) {
            return null;
        }
        $where = ['seat' => $defender, 'zone' => ZoneKind::Life->value];

        return StepMove::card($card, $where, $place, false, $before, $after);
    }
}
