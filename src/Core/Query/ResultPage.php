<?php

declare(strict_types=1);

namespace App\Core\Query;

/**
 * One page of a collection view: the rows themselves plus what the paginator needs to draw
 * itself.
 *
 * It carries **only arithmetic** — no entity, no repository, no game. That is what makes it
 * shareable: `templates/_pagination.html.twig` was already written against a "`CardPage`-shaped
 * object", and a second collection view needing pages had exactly two options — duplicate the
 * sixty lines below, or name the shape. This is the name.
 *
 * Subclasses exist to say **what** is being paged (`CardPage`, `SessionPage`) and add nothing
 * else: `@extends ResultPage<Card>` narrows `items` for static analysis without a line of code,
 * so a view that iterates a page still gets a typed row.
 *
 * `total` is counted in SQL and never from `count($items)` — a query that fetch-joins a to-many
 * collection returns more rows than it returns entities, and a `LIMIT` alone would slice one in
 * half. Callers use Doctrine's `Paginator`; see `CardRepository::search()`.
 *
 * @template T
 */
readonly class ResultPage
{
    /**
     * `array<T>` et non `list<T>`, alors que les appelants passent tous une liste : le type le
     * plus étroit ferait de `$page->items` un `list` en aval, ce qui est *plus* précis et casse
     * pourtant — les motifs d'ignore figés dans `phpstan-baseline.neon` citent le type textuel.
     * Resserrer ce type est une bonne idée le jour où on rembourse cette dette, pas un effet de
     * bord d'une page ajoutée.
     *
     * @param array<T> $items rows of the current page, in the requested order
     * @param int      $total number of rows matching the filter, all pages together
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
     * The page numbers to print around the current one. Five sets is 1 page, but a name search
     * across the card corpus is 48 — a full list of links is unusable, and the first/last pages
     * are always reachable through the paginator's edges.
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
