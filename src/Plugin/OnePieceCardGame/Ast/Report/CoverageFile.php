<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Report;

/**
 * **The tracked coverage of the compiler, `resources/ast-coverage/one_piece.json`** (one-piece E4/4.3, ⚖️ E4-3): per
 * Set and in total, the numbers, the artifacts on disk, the artifacts without a single diagnostic, and the per-Set
 * counts of each of the three reports — built by the reports themselves ({@see UnresolvedReport},
 * {@see UnparsedReport}, {@see GapsReport}), never recounted here.
 *
 * The artifacts are generated and ignored by git; this file is what is tracked, so a regeneration that moves a count
 * produces a diff — the form of the deck baseline (`docs/DECK_ANALYSE.md#ligne-de-base`), no code shared with it
 * (ADR 0064). **No clock, no path**: the run's time (`ranAt`, the first line a report says it saw) is left out, so the
 * same artifacts give the same bytes and the whole file is compared.
 *
 * No threshold: a count is a measure, never a verdict.
 */
final class CoverageFile
{
    public const VERSION = '1.0';
    public const GAME = 'one_piece';

    public function __construct(
        private readonly UnresolvedReport $unresolved,
        private readonly UnparsedReport $unparsed,
        private readonly GapsReport $gaps,
    ) {
    }

    /** @return array<string, mixed> the document, in the order it is written */
    public function build(ArtifactShelf $shelf, ReportScope $scope): array
    {
        $reports = [
            'unresolved' => $this->unresolved->build($shelf, $scope),
            'unparsed' => $this->unparsed->build($shelf, $scope),
            'gaps' => $this->gaps->build($shelf, $scope),
        ];
        $bySet = [];
        $total = ['numbers' => 0, 'artifacts' => 0, 'withoutDiagnostic' => 0];
        foreach ($scope->sets as $set => $numbers) {
            $line = $this->artifacts($shelf, $numbers);
            foreach ($line as $column => $count) {
                $total[$column] += $count;
            }
            foreach ($reports as $name => $report) {
                $line[$name] = $report->bySet[(string) $set];
            }
            $bySet[(string) $set] = $line;
        }
        foreach ($reports as $name => $report) {
            $total[$name] = $report->total();
        }
        $total['found'] = array_map(static fn (CompilerReport $r): int => $r->found, $reports);

        return ['game' => self::GAME, 'version' => self::VERSION,
            'source' => 'onepiece:ast:coverage — onepiece:ast:generate, puis les trois onepiece:ast:report-*',
            'total' => $total, 'bySet' => $bySet];
    }

    /** @param array<string, mixed> $document */
    public function encode(array $document): string
    {
        return json_encode($document, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE
            | \JSON_THROW_ON_ERROR) . "\n";
    }

    /**
     * What moved between the tracked file and what the pipeline produces now: one line per leaf that differs, its
     * path, the tracked value and the produced one — `absent` for a key one side does not have.
     *
     * @return list<string> empty when the two are the same
     */
    public function differences(string $tracked, string $produced): array
    {
        $before = $this->leaves(json_decode($tracked, true) ?? [], '');
        $after = $this->leaves(json_decode($produced, true) ?? [], '');
        $lines = [];
        foreach (array_keys($before + $after) as $path) {
            $old = $before[$path] ?? 'absent';
            $new = $after[$path] ?? 'absent';
            if ($old !== $new) {
                $lines[] = "{$path} : {$old} (suivi) → {$new} (produit)";
            }
        }
        if ($lines === [] && $tracked !== $produced) {
            $lines[] = 'mêmes valeurs, octets différents : le fichier a été réécrit à la main (ordre ou mise en forme)';
        }

        return $lines;
    }

    /**
     * @param list<string> $numbers
     *
     * @return array{numbers: int, artifacts: int, withoutDiagnostic: int}
     */
    private function artifacts(ArtifactShelf $shelf, array $numbers): array
    {
        $line = ['numbers' => \count($numbers), 'artifacts' => 0, 'withoutDiagnostic' => 0];
        foreach ($numbers as $number) {
            $artifact = $shelf->artifact($number);
            if ($artifact !== null) {
                ++$line['artifacts'];
                $line['withoutDiagnostic'] += (int) (($artifact['diagnostics'] ?? null) === []);
            }
        }

        return $line;
    }

    /** @return array<string, string> path => the leaf, as JSON */
    private function leaves(mixed $value, string $path): array
    {
        if (!\is_array($value) || $value === []) {
            return [$path === '' ? '.' : $path => json_encode($value, \JSON_UNESCAPED_UNICODE) ?: '?'];
        }
        $leaves = [];
        foreach ($value as $key => $child) {
            $leaves += $this->leaves($child, $path === '' ? (string) $key : "{$path}.{$key}");
        }

        return $leaves;
    }
}
