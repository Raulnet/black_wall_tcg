<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredGame;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredPoint;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameEnd;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Tests\Plugin\CyberpunkTCG\Game\Card\Corpus;
use App\Tests\Plugin\CyberpunkTCG\Game\Declared\TurnDeclarations;
use App\Tests\Plugin\CyberpunkTCG\Game\Engine\Setups;
use PHPUnit\Framework\TestCase;

/**
 * {Blocker} in a declared game — cyberpunk E8/2.22, 9.9, 11.28, kit B7: the game of {@see TurnDeclarations}, read
 * from the CardAst of the corpus, where Corpo Security (`s0-m01`, « {Blocker} », never attacking) stands ready on
 * turn 6 when seat 1 attacks Augmented Negotiators (`s0-m04`, spent by its own attack). `baseline` ends every React
 * Step; seat 0 declares `block:s0-m01` before it.
 */
final class DeclaredBlockTest extends TestCase
{
    public function test_the_declared_block_redirects_the_attack_and_the_game_still_ends_and_replays(): void
    {
        $plain = self::game(TurnDeclarations::SEAT_0);
        $asked = $plain->to(DeclaredPoint::request(RequestKind::React, 0, 6));
        $offered = array_map(
            static fn (LegalAction $action): string => $action->id,
            $plain->referee->offer($asked->state)->actions ?? [],
        );
        self::assertContains('block:s0-m01', $offered, '9.9: a ready Unit with {Blocker}');
        self::assertNotContains('block:s0-m04', $offered, 'spent, and already the target (11.28.3.1)');

        $answers = [];
        foreach (TurnDeclarations::SEAT_0 as $answer) { // 9.7: the React Step stays open after a reaction
            array_push($answers, ...('end_react_step' === $answer ? ['block:s0-m01', $answer] : [$answer]));
        }
        $game = self::game($answers);
        $end = $game->to(DeclaredPoint::end());

        $facts = array_map(static fn ($fact): string => $fact->action->id, $end->log->facts);
        self::assertContains('block:s0-m01', $facts);
        self::assertSame([0, GameEnd::SevenGigs], [$end->state->result?->winner, $end->state->result?->cause]);
        $ids = static fn (array $cards): array => array_map(
            static fn (CardInstance $card): string => $card->id,
            $cards,
        );
        self::assertContains('s0-m04', $ids($end->state->seat(0)->cards(ZoneKind::Field)), 'not fought: redirected');
        self::assertContains('s0-m01', $ids($end->state->seat(0)->cards(ZoneKind::Trash)), '9.17: equal powers');
        $again = self::game($answers)->to(DeclaredPoint::end())->state;
        self::assertSame(Setups::json($end->state), Setups::json($again));
        self::assertSame($end->state->toArray(), $end->log->replay($game->referee)->toArray());
    }

    /** @param list<string> $seat0 */
    private static function game(array $seat0): DeclaredGame
    {
        $cards = Corpus::cards();

        return DeclaredGame::of(
            TurnDeclarations::origin(),
            TurnDeclarations::declaration([0 => $seat0]),
            $cards,
            $cards->abilities(),
        );
    }
}
