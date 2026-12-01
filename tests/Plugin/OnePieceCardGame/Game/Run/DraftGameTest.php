<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Run;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Fact\FactLog;
use App\Plugin\OnePieceCardGame\Game\Policy\CpuAnswers;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyAnswer;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyChance;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyName;
use App\Plugin\OnePieceCardGame\Game\Policy\SeatPolicy;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;
use App\Plugin\OnePieceCardGame\Game\Run\DraftGame;
use App\Plugin\OnePieceCardGame\Game\Run\DraftResult;
use App\Plugin\OnePieceCardGame\Game\Run\DraftTrace;
use App\Plugin\OnePieceCardGame\Game\Run\EndKind;
use App\Plugin\OnePieceCardGame\Game\Run\GameLimits;
use App\Plugin\OnePieceCardGame\Game\State\EndCause;
use App\Plugin\OnePieceCardGame\Game\State\GameOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateInvariants;
use App\Plugin\OnePieceCardGame\Game\State\StatePolicy;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A game played by `DraftGame` on the real lists: it stops by saying how, it replays from its log alone, the same
 * inputs give the same trace to the byte, and a CPU seat never makes a gesture of the buffer.
 */
final class DraftGameTest extends TestCase
{
    private const string KOALA = 'koala_hand_cream_11_10_2026';
    private const string KAIDO = 'purple_kaido_shimomon_11_12_2026';

    /** @return iterable<string, array{PolicyName}> */
    public static function policies(): iterable
    {
        foreach (PolicyName::drawing() as $name) {
            yield $name->value => [$name];
        }
    }

    #[DataProvider('policies')]
    public function test_a_game_stops_at_the_turn_limit_saying_so_and_replays_from_its_log(PolicyName $name): void
    {
        $result = self::play(5, $name, new GameLimits(8));

        self::assertSame(EndKind::TurnLimit, $result->end->kind);
        self::assertSame(9, $result->game->state->turn);
        self::assertSame(8, $result->turnsPlayed());
        self::assertStringContainsString('limite de 8 tours', $result->end->describe());
        self::assertNull($result->game->state->outcome);
        self::assertTrue($result->game->buffer->isEmpty());
        self::assertSame([], GameStateInvariants::violations($result->game->state));
        // A replay asks no policy: every key but the counter of the policies (ADR 0372, StatePolicy#hors-du-rejeu).
        self::assertSame(
            json_encode(StatePolicy::engine($result->game->state)),
            json_encode(StatePolicy::engine(SetupGames::referee()->replay($result->game->log))),
        );
        self::assertGreaterThan(0, array_sum($result->game->state->policyPicks));
    }

    #[DataProvider('policies')]
    public function test_the_counts_add_up_and_no_gesture_of_the_buffer_was_answered(PolicyName $name): void
    {
        $result = self::play(3, $name, new GameLimits(10));
        $tally = $result->tally;

        self::assertSame($result->game->log->count(), $tally->answers - $tally->bufferAnswers);
        self::assertSame($result->game->log->count(), array_sum($tally->factsPerTurn));
        self::assertGreaterThan(0, $tally->answersByKind['play_card'] ?? 0);
        foreach (CpuAnswers::GESTURES as $gesture) {
            self::assertArrayNotHasKey($gesture->value, $tally->answersByKind);
        }
        $free = self::freePlays($result);
        $byKind = $tally->answersByKind;
        $plays = $byKind['play_card'] ?? 0;
        $fromPlays = $plays - $free + ($byKind['decline_play'] ?? 0);
        // An ACTIVATION whose cost chooses a card or owes DON!! opens the buffer as a paid play does
        // (`Cost/CostGestures`, « du choix au fait »): its `activate_effect` / `counter_event` records no fact, and the
        // cost declined (`choose_nothing`, `decline_cost`) records none either; a cost with one choice only is recorded
        // at once. The log does not say which activation opened, so the activations bound what they add (E4/5.1.2:
        // `OP09-081` « You may trash 1 card from your hand: » is offered in these games once `OP12-081` is read).
        $activations = ($byKind['activate_effect'] ?? 0) + ($byKind['counter_event'] ?? 0);
        $declined = ($byKind['choose_nothing'] ?? 0) + ($byKind['decline_cost'] ?? 0);
        self::assertGreaterThanOrEqual($fromPlays, $tally->bufferAnswers);
        self::assertLessThanOrEqual($fromPlays + $activations + $declined, $tally->bufferAnswers);
        if (0 === $activations) {
            self::assertSame($fromPlays, $tally->bufferAnswers);
        }
        $paidPlays = self::factsOf($result, 'play_card') - $free;
        self::assertGreaterThanOrEqual($paidPlays, $byKind['pay_cost'] ?? 0);
        self::assertLessThanOrEqual($paidPlays + $activations, $byKind['pay_cost'] ?? 0);
    }

