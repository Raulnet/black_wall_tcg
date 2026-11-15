<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use App\Plugin\OnePieceCardGame\Query\OnePieceQueryReader;

/**
 * The criteria of the deck builder's catalogue, read from a query string — one-piece E2/3.3, specification §3. Pure:
 * no database; the keyword ids it validates against are handed in (`OnePieceKeywordDictionary::ids()`).
 *
 * **The parameters, in the order `toQuery()` writes them**:
 *
 * | parameter | shape | read as |
 * |---|---|---|
 * | `q` | text, at most {@see self::SEARCH_LENGTH} characters | a name or a card number, anywhere, any case |
 * | `leader_colors_only` | `1` or `0`, **`1` when absent** | admit a card only if one of its colours is the Leader's |
 * | `color[]` | `OnePieceColor` values | any of them |
 * | `category[]` | Character, Event, Stage | any of them — the only ones a deck admits (5.1.2.1) |
 * | `cost[]` | `0` … `9`, `10+` | any of the buttons |
 * | `counter_value[]` | `none` or a non-negative integer | any of them (`none`: no Counter printed) |
 * | `set` | a `seriesId`, digits | ANY printing of the number is in that Set |
 * | `keyword` | one dictionary id | the base printing carries it |
 * | `sort` | {@see OnePieceBuildSort} values, `number` when absent | the order of the page |
 * | `page` | positive integer, `1` when absent | brought back to the last page when beyond it |
 * | `pick` | `leader` | the Leaders, even for a deck that has one (E2/5.2.1, « Change Leader ») |
 *
 * **`pick=leader` is the only way to see Leaders once one is set**, and it is EXPLICIT: without it, a deck with a
 * Leader is offered deck cards, as before. Under it, `category[]` and `leader_colors_only` do not apply (a Leader is
 * compared to no Leader), exactly as for a deck without one.
 *
 * **A value it cannot read is DISCARDED and SAID** (`discarded()`), never raised — the stance of
 * `OnePieceCardFilter`, whose reader it shares. `category[]=leader` and `category[]=don` are discarded too: neither
 * is a deck card, so neither is a choice this catalogue offers. `leader_colors_only` is written by `toQuery()` only
 * when it is OFF: its default needs no parameter, and one url per state stays one url.
 */
