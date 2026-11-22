<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * What a fetch brought back (one-piece E1/4.1): every Set of the selector, the Sets asked for in selector order —
 * each read or failed —, the number of calls made to the source (`0` from a cache), and the day the pages were
 * fetched: today, or the day a cache was kept — a replay does not re-date the list.
 */
final readonly class CardListHarvest
{
    /**
     * @param list<CardListSet>        $sets    the whole selector, in page order
     * @param list<CardListSetHarvest> $results the Sets asked for, in selector order
     */
    public function __construct(
        public array $sets,
        public array $results,
        public int $calls,
        public string $retrievedOn,
    ) {
    }

    /** Every Set asked for was had — its blocks may still be reported. */
    public function isFetched(): bool
    {
        foreach ($this->results as $result) {
            if ($result->reading === null) {
                return false;
            }
        }

        return true;
    }

    /** Every Set asked for was had, and no block of any page was reported: only then are the tracked files replaced. */
    public function isComplete(): bool
    {
        foreach ($this->results as $result) {
            if (!$result->isComplete()) {
                return false;
            }
        }

        return true;
    }

    /**
     * The printings READ of the Sets asked for, in selector order, as readings without reports: a reported block is
     * not in them — {@see self::isComplete()} says whether one was left out.
     *
     * @return list<CardListReading>
     */
    public function readings(): array
    {
        $readings = [];
        foreach ($this->results as $result) {
            if ($result->reading !== null) {
                $readings[] = new CardListReading(
                    $result->reading->printings,
                    [],
                    $result->set->seriesId,
                    OnePieceCardListPage::languageOf($result->set->source),
                );
            }
        }

        return $readings;
    }

    /**
     * The same harvest restricted to these Sets (E4/0.1: the supplement out of the whole English harvest), its calls
     * and its day unchanged — the selector stays whole.
     *
     * @param list<string> $seriesIds
     */
    public function only(array $seriesIds): self
    {
        return new self(
            $this->sets,
            array_values(array_filter(
                $this->results,
                static fn (CardListSetHarvest $result): bool => \in_array($result->set->seriesId, $seriesIds, true),
            )),
            $this->calls,
            $this->retrievedOn,
        );
    }
}