    public function test_the_same_inputs_write_the_same_bytes(): void
    {
        $trace = static fn (): string => (new DraftTrace(
            4,
            [PlayGames::BLACK_TEACH, self::KOALA],
            [PolicyName::default(), PolicyName::RandomLegalAction],
            new GameLimits(6),
            self::play(4, PolicyName::default(), new GameLimits(6), PolicyName::RandomLegalAction),
        ))->json();

        self::assertSame($trace(), $trace());
        $data = json_decode($trace(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($data);
        self::assertSame(
            ['seed', 'decks', 'policies', 'limits', 'end', 'counts', 'skippedEffects', 'log', 'final'],
            array_keys($data),
        );
        self::assertIsArray($data['skippedEffects']);
        foreach ($data['skippedEffects'] as $skipped) {
            self::assertIsArray($skipped);
            self::assertSame('skipped', $skipped['status']);
            self::assertContains($skipped['cause'], ['ast', 'moteur']);
            self::assertNotSame('', $skipped['missing']);
        }
        self::assertSame(['not_for_nothing:kind', 'random_legal:action'], $data['policies']);
    }

    public function test_the_answer_limit_stops_a_game_saying_so(): void
    {
        $result = self::play(2, PolicyName::default(), new GameLimits(40, 25));

        self::assertSame(EndKind::AnswerLimit, $result->end->kind);
        self::assertSame(25, $result->tally->answers);
        self::assertStringContainsString('limite de 25 réponses', $result->end->describe());
    }

    /** `GameState::$outcome`, which fiche 2.6 writes, ends the loop with its winner, cause and rule. */
    public function test_an_outcome_ends_the_game_with_its_cause_and_rule(): void
    {
        $origin = SetupGames::origin(1, PlayGames::BLACK_TEACH, self::KOALA)
            ->withOutcome(GameOutcome::victory(1, EndCause::Concession));
        $result = self::draft()->play($origin, [self::policy(), self::policy()], new GameLimits());

        self::assertSame(EndKind::Outcome, $result->end->kind);
        self::assertSame(1, $result->end->winner);
        self::assertSame('1.2.3', $result->end->rule);
        self::assertStringContainsString('le siège 1 gagne', $result->end->describe());
    }

    /**
     * The milestone of E5: a whole game, with no card effect, played from the setup to the defeat (9.2.1.1) under the
     * default policy. Its trace is the same bytes twice, and its log ALONE — read back from the trace — replays to the
     * final state of the trace, winner included, byte for byte.
     */
    public function test_a_game_plays_to_its_defeat_and_its_trace_replays_to_the_same_final_state(): void
    {
        $limits = new GameLimits(200);
        $result = static fn (): DraftResult => self::draft()->play(
            SetupGames::origin(7, self::KOALA, self::KAIDO),
            [self::policy(), self::policy()],
            $limits,
        );
        $trace = static fn (): string => (new DraftTrace(
            7,
            [self::KOALA, self::KAIDO],
            [PolicyName::default(), PolicyName::default()],
            $limits,
            $result(),
        ))->json();
        $played = $result();

        self::assertSame(EndKind::Outcome, $played->end->kind, $played->end->describe());
        self::assertSame('9.2.1.1', $played->end->rule);
        self::assertNotNull($played->game->state->outcome);
        self::assertSame($played->game->state->outcome->winner, $played->end->winner);
        self::assertSame([], GameStateInvariants::violations($played->game->state));
        self::assertSame($trace(), $trace());

        $data = json_decode($trace(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($data);
        $final = GameState::fromArray($data['final']['state']);
        $replayed = SetupGames::referee()->replay(FactLog::fromArray($data['log']));
        self::assertSame(SetupGames::bytes($final), SetupGames::bytes($played->game->state));
        self::assertSame(json_encode(StatePolicy::engine($final)), json_encode(StatePolicy::engine($replayed)));
    }

    /** An action of the offer refused by the referee is a DEFECT: the game stops with the rule, never retries. */
    public function test_a_refused_answer_is_a_defect_of_the_engine_said_with_its_rule(): void
    {
        $liar = new class () implements SeatPolicy {
            public function name(): PolicyName
            {
                return PolicyName::default();
            }

            public function choose(Offer $offer, PolicyChance $chance): PolicyAnswer
            {
                return new PolicyAnswer('not_an_action', $chance);
            }
        };
        $origin = SetupGames::origin(1, PlayGames::BLACK_TEACH, self::KOALA);
        $result = self::draft()->play($origin, [$liar, $liar], new GameLimits());

        self::assertSame(EndKind::Defect, $result->end->kind);
        self::assertSame('5.2.1.5', $result->end->rule);
        self::assertStringContainsString('"not_an_action"', (string) $result->end->reason);
        self::assertSame(0, $result->tally->answers);
    }

    private static function play(
        int $seed,
        PolicyName $name,
        GameLimits $limits,
        ?PolicyName $other = null,
    ): DraftResult {
        $origin = SetupGames::origin($seed, PlayGames::BLACK_TEACH, self::KOALA);

        return self::draft()->play($origin, [$name->policy(), ($other ?? $name)->policy()], $limits);
    }

    private static function draft(): DraftGame
    {
        return DraftGame::create(SetupGames::corpus(), new ArtefactFiles());
    }

    private static function policy(): SeatPolicy
    {
        return PolicyName::default()->policy();
    }

    /** The plays of a zero cost, recorded at once: no payment opened, so no `pay_cost` nor `decline_play` follows. */
    private static function freePlays(DraftResult $result): int
    {
        $free = 0;
        foreach ($result->game->log->facts as $fact) {
            $free += 'play_card' === $fact->kind->value && 0 === $fact->payment->rested ? 1 : 0;
        }

        return $free;
    }

    private static function factsOf(DraftResult $result, string $kind): int
    {
        $count = 0;
        foreach ($result->game->log->facts as $fact) {
            $count += $kind === $fact->kind->value ? 1 : 0;
        }

        return $count;
    }
}
