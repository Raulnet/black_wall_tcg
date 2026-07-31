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
    ) {
    }

    /**
     * Sanitizes raw query-string values: anything unknown falls back to the default
     * instead of raising, a filter form must never 500 on a hand-edited url.
     */
    public static function fromQuery(mixed $gameId, mixed $search, mixed $ownership, mixed $sort): self
    {
        $gameId = is_numeric($gameId) ? (int) $gameId : null;
        $search = is_string($search) ? trim($search) : '';

        return new self(
            $gameId !== null && $gameId > 0 ? $gameId : null,
            $search !== '' ? $search : null,
            is_string($ownership) && isset(self::OWNERSHIPS[$ownership])
                ? $ownership
                : self::OWNERSHIP_ALL,
            is_string($sort) && isset(self::SORTS[$sort]) ? $sort : 'name',
        );
    }

    /** Drives the "Reset" button: no point offering it on an untouched form. */
    public function isActive(): bool
    {
        return $this->gameId !== null
            || $this->search !== null
            || $this->ownership !== self::OWNERSHIP_ALL
            || $this->sort !== 'name';
    }
}
