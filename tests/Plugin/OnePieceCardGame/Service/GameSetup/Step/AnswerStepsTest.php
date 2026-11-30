<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Effect\Readers;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\FieldGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/4.23 — the answer to an effect that asks (`AnswerSteps`, `AnswerLines`): `order_effects`, which none of
 * the seventy games plays, on the arranged End phase of `EffectStepsTest`. What the seventy games say of an answer is
 * `AnswerSurvey`'s, played game by game by `SeventyGamesTest` (task-240, ADR 0468).
 */
final class AnswerStepsTest extends TestCase
{
    /**
     * 8.6.1.1 — the two `[End of Your Turn]` of `EffectStepsTest`: the answer `order_effects` is said in full by no
     * move, and the imposed rank after it serves the effect chosen first.
     */
    public function test_an_order_chosen_serves_no_move_and_its_effect_is_served_where_it_is_taken(): void
    {
        $power = Readers::of(new TrackedCorpus(), new ArtefactFiles())->power;
        $board = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $first] = FieldGames::place($board, 0, 'OP02-049');
        [$game] = FieldGames::place($game, 0, 'EB01-022');
        $game = PlayGames::answer($game, 'end_main_phase');
        for ($answers = 0; 0 === $game->state->activeSeat; ++$answers) {
            self::assertLessThan(20, $answers);
            $ids = PlayGames::ids($game);
            $order = 'resolve_first:' . $first . '=0';
            $game = PlayGames::answer($game, in_array($order, $ids, true) ? $order : $ids[0]);
        }
        $ranks = iterator_to_array(DraftRanks::of($game->log), false);
        foreach ($ranks as $index => [$before, $after, $fact]) {
            if ('order_effects' !== $fact?->kind) {
                continue;
            }
            $moves = StepMoves::of($before, $after, $fact, $power);
            self::assertFalse($moves->partial);
            self::assertSame([], $moves->served(new StepNames(null)));
            [$was, $is] = $ranks[$index + 1];
            $next = array_values(array_filter(
                StepMoves::of($was, $is, null, $power)->served(new StepNames(null)),
                static fn (array $move): bool => 'effect' === $move['kind'],
            ));
            self::assertSame([$first, 'end_of_your_turn'], [$next[0]['card'], $next[0]['window']]);

            return;
        }
        self::fail('No order chosen.');
    }
}
