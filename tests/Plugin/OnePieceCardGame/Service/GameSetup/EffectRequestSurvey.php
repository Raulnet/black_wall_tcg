<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\ResolvingEffects;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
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
 *
 * One-piece E5/4.23.1 — what the instruction that asks adds (`OnePieceAskingInstruction`), on every request of the
 * seventy games: the `verb` of a `target` (the artefact's, `trash` on cards of the hand where it discards), the text
 * of each option of a `choice`, the destination and order of each box — the same to the spectator as to the seat
 * asked, nothing to a reader the effect's card is hidden from. The record counts them, for the fiche's `## Mesures`.
 */
final class EffectRequestSurvey implements DraftSurvey
{
    private readonly Referee $referee;

    private readonly OnePieceEffectRequest $request;

    private int $hidden = 0;

    /** @var array<string, true> */
    private array $seen = [];

    /** @var array<string, int> one-piece E5/4.23.1: the requests carrying each addition, by what it says */
    private array $words = [];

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
        $this->words($rank, $offer, $served, $after);
        Assert::assertSame($served, $this->request->served($plain, $offer, $after, null), $rank->at);

        $card = $after->resolution->current?->effect->card;
        $hidden = OnePieceHiddenCards::for($after, 1 - $offer->request->seat);
        if (null === $card || !$hidden->hides($card) || null !== $after->resolution->knockOut) {
            return;
        }
        ++$this->hidden;
        $theirs = $this->request->served($plain, $offer, $after, 1 - $offer->request->seat);
        Assert::assertSame(
            ['card' => $hidden->name($card), 'hidden' => true, 'effect' => null, 'text' => null],
            $theirs['source'],
            $rank->at,
        );
        // one-piece E5/4.23.1: the verb, the texts of the options and the destinations say nothing to that reader
        Assert::assertNull($theirs['verb'] ?? null, $rank->at);
        Assert::assertSame([], array_filter(array_column($theirs['options'] ?? [], 'text')), $rank->at);
        Assert::assertSame([], array_filter(array_column($theirs['zones'], 'destination')), $rank->at);
    }

    /**
     * One-piece E5/4.23.1 — the three additions served to the seat asked, checked against the artefact and counted.
     *
     * @param array<string, mixed> $served
     */
    private function words(DraftRank $rank, Offer $offer, array $served, GameState $after): void
    {
        $current = $after->resolution->current;
        $replacing = null !== $after->resolution->knockOut || 'asked' === $after->battle?->replacement;
        $instruction = null === $current || $replacing ? null
            : (new ResolvingEffects($rank->texts))->instruction($current);
        if (RequestKind::Target === $offer->request->kind) {
            Assert::assertSame($instruction?->string('verb'), $served['verb'], $rank->at);
            $hand = $after->seat($offer->request->seat)->zone(ZoneKind::Hand)->ids();
            $candidates = [...array_merge([], ...array_map(
                static fn ($action): array => $action->designates,
                $offer->actions,
            )), ...array_merge([], ...array_map(
                static fn ($arrangement): array => $arrangement->candidates,
                $offer->arrangements,
            ))];
            $inHand = [] !== $candidates && [] === array_diff($candidates, $hand);
            $this->count(sprintf('verb %s%s', $served['verb'] ?? 'null', $inHand ? ' hand' : ''));
        }
        if (RequestKind::Choice === $offer->request->kind) {
            $options = array_values(array_filter(
                $offer->actions,
                static fn ($action): bool => ActionKind::ChooseOption === $action->kind,
            ));
            Assert::assertSame([] === $options ? null : array_column(
                array_map(static fn ($action): array => ['id' => $action->id], $options),
                'id',
            ), null === $served['options'] ? null : array_column($served['options'], 'id'), $rank->at);
            foreach ($served['options'] ?? [] as $option) {
                $this->count(null === $option['text'] ? 'option without text' : 'option with text');
            }
            $this->count(null === $served['options'] ? 'choice without option' : 'choice with options');
        }
        foreach ($served['zones'] as $zone) {
            Assert::assertSame(null === $zone['destination'], null === $zone['order'], $rank->at);
            $this->count(sprintf('box %s %s', $zone['destination'] ?? 'null', $zone['order'] ?? 'null'));
        }
    }

    private function count(string $key): void
    {
        $this->words[$key] = ($this->words[$key] ?? 0) + 1;
    }

    public function record(): array
    {
        return ['seen' => array_keys($this->seen), 'hidden' => $this->hidden, 'words' => $this->words];
    }

    public static function compare(array $records): void
    {
        $seen = array_unique(array_merge(...array_column($records, 'seen')));
        sort($seen);
        Assert::assertSame(['choice', 'target', 'target up to'], $seen);
        $words = [];
        foreach (array_column($records, 'words') as $record) {
            foreach ($record as $key => $count) {
                $words[$key] = ($words[$key] ?? 0) + $count;
            }
        }
        // one-piece E5/4.23.1: the discard of the hand said by its verb, every option of the games with its text,
        // every box of the games with its destination
        Assert::assertGreaterThan(0, $words['verb trash hand'] ?? 0);
        Assert::assertGreaterThan(0, $words['option with text'] ?? 0);
        Assert::assertArrayNotHasKey('option without text', $words);
        Assert::assertSame([], array_filter(
            array_keys($words),
            static fn (string $key): bool => str_starts_with($key, 'box null'),
        ));
        if (0 === array_sum(array_column($records, 'hidden'))) {
            Assert::markTestIncomplete('No effect of a card hidden from the other seat asks in the seventy games.');
        }
    }
}
