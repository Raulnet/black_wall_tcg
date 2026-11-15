<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * **Where the HTML pages of the official list come from** (one-piece E1/4.1): the source itself
 * ({@see OnePieceCardListClient}) or a directory of pages already fetched ({@see CachedCardListPages}) — the same
 * pages, so a fetch replays without the network.
 *
 * Both methods return the page's HTML or throw {@see CardListUnavailable}; neither reads it.
 */
interface CardListPages
{
    /** A page that carries the `<select name="series">` of every Set. */
    public function index(): string;

    /** The page of one Set: its `<dl class="modalCol">` blocks. */
    public function series(string $seriesId): string;

    /** Whether a page costs a call to the source — the pause between two calls is only owed then. */
    public function isRemote(): bool;

    /** The day the pages were fetched (`Y-m-d`), `null` when they are being fetched now. */
    public function retrievedOn(): ?string;
}
