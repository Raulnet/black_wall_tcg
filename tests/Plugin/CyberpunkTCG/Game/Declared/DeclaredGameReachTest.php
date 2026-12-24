<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Declared;

use App\Plugin\CyberpunkTCG\Game\Declared\Declaration;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclarationRefused;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredAnswers;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredGame;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredStop;
use App\Plugin\CyberpunkTCG\Game\Fact\Fact;
use App\Plugin\CyberpunkTCG\Game\Fact\FactLog;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Tests\Plugin\CyberpunkTCG\Game\Engine\Setups;
use PHPUnit\Framework\TestCase;

/**
 * A declared game followed to a point, and its declaration resumed there — cyberpunk E8/4.5: what a game copied at a
 * point has already answered, taken off, so that it answers next what it would have answered had it never stopped.
 */
final class DeclaredGameReachTest extends TestCase
{
    public function test_the_facts_up_to_a_point_are_those_the_declaration_plays_to_reach_it(): void
    {
        $game = DeclaredGame::of(self::origin(), self::declaration());
        $mulligan = DeclaredGame::of(self::origin(), self::declaration([['go_first'], ['keep_hand']]))->start();
        self::assertSame(DeclaredStop::Waiting, $mulligan->stop);

        $log = $game->reach($mulligan->state);

        self::assertSame([[0, 'go_first']], array_map(
            static fn (Fact $fact): array => [$fact->seat, $fact->action->id],
            $log->facts,
        ));
        self::assertSame(0, $game->reach(self::origin())->count(), 'the origin is reached before anything');
    }

    public function test_a_declaration_resumed_at_a_point_answers_next_what_comes_after_it(): void
    {
        $game = DeclaredGame::of(self::origin(), self::declaration());
        $point = DeclaredGame::of(self::origin(), self::declaration([['go_first'], ['keep_hand']]))->start()->state;

        $resumed = self::declaration()->resumedAfter($game->reach($point));

        self::assertSame([['keep_hand'], ['keep_hand']], $resumed->answers);
        self::assertSame(self::declaration()->toArray()['decks'], $resumed->toArray()['decks']);
        $empty = new FactLog(self::origin());
        self::assertSame('keep_hand', (new DeclaredAnswers($resumed))->next($empty, 0));
        $whole = DeclaredGame::of(self::origin(), self::declaration())->start();
        $fromPoint = DeclaredGame::of(self::origin(), $resumed)->play($empty, $point);
        self::assertSame(DeclaredStop::Waiting, $fromPoint->stop, 'the roll in of turn 1 is not declared (E8/2.6)');
        self::assertSame(Setups::json($whole->state), Setups::json($fromPoint->state));
    }

    public function test_a_point_the_declaration_does_not_pass_through_is_refused(): void
    {
        $other = DeclaredGame::of(self::origin(), Declaration::of([[3, 18]]))->start()->state;

        $this->expectException(DeclarationRefused::class);
        $this->expectExceptionMessage('does not pass through this point');
        DeclaredGame::of(self::origin(), self::declaration())->reach($other);
    }

    private static function origin(): GameState
    {
        return Setups::origin('gig_control_ggy.txt', 'hanako_control_bbg.txt', null);
    }

    /** @param array{0?: list<string>, 1?: list<string>} $answers */
    private static function declaration(array $answers = [['go_first', 'keep_hand'], ['keep_hand']]): Declaration
    {
        return Declaration::of([[14, 9]], $answers, [['corpo-security', 'maxtac-av'], []]);
    }
}
