<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Query;

use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceSetOrder;
use Doctrine\DBAL\ParameterType;
use Doctrine\ORM\EntityManagerInterface;

/**
 * What the corpus of ONE game actually holds, counted per value — the raw material of the filter bar — one-piece
 * E1/3.2. Only queries; {@see OnePieceCardFiltersContext} turns them into options.
 *
 * **Three queries, whatever the corpus**, never one per option: the scalar columns (category, Counter, block, rarity,
 * language) and the three JSON lists (colours, attributes, keywords — unnested by `json_array_elements_text()`, a card
 * counted once per value, `COUNT(DISTINCT)`) in ONE `UNION ALL`, the bounds of cost and power with the
 * `[Déclenchement]` split in a second, the Sets of the game with their card count in a third. The counts are those of
 * the whole game, not of the current filter: a bar that counted under its own filter would show zero beside every
 * colour but the one ticked.
 */
final readonly class OnePieceCardVocabulary
{
    private const SCALARS = [
        'category' => 'op.category',
        'counter_value' => 'op.counter::text',
        'block' => 'op.block',
        'rarity' => 'op.rarity',
        'language' => 'op.language',
    ];

    private const LISTS = [
        'color' => 'op.colors',
        'attribute' => 'op.attributes',
        'keyword' => 'op.keywords',
    ];

    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /**
     * Facet (a filter parameter) => value => number of cards of the game; a `NULL` value is not a value.
     *
     * @return array<string, array<string, int>>
     */
    public function counts(int $gameId): array
    {
        $parts = [];
        foreach (self::SCALARS as $facet => $column) {
            $parts[] = "SELECT '{$facet}' AS facet, {$column} AS value, COUNT(*) AS n " . OnePieceCardCriteria::FROM
                . " WHERE c.game_id = :game AND {$column} IS NOT NULL GROUP BY {$column}";
        }
        foreach (self::LISTS as $facet => $column) {
            $parts[] = "SELECT '{$facet}' AS facet, v.x AS value, COUNT(DISTINCT c.id) AS n "
                . OnePieceCardCriteria::FROM . ", json_array_elements_text({$column}) AS v(x)"
                . ' WHERE c.game_id = :game GROUP BY v.x';
        }

        $counts = array_fill_keys([...array_keys(self::SCALARS), ...array_keys(self::LISTS)], []);
        foreach ($this->rows(implode(' UNION ALL ', $parts), $gameId) as $row) {
            $counts[(string) $row['facet']][(string) $row['value']] = (int) $row['n'];
        }

        return $counts;
    }

    /**
     * The real bounds of cost and power (`null` on a game without cards), and the cards with and without a
     * `[Déclenchement]` text (2.11, `trigger_text`).
     *
     * @return array{costMin: ?int, costMax: ?int, powerMin: ?int, powerMax: ?int, withTrigger: int, cards: int}
     */
    public function bounds(int $gameId): array
    {
        $row = $this->rows(
            'SELECT MIN(op.cost) AS cost_min, MAX(op.cost) AS cost_max, MIN(op.power) AS power_min,'
            . ' MAX(op.power) AS power_max, COUNT(op.trigger_text) AS with_trigger, COUNT(*) AS cards '
            . OnePieceCardCriteria::FROM . ' WHERE c.game_id = :game',
            $gameId,
        )[0] ?? [];
        $int = static fn (mixed $v): ?int => $v === null ? null : (int) $v;

        return [
            'costMin' => $int($row['cost_min'] ?? null),
            'costMax' => $int($row['cost_max'] ?? null),
            'powerMin' => $int($row['power_min'] ?? null),
            'powerMax' => $int($row['power_max'] ?? null),
            'withTrigger' => (int) ($row['with_trigger'] ?? 0),
            'cards' => (int) ($row['cards'] ?? 0),
        ];
    }

    /**
     * The Sets of the game, each with its name and its number of rows — one per printing (3.1.1) —, in the order of
     * {@see OnePieceSetOrder} read off their name, the selector's label: by family, then by number (ADR 0191).
     *
     * @return list<array{value: string, label: string, count: int}>
     */
    public function sets(int $gameId): array
    {
        $rows = $this->rows(
            'SELECT cs.origin_id, cs.name, COUNT(c.id) AS n FROM card_set cs'
            . ' LEFT JOIN card c ON c.card_set_id = cs.id AND c.game_id = cs.game_id'
            . ' WHERE cs.game_id = :game GROUP BY cs.id, cs.origin_id, cs.name ORDER BY cs.origin_id ASC, cs.id ASC',
            $gameId,
        );

        $sets = [];
        foreach ($rows as $row) {
            $sets[(string) $row['origin_id']] = [
                'value' => (string) $row['origin_id'],
                'label' => (string) $row['name'],
                'count' => (int) $row['n'],
            ];
        }

        return array_map(
            static fn (string $seriesId): array => $sets[$seriesId],
            OnePieceSetOrder::sort(array_map(static fn (array $set): string => $set['label'], $sets)),
        );
    }

    /** @return list<array<string, mixed>> */
    private function rows(string $sql, int $gameId): array
    {
        return $this->entityManager->getConnection()->fetchAllAssociative(
            $sql,
            ['game' => $gameId],
            ['game' => ParameterType::INTEGER],
        );
    }
}
