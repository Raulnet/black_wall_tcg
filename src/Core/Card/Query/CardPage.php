<?php

declare(strict_types=1);

namespace App\Core\Card\Query;

use App\Core\Card\Entity\Card;

/**
 * One page of the cards collection: the rows themselves plus what the paginator needs to
 * draw itself. The corpus is well past a thousand cards, so the view never receives the
 * whole result set — `total` is counted in SQL, not from `items`.
 */
final readonly class CardPage
{
    /**
     * @param Card[] $items cards of the current page, in the requested order
     * @param int    $total number of cards matching the filter, all pages together
     */
    public function __construct(
        public array $items,
        public int $total,
        public int $page,
        public int $perPage,
    ) {
    }

    /** Always at least 1: an empty result still has a (single, empty) page. */
    public function pageCount(): int
    {
        return max(1, (int) ceil($this->total / $this->perPage));
    }

    public function hasPrevious(): bool
    {
        return $this->page > 1;
    }

    public function hasNext(): bool
    {
        return $this->page < $this->pageCount();
    }

    /** 1-based rank of the first row shown, for the "x–y of z" caption. */
    public function firstRank(): int
    {
        return $this->total === 0 ? 0 : ($this->page - 1) * $this->perPage + 1;
    }

    public function lastRank(): int
    {
        return min($this->total, $this->page * $this->perPage);
    }

    /**
     * The page numbers to print around the current one. Five sets is 1 page, but a
     * name search across the corpus is 48 — a full list of links is unusable, and the
     * first/last pages are always reachable through the paginator's edges.
     *
     * @return int[] ascending, always containing the current page
     */
    public function window(int $radius = 2): array
    {
        $first = max(1, $this->page - $radius);
        $last = min($this->pageCount(), $this->page + $radius);

        return range($first, $last);
    }
}
