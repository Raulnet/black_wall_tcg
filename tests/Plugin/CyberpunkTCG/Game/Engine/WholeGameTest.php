<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Engine;

use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;
use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateInvariants;
use App\Tests\Plugin\CyberpunkTCG\Game\Card\Corpus;
use PHPUnit\Framework\TestCase;

/**
 * A whole game, CPU against CPU, in the pure engine — cyberpunk E8/2.10: `baseline` against `baseline` (ADR 0693) on
 * two tracked lists, at a named seed, from the origin to an end, every state holding the invariants. It is the proof
 * of termination the measure of fiche 5.2 extends to the 64 ordered pairs: a game that does not end within
 * `MAX_TURNS` turns throws, naming its pair and its seed, and is a defect to diagnose — never a policy hardened in
 * silence.
 */
final class WholeGameTest extends TestCase
{
    /**
     * The bound, in turns: two decks of a 40-card main deck draw one card per turn each (8.6.4), so an empty deck ends
     * any game by turn 90 or so (8.6.4.1, 1.14); twice that is a defect, not a long game.
     */
    private const int MAX_TURNS = 200;

    private const int SEED = 2026;

    public function test_baseline_against_baseline_plays_a_whole_game_to_an_end_and_replays_it_to_the_byte(): void
    {
        $origin = Setups::origin('gig_control_ggy.txt', 'hanako_control_bbg.txt', self::SEED);
        $referee = Referee::for($origin, null, Corpus::cards());

        [$end, $log, $answers] = self::play($referee, $origin, 'gig_control_ggy against hanako_control_bbg');

        self::assertSame(['winner' => 1, 'cause' => 'seven_gigs'], $end->result?->toArray());
        self::assertSame(12, $end->turn, 'the turn the game ended on');
        self::assertSame(108, $answers, 'the answers of both seats, the setup included');
        self::assertNull($referee->advance($end), 'no step after the end');
        self::assertNull($referee->offer($end), 'nothing asked after the end');
        self::assertSame(
            json_encode($end->toArray()),
            json_encode($log->replay($referee)->toArray()),
            'the game replays from its facts, dice included (ADR 0688)',
        );
    }

    /** @return array{0: GameState, 1: FactLog, 2: int} the state at the end, the facts, the answers given */
    private static function play(Referee $referee, GameState $state, string $pair): array
    {
        $log = new FactLog($state);
        $profile = CpuBehaviour::Baseline->profile();
        while (null === $state->result) {
            if ($state->turn > self::MAX_TURNS) {
                self::fail(sprintf('%s, seed %d: no end after %d turns.', $pair, self::SEED, self::MAX_TURNS));
            }
            $step = $referee->advance($state);
            if (null !== $step) {
                $state = self::holding($step->state);
                continue;
            }
            $offer = $referee->offer($state) ?? self::fail('Nothing asked, no step, no end: the engine stalls.');
            $answer = $referee->answer($state, $offer->request->seat, $profile->answer($offer)->actionId);
            $fact = $answer->fact ?? self::fail('baseline answered off its offer: ' . $answer->verdict->reason);
            $log = $log->append($fact);
            $state = self::holding($answer->state);
        }

        return [$state, $log, $log->count()];
    }

    private static function holding(GameState $state): GameState
    {
        self::assertSame([], GameStateInvariants::violations($state), 'turn ' . $state->turn);

        return $state;
    }
}
