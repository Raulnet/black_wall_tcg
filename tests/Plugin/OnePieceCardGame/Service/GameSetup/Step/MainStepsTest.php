<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\End\IdleTurns;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalKey;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepFact;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\FieldGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Turn\TurnGames;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/4.10 — the fact `give_don` as a pure function of two states (`MainSteps`), on a real game of the Draft
 * played by the stepwise referee to turn five (seat 0 asked `main` with five active DON!!): one DON!! to the Leader,
 * several at once to a Character, a second gift to a card that holds some already.
 */
final class MainStepsTest extends TestCase
{
    private const string LEADER = 's0-c00';

    /** A Character the tests place on seat 0's field (`TurnEndStepsTest`'s). */
    private const string CHARACTER = 'OP02-029';

    public function test_one_don_given_to_the_leader(): void
    {
        $game = self::board();
        [$before, $after] = self::give($game, self::LEADER, 1);
        $moves = StepMoves::of($before, $after, new StepFact('give_don', 0));

        self::assertFalse($moves->partial);
        self::assertSame([self::don(1, self::LEADER)], $moves->served(new StepNames(null)));
        self::assertLine($before, $moves, 1, self::LEADER);
    }

    public function test_several_dons_given_at_once_to_a_character(): void
    {
        [$game, $character] = FieldGames::place(self::board(), 0, self::CHARACTER);
        [$before, $after] = self::give($game, $character, 3);
        $moves = StepMoves::of($before, $after, new StepFact('give_don', 0));

        self::assertFalse($moves->partial);
        self::assertSame([self::don(3, $character)], $moves->served(new StepNames(null)));
        self::assertLine($before, $moves, 3, $character);
    }

    /** The move carries the count of the fact, not the total the card holds after it. */
    public function test_a_second_gift_serves_its_own_count(): void
    {
        [, $first] = self::give(self::board(), self::LEADER, 1);
        [$before, $after] = self::give(self::resumed($first), self::LEADER, 2);
        $moves = StepMoves::of($before, $after, new StepFact('give_don', 0));

        self::assertCount(3, $after->seat(0)->donsGivenTo(self::LEADER));
        self::assertFalse($moves->partial);
        self::assertSame([self::don(2, self::LEADER)], $moves->served(new StepNames(null)));
        self::assertLine($before, $moves, 2, self::LEADER);
    }

    /**
     * Nothing hidden: both seats read the moves a spectator reads; the opponent's deck reversed moves nothing; read
     * twice, the same bytes.
     */
    public function test_both_seats_read_the_same_move_and_what_they_do_not_see_does_not_move_it(): void
    {
        $game = self::board();
        [$before, $after] = self::give($game, self::LEADER, 2);
        $fact = new StepFact('give_don', 0);
        $served = json_encode(StepMoves::of($before, $after, $fact)->served(new StepNames(null)));
        foreach ([0, 1] as $viewer) {
            $seen = StepMoves::of($before, $after, $fact)->served(new StepNames($viewer));
            self::assertSame($served, json_encode($seen));
        }
        $data = $game->state->toArray();
        $data['seats'][1]['zones']['deck'] = array_reverse($data['seats'][1]['zones']['deck']);
        [$other, $otherAfter] = self::give(new LiveGame(GameState::fromArray($data)), self::LEADER, 2);
        self::assertSame($served, json_encode(StepMoves::of($other, $otherAfter, $fact)->served(new StepNames(0))));
        self::assertSame($served, json_encode(StepMoves::of($before, $after, $fact)->served(new StepNames(null))));
    }

    /** A fact `give_don` read against two states it does not join stays `partial`, its line an admission. */
    public function test_a_step_the_fact_does_not_explain_stays_partial(): void
    {
        $game = self::board();
        [$before] = self::give($game, self::LEADER, 1);
        $moves = StepMoves::of($before, $before, new StepFact('give_don', 0));

        self::assertTrue($moves->partial);
        $lines = RankLines::of(40, $before, $moves, new StepFact('give_don', 0), ['Player 1', 'Player 2']);
        self::assertSame(['give_don', ['subject' => 'Player 1']], [$lines[0]->key, $lines[0]->params]);
    }

    /**
     * One-piece E5/4.36.1 — the fact `reset_idle_turns` (ADR 0469): no move for any reader, not `partial`, the count
     * served beside it back to zero, and one line `main.reset_idle_turns` naming its seat.
     */
    public function test_the_reset_of_the_count_serves_no_move_and_its_line(): void
    {
        $game = TurnGames::turns(TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA), 4);
        $seat = (int) $game->state->activeSeat;
        $after = ResolveGames::answer($game, 'reset_idle_turns=4', self::referee())->state;
        $fact = new StepFact('reset_idle_turns', $seat);
        $moves = StepMoves::of($game->state, $after, $fact);

        self::assertFalse($moves->partial);
        foreach ([null, 0, 1] as $viewer) {
            self::assertSame([], $moves->served(new StepNames($viewer)));
        }
        self::assertSame([4, 0], [IdleTurns::served($game->state)['turns'], IdleTurns::served($after)['turns']]);
        $lines = RankLines::of(40, $game->state, $moves, $fact, ['Player 1', 'Player 2']);
        self::assertSame(
            [[JournalKey::MainResetIdleTurns->value, $seat, ['subject' => ['Player 1', 'Player 2'][$seat]]]],
            array_map(static fn ($line): array => [$line->key, $line->seat, $line->params], $lines),
        );
    }

    private static function assertLine(GameState $before, StepMoves $moves, int $count, string $card): void
    {
        $lines = RankLines::of(40, $before, $moves, new StepFact('give_don', 0), ['Player 1', 'Player 2']);
        $number = $before->seat(0)->cardsById()[$card]->cardNumber;

        self::assertCount(1, $lines);
        self::assertSame(
            [JournalKey::MainGiveDon->value, 0, ['subject' => 'Player 1', 'count' => $count, 'number' => $number]],
            [$lines[0]->key, $lines[0]->seat, $lines[0]->params],
        );
    }

    /** @return array<string, mixed> */
    private static function don(int $count, string $card): array
    {
        return ['kind' => 'don', 'seat' => 0, 'count' => $count, 'from' => 'active', 'to' => 'given', 'card' => $card];
    }

    private static function board(): LiveGame
    {
        return ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
    }

    /** @return array{GameState, GameState} the state the fact is answered on, and the state it writes */
    private static function give(LiveGame $game, string $card, int $count): array
    {
        $after = ResolveGames::answer($game, sprintf('give_don:%s=%d', $card, $count), self::referee());

        return [$game->state, $after->state];
    }

    /** The state after a fact, its imposed steps taken until `main` is asked again. */
    private static function resumed(GameState $state): LiveGame
    {
        for ($i = 0; $i < 10; ++$i) {
            $step = self::referee()->step($state);
            if (null === $step) {
                break;
            }
            $state = $step->state;
        }

        return new LiveGame($state);
    }

    private static function referee(): Referee
    {
        return SetupGames::referee()->stepwise();
    }
}
