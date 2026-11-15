<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * What {@see OnePieceCardListPage::printings()} reads in a page: two answers that never overlap (one-piece E1/2.1.1).
 *
 * Every `<dl class="modalCol">` block of the page is in exactly one of the two lists, in page order: read in
 * `$printings`, or reported in `$reports` with its id and why. `count($printings) + count($reports)` is the number
 * of blocks of the page.
 *
 * `$seriesId` is the series whose page was read — never read in the HTML: {@see OnePieceCardListPage} leaves it
 * `null`, and the fetch names it ({@see self::forSeries()}, 2.1.2) before the printings are serialized.
 */
final readonly class CardListReading
{
    /**
     * @param list<CardListPrinting>    $printings
     * @param list<CardListBlockReport> $reports
     */
    public function __construct(
        public array $printings,
        public array $reports,
        public ?string $seriesId = null,
    ) {
    }

    /** The same reading, as the page of that series. */
    public function forSeries(string $seriesId): self
    {
        return new self($this->printings, $this->reports, $seriesId);
    }
}
