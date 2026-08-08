<?php

declare(strict_types=1);

namespace App\Core\Deck\Query;

/**
 * The criteria of the decks collection view, read from the query string.
 *
 * The whitelists live here rather than in the controller or in the repository: the view
 * builds its `<select>` options from the same constants the filter validates against, so
 * an unknown sort key can never reach the query builder.
 */
final readonly class DeckListFilter
{
    public const OWNERSHIP_ALL = 'all';

    public const OWNERSHIP_PRECONSTRUCTED = 'preconstructed';

    public const OWNERSHIP_OWNED = 'owned';

    /** Ownership value => label shown in the form. */
    public const OWNERSHIPS = [
        self::OWNERSHIP_ALL => 'Every deck',
        self::OWNERSHIP_PRECONSTRUCTED => 'Preconstructed only',
        self::OWNERSHIP_OWNED => 'Player decks only',
    ];

    public const ANALYSIS_ALL = 'all';

    public const ANALYSIS_OUTDATED = 'outdated';

    public const ANALYSIS_MISSING = 'missing';

    /**
     * Analysis state => label shown in the form.
     *
     * **`outdated` covers `missing`**, and that is not a modelling slip: both are answered by
     * the same command, and the home screen's "N analyses to recompute" links here with one
     * value. The narrower one stays available because the two have different causes — never
     * analysed is work not started, analysed on an older algorithm is a *published number that
     * no longer matches the code* (`DeckAnalysisSurvey`).
     */
    public const ANALYSES = [
        self::ANALYSIS_ALL => 'Any analysis state',
        self::ANALYSIS_OUTDATED => 'To recompute (missing or outdated)',
        self::ANALYSIS_MISSING => 'Never analysed',
    ];

    /** Sort key => label shown in the form. */
    public const SORTS = [
        'name' => 'Name (A → Z)',
        'name_desc' => 'Name (Z → A)',
        'cards_desc' => 'Cards (most first)',
        'cards' => 'Cards (fewest first)',
        'recent' => 'Recently added',
    ];

    public function __construct(
        public ?int $gameId = null,
        public ?string $search = null,
        public string $ownership = self::OWNERSHIP_ALL,
        public string $sort = 'name',
        public string $analysis = self::ANALYSIS_ALL,
    ) {
    }

    /**
     * Sanitizes raw query-string values: anything unknown falls back to the default
     * instead of raising, a filter form must never 500 on a hand-edited url.
     */
    public static function fromQuery(
        mixed $gameId,
        mixed $search,
        mixed $ownership,
        mixed $sort,
        mixed $analysis = null,
    ): self {
        $gameId = is_numeric($gameId) ? (int) $gameId : null;
        $search = is_string($search) ? trim($search) : '';

        return new self(
            $gameId !== null && $gameId > 0 ? $gameId : null,
            $search !== '' ? $search : null,
            is_string($ownership) && isset(self::OWNERSHIPS[$ownership])
                ? $ownership
                : self::OWNERSHIP_ALL,
            is_string($sort) && isset(self::SORTS[$sort]) ? $sort : 'name',
            is_string($analysis) && isset(self::ANALYSES[$analysis]) ? $analysis : self::ANALYSIS_ALL,
        );
    }

    /**
     * Whether the list must be restricted to a set of deck ids the repository cannot compute
     * on its own.
     *
     * The staleness of an analysis is not a column: it is a comparison against the version
     * the plugin's analyser produces *today* (`DeckAnalysisFreshness`). Pushing that into the
     * query builder would mean teaching the Core repository what an algorithm version is —
     * so the controller resolves the ids and the repository only filters on them.
     */
    public function needsFreshnessSurvey(): bool
    {
        return $this->analysis !== self::ANALYSIS_ALL;
    }

    /**
     * The filter as query-string parameters, defaults omitted.
     *
     * Same contract as `CardListFilter::toQuery()`, and here for the same reason: the
     * sortable column headers (`getdesign.md` §15.2) link to the current list with one key
     * changed, so they need the other criteria to carry over — a sort that silently drops
     * the game filter is a sort that changes the result set.
     *
     * @return array<string, int|string>
     */
    public function toQuery(): array
    {
        $parameters = [
            'game' => $this->gameId,
            'q' => $this->search,
            'ownership' => $this->ownership === self::OWNERSHIP_ALL ? null : $this->ownership,
            'sort' => $this->sort === 'name' ? null : $this->sort,
            'analysis' => $this->analysis === self::ANALYSIS_ALL ? null : $this->analysis,
        ];

        return array_filter($parameters, static fn (int|string|null $value): bool => $value !== null);
    }

    /** Drives the "Reset" button: no point offering it on an untouched form. */
    public function isActive(): bool
    {
        return $this->gameId !== null
            || $this->search !== null
            || $this->ownership !== self::OWNERSHIP_ALL
            || $this->sort !== 'name'
            || $this->analysis !== self::ANALYSIS_ALL;
    }
}