final readonly class OnePieceBuildCriteria
{
    public const SEARCH_LENGTH = 200;

    /** The highest cost button; `10+` is « this cost or more ». */
    public const COST_OPEN = 10;

    public const NO_COUNTER = 'none';

    /** The one value of `pick`: offer the Leaders (specification §2, « Change Leader »). */
    public const PICK_LEADER = 'leader';

    private const INTEGER = '/^\d{1,7}$/';
    private const SET = '/^\d{1,16}$/';

    /**
     * @param list<OnePieceColor>        $colors     in the order of the enum's cases
     * @param list<OnePieceCardCategory> $categories in the order of the enum's cases, deck categories only
     * @param list<int>                  $costs      ascending, {@see self::COST_OPEN} standing for `10+`
     * @param list<int>                  $counters   ascending
     * @param array<string, list<string>> $discarded parameter => the values set aside, as shown
     */
    public function __construct(
        public ?string $search = null,
        public bool $leaderColoursOnly = true,
        public array $colors = [],
        public array $categories = [],
        public array $costs = [],
        public bool $withoutCounter = false,
        public array $counters = [],
        public ?string $setId = null,
        public ?string $keyword = null,
        public OnePieceBuildSort $sort = OnePieceBuildSort::Number,
        public int $page = 1,
        private array $discarded = [],
        public bool $pickingLeader = false,
    ) {
    }

    /**
     * @param array<string, mixed> $query      the raw query bag
     * @param list<string>         $keywordIds the dictionary's ids, the closed vocabulary of `keyword`
     */
    public static function fromQuery(array $query, array $keywordIds): self
    {
        $reader = new OnePieceQueryReader($query);
        $counters = $reader->many('counter_value', static fn (string $v): int|string|null
            => $v === self::NO_COUNTER ? $v : (preg_match(self::INTEGER, $v) === 1 ? (int) $v : null));
        // Read before the arguments below: `discarded()` closes the list, and a `pick` it cannot read belongs in it.
        $pickingLeader = $reader->one('pick', static fn (string $v): ?bool => $v === self::PICK_LEADER ? true : null)
            ?? false;

        return new self(
            $reader->one('q', self::search(...)),
            $reader->one('leader_colors_only', static fn (string $v): ?bool => ['1' => true, '0' => false][$v] ?? null)
                ?? true,
            self::cases($reader->many('color', static fn (string $v): ?OnePieceColor
                => OnePieceColor::tryFrom(mb_strtolower($v))), OnePieceColor::cases()),
            self::cases($reader->many('category', self::deckCategory(...)), OnePieceCardCategory::cases()),
            self::sorted($reader->many('cost', self::cost(...))),
            \in_array(self::NO_COUNTER, $counters, true),
            self::sorted(array_values(array_filter($counters, 'is_int'))),
            $reader->one('set', static fn (string $v): ?string => preg_match(self::SET, $v) === 1 ? $v : null),
            $reader->one('keyword', static fn (string $v): ?string => \in_array($v, $keywordIds, true) ? $v : null),
            $reader->one('sort', static fn (string $v): ?OnePieceBuildSort => OnePieceBuildSort::tryFrom($v))
                ?? OnePieceBuildSort::Number,
            $reader->one('page', static fn (string $v): ?int
                => preg_match(self::INTEGER, $v) === 1 && (int) $v > 0 ? (int) $v : null) ?? 1,
            $reader->discarded(),
            $pickingLeader,
        );
    }

    /**
     * Every criterion that differs from its default, in the order of the table above, lists as lists even of one,
     * never a discarded value. `page` is written only beyond the first.
     *
     * @return array<string, int|string|list<int|string>>
     */
    public function toQuery(): array
    {
        $parameters = [
            'q' => $this->search,
            'leader_colors_only' => $this->leaderColoursOnly ? null : 0,
            'color' => array_map(static fn (OnePieceColor $c): string => $c->value, $this->colors),
            'category' => array_map(static fn (OnePieceCardCategory $c): string => $c->value, $this->categories),
            'cost' => array_map(
                static fn (int $c): string => $c === self::COST_OPEN ? self::COST_OPEN . '+' : (string) $c,
                $this->costs,
            ),
            'counter_value' => [...($this->withoutCounter ? [self::NO_COUNTER] : []), ...$this->counters],
            'set' => $this->setId,
            'keyword' => $this->keyword,
            'sort' => $this->sort === OnePieceBuildSort::Number ? null : $this->sort->value,
            'page' => $this->page > 1 ? $this->page : null,
            'pick' => $this->pickingLeader ? self::PICK_LEADER : null,
        ];

        return array_filter($parameters, static fn (mixed $value): bool => $value !== null && $value !== []);
    }

    /**
     * Parameter => the values set aside, each as text safe to print.
     *
     * @return array<string, list<string>>
     */
    public function discarded(): array
    {
        return $this->discarded;
    }

    private static function search(string $text): ?string
    {
        $valid = mb_check_encoding($text, 'UTF-8') && !str_contains($text, "\0");

        return $valid && mb_strlen($text) <= self::SEARCH_LENGTH ? $text : null;
    }

    /** 5.1.2.1 — « des cartes Personnage, des cartes Événement et des cartes Lieu »: Leader and DON!! are not. */
    private static function deckCategory(string $value): ?OnePieceCardCategory
    {
        $category = OnePieceCardCategory::tryFrom(mb_strtolower($value));

        return \in_array($category, self::deckCategories(), true) ? $category : null;
    }

    /** @return list<OnePieceCardCategory> the categories a deck is made of (5.1.2.1) */
    public static function deckCategories(): array
    {
        return [OnePieceCardCategory::Character, OnePieceCardCategory::Event, OnePieceCardCategory::Stage];
    }

    private static function cost(string $value): ?int
    {
        if ($value === self::COST_OPEN . '+') {
            return self::COST_OPEN;
        }

        return preg_match('/^\d$/', $value) === 1 ? (int) $value : null;
    }

    /**
     * The chosen cases, de-duplicated, in the order the enum declares them.
     *
     * @template T of \BackedEnum
     * @param list<T> $chosen
     * @param list<T> $cases
     * @return list<T>
     */
    private static function cases(array $chosen, array $cases): array
    {
        return array_values(array_filter(
            $cases,
            static fn (\BackedEnum $case): bool => \in_array($case, $chosen, true),
        ));
    }

    /**
     * @param list<int> $values
     * @return list<int>
     */
    private static function sorted(array $values): array
    {
        $unique = array_values(array_unique($values));
        sort($unique);

        return $unique;
    }
}
