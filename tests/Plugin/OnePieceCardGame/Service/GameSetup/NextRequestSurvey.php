<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\Request\Arrangement;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceEffectRequest;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceNextRequest;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step\DraftRank;
use App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step\DraftSurvey;
use PHPUnit\Framework\Assert;

/**
 * One-piece E5/4.23.2 — the request to come of a « look, keep, place the rest » (`OnePieceNextRequest`), checked against
 * what the game then poses, on every request of the seventy games:
 *
 * - a `target` request served `next` gets the same to the spectator as to the seat asked;
 * - the entry of the answer the game then sends is EXACT: the request at rest after it is the arrangement it served —
 *   its `awaiting` and its `arrangements` byte for byte —, or, for an entry served without one, anything but an
 *   arrangement of the same effect;
 * - an arrangement of an effect that follows the answer to a `target` of the same effect was foreseen: no second
 *   request comes unannounced.
 *
 * The record counts the requests served `next`, their entries and the arrangements foreseen, for the fiche's
 * `## Mesures`.
 */
final class NextRequestSurvey implements DraftSurvey
{
    private readonly Referee $referee;

    private readonly OnePieceEffectRequest $request;

    private readonly OnePieceNextRequest $next;

    /** @var array{effect: string, next: list<array<string, mixed>>|null}|null the last `target` at rest */
    private ?array $asked = null;

    /** @var array{effect: string, entry: array<string, mixed>|null}|null what the answer to it announced */
    private ?array $announced = null;

    /** @var array<string, int> */
    private array $counts = [];

    public function __construct()
    {
        $this->referee = SetupGames::referee();
        $this->request = new OnePieceEffectRequest(new ArtefactFiles());
        $this->next = new OnePieceNextRequest($this->referee, $this->request);
    }

    public function rank(DraftRank $rank): void
    {
        if (null !== $rank->fact) {
            $this->answered($rank);

            return;
        }
        $after = $rank->after;
        if (null === $after->pending || null !== $this->referee->step($after)) {
            return;
        }
        $offer = $this->referee->offer(new LiveGame($after));
        $current = $after->resolution->current?->effect;
        if (null === $offer || RequestKind::Target !== $offer->request->kind || null === $current) {
            [$this->asked, $this->announced] = [null, null];

            return;
        }
        $effect = $current->card . '|' . $current->effect;
        $served = $this->request->served($offer->request->toArray(), $offer, $after, $offer->request->seat);
        $arrangements = array_map(static fn (Arrangement $one): array => $one->toArray(), $offer->arrangements);
        if (null !== $this->announced && $effect === $this->announced['effect']) {
            $entry = $this->announced['entry'];
            if (null !== $entry && null !== $entry['awaiting']) {
                Assert::assertSame($entry['awaiting'], [...$served, 'next' => null], $rank->at);
                Assert::assertSame($entry['arrangements'], $arrangements, $rank->at);
                $this->count('arrangement foreseen');
            } else {
                Assert::assertSame([], $arrangements, $rank->at . ': an arrangement came unannounced');
            }
        }
        $this->announced = null;
        $next = $this->next->of($served, $offer, $after, $offer->request->seat);
        Assert::assertSame($next, $this->next->of($served, $offer, $after, null), $rank->at);
        $this->asked = ['effect' => $effect, 'next' => $next];
        if (null !== $next) {
            $this->count('requests with next');
            $this->count('next of ' . $current->number . ' ' . $current->effect);
            foreach ($next as $one) {
                $this->count(null === $one['awaiting'] ? 'entries without' : 'entries with');
            }
        }
    }

    /** The fact that answers the last `target`: the entry of its answer, rebuilt from the cards it chose. */
    private function answered(DraftRank $rank): void
    {
        $fact = $rank->fact;
        $asked = $this->asked;
        $this->asked = null;
        if (null === $fact || 'respond_to_effect' !== $fact->kind || null === $asked) {
            $this->announced = null;

            return;
        }
        $answer = [] === $fact->cards ? 'choose_nothing' : 'choose_target:' . implode(',', $fact->cards);
        $entry = null;
        foreach ($asked['next'] ?? [] as $one) {
            $entry = $answer === $one['answer'] ? $one : $entry;
        }
        Assert::assertTrue(null === $asked['next'] || null !== $entry, $rank->at . ': ' . $answer . ' not in next');
        $this->announced = ['effect' => $asked['effect'], 'entry' => $entry];
    }

    private function count(string $key): void
    {
        $this->counts[$key] = ($this->counts[$key] ?? 0) + 1;
    }

    public function record(): array
    {
        return $this->counts;
    }

    public static function compare(array $records): void
    {
        $counts = [];
        foreach ($records as $record) {
            foreach ($record as $key => $count) {
                $counts[$key] = ($counts[$key] ?? 0) + $count;
            }
        }
        ksort($counts);
        if ('1' === getenv('ONEPIECE_NEXT_MEASURE')) {
            fwrite(STDERR, json_encode($counts, JSON_PRETTY_PRINT) . "\n");
        }
        Assert::assertGreaterThan(0, $counts['requests with next'] ?? 0);
        Assert::assertGreaterThan(0, $counts['arrangement foreseen'] ?? 0);
    }
}
