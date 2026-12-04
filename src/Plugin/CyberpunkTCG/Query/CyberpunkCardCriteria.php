<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Query;

use App\Core\Game\Entity\Classification;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\ParameterType;

/**
 * A {@see CyberpunkCardFilter} as SQL on `card` and `card_cyberpunk` (cyberpunk E2/5.1): `game_id` first, then one
 * clause per criterion that is set — every value a bound parameter, never a string in the SQL.
 *
 * A list criterion is a union (`IN`, or `EXISTS` on a JSON facet or on the game's classifications), two criteria an
 * intersection (`AND`). The clauses select PRINTINGS; « one card once » is {@see CyberpunkCardPages}' business, which
 * keeps one matching printing per card.
 */
final readonly class CyberpunkCardCriteria
{
    public const FROM = 'FROM card c INNER JOIN card_cyberpunk cc ON cc.id = c.id';

    /**
     * @param list<string>                                    $clauses
     * @param array<string, mixed>                            $parameters
     * @param array<string, ParameterType|ArrayParameterType> $types
     */
    private function __construct(
        private array $clauses,
        private array $parameters,
        private array $types,
        public bool $allPrintings,
    ) {
    }

    /** Every printing of the game: the unfiltered population. */
    public static function game(int $gameId, bool $allPrintings = false): self
    {
        return new self(['c.game_id = :game'], ['game' => $gameId], ['game' => ParameterType::INTEGER], $allPrintings);
    }

    public static function of(CyberpunkCardFilter $filter, int $gameId): self
    {
        $criteria = self::game($gameId, $filter->allPrintings)
            ->search($filter->search)
            ->in('cc.color', 'colors', self::printed($filter->colors, CyberpunkCardFilter::COLORS))
            ->in('cc.card_type', 'types', self::printed($filter->types, CyberpunkCardFilter::TYPES))
            ->tags($filter->tags)
            ->in('cc.rarity', 'rarities', $filter->rarities)
            ->in('cc.language', 'languages', $filter->languages)
            ->range('cc.cost', 'cost', $filter->cost)
            ->range('cc.power', 'power', $filter->power)
            ->range('cc.ram', 'ram', $filter->ram)
            ->json('cc.ast_keywords', 'keywords', $filter->keywords)
            ->json('cc.ast_genres', 'genres', $filter->genres)
            ->json('cc.ast_verbs', 'verbs', $filter->verbs)
            ->set($filter->setId);
        if ($filter->number !== null) {
            $criteria = $criteria->with('cc.collector_number = :number', ['number' => $filter->number], [
                'number' => ParameterType::STRING,
            ]);
        }

        return $filter->sellable === null
            ? $criteria
            : $criteria->with('cc.eddiable = :sellable', ['sellable' => $filter->sellable], [
                'sellable' => ParameterType::BOOLEAN,
            ]);
    }

    public function sql(): string
    {
        return self::FROM.' WHERE '.implode(' AND ', $this->clauses);
    }

    /** @return array<string, mixed> */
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
     * @param array<string, mixed>                            $parameters
     * @param array<string, ParameterType|ArrayParameterType> $types
     */
    private function with(string $clause, array $parameters = [], array $types = []): self
    {
        return new self(
            [...$this->clauses, $clause],
            [...$this->parameters, ...$parameters],
            [...$this->types, ...$types],
            $this->allPrintings,
        );
    }

    /** The name, as the default filter of `/cards` searches it. */
    private function search(?string $search): self
    {
        if ($search === null) {
            return $this;
        }

        return $this->with(
            'LOWER(c.name) LIKE :search',
            ['search' => '%'.addcslashes(mb_strtolower($search), '%_\\').'%'],
            ['search' => ParameterType::STRING],
        );
    }

    /** @param list<string> $values */
    private function in(string $column, string $name, array $values): self
    {
        if ($values === []) {
            return $this;
        }

        return $this->with("{$column} IN (:{$name})", [$name => $values], [$name => ArrayParameterType::STRING]);
    }

    /** @param list<string> $tags classification origin ids, in THIS game's vocabulary (ADR 0512) */
    private function tags(array $tags): self
    {
        if ($tags === []) {
            return $this;
        }

        return $this->with(
            'EXISTS (SELECT 1 FROM card_classification ccl INNER JOIN classification cl'
            .' ON cl.id = ccl.classification_id WHERE ccl.card_id = c.id AND cl.game_id = :game'
            .' AND cl.category = :tagCategory AND cl.origin_id IN (:tags))',
            ['tagCategory' => Classification::CATEGORY_TAG, 'tags' => $tags],
            ['tagCategory' => ParameterType::STRING, 'tags' => ArrayParameterType::STRING],
        );
    }

    /** @param list<string> $values */
    private function json(string $column, string $name, array $values): self
    {
        if ($values === []) {
            return $this;
        }

        return $this->with(
            "EXISTS (SELECT 1 FROM json_array_elements_text({$column}) AS {$name}_v(x)"
            ." WHERE {$name}_v.x IN (:{$name}))",
            [$name => $values],
            [$name => ArrayParameterType::STRING],
        );
    }

    private function range(string $column, string $name, CyberpunkRange $range): self
    {
        $bounds = [];
        $parameters = [];
        if ($range->min !== null) {
            $bounds[] = "{$column} >= :{$name}Min";
            $parameters[$name.'Min'] = $range->min;
        }
        if ($range->max !== null) {
            $bounds[] = "{$column} <= :{$name}Max";
            $parameters[$name.'Max'] = $range->max;
        }
        $alternatives = $bounds === [] ? [] : ['('.implode(' AND ', $bounds).')'];
        if ($range->none) {
            $alternatives[] = "{$column} IS NULL";
        }
        if ($alternatives === []) {
            return $this;
        }

        return $this->with(
            '('.implode(' OR ', $alternatives).')',
            $parameters,
            array_map(static fn (): ParameterType => ParameterType::INTEGER, $parameters),
        );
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
     * @param list<string>          $keys
     * @param array<string, string> $printed url key => the value the corpus prints
     * @return list<string>
     */
    private static function printed(array $keys, array $printed): array
    {
        return array_map(static fn (string $key): string => $printed[$key], $keys);
    }
}
