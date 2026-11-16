<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Report;

use App\Plugin\OnePieceCardGame\Ast\Generation\ArtifactDirectory;

/**
 * **A {@see CompilerReport} as text, Markdown or JSON** (one-piece E4/4.2). The counts per Set, the total and the
 * breakdowns are never cut; the rows and the rankings stop at `limit` (`0`: all) and say how many there were. No
 * clock, no path: the same artifacts render the same bytes.
 */
final class ReportRenderer
{
    public const FORMATS = ['text', 'markdown', 'json'];

    public function render(CompilerReport $report, string $format, int $limit): string
    {
        $report->breakdowns = array_map(self::ranked(...), $report->breakdowns);
        $report->rankings = array_map(self::ranked(...), $report->rankings);
        return match ($format) {
            'json' => ArtifactDirectory::encode($this->document($report, $limit)),
            'markdown' => $this->lines($report, $limit, true),
            default => $this->lines($report, $limit, false),
        };
    }

    /** @return array<string, mixed> */
    private function document(CompilerReport $report, int $limit): array
    {
        return [
            'command' => $report->command, 'title' => $report->title, 'seen' => $report->seen,
            'found' => $report->found, 'total' => $report->total(), 'bySet' => $report->bySet,
            'breakdowns' => $report->breakdowns,
            'rankings' => array_map(fn (array $r): array => $this->cut($r, $limit), $report->rankings),
            'rowsTotal' => \count($report->rows), 'rows' => $this->cut($report->rows, $limit),
            'cannotSee' => $report->blind,
        ];
    }

    private function lines(CompilerReport $report, int $limit, bool $markdown): string
    {
        $out = [$markdown ? "# {$report->title} — `{$report->command}`" : "{$report->title} ({$report->command})", ''];
        foreach ($report->seen as $line) {
            $out[] = "- {$line}";
        }
        $out[] = '';
        $out[] = $markdown ? '## Par Set' : 'Par Set';
        $sets = [];
        foreach ($report->bySet as $set => $counts) {
            $sets[] = [(string) $set, ...array_map('strval', array_values($counts))];
        }
        $sets[] = ['total', ...array_map('strval', array_values($report->total()))];
        array_push($out, ...$this->table(['set', ...$report->columns], $sets, $markdown));
        foreach ([...$report->breakdowns, ...$report->rankings] as $title => $entries) {
            $cut = isset($report->rankings[$title]) ? $this->cut($entries, $limit) : $entries;
            $out[] = '';
            $out[] = ($markdown ? '## ' : '') . $title . $this->shown(\count($cut), \count($entries));
            $rows = [];
            foreach ($cut as $label => $count) {
                $rows[] = [(string) $label, (string) $count];
            }
            array_push($out, ...$this->table(['', 'n'], $rows, $markdown));
        }
        $rows = $this->cut($report->rows, $limit);
        $out[] = '';
        $out[] = ($markdown ? '## ' : '') . 'Lignes' . $this->shown(\count($rows), \count($report->rows));
        $cells = array_values(array_map(static fn (array $row): array => array_values($row), $rows));
        array_push($out, ...$this->table($report->rowColumns, $cells, $markdown));
        $out[] = '';
        $out[] = ($markdown ? '## ' : '') . 'Ce que ce rapport ne voit pas';
        foreach ($report->blind as $line) {
            $out[] = "- {$line}";
        }

        return implode("\n", $out) . "\n";
    }

    /**
     * Highest count first, then by label: the same counts always list in the same order.
     *
     * @param array<string, int> $entries
     *
     * @return array<string, int>
     */
    private static function ranked(array $entries): array
    {
        $labels = array_map('strval', array_keys($entries));
        $counts = array_values($entries);
        array_multisort($counts, \SORT_DESC, \SORT_NUMERIC, $labels, \SORT_ASC, \SORT_STRING);

        return array_combine($labels, $counts);
    }

    private function shown(int $shown, int $all): string
    {
        return $shown === $all ? " ({$all})" : " ({$shown} sur {$all})";
    }

    /**
     * @template T
     *
     * @param array<T> $items
     *
     * @return array<T>
     */
    private function cut(array $items, int $limit): array
    {
        return $limit > 0 ? \array_slice($items, 0, $limit, true) : $items;
    }

    /**
     * @param list<string>       $headers
     * @param list<list<string>> $rows
     *
     * @return list<string>
     */
    private function table(array $headers, array $rows, bool $markdown): array
    {
        if ($markdown) {
            $line = static fn (array $cells): string => '| ' . implode(' | ', array_map(
                static fn (string $c): string => str_replace(['|', "\n"], ['\|', ' '], $c),
                $cells,
            )) . ' |';

            return [$line($headers), '|' . str_repeat(' --- |', \count($headers)), ...array_map($line, $rows)];
        }
        $widths = array_map(static fn (string $h): int => mb_strlen($h), $headers);
        foreach ($rows as $row) {
            foreach ($row as $i => $cell) {
                $widths[$i] = max($widths[$i] ?? 0, mb_strlen($cell));
            }
        }
        $line = static fn (array $cells): string => rtrim(implode('  ', array_map(
            static fn (string $c, int $i): string => $c . str_repeat(' ', max(0, $widths[$i] - mb_strlen($c))),
            $cells,
            array_keys($cells),
        )));

        return [$line($headers), ...array_map($line, $rows)];
    }
}
