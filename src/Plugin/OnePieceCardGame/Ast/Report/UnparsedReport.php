<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Report;

/**
 * **`onepiece:ast:report-unparsed` — the nodes built with text left over** (one-piece E4/4.2): one finding per
 * `_unparsed` fragment, on the node that holds it, read from the artifact's tree. The `unparsed` diagnostics are
 * derived from the same fragments (`document/ast/assembler.md#diagnostics`); the report counts both and says when
 * they differ. The most frequent fragments are ranked: the same remainder on many cards is one form to write.
 */
final class UnparsedReport
{
    public const COMMAND = 'onepiece:ast:report-unparsed';
    private const COLUMNS = ['cards', 'cards_unparsed', 'fragments', 'characters'];
    private const ROW = ['card', 'set', 'section', 'node', 'kind', 'fragment'];
    private const BLIND = [
        'Un texte lu puis jeté sans laisser de `_unparsed` (`consumed_unrepresented`) : c\'est'
        . ' `onepiece:ast:report-gaps`, qui le dérive de la couverture des jetons.',
        'Une note explicative écartée (`parenthesis_dropped`, 2.8.4.1) n\'est pas un reste : `report-gaps` la compte'
        . ' à part.',
        'Un nœud non résolu qui ne garde aucun texte : c\'est `onepiece:ast:report-unresolved`.',
        'Un texte entièrement lu dans un sens faux : aucun reste, donc rien ici — seuls les tests d\'or (5.1) le'
        . ' voient.',
    ];

    public function build(ArtifactShelf $shelf, ReportScope $scope): CompilerReport
    {
        $report = new CompilerReport(self::COMMAND, 'Restes non lus', self::COLUMNS, self::ROW, self::BLIND);
        $report->openSets(array_map('strval', array_keys($scope->sets)));
        $report->seen = RunSeen::of($shelf, $scope);
        $diagnostics = 0;
        $texts = [];
        foreach ($scope->sets as $set => $numbers) {
            $set = (string) $set;
            foreach ($numbers as $number) {
                $artifact = $shelf->artifact($number);
                if ($artifact === null) {
                    continue;
                }
                $report->count($set, 'cards');
                $diagnostics += \count(array_filter(
                    (array) ($artifact['diagnostics'] ?? []),
                    static fn (mixed $d): bool => \is_array($d) && $d['code'] === 'unparsed',
                ));
                foreach ($this->card($report, $set, $number, $artifact) as $text) {
                    $texts[$text] = ($texts[$text] ?? 0) + 1;
                }
            }
        }
        $total = $report->total();
        $report->found = $total['fragments'];
        $report->seen[] = \sprintf(
            'Fragments `_unparsed` lus dans l\'arbre : %d ; diagnostics `unparsed` : %d%s.',
            $total['fragments'],
            $diagnostics,
            $diagnostics === $total['fragments'] ? ', les mêmes' : ' — ÉCART, un défaut des diagnostics',
        );
        $report->rankings['Fragments les plus fréquents (texte exact)'] = $texts;

        return $report;
    }

    /**
     * @param array<string, mixed> $artifact
     *
     * @return list<string> the card's fragment texts
     */
    private function card(CompilerReport $report, string $set, string $number, array $artifact): array
    {
        $fragments = (new ArtifactNodes($artifact))->fragments;
        usort($fragments, static fn (ReportNode $a, ReportNode $b): int => [$a->section, $a->start()]
            <=> [$b->section, $b->start()]);
        $report->count($set, 'cards_unparsed', (int) ($fragments !== []));
        $texts = [];
        foreach ($fragments as $fragment) {
            $report->count($set, 'fragments');
            $report->count($set, 'characters', mb_strlen($fragment->text()));
            $report->tally('Fragments, par genre du nœud qui les porte', $fragment->kind);
            $report->row(['card' => $number, 'set' => $set, 'section' => $fragment->section,
                'node' => (string) $fragment->node, 'kind' => $fragment->kind, 'fragment' => $fragment->text()]);
            $texts[] = $fragment->text();
        }

        return $texts;
    }
}
