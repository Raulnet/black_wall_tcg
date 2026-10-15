<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Query;

/**
 * The criteria of the deck builder catalogue, read from the query string.
 *
 * **Why this is not `CardListFilter`.** That class says it itself: "a cost or a rarity lives
 * on the plugin's child entity, so sorting on one would mean the Core repository joining a
 * plugin table — that belongs to a per-game browser contract, not here". This is that
 * contract. The catalogue filters on `energy` and `might`, which exist only on
 * `CardRiftbound`, and on a Domain Identity that only the Riftbound rules define
 * (`103.2.b`). Widening the Core filter to reach them would put game rules in `src/Core`,
 * which `.agent/architecture.md` forbids outright.
 *
 * **Why the values are lists and not scalars.** `getdesign.md` §10.2: six closed values are
 * toggle buttons, not a `<select>` — and a builder needs "Fury *or* Order", which a single
 * id cannot express. Every list is de-duplicated and re-indexed so `toQuery()` round-trips
 * to the same filter, which is what makes a filtered catalogue a shareable url.
 *
 * Like its Core cousin, the whitelists live here rather than in the controller: an unknown
 * sort key or a hand-edited url can never reach the query builder, and the form builds its
 * options from the very constants that validate them.
 */
final readonly class RiftboundCatalogFilter
{
    /**
     * Sort key => label shown in the toolbar.
     *
     * The default is the printed card id, for the reason `CardListFilter` gives: it is the
     * order the set is printed in, and alphabetical order shuffles a set into
     * meaninglessness. `cost` is the one this screen adds, because building a curve means
     * walking the catalogue by cost.
     */
    public const SORTS = [
        'origin' => 'Card id (A → Z)',
        'name' => 'Name (A → Z)',
        'cost' => 'Cost (low → high)',
        'cost_desc' => 'Cost (high → low)',
    ];

    public const DEFAULT_SORT = 'origin';

    /**
     * Sixty per page — the figure the deck builder spec recettes, and a multiple of the
     * 12/6/4/3-column grid so a page always ends on a complete row.
     */
    public const DEFAULT_PER_PAGE = 60;

    public const PER_PAGES = [30, 60, 120];

    /**
     * The highest cost the filter offers as its own button; everything above folds into it.
     *
     * Six is not decoration: the corpus tops out at a converted cost of 12, but the tail
     * above 6 is thin enough that one button per value would be six mostly-empty buttons.
     * The last one therefore reads "6+" and matches `>= 6`.
     */
    public const COST_CEILING = 6;

    /**
     * @param list<int>    $domainIds        OR-ed together: a card matching any one of them passes
     * @param list<int>    $classificationIds card types, super types and tags share this vocabulary
     * @param list<int>    $costs            converted costs; `COST_CEILING` means "that value or more"
     * @param int[]        $identityDomainIds Domain Identity of the chosen Legend (103.2.b), or empty
     * @param RiftboundMechanicCriteria $mechanics the facet criteria (task-234), validated against the index
     */
    public function __construct(
        public ?string $search = null,
        public array $domainIds = [],
        public array $classificationIds = [],
        public array $costs = [],
        public ?int $cardSetId = null,
        public bool $legalOnly = false,
        public array $identityDomainIds = [],
        public string $sort = self::DEFAULT_SORT,
        public int $page = 1,
        public int $perPage = self::DEFAULT_PER_PAGE,
        public RiftboundMechanicCriteria $mechanics = new RiftboundMechanicCriteria(),
    ) {
    }

    /**
     * Sanitizes raw query-string values: anything unknown falls back to the default rather
     * than raising. A catalogue must never 500 on a hand-edited url — it is a url people
     * bookmark and paste.
     *
     * The mechanic whitelist is the interaction index's (`InteractionIndex::mechanicValues()`): without it, no
     * mechanic criterion survives — an index that was never built offers nothing to filter on.
     *
     * @param array<string, mixed>        $query
     * @param array<string, list<string>> $mechanicWhitelist
     */
    public static function fromQuery(array $query, array $mechanicWhitelist = []): self
    {
        $search = isset($query['q']) && is_string($query['q']) ? trim($query['q']) : '';
        $sort = $query['sort'] ?? null;
        $perPage = isset($query['per']) && is_numeric($query['per']) ? (int) $query['per'] : 0;

        return new self(
            $search !== '' ? $search : null,
            self::identifiers($query['domain'] ?? null),
            self::identifiers($query['type'] ?? null),
            self::costs($query['cost'] ?? null),
            self::identifier($query['set'] ?? null),
            ($query['legal'] ?? null) === '1',
            self::identifiers($query['identity'] ?? null),
            is_string($sort) && isset(self::SORTS[$sort]) ? $sort : self::DEFAULT_SORT,
            max(1, isset($query['page']) && is_numeric($query['page']) ? (int) $query['page'] : 1),
            in_array($perPage, self::PER_PAGES, true) ? $perPage : self::DEFAULT_PER_PAGE,
            RiftboundMechanicCriteria::fromQuery($query, $mechanicWhitelist),
        );
    }

    /** Drives the "Clear all" control: no point offering it on an untouched catalogue. */
    public function isActive(): bool
    {
        return $this->search !== null
            || $this->domainIds !== []
            || $this->classificationIds !== []
            || $this->costs !== []
            || $this->cardSetId !== null
            || $this->legalOnly
            || $this->mechanics->isActive()
            || $this->sort !== self::DEFAULT_SORT
            || $this->perPage !== self::DEFAULT_PER_PAGE;
    }

    /**
     * The filter as query-string parameters, defaults omitted.
     *
     * `identity` is **absent on purpose**: it is not a criterion the user typed, it is
     * derived from the deck's Legend. Writing it into the url would let a stale bookmark
     * contradict the deck it belongs to — the deck is the source, always.
     *
     * `page` is absent for the same reason as in `CardListFilter`: the caller sets it.
     *
     * @return array<string, int|string|list<int>>
     */
    public function toQuery(): array
    {
        $parameters = [
            'q' => $this->search,
            'domain' => $this->domainIds === [] ? null : $this->domainIds,
            'type' => $this->classificationIds === [] ? null : $this->classificationIds,
            'cost' => $this->costs === [] ? null : $this->costs,
            'set' => $this->cardSetId,
            'legal' => $this->legalOnly ? '1' : null,
            ...$this->mechanics->toQuery(),
            'sort' => $this->sort === self::DEFAULT_SORT ? null : $this->sort,
            'per' => $this->perPage === self::DEFAULT_PER_PAGE ? null : $this->perPage,
        ];

        return array_filter($parameters, static fn (mixed $value): bool => $value !== null);
    }

    /** The same filter on another page — the paginator never rebuilds criteria by hand. */
    public function onPage(int $page): self
    {
        return new self(
            $this->search,
            $this->domainIds,
            $this->classificationIds,
            $this->costs,
            $this->cardSetId,
            $this->legalOnly,
            $this->identityDomainIds,
            $this->sort,
            max(1, $page),
            $this->perPage,
            $this->mechanics,
        );
    }

    /**
     * The same filter carrying a Legend's Domain Identity (`103.2.b`).
     *
     * @param int[] $domainIds
     */
    public function withIdentity(array $domainIds): self
    {
        return new self(
            $this->search,
            $this->domainIds,
            $this->classificationIds,
            $this->costs,
            $this->cardSetId,
            $this->legalOnly,
            array_values(array_unique(array_map(intval(...), $domainIds))),
            $this->sort,
            $this->page,
            $this->perPage,
            $this->mechanics,
        );
    }

    /**
     * A list of positive integer ids, de-duplicated and re-indexed.
     *
     * Accepts a scalar as well as an array, so `?domain=6` keeps working alongside
     * `?domain[]=6&domain[]=7` — the short form is what a hand-written link uses.
     *
     * @return list<int>
     */
    private static function identifiers(mixed $value): array
    {
        $values = is_array($value) ? $value : [$value];
        $ids = [];

        foreach ($values as $candidate) {
            $id = self::identifier($candidate);
            if ($id !== null) {
                $ids[$id] = $id;
            }
        }

        return array_values($ids);
    }

    /**
     * Costs, unlike ids, may legitimately be **zero** — a 0-cost card is a real card, so
     * `identifiers()` cannot be reused here: it would silently drop the whole column.
     *
     * @return list<int>
     */
    private static function costs(mixed $value): array
    {
        $values = is_array($value) ? $value : [$value];
        $costs = [];

        foreach ($values as $candidate) {
            if (!is_numeric($candidate)) {
                continue;
            }

            $cost = (int) $candidate;
            if ($cost >= 0 && $cost <= self::COST_CEILING) {
                $costs[$cost] = $cost;
            }
        }

        sort($costs);

        return $costs;
    }

    private static function identifier(mixed $value): ?int
    {
        if (!is_numeric($value)) {
            return null;
        }

        return (int) $value > 0 ? (int) $value : null;
    }
}
