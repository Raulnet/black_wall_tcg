<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\End;

use App\Plugin\OnePieceCardGame\Game\End\IdleTurns;
use App\Plugin\OnePieceCardGame\Game\End\RuleProcessing;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\State\EndCause;
use App\Plugin\OnePieceCardGame\Game\State\GameResult;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Phase;
use App\Plugin\OnePieceCardGame\Game\Turn\EndPhase;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Turn\TurnGames;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/4.36 — the draw of six turns passed in a row, three by each player (ADR 0462), and what counts
 * (ADR 0463): a card played, an attack declared, an effect activated; a common count, back to zero at the first
 * gesture that counts. On real games of the Draft (seed 7, Robin against Koala), played by the referee; the six games
 * of `TurnTest` play the draw on every pair.
 */
final class IdleTurnsTest extends TestCase
{
    /**
     * A card played at the fifth turn brings the count back to zero: the turns before it are forgotten, and the draw
     * comes only after six more turns passed, at the end of the eleventh. The log replays to it.
     */
    public function test_a_gesture_at_the_fifth_turn_brings_the_count_back_to_zero(): void
    {
        $game = TurnGames::turns(TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA), 4);
        self::assertSame([5, 4], [$game->state->turn, IdleTurns::passed($game->state)]);
        $plays = PlayGames::playWhatPays($game, 1);
        $game = $plays['game'];
        self::assertGreaterThan(0, $plays['turns'][0]['plays'], 'the seat asked at turn 5 plays a card');
        self::assertSame([6, 5, 0], [$game->state->turn, $game->state->lastGestureTurn, IdleTurns::passed($game->state)]);

        $game = TurnGames::turns($game, 5);
        self::assertNull($game->state->outcome, 'five turns passed since the gesture');
        self::assertSame([11, 5], [$game->state->turn, IdleTurns::passed($game->state)]);
        $game = TurnGames::endMainPhase($game);

        self::assertSame(GameResult::Draw, $game->state->outcome?->result);
        self::assertSame(EndCause::IdleTurns, $game->state->outcome->cause);
        self::assertSame(11, $game->state->turn);
        self::assertSame(SetupGames::bytes($game->state), SetupGames::bytes(SetupGames::referee()->replay($game->log)));
    }

    /**
     * Giving DON!! alone is no gesture that counts (ADR 0463, point 1): six turns in which the seat asked gives one
     * DON!! to its Leader, then ends its phase, are a draw.
     */
    public function test_giving_don_alone_does_not_count(): void
    {
        $game = TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA);
        for ($turn = 1; $turn <= IdleTurns::LIMIT; ++$turn) {
            $seat = $game->state->activeSeat;
            $game = ResolveGames::answer($game, sprintf('give_don:s%d-c00=1', $seat));
            self::assertSame(0, $game->state->lastGestureTurn);
            $game = TurnGames::endMainPhase($game);
        }

        self::assertSame(EndCause::IdleTurns, $game->state->outcome?->cause);
        self::assertSame(6, $game->state->turn);
    }

    /**
     * The count is common: a seat that makes a gesture in each of its turns — held here, the state arranged — keeps
     * it at one at most, however long its opponent passes; one seat passing never ends the game by this rule.
     */
    public function test_one_seat_passing_alone_never_ends_the_game(): void
    {
        $game = TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA);
        $first = $game->state->firstPlayer;
        for ($turn = 1; $turn <= 30; ++$turn) {
            if ($first === $game->state->activeSeat) {
                $game = TurnGames::held($game);
            }
            self::assertLessThanOrEqual(1, IdleTurns::passed($game->state));
            $game = TurnGames::endMainPhase($game);
            self::assertNull($game->state->outcome, sprintf('turn %d', $turn));
        }
        self::assertSame(31, $game->state->turn);
    }

    /**
     * A defeat comes first. At the End phase of the sixth turn passed, a deck emptied meanwhile (arranged) is read by
     * the rule processing (9.1.2), run before every step: its owner loses by `deck_out`, the platform's draw is never
     * read. The same state with its deck is the draw, by the End phase.
     */
    public function test_a_defeat_of_the_same_step_comes_before_the_draw(): void
    {
        $referee = SetupGames::referee()->stepwise();
        $game = TurnGames::turns(TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA), 5);
        $ending = ResolveGames::answer($game, 'end_main_phase', $referee);
        self::assertSame([6, Phase::End, null], [$ending->state->turn, $ending->state->phase, $ending->state->pending]);
        self::assertTrue(IdleTurns::endsTheGame($ending->state));

        $drawn = $referee->step($ending->state);
        self::assertInstanceOf(EndPhase::class, $drawn?->procedure);
        self::assertSame(EndCause::IdleTurns, $drawn->state->outcome?->cause);

        $empty = self::withoutDeck($ending, 1);
        $lost = $referee->step($empty);
        self::assertInstanceOf(RuleProcessing::class, $lost?->procedure);
        self::assertSame(GameResult::Victory, $lost->state->outcome?->result);
        self::assertSame([0, EndCause::EmptyDeck], [$lost->state->outcome->winner, $lost->state->outcome->causes[1]]);
        self::assertNull($referee->step($lost->state), 'the game is over: nothing else is read');
    }

    /**
     * What counts: the gestures of the seat whose turn it is — the three of ADR 0463, an answer to an effect and the
     * reset of ADR 0469; nothing of the other seat, no DON!! given, no discard imposed.
     */
    public function test_only_the_gestures_of_the_active_seat_count(): void
    {
        $state = TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA)->state;
        $active = (int) $state->activeSeat;
        $counted = [];
        foreach (FactKind::cases() as $kind) {
            foreach ([$active, 1 - $active] as $seat) {
                $fact = new Fact($seat, $kind, option: $kind->options()[0] ?? null, count: FactKind::GiveDon === $kind ? 1 : null);
                if (IdleTurns::counts($state, $fact)) {
                    $counted[] = $kind->value . '@' . ($seat === $active ? 'active' : 'other');
                }
            }
        }

        self::assertSame(['play_card@active', 'activate_effect@active', 'declare_attack@active',
            'respond_to_effect@active', 'order_effects@active', 'reset_idle_turns@active'], $counted);
    }

    /** The count served, the same for both seats: its turns and their limit, each seat's share and its limit. */
    public function test_the_count_is_served_with_each_seat_s_share(): void
    {
        $game = TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA);
        $first = (int) $game->state->firstPlayer;
        self::assertSame(['turns' => 0, 'limit' => 6, 'seats' => [0, 0], 'seatLimit' => 3], IdleTurns::served(
            SetupGames::started(7, TurnGames::ROBIN, TurnGames::KOALA)->state,
        ), 'before the first turn');
        $shares = [];
        for ($turn = 1; $turn <= 5; ++$turn) {
            $shares[] = IdleTurns::served($game->state)['seats'][$first];
            $game = TurnGames::endMainPhase($game);
        }
        self::assertSame([0, 1, 1, 2, 2], $shares, 'the first player\'s share: its turns 1, 3 and 5 not yet ended');
        $served = IdleTurns::served($game->state);
        self::assertSame(5, $served['turns']);
        self::assertSame(3, $served['seats'][$first]);
        self::assertSame(2, $served['seats'][1 - $first]);
    }

    private static function withoutDeck(LiveGame $game, int $seat): GameState
    {
        return PlayGames::arranged($game, $seat, static function (array $data): array {
            $data['zones']['trash'] = [...$data['zones']['trash'], ...$data['zones']['deck']];
            $data['zones']['deck'] = [];

            return $data;
        })->state;
    }
}
