<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Census;

use App\Plugin\OnePieceCardGame\Service\CardImport\CachedCardListPages;
use App\Plugin\OnePieceCardGame\Service\CardImport\CardListUnavailable;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardListPage;

/**
 * **The WHOLE English list, read back from its cache** (one-piece E4/0.2): the selector, then every Set it names, in
 * its order — not the supplement the corpus keeps (`CardListHarvest::only()`), every page. Nothing is fetched: a page
 * the cache lacks is a {@see CardListUnavailable}, raised, since a census of part of the list would publish counts of
 * a corpus that is not the one it names.
 */
final readonly class OnePieceCensusCorpusReader
{
    public function read(string $directory): CensusCorpus
    {
        $pages = new CachedCardListPages($directory);
        $page = new OnePieceCardListPage(OnePieceCardListPage::ENGLISH);
        $printings = [];
        $reported = [];
        foreach ($page->sets($pages->index()) as $set) {
            $reading = $page->printings($pages->series($set->seriesId));
            array_push($printings, ...$reading->printings);
            foreach ($reading->reports as $report) {
                $reported[] = $report->id;
            }
        }

        return CensusCorpusBuilder::build($printings, $reported);
    }
}
