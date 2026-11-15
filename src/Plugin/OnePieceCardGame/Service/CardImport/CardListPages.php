<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * **Where the HTML pages of the official list come from** (one-piece E1/4.1): the source itself
 * ({@see OnePieceCardListClient}), a directory of pages already fetched ({@see CachedCardListPages}) — the same
 * pages, so a fetch replays without the network —, or the two at once ({@see ResumableCardListPages}, 4.1.1): the
 * cache first, the source for a page it does not hold.
 *
 * Both methods return the page's HTML or throw {@see CardListUnavailable}; neither reads it.
 */
interface CardListPages
{
    /** A page that carries the `<select name="series">` of every Set. */
    public function index(): string;

    /** The page of one Set: its `<dl class="modalCol">` blocks. */
    public function series(string $seriesId): string;

    /**
     * Whether reading that page — {@see CachedCardListPages::INDEX} for the selector, else a series id — costs a call
     * to the source: the pause between two calls is only owed then. Asked BEFORE the page is read.
     */
    public function isRemote(string $page): bool;

    /** The day the pages were fetched (`Y-m-d`), `null` when they are being fetched now. */
    public function retrievedOn(): ?string;
}
