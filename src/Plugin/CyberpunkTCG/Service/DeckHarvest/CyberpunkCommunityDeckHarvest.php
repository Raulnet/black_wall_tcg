<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\DeckHarvest;

use App\Plugin\CyberpunkTCG\Service\CardImport\CyberpunkCardListUnavailable;

/**
 * A slice of the community decks, from the cache and the source ({@see self::fetch()}) or from a folder of answers,
 * without any request ({@see self::replay()}); or one deck asked again by its UUID ({@see self::one()}).
 *
 * **The cache answers by default**, and the source is asked only for a page or a deck it does not hold. A refresh asks
 * every page of the slice again, and a deck only when the page says it moved since the cached answer. Pages are always
 * asked whole and aligned, so that two slices share them, and are kept by order: a `recent` page never answers a
 * `liked` one. The order moves at the source, so pages asked at different times may repeat a deck, counted once.
 *
 * A deck the list already calls invalid, or of another format, is not asked: it comes back without its cards. So does
 * a deck deleted between the list and its request (404). Any other failure stops the harvest; what the cache received
 * stays, and the same command goes on from there.
 */
final class CyberpunkCommunityDeckHarvest
{
    private const array GONE = [404, 410];

    private int $requests = 0;

    public function __construct(private readonly CyberpunkCommunityDeckClient $client)
    {
    }

    /** How many requests the last call made. */
    public function requests(): int
    {
        return $this->requests;
    }

    /**
     * @param string $sort one of {@see CyberpunkCommunityDeckClient::SORTS}
     * @param int|null $limit null: to the end of the list
     * @param int $pauseMs between two requests — 0 only in a test
     * @param (\Closure(): void)|null $onDeck called after each deck of the slice
     *
     * @return list<CyberpunkCommunityDeck>
     */
    public function fetch(
        CyberpunkCommunityDeckCache $cache,
        string $sort,
        bool $refresh,
        int $offset,
        ?int $limit,
        int $pauseMs,
        ?\Closure $onDeck = null,
    ): array {
        $this->requests = 0;
        $decks = [];
        foreach ($this->items($cache, $sort, $refresh, $offset, $limit, $pauseMs) as $item) {
            $decks[] = $this->deck($cache, $refresh, $item, $pauseMs);
            if (null !== $onDeck) {
                $onDeck();
            }
        }

        return $decks;
    }

    /** One deck by its UUID, always asked: its cached answer is overwritten, the list is not read. */
    public function one(CyberpunkCommunityDeckCache $cache, string $id): CyberpunkCommunityDeck
    {
        $this->requests = 1;

        return $cache->keepDeck($id, $this->client->deck($id));
    }

    /** @return list<CyberpunkCommunityDeck> the decks of the folder's pages, then those no page names */
    public function replay(CyberpunkCommunityDeckCache $folder, int $offset, ?int $limit): array
    {
        $this->requests = 0;
        ['items' => $items, 'decks' => $details] = $folder->folder();
        $decks = [];
        foreach ($items as $item) {
            $listed = CyberpunkCommunityDeck::of($item);
            $decks[$listed->id] ??= $details[$listed->id] ?? $listed;
        }

        return \array_slice(array_values($decks + $details), $offset, $limit);
    }

    /** @return list<CyberpunkCommunityDeck> the slice as the list describes it, a repeated deck kept once */
    private function items(
        CyberpunkCommunityDeckCache $cache,
        string $sort,
        bool $refresh,
        int $offset,
        ?int $limit,
        int $pauseMs,
    ): array {
        $size = CyberpunkCommunityDeckClient::PAGE_SIZE;
        $items = [];
        $end = null === $limit ? \PHP_INT_MAX : $offset + $limit;
        for ($start = intdiv($offset, $size) * $size; $start < $end; $start += $size) {
            $page = $refresh ? null : $cache->page($sort, $start);
            $page ??= $cache->keepPage(
                $sort,
                $start,
                $this->ask(fn (): string => $this->client->page($sort, $start), $pauseMs),
            );
            foreach (array_values((array) $page['items']) as $rank => $item) {
                if ($start + $rank >= $offset && $start + $rank < $end && \is_array($item)) {
                    $deck = CyberpunkCommunityDeck::of($item);
                    $items[$deck->id] ??= $deck;
                }
            }
            if ([] === $page['items'] || $start + $size >= $page['total']) {
                break;
            }
        }

        return array_values($items);
    }

    private function deck(
        CyberpunkCommunityDeckCache $cache,
        bool $refresh,
        CyberpunkCommunityDeck $listed,
        int $pauseMs,
    ): CyberpunkCommunityDeck {
        if (!$listed->valid || CyberpunkCommunityDeckText::FORMAT !== $listed->format) {
            return $listed;
        }
        $cached = $cache->deck($listed->id);
        if (null !== $cached && (!$refresh || strcmp($cached->updatedAt, $listed->updatedAt) >= 0)) {
            return $cached;
        }
        try {
            $body = $this->ask(fn (): string => $this->client->deck($listed->id), $pauseMs);
        } catch (CyberpunkCardListUnavailable $unavailable) {
            if (\in_array($unavailable->status, self::GONE, true)) {
                return $listed;
            }
            throw $unavailable;
        }

        return $cache->keepDeck($listed->id, $body);
    }

    /** @param \Closure(): string $request */
    private function ask(\Closure $request, int $pauseMs): string
    {
        if ($this->requests > 0) {
            usleep($pauseMs * 1000);
        }
        ++$this->requests;

        return $request();
    }
}
