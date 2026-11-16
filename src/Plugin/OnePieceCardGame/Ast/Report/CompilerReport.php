<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Report;

/**
 * **What one of the three compiler reports found** (one-piece E4/4.2), before it is rendered: the counts per Set and
 * in total (never truncated), the breakdowns (never truncated), the listed rows and the rankings (cut at `--limit`),
 * what the report saw of the run, and what it CANNOT see — a report that does not say what it misses reads as a
 * clean bill.
 *
 * `found` is what `--fail-on-find` tests: the number of findings that are defects. A set-aside explanatory note
 * (`parenthesis_dropped`, 2.8.4.1) is counted, never found.
 */
final class CompilerReport
{
    /** @var array<string, array<string, int>> set => column => count */
    public array $bySet = [];

    /** @var array<string, array<string, int>> title => label => count */
    public array $breakdowns = [];

    /** @var array<string, array<string, int>> title => label => count, highest first, cut at `--limit` */
    public array $rankings = [];

    /** @var list<array<string, string>> */
    public array $rows = [];

    /** @var list<string> what the report saw of the run and of the artifacts */
    public array $seen = [];

    public int $found = 0;

    /**
     * @param list<string> $columns    the per-Set columns, in order
     * @param list<string> $rowColumns the columns of a listed row
     * @param list<string> $blind      what this report cannot see
     */
    public function __construct(
        public readonly string $command,
        public readonly string $title,
        public readonly array $columns,
        public readonly array $rowColumns,
        public readonly array $blind,
    ) {
    }

    /** @param list<string> $sets every Set of the scope gets a line, zeros included */
    public function openSets(array $sets): void
    {
        foreach ($sets as $set) {
            $this->bySet[$set] = array_fill_keys($this->columns, 0);
        }
    }

    public function count(string $set, string $column, int $by = 1): void
    {
        $this->bySet[$set][$column] = ($this->bySet[$set][$column] ?? 0) + $by;
    }

    /** @return array<string, int> */
    public function total(): array
    {
        $total = array_fill_keys($this->columns, 0);
        foreach ($this->bySet as $counts) {
            foreach ($counts as $column => $count) {
                $total[$column] += $count;
            }
        }

        return $total;
    }

    public function tally(string $title, string $label, int $by = 1): void
    {
        $this->breakdowns[$title][$label] = ($this->breakdowns[$title][$label] ?? 0) + $by;
    }

    /** @param array<string, string> $row */
    public function row(array $row): void
    {
        $this->rows[] = $row;
    }
}
