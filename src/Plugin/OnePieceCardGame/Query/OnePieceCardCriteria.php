<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Query;

use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardLanguage;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\ParameterType;

/**
 * The `FROM … WHERE …` of the One Piece card browser, written from a {@see OnePieceCardFilter} — one-piece E1/3.2.
 * Pure: it builds SQL text and its parameters, it executes nothing ({@see OnePieceCardPages} does).
 *
 * **SQL through the DBAL connection, not DQL**: three criteria live in JSON columns (`colors`, `attributes`,
 * `keywords`, 1.1) and DQL has no JSON function; the repository registers no custom one and this task adds no
 * dependency. A JSON list is read by PostgreSQL's own `json_array_elements_text()`, in an `EXISTS` — « the card
 * carries ONE of these values », the union the filter promises (2.4). The rows are hydrated afterwards by DQL, from
 * the ids this query pages.
 *
 * **`game_id` first**, then one clause per criterion: AND between criteria, OR (an `IN`) inside one. A range bound is
 * a plain comparison, so a card WITHOUT that number (a Leader has no cost, an Event no power) never enters a set
 * range — `NULL >= 3` is not true. The Set is the `seriesId` of a Set OF THE GAME (`card_set.origin_id`, 3.1), never
 * an `origin_id` matched across games.
 *
 * **The free text** looks, case-insensitively and anywhere in the string, into the name (what the default path
 * searches), the card number (`op16-0` narrows to a Set, as `origin` does on the default path) and both printed texts
 * (`text`, `trigger_text`): this is a card browser, and « KO » or « Équipage » are words of the text. `%`, `_` and
 * `\` are escaped, so they are searched as typed.
 */
final readonly class OnePieceCardCriteria
{
    /** The tables every query of the catalogue reads, the plugin table joined on the CTI key. */
    public const FROM = 'FROM card c INNER JOIN card_one_piece op ON op.id = c.id';

    /**
     * @param list<string>                                       $clauses
     * @param array<string, int|string|list<int>|list<string>>   $parameters
     * @param array<string, ParameterType|ArrayParameterType>    $types
     */
    private function __construct(
        private array $clauses,
        private array $parameters,
        private array $types,
    ) {
    }

    /** Every card of the game, no criterion. */
    public static function game(int $gameId): self
    {
        return new self(['c.game_id = :game'], ['game' => $gameId], ['game' => ParameterType::INTEGER]);
    }

    public static function of(OnePieceCardFilter $filter, int $gameId): self
    {
        $criteria = self::game($gameId)
            ->search($filter->search)
            ->in('op.category', 'categories', self::values($filter->categories))
            ->json('op.colors', 'colors', self::values($filter->colors))
            ->json('op.attributes', 'attributes', self::values($filter->attributes))
            ->range('op.cost', 'cost', $filter->cost)
            ->range('op.power', 'power', $filter->power)
            ->in('op.counter', 'counters', $filter->counterValues)
            ->json('op.keywords', 'keywords', $filter->keywords)
            ->set($filter->setId)
            ->in('op.block', 'blocks', $filter->blocks)
            ->in('op.rarity', 'rarities', $filter->rarities)
            ->in('op.language', 'languages', self::values($filter->languages));

        return match ($filter->hasTrigger) {
            null => $criteria,
            true => $criteria->with('op.trigger_text IS NOT NULL'),
            false => $criteria->with('op.trigger_text IS NULL'),
        };
    }

    /** `FROM … WHERE …`, ready to follow a `SELECT`. */
    public function sql(): string
    {
        return self::FROM . ' WHERE ' . implode(' AND ', $this->clauses);
    }

    /** @return array<string, int|string|list<int>|list<string>> */
    public function parameters(): array
    {
        return $this->parameters;
    }

    /** @return array<string, ParameterType|ArrayParameterType> */
    public function types(): array
    {
        return $this->types;
    }

    /**
     * @param array<string, int|string|list<int>|list<string>>  $parameters
     * @param array<string, ParameterType|ArrayParameterType>   $types
     */
    private function with(string $clause, array $parameters = [], array $types = []): self
    {
        return new self(
            [...$this->clauses, $clause],
            [...$this->parameters, ...$parameters],
            [...$this->types, ...$types],
        );
    }

    private function search(?string $search): self
    {
        if ($search === null || $search === '') {
            return $this;
        }

        $columns = ['c.name', 'op.card_number', 'op.text', 'op.trigger_text'];
        $likes = array_map(static fn (string $column): string => "LOWER({$column}) LIKE :search", $columns);

        return $this->with(
            '(' . implode(' OR ', $likes) . ')',
            ['search' => '%' . addcslashes(mb_strtolower($search), '%_\\') . '%'],
            ['search' => ParameterType::STRING],
        );
    }

    /** @param list<int>|list<string> $values */
    private function in(string $column, string $name, array $values): self
    {
        if ($values === []) {
            return $this;
        }

        return $this->with("{$column} IN (:{$name})", [$name => $values], [$name => self::arrayType($values)]);
    }

    /** @param list<string> $values « the JSON list carries one of them » */
    private function json(string $column, string $name, array $values): self
    {
        if ($values === []) {
            return $this;
        }

        return $this->with(
            "EXISTS (SELECT 1 FROM json_array_elements_text({$column}) AS {$name}_v(x)"
            . " WHERE {$name}_v.x IN (:{$name}))",
            [$name => $values],
            [$name => ArrayParameterType::STRING],
        );
    }

    private function range(string $column, string $name, OnePieceRange $range): self
    {
        $criteria = $this;
        if ($range->min !== null) {
            $criteria = $criteria->with(
                "{$column} >= :{$name}Min",
                ["{$name}Min" => $range->min],
                ["{$name}Min" => ParameterType::INTEGER],
            );
        }
        if ($range->max !== null) {
            $criteria = $criteria->with(
                "{$column} <= :{$name}Max",
                ["{$name}Max" => $range->max],
                ["{$name}Max" => ParameterType::INTEGER],
            );
        }

        return $criteria;
    }

    private function set(?string $setId): self
    {
        if ($setId === null) {
            return $this;
        }

        return $this->with(
            'c.card_set_id IN (SELECT cs.id FROM card_set cs WHERE cs.game_id = :game AND cs.origin_id = :setId)',
            ['setId' => $setId],
            ['setId' => ParameterType::STRING],
        );
    }

    /**
     * @param list<OnePieceCardCategory>|list<OnePieceColor>|list<OnePieceAttribute>|list<OnePieceCardLanguage> $cases
     * @return list<string>
     */
    private static function values(array $cases): array
    {
        return array_map(static fn (\BackedEnum $case): string => (string) $case->value, $cases);
    }

    /** @param list<int>|list<string> $values */
    private static function arrayType(array $values): ArrayParameterType
    {
        return \is_int($values[0] ?? null) ? ArrayParameterType::INTEGER : ArrayParameterType::STRING;
    }
}
