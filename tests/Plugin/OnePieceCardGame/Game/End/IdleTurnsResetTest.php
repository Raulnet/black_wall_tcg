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
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyAnswer;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyChance;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyName;
use App\Plugin\OnePieceCardGame\Game\Policy\SeatPolicy;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;
use App\Plugin\OnePieceCardGame\Game\Run\DeckLists;
use App\Plugin\OnePieceCardGame\Game\Run\DraftGame;
use App\Plugin\OnePieceCardGame\Game\Run\GameLimits;
use App\Plugin\OnePieceCardGame\Game\State\EndCause;
use App\Plugin\OnePieceCardGame\Game\State\GameResult;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\StatePolicy;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceCpuAnswer;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Turn\TurnGames;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/4.36.1 — what ADR 0469 adds to the draw of six turns passed (ADR 0462): an answer to the request of an
 * effect counts in its seat's own turn, an action resets the count once it has begun, and a CPU takes it at the limit
 * only — and, since E5/4.36.2 (ADR 0481), only against a CPU, under the bare identifier `reset_idle_turns`.
 * On real games of the Draft (seed 7, Robin against Koala), and on the three games of the protocol that the draw
 * ended before.
 */
final class IdleTurnsResetTest extends TestCase
{
    private const string TEACH = 'black_teach_sabotee_yp_11_08_2026';
    private const string KAIDO = 'purple_kaido_shimomon_11_12_2026';
    private const string ROBIN = 'robin_dalen_11_12_2026';

    /** Not offered while the count is nil: at the first turn, and once a gesture counted in the turn. */
    public function test_the_reset_is_not_offered_at_a_nil_count(): void
    {
        $game = TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA);
        self::assertSame([1, 0], [$game->state->turn, IdleTurns::passed($game->state)]);
        self::assertSame([], PlayGames::of($game, ActionKind::ResetIdleTurns));

