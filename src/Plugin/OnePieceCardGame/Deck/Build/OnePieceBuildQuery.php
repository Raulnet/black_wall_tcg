<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\ParameterType;

/**
 * The SQL of the deck builder's catalogue, written from a {@see OnePieceBuildCriteria} and the Leader's colours —
 * one-piece E2/3.3. Pure: it builds text and parameters, {@see OnePieceBuildCatalog} executes them.
 *
 * **One entry per card number, read on its BASE printing** (ADR 0196, hypothesis 3): the row whose printing id is the
 * card number (`c.origin_id = op.card_number`, ADR 0191). A number without that row is never an entry. The
 * characteristics are the base's; only the Set criterion looks at every printing of the number, so a card reprinted
 * in another Set is found under it and still shown by its base.
 *
 * **Two kinds of criterion, kept apart.** The EXPLICIT ones (search, colour, cost, Counter, Set, keyword) narrow the
 * rows in `WHERE`. The IMPLICIT ones — the Leader rule and « couleurs du Leader seulement » — are three boolean
 * expressions over those same rows: {@see self::shown()}, {@see self::hiddenByCategory()},
 * {@see self::hiddenByLeaderColours()}, disjoint, so one `COUNT(*) FILTER` query says how many entries are shown and
 * how many each implicit rule hides, under the explicit criteria the reader chose. The explicit `category[]` sits in
 * `shown()` and `hiddenByLeaderColours()` only: a Leader is hidden as « not a deck card » whatever was ticked.
 *
 * **Without a Leader** (`$leaderColours === null`), or when the criteria pick one (`pick=leader`, E2/5.2.1), only
 * Leaders are shown (specification §2, 5.1.2.2: no colour to
 * compare against yet); `category[]` and `leader_colors_only` do not apply. **With one**, Leaders and DON!! are never
 * shown (5.1.2.1), and by default a card is shown only if ONE of its colours is the Leader's (5.1.2.2, E2/3.1).
 */
