<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Query;

use App\Core\Card\Query\CardCatalogFilterInterface;

/**
 * The criteria of `/cards` for Cyberpunk TCG (cyberpunk E2/5.1, ADR 0546), read from the query string and validated
 * against whitelists this filter owns — never against the database, `CardCatalogInterface::filter()` has no game.
 *
 * - **closed lists, from the rulebook**: the colors (3.20.4: Red, Green, Blue, Yellow) and the card types (4.1: Legend,
 *   Unit, Gear, Program), written lowercase in the url;
 * - **closed lists, from the plugin's files**: keyword, genre and verb ({@see CyberpunkFacetDictionary});
 * - **open forms, checked by shape**: a classification is its `classification.origin_id` (`tyger-claws`), a rarity as
 *   printed (`Nova Rare`), a language two letters, a Set its `card_set.origin_id`, a collection number as printed
 *   (`005a`, `β005a`) — an unknown one finds no card, which the chip explains;
 * - **ranges**: cost, power, RAM, with « without a cost » and « without power » asked explicitly
 *   ({@see CyberpunkRange});
 * - **sellable** (3.12.1, the Sell Tag — `card_cyberpunk.eddiable`): yes or no;
 * - **printings**: one card once by default, `printing=all` every printing;
 * - **effect groups** (ADR 0550): `group[]` is a shortcut for its verbs — the url `group[]=gigs` reads as the union of
 *   the verbs of Gigs, and the filter carries VERBS only ({@see self::toQuery()} never writes a group). A group is
 *   « chosen » when all its verbs are ({@see self::$groups}); the form echoes them in `shown_group[]`, so a group
 *   still selected on submit is not expanded again — a verb taken off by hand stays off and leaves the others —, and
 *   a group the form no longer selects takes its verbs away.
 *
 * A list criterion is a **union** inside itself and an **intersection** with the others. Lists are sorted and without
 * duplicates, so the url after a round trip does not depend on the order of selection. What the reader set aside is
 * kept, the bar says it.
 */
