<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceEffectRequest;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\FieldGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/4.23 — what `awaiting` adds to the request of an effect (`OnePieceEffectRequest`): the effects of an
 * `order` request as its `entries`, each with its text (the two `[End of Your Turn]` of `EffectStepsTest`, no game of
 * the Draft plays an order). What the requests of the seventy games serve is `EffectRequestSurvey`'s, played game by
 * game by `SeventyGamesTest` (task-240, ADR 0468).
 */
final class OnePieceEffectRequestTest extends TestCase
{
    public function test_an_order_serves_the_effects_to_order_with_their_text(): void
    {
        $board = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $first] = FieldGames::place($board, 0, 'OP02-049');
        [$game, $second] = FieldGames::place($game, 0, 'EB01-022');
        $game = PlayGames::answer($game, 'end_main_phase');
        for ($answers = 0; RequestKind::Order !== PlayGames::kind($game); ++$answers) {
            self::assertLessThan(20, $answers);
            $game = PlayGames::answer($game, PlayGames::ids($game)[0]);
        }
        $offer = self::offer($game);
        $served = (new OnePieceEffectRequest(new ArtefactFiles()))
            ->served($offer->request->toArray(), $offer, $game->state, 0);

        self::assertSame([null, false, false, []], [$served['source'], $served['upTo'], $served['declinable'],
            $served['zones']]);
        $texts = new ArtefactFiles();
        $expected = [];
        foreach ($offer->actions as $action) {
            $number = $action->designates[0] === $first ? 'OP02-049' : 'EB01-022';
            $effect = $texts->effects($number)[(int) $action->value];
            $expected[] = ['card' => $action->designates[0], 'effect' => $effect->id(),
                'text' => $effect->node->node('source')?->string('text')];
        }
        self::assertSame($expected, $served['entries']);
        self::assertEqualsCanonicalizing([$first, $second], array_column($served['entries'], 'card'));
        self::assertStringContainsString('[End of Your Turn]', (string) $served['entries'][0]['text']);
    }

    private static function offer(LiveGame $game): Offer
    {
        $offer = SetupGames::referee()->offer($game);
        self::assertNotNull($offer);

        return $offer;
    }
}
