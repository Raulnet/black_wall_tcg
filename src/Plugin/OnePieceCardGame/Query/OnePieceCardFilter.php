<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Query;

use App\Core\Card\Query\CardCatalogFilterInterface;
use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardLanguage;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;

/**
 * The criteria of the One Piece card browser, read from the query string — one-piece E1/2.4. Pure: no database, no
 * service, no I/O; the keyword ids it validates against are handed in ({@see OnePieceKeywordDictionary::ids()}).
 *
 * **The parameters, in the order `toQuery()` writes them**:
 *
 * | parameter | shape | read as |
 * |---|---|---|
 * | `game` | positive integer | the common game parameter, as `CardListFilter` reads it (`0` = none) |
 * | `q` | text, at most {@see self::SEARCH_LENGTH} characters | the common free text, same name as the default path |
 * | `category[]` | `OnePieceCardCategory` values | any of them |
 * | `color[]` | `OnePieceColor` values | any of them — a red/green card passes `color[]=rouge` |
 * | `attribute[]` | `OnePieceAttribute` values | any of them |
 * | `cost_min`, `cost_max` | non-negative integers | a closed range, inverted bounds put back in order |
 * | `power_min`, `power_max` | non-negative integers | the same |
 * | `counter_value[]` | non-negative integers | any of the printed Counter values (2.10) |
 * | `keyword[]` | dictionary ids | any of them |
 * | `has_trigger` | `1` or `0` | a `[Déclenchement]` text (2.11) is printed, or is not |
 * | `set` | a `seriesId`, digits | one Set, as the source and `CardSet::$originId` key it |
 * | `block[]` | 1 to 4 characters `[0-9A-Z]` | any of them (`block` is a `VARCHAR(4)`) |
 * | `rarity[]` | upper-case words separated by one space, at most 16 characters | any of them (`SP CARD`) |
 * | `language[]` | `OnePieceCardLanguage` values | any of them — the language the corpus prints the card in (5.1.3) |
 *
 * **Every list is a UNION**, as `CardListFilter::$domainIds` is: browsing « red and green » means seeing either, and
 * each value is removed by its own chip. That holds for colours too — the other reading, « cards whose colours all
 * fit my Leader's », is a deck-building identity, derived from a Leader, not a criterion one ticks here. The
 * parameters keep the singular name the default path gives its own union (`domain[]`).
 *
 * **`counter_value` and `has_trigger` are not `counter` and `trigger`** on purpose: those two are ids of the keyword
 * dictionary (`[Contre]` 10.2.4, `[Déclenchement]` 10.1.5), so `keyword[]=counter` and a Counter value of 1000 must
 * not share a name.
 *
 * **A value the filter cannot read is DISCARDED and SAID** (`discarded()`), never raised: an unknown enum value or
 * keyword id, a negative or non-numeric integer, a malformed Set, block or rarity, a free text holding a NUL byte or
 * invalid UTF-8 (both would fail the database's text type), a nested array. Set, block and rarity have no enum: the
 * filter checks their FORM, the catalogue (3.2) says whether the value exists.
 *
 * **The vocabularies are not written here**: the enums of the entity (`::tryFrom`) and the dictionary's ids. A test
 * reads this directory's code and finds none of their values in it.
 *
 * **Fifteen criteria are public readonly properties**, the shape `CardListFilter` gives its own, not fifteen
 * getters: the class keeps four public methods.
 */
