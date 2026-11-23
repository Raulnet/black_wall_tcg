<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

use App\Core\Math\Hypergeometric;

/**
 * The rows of the effect index a deck carries, and what the effect KPI count of them — one-piece E3/2.8.
 *
 * {@see rows()} turns the index entries of some families into {@see OnePieceEffectRow}s, one per node the index named,
 * in the index's order; the family is the index's, never re-decided here. {@see copies()} and {@see seenByTurn()}
 * count the main deck's rows in three nested groups of distinct cards:
 * - `all`: a card with at least one row of the family;
 * - `possible`: at least one row in its text (not `[Déclenchement]`, 10.1.5) that the Leader does not make impossible;
 * - `unconditional`: at least one row in its text without any condition (8.3.2, 8.3.3).
 *
 * The probabilities draw the `possible` and `unconditional` copies among the cards seen by turn T
 * ({@see OnePieceTurnModel::cardsSeen()}), as `seen_by_turn` does (6.3.1) — seen, not held.
 */
final class OnePieceEffectRows
{
    public const GROUPS = ['all', 'possible', 'unconditional'];

    public function __construct(
        private readonly Hypergeometric $hypergeometric,
        private readonly OnePieceTurnModel $turnModel,
    ) {
    }

    /**
     * @param list<string> $families
     *
     * @return list<OnePieceEffectRow>
     */
    public function rows(
        OnePieceCompiledDeck $deck,
        OnePiecePopulation $population,
        OnePieceLeaderConditions $leader,
        array $families,
    ): array {
        $rows = [];
        foreach ($families as $family) {
            foreach ($deck->entries($family) as $entry) {
                $card = (string) $entry['card'];
                $found = $deck->effect($card, (string) ($entry['effect'] ?? ''));
                if (null === $found) {
                    continue;
                }
                foreach ((array) ($entry['nodes'] ?? []) as $named) {
                    $node = OnePieceCompiledDeck::node($found['effect'], (string) ($named['id'] ?? ''));
                    if (null !== $node) {
                        $rows[] = $this->row($population, $leader, $family, $card, $found, $node);
                    }
                }
            }
        }

        return $rows;
    }

    /**
     * The distinct cards and their copies in each group; the Leader's rows are not in the draw.
     *
     * @param list<OnePieceEffectRow> $rows
     *
     * @return array<string, int>
     */
    public function copies(array $rows): array
    {
        $copies = array_fill_keys(self::GROUPS, 0);
        foreach (self::GROUPS as $group) {
            $seen = [];
            foreach ($rows as $row) {
                if (!$row->leader && !isset($seen[$row->card]) && $this->in($row, $group)) {
                    $seen[$row->card] = true;
                    $copies[$group] += $row->copies;
                }
            }
        }

        return $copies;
    }

    /**
     * Per seat and turn 1 to 10: the cards seen, and P(at least one `possible`, one `unconditional` card seen).
     *
     * @param list<OnePieceEffectRow> $rows
     *
     * @return array<string, mixed>
     */
    public function seenByTurn(OnePiecePopulation $population, array $rows): array
    {
        $size = $population->size();
        $copies = $this->copies($rows);
        $payload = [];
        foreach (OnePieceSeat::cases() as $seat) {
            for ($turn = 1; $turn <= OnePieceDrawKpi::TURNS; ++$turn) {
                $seen = $this->turnModel->cardsSeen($seat, $turn);
                $payload[$seat->value][$turn] = [
                    'cards_seen' => $seen,
                    'possible' => $this->hypergeometric->atLeastOne($size, $copies['possible'], $seen),
                    'unconditional' => $this->hypergeometric->atLeastOne($size, $copies['unconditional'], $seen),
                ];
            }
        }

        return $payload;
    }

    /**
     * The main deck's rows grouped by card, `[{number, copies, entries}]` in the deck's order; `$describe` adds the
     * family's own reading of a row to {@see OnePieceEffectRow::describe()}.
     *
     * @param list<OnePieceEffectRow>                           $rows
     * @param callable(OnePieceEffectRow): array<string, mixed> $describe
     *
     * @return list<array<string, mixed>>
     */
    public function byCard(array $rows, bool $leader, callable $describe): array
    {
        $cards = [];
        foreach ($rows as $row) {
            if ($row->leader !== $leader) {
                continue;
            }
            $cards[$row->card] ??= ['copies' => $row->copies, 'entries' => [], 'number' => $row->card];
            $entry = $row->describe() + $describe($row);
            ksort($entry, \SORT_STRING);
            $cards[$row->card]['entries'][] = $entry;
        }

        return array_values($cards);
    }

    /**
     * The conditions that govern a node: the effect's own (8.3.2), and the « if » of the node and of every instruction
     * BEFORE it in the effect — the effects written after an « if » clause are not resolved while it is not
     * satisfied (8.3.3), which the official FAQ applies across a « Then » (EB05-033). The artifact writes a condition
     * on the instruction that prints it; its scope over the next ones is read here, the compiler is not touched.
     *
     * @param array<string, mixed> $effect
     * @param array<string, mixed> $node
     *
     * @return list<array<string, mixed>>
     */
    public static function conditions(array $effect, array $node): array
    {
        $conditions = \is_array($effect['condition'] ?? null) ? [$effect['condition']] : [];
        $id = (string) ($node['id'] ?? '');
        foreach (array_filter((array) ($effect['instructions'] ?? []), 'is_array') as $instruction) {
            $holds = ($instruction['id'] ?? null) === $id
                || null !== OnePieceCompiledDeck::node(['instructions' => [$instruction]], $id);
            if (\is_array($instruction['condition'] ?? null)) {
                $conditions[] = $instruction['condition'];
            }
            if ($holds) {
                if (($instruction['id'] ?? null) !== $id && \is_array($node['condition'] ?? null)) {
                    $conditions[] = $node['condition'];
                }

                return $conditions;
            }
        }
        if (\is_array($node['condition'] ?? null)) {
            $conditions[] = $node['condition'];
        }

        return $conditions;
    }

    private function in(OnePieceEffectRow $row, string $group): bool
    {
        return match ($group) {
            'possible' => $row->possible(),
            'unconditional' => $row->unconditional(),
            default => true,
        };
    }

    /**
     * One row of a node read in its effect: its copies, its conditions (8.3.2, 8.3.3) and its `never` — public since
     * the E3/2.9, whose KPI build rows for nodes no index family names (a keyword granted, a cost, a card played).
     *
     * @param array{section: string, effect: array<string, mixed>} $found
     * @param array<string, mixed>                                 $node
     */
    public function row(
        OnePiecePopulation $population,
        OnePieceLeaderConditions $leader,
        string $family,
        string $card,
        array $found,
        array $node,
    ): OnePieceEffectRow {
        $effect = $found['effect'];
        $conditions = self::conditions($effect, $node);
        $restrictions = array_map(
            static fn (mixed $r): string => \is_array($r) ? (string) ($r['keyword'] ?? '') : '',
            (array) ($effect['restrictions'] ?? []),
        );
        $isLeader = $card === $leader->number;
        $never = [] !== array_filter(
            $conditions,
            static fn (array $tree): bool => OnePieceLeaderConditions::NEVER === $leader->verdict($tree),
        );

        return new OnePieceEffectRow(
            $card,
            $isLeader ? 1 : ($population->card($card)->copies ?? 0),
            $isLeader,
            $family,
            $found['section'],
            $effect,
            $node,
            [] !== $conditions || [] !== array_intersect($restrictions, OnePieceEffectRow::CONDITION_RESTRICTIONS),
            $never,
        );
    }
}
