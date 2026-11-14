<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * What {@see OnePieceCardListPage::printings()} reads in a page: two answers that never overlap (one-piece E1/2.1.1).
 *
 * Every `<dl class="modalCol">` block of the page is in exactly one of the two lists, in page order: read in
 * `$printings`, or reported in `$reports` with its id and why. `count($printings) + count($reports)` is the number
 * of blocks of the page.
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
    ) {
    }
}
