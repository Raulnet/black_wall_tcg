<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceEffectRequest;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceHiddenCards;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\FieldGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step\DraftRanks;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/4.23 — what `awaiting` adds to the request of an effect (`OnePieceEffectRequest`): the effects of an
 * `order` request as its `entries`, each with its text (the two `[End of Your Turn]` of `EffectStepsTest`, no game of
 * the Draft plays an order); on the requests of the seventy games, `upTo` and `declinable` read on the offer, `zones`
 * one box per arrangement, the source the effect resolving — by its place to a seat that does not see it; a request
 * that is not an effect's served as it was.
 */
final class OnePieceEffectRequestTest extends TestCase
{
    /** @var list<array{GameState, Offer}>|null */
    private static ?array $census = null;

    /** The census holds states of seventy games: released once the class is done, the suite runs in one process. */
    public static function tearDownAfterClass(): void
    {
        self::$census = null;
    }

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
        $served = self::request()->served($offer->request->toArray(), $offer, $game->state, 0);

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

    public function test_the_requests_of_the_seventy_games_say_their_ceiling_their_refusal_and_their_boxes(): void
    {
        [$seen, $request] = [[], self::request()];
        foreach (self::census() as [$after, $offer]) {
            $served = $request->served($offer->request->toArray(), $offer, $after, $offer->request->seat);
            $declines = array_filter($offer->actions, static fn ($action): bool => $action->kind->declines());
            self::assertSame([] !== $declines, $served['declinable']);
            self::assertCount(count($offer->arrangements), $served['zones']);
            if (null === $after->resolution->knockOut && 'asked' !== $after->battle?->replacement) {
                self::assertSame($after->resolution->current?->effect->card, $served['source']['card'] ?? null);
            }
            $seen[$offer->request->kind->value . ($served['upTo'] ? ' up to' : '')] = true;
        }
        ksort($seen);
        self::assertSame(['choice', 'target', 'target up to'], array_keys($seen));
    }

    public function test_a_source_the_reader_does_not_see_is_its_place_and_another_request_is_served_as_it_was(): void
    {
        foreach (self::census() as [$after, $offer]) {
            $plain = $offer->request->toArray();
            $card = $after->resolution->current?->effect->card;
            $hidden = OnePieceHiddenCards::for($after, 1 - $offer->request->seat);
            if (null === $card || !$hidden->hides($card) || null !== $after->resolution->knockOut) {
                continue;
            }
            $served = self::request()->served($plain, $offer, $after, 1 - $offer->request->seat);
            self::assertSame(
                ['card' => $hidden->name($card), 'hidden' => true, 'effect' => null, 'text' => null],
                $served['source'],
            );

            return;
        }
        self::markTestIncomplete('No effect of a card hidden from the other seat asks in the seventy games.');
    }

    /**
     * The states at rest of the seventy games whose request an effect poses, with their offer — every other request
     * checked on the way to be served as it was.
     *
     * @return list<array{GameState, Offer}>
     */
    private static function census(): array
    {
        if (null !== self::$census) {
            return self::$census;
        }
        $census = [];
        foreach (DraftRanks::all() as [, , , $after]) {
            $offer = null === $after->pending ? null : SetupGames::referee()->offer(new LiveGame($after));
            if (null === $offer) {
                continue;
            }
            $plain = $offer->request->toArray();
            if (in_array($offer->request->kind, [RequestKind::Target, RequestKind::Choice], true)) {
                $census[] = [$after, $offer];
            } else {
                self::assertSame($plain, self::request()->served($plain, $offer, $after, 0));
            }
        }

        return self::$census = $census;
    }

    private static function offer(LiveGame $game): Offer
    {
        $offer = SetupGames::referee()->offer($game);
        self::assertNotNull($offer);

        return $offer;
    }

    private static function request(): OnePieceEffectRequest
    {
        return new OnePieceEffectRequest(new ArtefactFiles());
    }
}