final readonly class OnePieceCardFilter implements CardCatalogFilterInterface
{
    public const SEARCH_LENGTH = 200;

    private const INTEGER = '/^\d{1,7}$/';
    private const SET = '/^\d{1,16}$/';
    private const BLOCK = '/^[0-9A-Z]{1,4}$/';
    private const RARITY = '/^(?=.{1,16}$)[A-Z]+( [A-Z]+)*$/';

    /**
     * @param list<OnePieceCardCategory> $categories in the order of the enum's cases
     * @param list<OnePieceColor>        $colors     in the order of the enum's cases
     * @param list<OnePieceAttribute>    $attributes in the order of the enum's cases
     * @param list<int>                  $counterValues ascending
     * @param list<string>               $keywords   dictionary ids, sorted
     * @param list<string>               $blocks     sorted
     * @param list<string>               $rarities   sorted
     * @param list<OnePieceCardLanguage> $languages  in the order of the enum's cases
     * @param array<string, list<string>> $discarded parameter => the values set aside, as shown
     */
    public function __construct(
        public ?int $gameId = null,
        public ?string $search = null,
        public array $categories = [],
        public array $colors = [],
        public array $attributes = [],
        public OnePieceRange $cost = new OnePieceRange(),
        public OnePieceRange $power = new OnePieceRange(),
        public array $counterValues = [],
        public array $keywords = [],
        public ?bool $hasTrigger = null,
        public ?string $setId = null,
        public array $blocks = [],
        public array $rarities = [],
        public array $languages = [],
        private array $discarded = [],
    ) {
    }

    /**
     * @param array<string, mixed> $query      the raw query bag, `game` resolved (`CurrentGame::applyToQuery()`)
     * @param list<string>         $keywordIds the dictionary's ids, the closed vocabulary of `keyword[]`
     */
    public static function fromQuery(array $query, array $keywordIds): self
    {
        $reader = new OnePieceQueryReader($query);
        $integer = static fn (string $v): ?int => preg_match(self::INTEGER, $v) === 1 ? (int) $v : null;
        $upper = static fn (string $pattern): \Closure => static fn (string $v): ?string
            => preg_match($pattern, strtoupper($v)) === 1 ? strtoupper($v) : null;

        return new self(
            self::game($query['game'] ?? null),
            $reader->one('q', self::search(...)),
            self::enums($reader, 'category', OnePieceCardCategory::class),
            self::enums($reader, 'color', OnePieceColor::class),
            self::enums($reader, 'attribute', OnePieceAttribute::class),
            new OnePieceRange($reader->one('cost_min', $integer), $reader->one('cost_max', $integer)),
            new OnePieceRange($reader->one('power_min', $integer), $reader->one('power_max', $integer)),
            self::sorted($reader->many('counter_value', $integer)),
            self::sorted($reader->many(
                'keyword',
                static fn (string $v): ?string => \in_array($v, $keywordIds, true) ? $v : null,
            )),
            $reader->one('has_trigger', static fn (string $v): ?bool => ['1' => true, '0' => false][$v] ?? null),
            $reader->one('set', static fn (string $v): ?string => preg_match(self::SET, $v) === 1 ? $v : null),
            self::sorted($reader->many('block', $upper(self::BLOCK))),
            self::sorted($reader->many('rarity', $upper(self::RARITY))),
            self::enums($reader, 'language', OnePieceCardLanguage::class),
            $reader->discarded(),
        );
    }

    /**
     * True as soon as a criterion of the game or the free text is set. **`game` does not count**, unlike in
     * `CardListFilter`: there it narrows a list of every game, here it is what chose this catalogue, so it is set on
     * every page — counting it would make the « N of M » counter and the « no card matches » state
     * unconditional.
     */
    public function isActive(): bool
    {
        return \count($this->toQuery()) > ($this->gameId === null ? 0 : 1);
    }

    /**
     * Every criterion, in the stable order of the table above, empty ones omitted, lists as lists even of one (the
     * reason `CardListFilter::toQuery()` gives: one url per state), never `page`, never a discarded value.
     *
     * @return array<string, int|string|list<int|string>>
     */
    public function toQuery(): array
    {
        $parameters = [
            'game' => $this->gameId,
            'q' => $this->search,
            'category' => array_map(static fn (OnePieceCardCategory $c): string => $c->value, $this->categories),
            'color' => array_map(static fn (OnePieceColor $c): string => $c->value, $this->colors),
            'attribute' => array_map(static fn (OnePieceAttribute $a): string => $a->value, $this->attributes),
            ...$this->cost->toQuery('cost'),
            ...$this->power->toQuery('power'),
            'counter_value' => $this->counterValues,
            'keyword' => $this->keywords,
            'has_trigger' => $this->hasTrigger === null ? null : (int) $this->hasTrigger,
            'set' => $this->setId,
            'block' => $this->blocks,
            'rarity' => $this->rarities,
            'language' => array_map(static fn (OnePieceCardLanguage $l): string => $l->value, $this->languages),
        ];

        return array_filter($parameters, static fn (mixed $value): bool => $value !== null && $value !== []);
    }

    /**
     * Parameter => the values the filter set aside, each as text safe to print (see {@see OnePieceQueryReader}).
     * Empty on a round trip: `toQuery()` never writes one back.
     *
     * @return array<string, list<string>>
     */
    public function discarded(): array
    {
        return $this->discarded;
    }

    /** As `CardListFilter` reads it: a positive integer, else no game; `0` is the explicit « none ». */
    private static function game(mixed $value): ?int
    {
        $text = \is_int($value) ? (string) $value : (\is_string($value) ? trim($value) : '');

        return preg_match(self::INTEGER, $text) === 1 && (int) $text > 0 ? (int) $text : null;
    }

    private static function search(string $text): ?string
    {
        $valid = mb_check_encoding($text, 'UTF-8') && !str_contains($text, "\0");

        return $valid && mb_strlen($text) <= self::SEARCH_LENGTH ? $text : null;
    }

    /**
     * The chosen cases, de-duplicated, in the order the enum declares them — independent of the order of the clicks.
     *
     * @template T of \BackedEnum
     * @param class-string<T> $enum
     * @return list<T>
     */
    private static function enums(OnePieceQueryReader $reader, string $parameter, string $enum): array
    {
        $chosen = $reader->many($parameter, static fn (string $v): ?\BackedEnum => $enum::tryFrom(mb_strtolower($v)));

        return array_values(array_filter(
            $enum::cases(),
            static fn (\BackedEnum $case): bool => \in_array($case, $chosen, true),
        ));
    }

    /**
     * @template T of int|string
     * @param list<T> $values
     * @return list<T>
     */
    private static function sorted(array $values): array
    {
        $unique = array_values(array_unique($values));
        sort($unique);

        return $unique;
    }
}
