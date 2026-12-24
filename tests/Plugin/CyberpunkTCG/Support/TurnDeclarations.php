<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Support;

use App\Core\Session\SeatRequest;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkRustDeclaredGame;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkRustEngine;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkStatePayload;
use PHPUnit\Framework\Assert;

/**
 * The declarations of the turn — cyberpunk E8/2.11: `gig control GGY` at seat 0, `Hanako Control BBG` at seat 1, the
 * lists of `Resources/Decks/` in their order, one game declared to its end and cut at the points the tests name.
 *
 * Seat 0 wins the d20 and goes first; both keep. Its deck puts `take-control` (a Sell Tag) second, so that its
 * opening hand holds a card to sell and a Unit to play.
 *
 * - **turn 1** (seat 0): it rolls its d4 in, sells `s0-m37`, plays `s0-m01` (Corpo Security, cost 2, power 2) paid by
 *   the card sold and its ready Legend, passes; its Unit loses the Lag at the end of the turn (11.3.2) — but Corpo
 *   Security prints « This Unit can't attack » (E8/2.20, 2.6): it stays on the field and never attacks;
 * - **turn 2** (seat 1): it rolls its d4 in, plays `s1-m01` (Jacked-In Voodoo Boy, cost 2, power 2), passes;
 * - **turn 3** (seat 0): it rolls its d6 in, plays `s0-m04` (Augmented Negotiators, cost 3, power 2) paid by its
 *   Legends, passes;
 * - **turn 4** (seat 1): it rolls its d6 in and passes;
 * - **turn 5** (seat 0): it rolls its d8 in, attacks seat 1's Gig area with `s0-m04`; seat 1 ends its React Step;
 *   no defender, no fight; seat 0 steals seat 1's d4 (9.20, a power of 1 to 9) and passes;
 * - **turn 6** (seat 1): it rolls its d8 in, plays `s1-m14` (Peace Offering, cost 1, drawn ninth: its deck declared
 *   so) and declines its « You may » — Jacked-In Voodoo Boy « can't attack unless you played a Program this turn »
 *   (E8/2.23.2, FAQ A121) —, attacks `s0-m04` (spent by its attack) with `s1-m01`; seat 0 ends its React Step; the
 *   fight leaves both Units defeated (equal powers, 9.17); it passes;
 * - **turns 7 to 12**: each seat rolls its next die in and passes;
 * - **turn 13**: seat 0 begins it holding its six Gigs and the one stolen — seven (8.6.1, 1.10.1): it wins.
 */
final class TurnDeclarations
{
    public const array SEAT_0 = [
        'go_first', 'keep_hand',
        'roll_gig:s0-d4', 'sell_for_turn:s0-m37', 'play_unit:s0-m01', 'pass_turn',
        'roll_gig:s0-d6', 'play_unit:s0-m04', 'pass_turn',
        'roll_gig:s0-d8', 'attack:s0-m04,s1-gig', 'steal_gig:s1-d4', 'pass_turn',
        'end_react_step',
        'roll_gig:s0-d10', 'pass_turn',
        'roll_gig:s0-d12', 'pass_turn',
        'roll_gig:s0-d20', 'pass_turn',
    ];

    public const array SEAT_1 = [
        'keep_hand',
        'roll_gig:s1-d4', 'play_unit:s1-m01', 'pass_turn',
        'roll_gig:s1-d6', 'pass_turn',
        'end_react_step',
        'roll_gig:s1-d8', 'play_program:s1-m14', 'decline_effect', 'attack:s1-m01,s0-m04', 'pass_turn',
        'roll_gig:s1-d10', 'pass_turn',
        'roll_gig:s1-d12', 'pass_turn',
        'roll_gig:s1-d20', 'pass_turn',
    ];

    /** Seat 1's deck, its list's order but Peace Offering (`s1-m14`) drawn ninth, on turn 6. */
    public const array SEAT_1_DECK = [
        's1-m01', 's1-m02', 's1-m03', 's1-m04', 's1-m05', 's1-m06', 's1-m07', 's1-m08', 's1-m14',
    ];

    /**
     * The whole game, or its answers replaced per seat.
     *
     * @param array{0?: list<string>, 1?: list<string>} $answers
     *
     * @return array<string, mixed>
     */
    public static function data(array $answers = []): array
    {
        return [
            'rolls' => [[14, 9]],
            'decks' => [['corpo-security', 'take-control'], self::SEAT_1_DECK],
            'answers' => [$answers[0] ?? self::SEAT_0, $answers[1] ?? self::SEAT_1],
            'gigs' => [[3, 5, 7, 9, 11, 20], [2, 4, 6, 8, 10, 12]],
        ];
    }

    /** The Main Phase of a turn just asked, no attack under way; the Start Phase of a turn before any of its steps. */
    public static function phase(int $turn, string $phase): \Closure
    {
        return static fn (array $state): bool => $turn === $state['turn'] && $phase === $state['phase']
            && null === $state['phaseStep']
            && ('main' !== $phase || (null === $state['attack'] && 'main_phase' === ($state['request']['kind'] ?? null)));
    }

    /** The first state where that seat is asked that request. */
    public static function request(string $kind, int $seat): \Closure
    {
        return static fn (array $state): bool => ['seat' => $seat, 'kind' => $kind]
            === array_intersect_key($state['request'] ?? [], ['seat' => 0, 'kind' => 0]);
    }

    /**
     * The first state of the declared game that `$isAt` recognizes, played by the engine rank by rank.
     *
     * @param array<int, SeatRequest>                $seats
     * @param \Closure(array<string, mixed>): bool   $isAt
     */
    public static function stateAt(
        \Closure $isAt,
        array $seats,
        CyberpunkRustDeclaredGame $games,
        CyberpunkRustEngine $engine,
    ): CyberpunkStatePayload {
        $start = $games->atOrigin($seats, self::data());
        $answers = $start->declaration['answers'];
        $state = $start->state;
        for ($ranks = 0; $ranks < 500; ++$ranks) {
            if ($isAt($state->payload)) {
                return $state;
            }
            $seat = $state->asked();
            $state = null === $seat
                ? ($engine->advance($state, $start->declaration)[1] ?? Assert::fail('The declared game rests.'))
                : $engine->answer($state, $seat, (string) array_shift($answers[$seat]), $start->declaration)->state
                    ?? Assert::fail(sprintf('Seat %d is refused its declared answer.', $seat));
        }

        Assert::fail('The declared game does not pass through this point.');
    }
}