final readonly class CyberpunkCardFilter implements CardCatalogFilterInterface
{
    public const COLORS = ['red' => 'Red', 'green' => 'Green', 'blue' => 'Blue', 'yellow' => 'Yellow'];

    public const TYPES = ['legend' => 'Legend', 'unit' => 'Unit', 'gear' => 'Gear', 'program' => 'Program'];

    public const ALL_PRINTINGS = 'all';

    public const SEARCH_LENGTH = 200;

    private const INTEGER = '/^\d{1,7}$/';

    private const TAG = '/^[a-z0-9]+(-[a-z0-9]+)*$/';

    private const RARITY = '/^[A-Za-z]+( [A-Za-z]+)*$/';

    private const LANGUAGE = '/^[a-z]{2}$/';

    private const SET = '/^[A-Za-z0-9]+(-[A-Za-z0-9]+)*$/';

    private const NUMBER = '/^[\p{L}\p{N}]{1,32}$/u';

    /**
     * @param list<string>               $colors    keys of {@see self::COLORS}
     * @param list<string>               $types     keys of {@see self::TYPES}
     * @param list<string>               $tags      classification origin ids
     * @param list<string>               $rarities  as printed
     * @param list<string>               $languages
     * @param list<string>               $keywords  keyword dictionary ids
     * @param list<string>               $genres    genre ids of the schema
     * @param list<string>               $verbs     verb dictionary ids, every chosen group's included
     * @param array<string, list<string>> $discarded parameter => the values the reader set aside
     * @param list<string>               $groups    the effect groups all of whose verbs are chosen, derived
     */
    public function __construct(
        public ?int $gameId = null,
        public ?string $search = null,
        public array $colors = [],
        public array $types = [],
        public array $tags = [],
        public array $rarities = [],
        public array $languages = [],
        public CyberpunkRange $cost = new CyberpunkRange(),
        public CyberpunkRange $power = new CyberpunkRange(),
        public CyberpunkRange $ram = new CyberpunkRange(),
        public ?bool $sellable = null,
        public ?string $number = null,
        public ?string $setId = null,
        public bool $allPrintings = false,
        public array $keywords = [],
        public array $genres = [],
        public array $verbs = [],
        private array $discarded = [],
        public array $groups = [],
    ) {
    }

    /** @param array<string, mixed> $query */
    public static function fromQuery(array $query, CyberpunkFacetDictionary $dictionary): self
    {
        $reader = new CyberpunkQueryReader($query);
        $shape = static fn (string $pattern): \Closure
            => static fn (string $v): ?string => preg_match($pattern, $v) === 1 && \strlen($v) <= 64 ? $v : null;
        $in = static fn (array $allowed): \Closure
            => static fn (string $v): ?string => \in_array($v, $allowed, true) ? $v : null;
        $lower = static fn (array $allowed): \Closure
            => static fn (string $v): ?string => isset($allowed[mb_strtolower($v)]) ? mb_strtolower($v) : null;

        return new self(
            self::game($query['game'] ?? null),
            $reader->one('q', self::search(...)),
            self::sorted($reader->many('color', $lower(self::COLORS))),
            self::sorted($reader->many('type', $lower(self::TYPES))),
            self::sorted($reader->many('tag', $shape(self::TAG))),
            self::sorted($reader->many('rarity', $shape(self::RARITY))),
            self::sorted($reader->many('language', $shape(self::LANGUAGE))),
            self::range($reader, 'cost', true),
            self::range($reader, 'power', true),
            self::range($reader, 'ram', false),
            $reader->one('sellable', static fn (string $v): ?bool => ['1' => true, '0' => false][$v] ?? null),
            $reader->one('number', static fn (string $v): ?string => preg_match(self::NUMBER, $v) === 1 ? $v : null),
            $reader->one('set', $shape(self::SET)),
            $reader->one('printing', $in([self::ALL_PRINTINGS])) !== null,
            self::sorted($reader->many('keyword', $in($dictionary->ids(CyberpunkFacetDictionary::KEYWORD)))),
            self::sorted($reader->many('genre', $in($dictionary->ids(CyberpunkFacetDictionary::GENRE)))),
            $verbs = self::verbs($reader, $dictionary),
            $reader->discarded(),
            self::complete($verbs, $dictionary),
        );
    }

    /** The game parameter is not a criterion: it is the catalogue itself, so it never makes the filter active. */
    public function isActive(): bool
    {
        return \count($this->toQuery()) > ($this->gameId === null ? 0 : 1);
    }

    /** @return array<string, int|string|list<int|string>> */
    public function toQuery(): array
    {
        $parameters = [
            'game' => $this->gameId,
            'q' => $this->search,
            'color' => $this->colors,
            'type' => $this->types,
            'tag' => $this->tags,
            'rarity' => $this->rarities,
            'language' => $this->languages,
            ...$this->cost->toQuery('cost'),
            ...$this->power->toQuery('power'),
            ...$this->ram->toQuery('ram'),
            'sellable' => $this->sellable === null ? null : (int) $this->sellable,
            'number' => $this->number,
            'set' => $this->setId,
            'printing' => $this->allPrintings ? self::ALL_PRINTINGS : null,
            'keyword' => $this->keywords,
            'genre' => $this->genres,
            'verb' => $this->verbs,
        ];

        return array_filter($parameters, static fn (mixed $value): bool => $value !== null && $value !== []);
    }

    /** @return array<string, list<string>> parameter => the values the url asked and the filter set aside */
    public function discarded(): array
    {
        return $this->discarded;
    }

    /**
     * The verbs asked, and those of the groups the form newly selects; minus those of the groups it showed chosen and
     * no longer selects (ADR 0550).
     *
     * @return list<string>
     */
    private static function verbs(CyberpunkQueryReader $reader, CyberpunkFacetDictionary $dictionary): array
    {
        $in = static fn (array $allowed): \Closure
            => static fn (string $v): ?string => \in_array($v, $allowed, true) ? $v : null;
        $groupIds = $dictionary->ids(CyberpunkFacetDictionary::GROUP);
        $verbs = $reader->many('verb', $in($dictionary->ids(CyberpunkFacetDictionary::VERB)));
        $chosen = array_values(array_unique($reader->many('group', $in($groupIds))));
        $shown = array_values(array_unique($reader->many('shown_group', $in($groupIds))));
        foreach (array_diff($chosen, $shown) as $group) {
            $verbs = [...$verbs, ...$dictionary->members($group)];
        }
        foreach (array_diff($shown, $chosen) as $group) {
            $verbs = array_diff($verbs, $dictionary->members($group));
        }

        return self::sorted(array_values($verbs));
    }

    /**
     * The groups all of whose verbs are chosen, in the dictionary's order.
     *
     * @param list<string> $verbs
     * @return list<string>
     */
    private static function complete(array $verbs, CyberpunkFacetDictionary $dictionary): array
    {
        return array_values(array_filter(
            $dictionary->ids(CyberpunkFacetDictionary::GROUP),
            static fn (string $group): bool => array_diff($dictionary->members($group), $verbs) === [],
        ));
    }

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

    private static function range(CyberpunkQueryReader $reader, string $prefix, bool $withNone): CyberpunkRange
    {
        $integer = static fn (string $v): ?int => preg_match(self::INTEGER, $v) === 1 ? (int) $v : null;
        $yes = static fn (string $v): ?bool => $v === '1' ? true : null;
        // RAM has no « none » to ask: its parameter is read and set aside, so the bar says it was ignored.
        $none = $reader->one($prefix.'_none', $withNone ? $yes : static fn (string $v): ?bool => null);

        return new CyberpunkRange(
            $reader->one($prefix.'_min', $integer),
            $reader->one($prefix.'_max', $integer),
            $none === true,
        );
    }

    /**
     * @param list<string> $values
     * @return list<string>
     */
    private static function sorted(array $values): array
    {
        $unique = array_values(array_unique($values));
        sort($unique);

        return $unique;
    }
}
