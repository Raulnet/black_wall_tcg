<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceEffectRequest;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceHiddenCards;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step\DraftRank;
use App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step\DraftSurvey;
use PHPUnit\Framework\Assert;

/**
 * One-piece E5/4.23 — what `awaiting` adds to the request of an effect (`OnePieceEffectRequest`), on the states at rest
 * of a game of the protocol (`OnePieceEffectRequestTest` keeps the `order` no game plays): `upTo` and `declinable`
 * read on the offer, `zones` one box per arrangement, the source the effect resolving — by its place to a seat that
 * does not see it; a request that is not an effect's served as it was.
 *
 * Over the seventy games: the three kinds of request an effect poses, and a source hidden from the other seat at least
 * once — its absence is said incomplete, as it always was.
 */
final class EffectRequestSurvey implements DraftSurvey
{
    private readonly Referee $referee;

    private readonly OnePieceEffectRequest $request;

    private int $hidden = 0;

    /** @var array<string, true> */
    private array $seen = [];

    public function __construct()
    {
        [$this->referee, $this->request] = [SetupGames::referee(), new OnePieceEffectRequest(new ArtefactFiles())];
    }

    public function rank(DraftRank $rank): void
    {
        $after = $rank->after;
        $offer = null === $after->pending ? null : $this->referee->offer(new LiveGame($after));
        if (null === $offer) {
            return;
        }
        $plain = $offer->request->toArray();
        if (!in_array($offer->request->kind, [RequestKind::Target, RequestKind::Choice], true)) {
            Assert::assertSame($plain, $this->request->served($plain, $offer, $after, 0), $rank->at);

            return;
        }
        $served = $this->request->served($plain, $offer, $after, $offer->request->seat);
        $declines = array_filter($offer->actions, static fn ($action): bool => $action->kind->declines());
        Assert::assertSame([] !== $declines, $served['declinable'], $rank->at);
        Assert::assertCount(count($offer->arrangements), $served['zones'], $rank->at);
        if (null === $after->resolution->knockOut && 'asked' !== $after->battle?->replacement) {
            Assert::assertSame($after->resolution->current?->effect->card, $served['source']['card'] ?? null, $rank->at);
        }
        $this->seen[$offer->request->kind->value . ($served['upTo'] ? ' up to' : '')] = true;

        $card = $after->resolution->current?->effect->card;
        $hidden = OnePieceHiddenCards::for($after, 1 - $offer->request->seat);
        if (null === $card || !$hidden->hides($card) || null !== $after->resolution->knockOut) {
            return;
        }
        ++$this->hidden;
        Assert::assertSame(
            ['card' => $hidden->name($card), 'hidden' => true, 'effect' => null, 'text' => null],
            $this->request->served($plain, $offer, $after, 1 - $offer->request->seat)['source'],
            $rank->at,
        );
    }

    public function record(): array
    {
        return ['seen' => array_keys($this->seen), 'hidden' => $this->hidden];
    }

    public static function compare(array $records): void
    {
        $seen = array_unique(array_merge(...array_column($records, 'seen')));
        sort($seen);
        Assert::assertSame(['choice', 'target', 'target up to'], $seen);
        if (0 === array_sum(array_column($records, 'hidden'))) {
            Assert::markTestIncomplete('No effect of a card hidden from the other seat asks in the seventy games.');
        }
    }
}
