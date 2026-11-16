<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Report;

/**
 * **`onepiece:ast:report-gaps` — what the compiler lost or set aside** (one-piece E4/4.2), one category each:
 *
 * - `abandoned` — the validator refused the number's artifact, which was not written: read from the run log;
 * - `missing` — a number of the scope with no artifact that no run refused (a partial run, a run never made);
 * - `no_face` — the card has no English face (the reference language, ADR 0206): one `unresolved` diagnostic with no
 *   node;
 * - `dangling_reference` — a name or a type that no card of the corpus carries (⚖️ E4-6);
 * - `parenthesis_kept` — a parenthesis that is not the note of a keyword, kept as a gap to read (2.8.4.2);
 * - `consumed_unrepresented` — text of a clause read and represented nowhere;
 * - `parenthesis_dropped` — an explanatory note set aside (2.8.4.1, ⚖️ E4-5): **not a defect**, counted apart and
 *   never found by `--fail-on-find`; its rows are not listed, only its count per keyword or symbol.
 */
final class GapsReport
{
    public const COMMAND = 'onepiece:ast:report-gaps';
    public const DEFECTS = ['abandoned', 'missing', 'no_face', 'dangling_reference', 'parenthesis_kept',
        'consumed_unrepresented'];
    private const DROPPED = 'parenthesis_dropped';
    private const FROM_CODE = ['dangling_reference' => 'dangling_reference',
        'parenthesis_unexplained' => 'parenthesis_kept', 'consumed_unrepresented' => 'consumed_unrepresented',
        self::DROPPED => self::DROPPED];
    private const ROW = ['category', 'card', 'set', 'section', 'node', 'detail'];
    private const BLIND = [
        'Une note écartée est comptée, pas relue : que sa parenthèse soit bien la note du mot-clef qui la précède'
        . ' (2.8.4.1) est ce que le segmenteur a décidé, et ce rapport ne le rejuge pas.',
        'Une référence résolue vers la mauvaise carte : le nom ou le type existe dans le corpus, la cible est'
        . ' trouvée, et rien ne dit que c\'est celle que la carte désigne.',
        'Le texte français, les FAQ et les errata hors du texte imprimé : le compilateur ne les lit pas (palier A).',
        'Un nœud non résolu ou un reste non lu : ce sont `report-unresolved` et `report-unparsed`.',
    ];

    public function build(ArtifactShelf $shelf, ReportScope $scope): CompilerReport
    {
        $columns = [...self::DEFECTS, self::DROPPED];
        $report = new CompilerReport(self::COMMAND, 'Écarts', $columns, self::ROW, self::BLIND);
        $report->openSets(array_map('strval', array_keys($scope->sets)));
        $report->seen = RunSeen::of($shelf, $scope);
        $refused = $this->refused($shelf->runLog());
        foreach ($scope->sets as $set => $numbers) {
            $set = (string) $set;
            foreach ($numbers as $number) {
                $artifact = $shelf->artifact($number);
                if ($artifact !== null) {
                    $this->card($report, $set, $number, $artifact);
                    continue;
                }
                $category = isset($refused[$number]) ? 'abandoned' : 'missing';
                $report->count($set, $category);
                $report->row(['category' => $category, 'card' => $number, 'set' => $set, 'section' => '-',
                    'node' => '-', 'detail' => $refused[$number] ?? 'aucun artefact sur le disque']);
            }
        }
        $total = $report->total();
        $report->found = array_sum(array_intersect_key($total, array_flip(self::DEFECTS)));
        $report->seen[] = \sprintf(
            'Notes explicatives écartées (2.8.4.1) : %d, comptées à part — pas un défaut.',
            $total[self::DROPPED],
        );

        return $report;
    }

    /** @param array<string, mixed> $artifact */
    private function card(CompilerReport $report, string $set, string $number, array $artifact): void
    {
        foreach ((array) ($artifact['diagnostics'] ?? []) as $diagnostic) {
            $code = (string) $diagnostic['code'];
            $category = $code === 'unresolved' && $diagnostic['node'] === null ? 'no_face' : null;
            $category ??= self::FROM_CODE[$code] ?? null;
            if ($category === null) {
                continue;
            }
            $report->count($set, $category);
            if ($category === self::DROPPED) {
                $report->tally(
                    'Notes écartées, par mot-clef ou symbole expliqué',
                    (string) ($diagnostic['keyword'] ?? $diagnostic['symbol'] ?? '(aucun)'),
                );
                continue;
            }
            $report->row(['category' => $category, 'card' => $number, 'set' => $set,
                'section' => (string) $diagnostic['section'], 'node' => (string) ($diagnostic['node'] ?? '-'),
                'detail' => (string) ($diagnostic['source']['text'] ?? 'pas de face anglaise')]);
        }
    }

    /**
     * @param array<string, mixed>|null $log
     *
     * @return array<string, string> number => its first violation, as the run log wrote it
     */
    private function refused(?array $log): array
    {
        $refused = [];
        foreach ((array) ($log['refused'] ?? []) as $entry) {
            $first = (array) ($entry['violations'][0] ?? []);
            $refused[(string) $entry['card']] = \sprintf(
                'refusé par le validateur (%d violation(s)) : [%s] %s: %s',
                \count((array) ($entry['violations'] ?? [])),
                (string) ($first['rule'] ?? '?'),
                (string) ($first['path'] ?? '?'),
                (string) ($first['message'] ?? '?'),
            );
        }

        return $refused;
    }
}
