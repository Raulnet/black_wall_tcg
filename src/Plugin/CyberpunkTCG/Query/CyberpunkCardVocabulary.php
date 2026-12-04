<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Query;

use App\Core\Game\Entity\Classification;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;

/**
 * What the Cyberpunk TCG bar of `/cards` offers, counted in the game's rows (cyberpunk E2/5.1): every value of every
 * criterion with its number of **cards** — `COUNT(DISTINCT source_card_id)`, so a value only a variant carries
 * (French, `Iconic Legend`) counts the cards that have such a printing, and every other value counts cards, not
 * printings. Counted over the GAME, never under the current filter: an option says what it would find alone.
 *
 * `game_id` first in every query; the classifications are this game's own (ADR 0512).
 */
final readonly class CyberpunkCardVocabulary
{
    private const FROM = 'FROM card c INNER JOIN card_cyberpunk cc ON cc.id = c.id WHERE c.game_id = :game';

    private const COUNT = 'COUNT(DISTINCT cc.source_card_id)';

    private const COLUMNS = [
        'color' => 'cc.color',
        'type' => 'cc.card_type',
        'rarity' => 'cc.rarity',
        'language' => 'cc.language',
        'sellable' => 'CAST(cc.eddiable AS INT)',
    ];

    private const FACETS = ['keyword' => 'ast_keywords', 'genre' => 'ast_genres', 'verb' => 'ast_verbs'];

    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /** @return array<string, array<int|string, int>> criterion => value => cards, `tag` by classification origin id */
    public function counts(int $gameId): array
    {
        $counts = [];
        foreach (self::COLUMNS as $criterion => $column) {
            $counts[$criterion] = $this->pairs(
                "SELECT {$column}, ".self::COUNT.' '.self::FROM." AND {$column} IS NOT NULL GROUP BY 1",
                ['game' => $gameId],
            );
        }
        foreach (self::FACETS as $criterion => $column) {
            $counts[$criterion] = $this->pairs(
                'SELECT f.x, '.self::COUNT.' FROM card c INNER JOIN card_cyberpunk cc ON cc.id = c.id'
                ." CROSS JOIN LATERAL json_array_elements_text(cc.{$column}) AS f(x)"
                .' WHERE c.game_id = :game GROUP BY 1',
                ['game' => $gameId],
            );
        }
        $counts['tag'] = $this->pairs(
            'SELECT cl.origin_id, '.self::COUNT.' FROM card c INNER JOIN card_cyberpunk cc ON cc.id = c.id'
            .' INNER JOIN card_classification ccl ON ccl.card_id = c.id'
            .' INNER JOIN classification cl ON cl.id = ccl.classification_id'
            .' WHERE c.game_id = :game AND cl.game_id = :game AND cl.category = :tag GROUP BY 1',
            ['game' => $gameId, 'tag' => Classification::CATEGORY_TAG],
        );

        return $counts;
    }

    /**
     * The cards of each effect group — those whose « what the card does » has ANY of the group's values, the union
     * choosing the group asks (ADR 0550).
     *
     * @param array<string, list<string>> $groups group id => its values
     * @return array<string, int>
     */
    public function groupCounts(int $gameId, array $groups): array
    {
        $counts = [];
        foreach ($groups as $group => $members) {
            $counts[$group] = (int) $this->connection()->fetchOne(
                'SELECT '.self::COUNT.' '.self::FROM.' AND EXISTS (SELECT 1 FROM'
                .' json_array_elements_text(cc.ast_verbs) AS g(x) WHERE g.x IN (:members))',
                ['game' => $gameId, 'members' => $members],
                ['members' => ArrayParameterType::STRING],
            );
        }

        return $counts;
    }

    /** @return array<string, string> classification origin id => its name, this game's tags only */
    public function tagNames(int $gameId): array
    {
        /** @var array<string, string> $names */
        $names = $this->connection()->fetchAllKeyValue(
            'SELECT origin_id, name FROM classification WHERE game_id = :game AND category = :tag ORDER BY name',
            ['game' => $gameId, 'tag' => Classification::CATEGORY_TAG],
        );

        return $names;
    }

    /**
     * @return array{cards: int, printings: int, costMin: ?int, costMax: ?int, noCost: int, powerMin: ?int,
     *               powerMax: ?int, noPower: int, ramMin: ?int, ramMax: ?int}
     */
    public function bounds(int $gameId): array
    {
        $row = $this->connection()->fetchAssociative(
            'SELECT '.self::COUNT.' AS cards, COUNT(*) AS printings,'
            .' MIN(cc.cost) AS cost_min, MAX(cc.cost) AS cost_max,'
            .' COUNT(DISTINCT cc.source_card_id) FILTER (WHERE cc.cost IS NULL) AS no_cost,'
            .' MIN(cc.power) AS power_min, MAX(cc.power) AS power_max,'
            .' COUNT(DISTINCT cc.source_card_id) FILTER (WHERE cc.power IS NULL) AS no_power,'
            .' MIN(cc.ram) AS ram_min, MAX(cc.ram) AS ram_max '.self::FROM,
            ['game' => $gameId],
        ) ?: [];
        $int = static fn (string $key): ?int => isset($row[$key]) ? (int) $row[$key] : null;

        return [
            'cards' => (int) $int('cards'), 'printings' => (int) $int('printings'),
            'costMin' => $int('cost_min'), 'costMax' => $int('cost_max'), 'noCost' => (int) $int('no_cost'),
            'powerMin' => $int('power_min'), 'powerMax' => $int('power_max'), 'noPower' => (int) $int('no_power'),
            'ramMin' => $int('ram_min'), 'ramMax' => $int('ram_max'),
        ];
    }

    /** @return list<array{value: string, label: string, count: int}> the game's Sets, by name, with their cards */
    public function sets(int $gameId): array
    {
        $rows = $this->connection()->fetchAllAssociative(
            'SELECT cs.origin_id AS value, cs.name AS label, '.self::COUNT.' AS count'
            .' FROM card c INNER JOIN card_cyberpunk cc ON cc.id = c.id INNER JOIN card_set cs ON cs.id = c.card_set_id'
            .' WHERE c.game_id = :game AND cs.game_id = :game GROUP BY cs.origin_id, cs.name ORDER BY cs.name',
            ['game' => $gameId],
        );

        return array_map(static fn (array $row): array => [
            'value' => (string) $row['value'],
            'label' => (string) $row['label'],
            'count' => (int) $row['count'],
        ], $rows);
    }

    /**
     * @param array<string, int|string> $parameters
     * @return array<int|string, int>
     */
    private function pairs(string $sql, array $parameters): array
    {
        $pairs = [];
        foreach ($this->connection()->fetchAllNumeric($sql, $parameters) as [$value, $count]) {
            $pairs[(string) $value] = (int) $count;
        }

        return $pairs;
    }

    private function connection(): Connection
    {
        return $this->entityManager->getConnection();
    }
}