        $game = TurnGames::endMainPhase($game);
        self::assertSame([2, 1], [$game->state->turn, IdleTurns::passed($game->state)]);
        self::assertSame(['reset_idle_turns'], self::resets($game));
        $played = PlayGames::playWhatPays(TurnGames::turns($game, 3), 1)['game'];
        self::assertSame([6, 5, 0], [$played->state->turn, $played->state->lastGestureTurn, IdleTurns::passed($played->state)]);
        self::assertSame([], self::resets($played), 'a card played at turn 5 counted: its count is nil again');
    }

    /** Offered, it brings the count back to zero and changes nothing else; the log replays to the same bytes. */
    public function test_offered_it_resets_the_count_and_nothing_else(): void
    {
        $game = TurnGames::turns(TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA), 4);
        self::assertSame([5, 4], [$game->state->turn, IdleTurns::passed($game->state)]);
        self::assertSame(['reset_idle_turns'], self::resets($game));

        $reset = PlayGames::answer($game, 'reset_idle_turns');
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
        $human = [];
        for ($turn = 1; $turn <= 6; ++$turn) {
            $offer = $referee->offer($game) ?? self::fail('a main request');
            $cpu = CpuAnswers::of($offer) ?? self::fail('a CPU answer');
            $kinds = array_map(static fn (LegalAction $action): ActionKind => $action->kind, $cpu->actions);
            self::assertNotContains(ActionKind::ResetIdleTurns, $kinds);
            $passed = IdleTurns::passed($game->state);
            $taken[] = CpuAnswers::atTheLimit($offer, $passed, true);
            $human[] = CpuAnswers::atTheLimit($offer, $passed, false);
            $game = TurnGames::endMainPhase($game);
        }

        self::assertSame([null, null, null, null, null, 'reset_idle_turns'], $taken);
        self::assertSame([null, null, null, null, null, null], $human, 'facing a human, never (ADR 0481, point 2)');
    }

    /**
     * Three games of the protocol that reach the limit are played to a victory: one reset each, at the limit, and no
     * draw. They were the three the draw ended at turn 6 or 18 (E5/4.36, « Mesures ») until one-piece E5/4.24.1 moved
     * the CPU's draws (`decline_cost`): those no longer reach the limit, these three do.
     */
    public function test_two_cpus_of_the_protocol_no_longer_end_by_idle_turns(): void
    {
        $cards = SetupGames::corpus();
        $lists = new DeckLists();
        $policy = PolicyName::default();
        $games = [[self::TEACH, TurnGames::KOALA, 5], [self::TEACH, self::KAIDO, 6], [self::TEACH, self::ROBIN, 5]];
        foreach ($games as [$first, $second, $seed]) {
            $origin = DraftRules::origin($cards, $seed, $lists->text($first), $lists->text($second));
            $played = DraftGame::create($cards, new ArtefactFiles())
                ->play($origin, [$policy->policy(), $policy->policy()], new GameLimits(200));
            $resets = array_values(array_filter($played->game->log->facts, static fn (Fact $fact): bool
                => FactKind::ResetIdleTurns === $fact->kind));

            self::assertSame('no_life', $played->end->cause, sprintf('%s / %s #%d', $first, $second, $seed));
            $answers = array_map(static fn (Fact $fact): ?string => $fact->answers, $resets);
            self::assertSame(['reset_idle_turns'], $answers);
        }
    }

    /**
     * One-piece E5/4.36.2 — the action is served under the bare identifier, with no value (ADR 0481, point 3): the
     * count is read in the state; the identifier of the count, `reset_idle_turns=4`, is refused as any unknown one.
     */
    public function test_the_action_is_served_bare_and_the_counted_identifier_is_refused(): void
    {
        $game = TurnGames::turns(TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA), 4);
        $offer = SetupGames::referee()->offer($game) ?? self::fail('a main request');
        $served = array_values(array_filter($offer->actions, static fn (LegalAction $action): bool
            => ActionKind::ResetIdleTurns === $action->kind));
        self::assertSame([[
            'id' => 'reset_idle_turns',
            'kind' => 'reset_idle_turns',
            'label' => ActionKind::ResetIdleTurns->label(),
            'designates' => [],
            'value' => null,
        ]], array_map(static fn (LegalAction $action): array => $action->toArray(), $served));
        $count = ['turns' => 4, 'limit' => 6, 'seats' => [2, 2], 'seatLimit' => 3];
        self::assertSame($count, IdleTurns::served($game->state), 'the count, read in the state');

        $ruling = SetupGames::referee()->answer($game, $offer->request->seat, 'reset_idle_turns=4');
        self::assertNull($ruling->verdict->action);
        self::assertSame('"reset_idle_turns=4" is not a legal action of the `main` request.', $ruling->verdict->reason);
        self::assertSame($game, $ruling->game, 'nothing recorded');
    }

    /**
     * One-piece E5/4.36.2 — a CPU facing a human who passes their turns does not reset the count, and the game ends
     * drawn at the sixth turn passed (ADR 0481, point 2); the same CPU facing a CPU takes the reset at the limit. The
     * CPU answers through the session's own path (`OnePieceCpuAnswer`), its policy a test one that only ends its Main
     * phase; the human seat only ends its Main phase.
     */
    public function test_a_cpu_facing_a_human_who_passes_lets_the_game_end_drawn(): void
    {
        foreach ([false, true] as $againstCpu) {
            $game = TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA);
            $cpu = 1 - (int) $game->state->activeSeat;
            $answers = [];
            while (null === $game->state->outcome && $game->state->turn <= 7) {
                if ($cpu !== $game->state->activeSeat) {
                    $game = TurnGames::endMainPhase($game);
                    continue;
                }
                $offer = SetupGames::referee()->offer($game) ?? self::fail('a main request');
                $chance = StatePolicy::chance($game->state, $cpu);
                $referee = SetupGames::referee();
                $decision = OnePieceCpuAnswer::answer($referee, $game, $offer, self::passing(), $chance, $againstCpu);
                $answers = [...$answers, ...$decision->answers];
                $game = $decision->game;
            }

            if ($againstCpu) {
                self::assertNull($game->state->outcome, 'facing a CPU, the reset saves the game');
                self::assertContains('reset_idle_turns', $answers);
                continue;
            }
            self::assertSame([6, GameResult::Draw, EndCause::IdleTurns], [
                $game->state->turn, $game->state->outcome?->result, $game->state->outcome?->cause,
            ]);
            self::assertNotContains('reset_idle_turns', $answers);
            self::assertSame(['end_main_phase', 'end_main_phase', 'end_main_phase'], $answers);
        }
    }

    /** A CPU policy of a test: it only ends its Main phase (ADR 0065 — the engine only offers). */
    private static function passing(): SeatPolicy
    {
        return new class () implements SeatPolicy {
            public function name(): PolicyName
            {
                return PolicyName::default();
            }

            public function choose(Offer $offer, PolicyChance $chance): PolicyAnswer
            {
                return new PolicyAnswer('end_main_phase', $chance);
            }
        };
    }

    /** @return list<string> */
    private static function resets(LiveGame $game): array
    {
        return PlayGames::of($game, ActionKind::ResetIdleTurns);
    }
}
