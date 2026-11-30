<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalKey;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\RequestSteps;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepFact;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\FieldGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/4.14 — the fact `block` as a pure function of two states (`BlockSteps`), on a real game of the Draft
 * played by the stepwise referee to turn five: Robin's Leader attacks Kaido's, seat 1 holds a [Blocker]. A blocker
 * serves `rest` then `attack`, « Ne pas bloquer » serves no move, each with its line; every reader reads the same
 * moves; the ranks of an `[On Block]` effect that follow stay `partial`.
 */
final class BlockStepsTest extends TestCase
{
    /** « Yamato », [Blocker], no other effect. */
    private const string YAMATO = 'OP17-074';
    /** « [Blocker] / [On Block] Rest up to 1 of your opponent's Characters with a cost of 4 or less » (3.6.18). */
    private const string ON_BLOCK = 'OP05-036';

    public function test_a_blocker_serves_rest_then_attack_for_every_reader(): void
    {
        [$asked, $blocker] = self::asked(self::YAMATO);
        $blocked = ResolveGames::answer($asked, 'block:' . $blocker, self::referee());
        $moves = StepMoves::of($asked->state, $blocked->state, self::fact());

        self::assertFalse($moves->partial);
        foreach ([null, 0, 1] as $viewer) {
            self::assertSame([
                ['kind' => 'rest', 'seat' => 1, 'cards' => [$blocker]],
                ['kind' => 'attack', 'attacker' => 's0-c00', 'target' => $blocker],
            ], $moves->served(new StepNames($viewer)), (string) $viewer);
        }
        $lines = RankLines::of(40, $asked->state, $moves, self::fact(), ['Player 1', 'Player 2']);
        self::assertCount(1, $lines);
        self::assertSame(
            [JournalKey::BattleBlock->value, 1, ['subject' => 'Player 2', 'number' => self::YAMATO]],
            [$lines[0]->key, $lines[0]->seat, $lines[0]->params],
        );
    }

    public function test_no_block_serves_no_move_and_its_line(): void
    {
        [$asked] = self::asked(self::YAMATO);
        $declined = ResolveGames::answer($asked, 'no_block', self::referee());
        $moves = StepMoves::of($asked->state, $declined->state, self::fact());

        self::assertFalse($moves->partial);
        self::assertSame([], $moves->served(new StepNames(0)));
        $lines = RankLines::of(40, $asked->state, $moves, self::fact(), ['Player 1', 'Player 2']);
        self::assertSame(
            [JournalKey::BattleNoBlock->value, 1, ['subject' => 'Player 2']],
            [$lines[0]->key, $lines[0]->seat, $lines[0]->params],
        );
    }

    /** A reading is pure; a blocker the state leaves active is not what the moves say: `partial`, the admission. */
    public function test_the_moves_are_pure_and_a_state_they_do_not_reach_is_partial(): void
    {
        [$asked, $blocker] = self::asked(self::YAMATO);
        $blocked = ResolveGames::answer($asked, 'block:' . $blocker, self::referee());
        foreach ([null, 0, 1] as $viewer) {
            $again = StepMoves::of(
                GameState::fromArray($asked->state->toArray()),
                GameState::fromArray($blocked->state->toArray()),
                self::fact(),
            );
            self::assertSame(
                json_encode(StepMoves::of($asked->state, $blocked->state, self::fact())
                    ->served(new StepNames($viewer))),
                json_encode($again->served(new StepNames($viewer))),
            );
        }

        $wrong = $blocked->state->toArray();
        foreach ($wrong['seats'][1]['zones']['character'] as $index => $card) {
            if ($blocker === $card['id']) {
                $wrong['seats'][1]['zones']['character'][$index]['state'] = 'active';
            }
        }
        $partial = StepMoves::of($asked->state, GameState::fromArray($wrong), self::fact());
        self::assertTrue($partial->partial, 'the blocker not rested');
        $lines = RankLines::of(40, $asked->state, $partial, self::fact(), ['Player 1', 'Player 2']);
        self::assertSame(['block', null], [$lines[0]->key, $lines[0]->params['number'] ?? null]);
    }

    /**
     * An `[On Block]` card blocks: the block itself serves its two moves; the ranks of its effect that follow — until
     * its target is asked — stay `partial`, but the one that only poses the next request (8.6), served by an empty
     * list (E5/5.2.1, `RequestSteps`); `battle.blocked` served as the state has it.
     */
    public function test_the_ranks_of_an_on_block_effect_stay_partial(): void
    {
        [$asked, $blocker] = self::asked(self::ON_BLOCK);
        [$asked] = FieldGames::place($asked, 0, self::YAMATO); // a cost 3 Character the effect may rest
        $blocked = ResolveGames::answer($asked, 'block:' . $blocker, self::referee());
        self::assertFalse(StepMoves::of($asked->state, $blocked->state, self::fact())->partial);

        $state = $blocked->state;
        for ($ranks = 0; RequestKind::Target !== $state->pending?->kind; ++$ranks) {
            $next = self::referee()->step($state);
            self::assertNotNull($next, 'the [On Block] asks its target');
            $moves = StepMoves::of($state, $next->state, null);
            $alone = [] === RequestSteps::imposed($state, $next->state);
            self::assertSame(!$alone, $moves->partial, $next->procedure->rule());
            self::assertTrue(!$alone || [] === $moves->moves, $next->procedure->rule());
            $state = $next->state;
        }
        self::assertGreaterThan(0, $ranks);
        self::assertTrue($state->battle?->blocked);
    }

    /**
     * Robin's Leader attacks Kaido's, `$number` placed in seat 1's Character area: the steps of the referee taken to
     * the `block` request, Kaido's leader action declined (ADR 0251).
     *
     * @return array{LiveGame, string} the game asked `block`, the blocker
     */
    private static function asked(string $number): array
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $blocker] = FieldGames::place($game, 1, $number);
        $declared = ResolveGames::answer($game, 'declare_attack:s0-c00', self::referee());
        $game = ResolveGames::answer($declared, 'attack_target:s1-c00', self::referee());
        for ($steps = 0; RequestKind::Block !== $game->state->pending?->kind; ++$steps) {
            self::assertLessThan(40, $steps, 'the block is asked');
            if (RequestKind::Choice === $game->state->pending?->kind) {
                $game = ResolveGames::answer($game, 'decline_effect', self::referee());
                continue;
            }
            $next = self::referee()->step($game->state);
            self::assertNotNull($next, 'a step towards the block');
            $game = new LiveGame($next->state);
        }

        return [$game, $blocker];
    }

    private static function fact(): StepFact
    {
        return new StepFact('block', 1);
    }

    private static function referee(): Referee
    {
        return SetupGames::referee()->stepwise();
    }
}