final readonly class OnePieceBuildQuery
{
    public const FROM = 'FROM card c INNER JOIN card_one_piece op ON op.id = c.id';

    /**
     * @param list<string>                                    $clauses
     * @param array<string, int|string|list<int>|list<string>> $parameters
     * @param array<string, ParameterType|ArrayParameterType>  $types
     */
    private function __construct(
        private array $clauses,
        private array $parameters,
        private array $types,
        private string $shown,
        private string $hiddenByCategory,
        private string $hiddenByLeaderColours,
    ) {
    }

    /** @param list<OnePieceColor>|null $leaderColours `null`: no Leader is set */
    public static function of(OnePieceBuildCriteria $criteria, int $gameId, ?array $leaderColours): self
    {
        $query = new self(
            ['c.game_id = :game', 'c.origin_id = op.card_number'],
            ['game' => $gameId],
            ['game' => ParameterType::INTEGER],
            'TRUE',
            'FALSE',
            'FALSE',
        );

        return $query->explicit($criteria)->implicit($criteria, $leaderColours);
    }

    /** `FROM … WHERE …`, ready to follow a `SELECT`: the base printings the explicit criteria retain. */
    public function sql(): string
    {
        return self::FROM . ' WHERE ' . implode(' AND ', $this->clauses);
    }

    public function shown(): string
    {
        return $this->shown;
    }

    public function hiddenByCategory(): string
    {
        return $this->hiddenByCategory;
    }

    public function hiddenByLeaderColours(): string
    {
        return $this->hiddenByLeaderColours;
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

    private function explicit(OnePieceBuildCriteria $criteria): self
    {
        $query = $this->search($criteria->search)
            ->json('op.colors', 'colors', self::values($criteria->colors))
            ->cost($criteria->costs)
            ->counter($criteria->withoutCounter, $criteria->counters)
            ->json('op.keywords', 'keyword', $criteria->keyword === null ? [] : [$criteria->keyword]);
        if ($criteria->setId === null) {
            return $query;
        }

        return $query->with(
            'EXISTS (SELECT 1 FROM card p INNER JOIN card_one_piece pp ON pp.id = p.id'
            . ' INNER JOIN card_set ps ON ps.id = p.card_set_id WHERE p.game_id = :game'
            . ' AND pp.card_number = op.card_number AND ps.origin_id = :setId)',
            ['setId' => $criteria->setId],
            ['setId' => ParameterType::STRING],
        );
    }

    /** @param list<OnePieceColor>|null $leaderColours */
    private function implicit(OnePieceBuildCriteria $criteria, ?array $leaderColours): self
    {
        $parameters = [...$this->parameters, 'leader' => OnePieceCardCategory::Leader->value];
        $types = [...$this->types, 'leader' => ParameterType::STRING];
        if ($leaderColours === null || $criteria->pickingLeader) {
            return new self(
                $this->clauses,
                $parameters,
                $types,
                'op.category = :leader',
                'op.category <> :leader',
                'FALSE',
            );
        }

        $parameters['deckCategories'] = self::values(OnePieceBuildCriteria::deckCategories());
        $types['deckCategories'] = ArrayParameterType::STRING;
        $admitted = 'op.category IN (:deckCategories)';
        $notDeckCard = "NOT ({$admitted})";
        if ($criteria->categories !== []) {
            $parameters['categories'] = self::values($criteria->categories);
            $types['categories'] = ArrayParameterType::STRING;
            $admitted .= ' AND op.category IN (:categories)';
        }
        if (!$criteria->leaderColoursOnly) {
            return new self($this->clauses, $parameters, $types, $admitted, $notDeckCard, 'FALSE');
        }

        $parameters['leaderColours'] = self::values($leaderColours);
        $types['leaderColours'] = ArrayParameterType::STRING;
        $colour = 'EXISTS (SELECT 1 FROM json_array_elements_text(op.colors) AS lc(x) WHERE lc.x IN (:leaderColours))';
        if ($leaderColours === []) {
            $colour = 'FALSE';
        }

        return new self(
            $this->clauses,
            $parameters,
            $types,
            "{$admitted} AND {$colour}",
            $notDeckCard,
            "{$admitted} AND NOT {$colour}",
        );
    }

    /**
     * @param array<string, int|string|list<int>|list<string>> $parameters
     * @param array<string, ParameterType|ArrayParameterType>  $types
     */
    private function with(string $clause, array $parameters = [], array $types = []): self
    {
        return new self(
            [...$this->clauses, $clause],
            [...$this->parameters, ...$parameters],
            [...$this->types, ...$types],
            $this->shown,
            $this->hiddenByCategory,
            $this->hiddenByLeaderColours,
        );
    }

    /** A name or a card number, anywhere, case-insensitively; `%`, `_` and `\` searched as typed. */
    private function search(?string $search): self
    {
        if ($search === null || $search === '') {
            return $this;
        }

        return $this->with(
            '(LOWER(c.name) LIKE :search OR LOWER(op.card_number) LIKE :search)',
            ['search' => '%' . addcslashes(mb_strtolower($search), '%_\\') . '%'],
            ['search' => ParameterType::STRING],
        );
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

    /** @param list<int> $costs the buttons; {@see OnePieceBuildCriteria::COST_OPEN} is « this cost or more » */
    private function cost(array $costs): self
    {
        if ($costs === []) {
            return $this;
        }
        $exact = array_values(array_filter($costs, static fn (int $c): bool => $c < OnePieceBuildCriteria::COST_OPEN));
        $alternatives = $exact === [] ? [] : ['op.cost IN (:costs)'];
        if (\count($exact) < \count($costs)) {
            $alternatives[] = 'op.cost >= ' . OnePieceBuildCriteria::COST_OPEN;
        }

        return $this->with(
            '(' . implode(' OR ', $alternatives) . ')',
            $exact === [] ? [] : ['costs' => $exact],
            $exact === [] ? [] : ['costs' => ArrayParameterType::INTEGER],
        );
    }

    /** @param list<int> $counters */
    private function counter(bool $withoutCounter, array $counters): self
    {
        $alternatives = [
            ...($withoutCounter ? ['op.counter IS NULL'] : []),
            ...($counters === [] ? [] : ['op.counter IN (:counters)']),
        ];
        if ($alternatives === []) {
            return $this;
        }

        return $this->with(
            '(' . implode(' OR ', $alternatives) . ')',
            $counters === [] ? [] : ['counters' => $counters],
            $counters === [] ? [] : ['counters' => ArrayParameterType::INTEGER],
        );
    }

    /**
     * @param list<OnePieceCardCategory>|list<OnePieceColor> $cases
     * @return list<string>
     */
    private static function values(array $cases): array
    {
        return array_map(static fn (\BackedEnum $case): string => (string) $case->value, $cases);
    }
}
