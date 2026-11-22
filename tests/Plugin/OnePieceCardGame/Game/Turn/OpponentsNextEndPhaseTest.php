<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Turn;

use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\StateResolution;
use App\Tests\Plugin\OnePieceCardGame\Game\Cost\CostGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.16, ADR 0300 — « until the end of your opponent's next End Phase » produced during the OPPONENT's turn is
 * no longer skipped: it ends at the first End phase of an opponent's turn that comes, that of the turn in progress
 * (reading A), at 6.6.1.3. OP16-032 « [On Play] Up to 1 of your opponent's Characters other than [Monkey.D.Luffy]
 * cannot be rested until the end of your opponent's next End Phase. », its window opened for the non-active seat.
 */
final class OpponentsNextEndPhaseTest extends TestCase
{
    public function test_produced_during_the_opponent_s_turn_it_ends_at_that_turn_s_end_phase(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::ROBIN);
        $active = (int) $game->state->activeSeat;
        $other = 1 - $active;
        [$game, $target] = CostGames::onField($game, $active, 'EB04-018');
        [$game, $card] = CostGames::onField($game, $other, 'OP16-032');
        $turn = $game->state->turn;
        $opened = StateResolution::replaced(
            $game->state->withPending(null),
            $game->state->resolution->queued(new QueuedEffect($other, $card, 'OP16-032', 't1', 'on_play')),
        );
        $asked = SetupGames::referee()->start($opened);
        self::assertSame(
            [RequestKind::Target, $other],
            [$asked->state->pending?->kind, $asked->state->pending?->seat],
            'not skipped: the player chooses',
        );

        $done = ResolveGames::answer($asked, 'choose_target:' . $target);

        $effect = $done->state->effects->toArray()[0] ?? [];
        self::assertSame([[$target], 'until_end_of_opponents_next_end_phase', $other], [$effect['cards'] ?? null,
            $effect['until'] ?? null, $effect['seat'] ?? null]);
        $skipped = array_filter(
            $done->state->resolution->outcomes,
            static fn (EffectOutcome $outcome): bool => EffectOutcome::SKIPPED === $outcome->status,
        );
        self::assertSame([], $skipped);

        $next = ResolveGames::answer($done, 'end_main_phase');

        self::assertSame($turn + 1, $next->state->turn, 'the End phase of the turn in progress has passed');
        self::assertSame([], $next->state->effects->toArray(), 'it ended there (6.6.1.3), not a turn later');
    }
}
