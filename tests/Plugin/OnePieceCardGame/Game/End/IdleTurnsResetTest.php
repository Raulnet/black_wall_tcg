<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\End;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\End\CountedGestures;
use App\Plugin\OnePieceCardGame\Game\End\IdleTurns;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactApplier;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Policy\CpuAnswers;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyName;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Run\DeckLists;
use App\Plugin\OnePieceCardGame\Game\Run\DraftGame;
use App\Plugin\OnePieceCardGame\Game\Run\GameLimits;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Turn\TurnGames;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/4.36.1 — what ADR 0469 adds to the draw of six turns passed (ADR 0462): an answer to the request of an
 * effect counts in its seat's own turn, an action resets the count once it has begun, and a CPU takes it at the limit
 * only. On real games of the Draft (seed 7, Robin against Koala), and on the three games of the protocol that the draw
 * ended before.
 */
final class IdleTurnsResetTest extends TestCase
{
    private const string TEACH = 'black_teach_sabotee_yp_11_08_2026';
    private const string KAIDO = 'purple_kaido_shimomon_11_12_2026';

    /** Not offered while the count is nil: at the first turn, and once a gesture counted in the turn. */
    public function test_the_reset_is_not_offered_at_a_nil_count(): void
    {
        $game = TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA);
        self::assertSame([1, 0], [$game->state->turn, IdleTurns::passed($game->state)]);
        self::assertSame([], PlayGames::of($game, ActionKind::ResetIdleTurns));

        $game = TurnGames::endMainPhase($game);
        self::assertSame([2, 1], [$game->state->turn, IdleTurns::passed($game->state)]);
        self::assertSame(['reset_idle_turns=1'], self::resets($game));
        $played = PlayGames::playWhatPays(TurnGames::turns($game, 3), 1)['game'];
        self::assertSame([6, 5, 0], [$played->state->turn, $played->state->lastGestureTurn, IdleTurns::passed($played->state)]);
        self::assertSame([], self::resets($played), 'a card played at turn 5 counted: its count is nil again');
    }

    /** Offered, it brings the count back to zero and changes nothing else; the log replays to the same bytes. */
    public function test_offered_it_resets_the_count_and_nothing_else(): void
    {
        $game = TurnGames::turns(TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA), 4);
        self::assertSame([5, 4], [$game->state->turn, IdleTurns::passed($game->state)]);
        self::assertSame(['reset_idle_turns=4'], self::resets($game));

        $reset = PlayGames::answer($game, 'reset_idle_turns=4');
        self::assertSame(SetupGames::bytes($game->state->withLastGestureTurn()), SetupGames::bytes($reset->state));
        self::assertSame([5, 0], [$reset->state->lastGestureTurn, IdleTurns::passed($reset->state)]);
        $facts = $reset->log->facts;
        self::assertSame(FactKind::ResetIdleTurns, end($facts) instanceof Fact ? end($facts)->kind : null);
        self::assertSame([], self::resets($reset), 'the count is nil: no second reset in the turn');
        self::assertSame(SetupGames::bytes($reset->state), SetupGames::bytes(SetupGames::referee()->replay($reset->log)));

        $game = TurnGames::turns($reset, 5);
        self::assertNull($game->state->outcome, 'five turns passed since the reset');
        self::assertSame([10, 4], [$game->state->turn, IdleTurns::passed($game->state)]);
    }

    /**
     * An answer to the request of an effect counts in its seat's own turn — accepted, declined, an order —, and the
     * same answer in the opponent's turn does not (ADR 0469, point 2).
     */
    public function test_an_answer_to_an_effect_counts_in_its_own_turn_only(): void
    {
        $state = TurnGames::turns(TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA), 4)->state;
        $active = (int) $state->activeSeat;
        $rules = new CountedGestures(new class () implements FactApplier {
            public function kinds(): array
            {
                return FactKind::cases();
            }

            public function apply(GameState $state, Fact $fact): GameState
            {
                return $state;
            }
        });
        $marked = [];
        $answers = [['apply', FactKind::RespondToEffect], ['decline', FactKind::RespondToEffect],
            ['e1', FactKind::OrderEffects]];
        foreach ($answers as [$option, $kind]) {
            foreach ([$active, 1 - $active] as $seat) {
                $marked[] = $rules->apply($state, new Fact($seat, $kind, option: $option))->lastGestureTurn;
            }
        }

        self::assertSame([5, 0], [$state->turn, $state->lastGestureTurn]);
        self::assertSame([5, 0, 5, 0, 5, 0], $marked);
    }

    /**
     * A CPU never sees the reset in the offer it draws from, and takes it at once at the limit only: a count of five,
     * the last turn before the draw.
     */
    public function test_a_cpu_takes_the_reset_at_the_limit_only(): void
    {
        $referee = SetupGames::referee();
        $game = TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA);
        $taken = [];
        for ($turn = 1; $turn <= 6; ++$turn) {
            $offer = $referee->offer($game) ?? self::fail('a main request');
            $cpu = CpuAnswers::of($offer) ?? self::fail('a CPU answer');
            $kinds = array_map(static fn (LegalAction $action): ActionKind => $action->kind, $cpu->actions);
            self::assertNotContains(ActionKind::ResetIdleTurns, $kinds);
            $taken[] = CpuAnswers::atTheLimit($offer);
            $game = TurnGames::endMainPhase($game);
        }

        self::assertSame([null, null, null, null, null, 'reset_idle_turns=5'], $taken);
    }

    /**
     * The three games of the protocol the draw ended at turn 6 or 18 (E5/4.36, « Mesures ») are played to a victory:
     * one reset each, at the limit, and no draw.
     */
    public function test_two_cpus_of_the_protocol_no_longer_end_by_idle_turns(): void
    {
        $cards = SetupGames::corpus();
        $lists = new DeckLists();
        $policy = PolicyName::default();
        $games = [[self::TEACH, TurnGames::KOALA, 1], [self::TEACH, TurnGames::KOALA, 10], [self::TEACH, self::KAIDO, 1]];
        foreach ($games as [$first, $second, $seed]) {
            $origin = DraftRules::origin($cards, $seed, $lists->text($first), $lists->text($second));
            $played = DraftGame::create($cards, new ArtefactFiles())
                ->play($origin, [$policy->policy(), $policy->policy()], new GameLimits(200));
            $resets = array_values(array_filter($played->game->log->facts, static fn (Fact $fact): bool
                => FactKind::ResetIdleTurns === $fact->kind));

            self::assertSame('no_life', $played->end->cause, sprintf('%s / %s #%d', $first, $second, $seed));
            $answers = array_map(static fn (Fact $fact): ?string => $fact->answers, $resets);
            self::assertSame(['reset_idle_turns=5'], $answers);
        }
    }

    /** @return list<string> */
    private static function resets(LiveGame $game): array
    {
        return PlayGames::of($game, ActionKind::ResetIdleTurns);
    }
}
