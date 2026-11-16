<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Report;

/**
 * **`onepiece:ast:report-unresolved` — the nodes that could not be built** (one-piece E4/4.2), read on `resolved` and
 * not on the `unresolved` code alone. Every node `resolved: false` falls in one class:
 *
 * - `cause` — it has an `unresolved` diagnostic of its own: the assembler names it as the cause (an effect with no
 *   category, 8.1.3, is one);
 * - `unparsed` — it keeps text in its `_unparsed`, which `report-unparsed` lists: it is built, with a remainder;
 * - `ancestor` — it is unresolved because a node it holds is reported;
 * - `silent` — none of the three: unresolved and reported nowhere, a defect of the assembler's diagnostics.
 *
 * A filter (and any node without an id) is counted apart, `anonymous`: the assembler reports it on the node that holds
 * it. A card with no English face is one `unresolved` diagnostic with no node (`no_face`).
 */
final class UnresolvedReport
{
    public const COMMAND = 'onepiece:ast:report-unresolved';
    private const COLUMNS = ['cards', 'with_text', 'all_resolved', 'cards_unresolved', 'nodes', 'cause', 'unparsed',
        'ancestor', 'silent', 'anonymous', 'no_category', 'no_face'];
    private const ROW = ['card', 'set', 'section', 'node', 'kind', 'class', 'source'];
    private const BLIND = [
        'Un nœud `resolved: true` dont le sens est faux : `resolved` dit qu\'un nœud a été construit, pas qu\'il dit ce'
        . ' que la carte dit — seuls les tests d\'or relus à la main (5.1) le voient.',
        'Le texte qu\'un nœud construit a laissé : c\'est `onepiece:ast:report-unparsed`.',
        'Le texte lu sans être représenté nulle part (`consumed_unrepresented`) et la carte que le validateur a'
        . ' refusée, qui n\'a pas d\'artefact : c\'est `onepiece:ast:report-gaps`.',
        'Un artefact plus ancien que le compilateur : le rapport lit le disque tel que le dernier'
        . ' `onepiece:ast:generate` l\'a laissé, il ne recompile rien.',
    ];

    public function build(ArtifactShelf $shelf, ReportScope $scope): CompilerReport
    {
        $report = new CompilerReport(self::COMMAND, 'Nœuds non résolus', self::COLUMNS, self::ROW, self::BLIND);
        $report->openSets(array_map('strval', array_keys($scope->sets)));
        $report->seen = RunSeen::of($shelf, $scope);
        $diagnostics = 0;
        foreach ($scope->sets as $set => $numbers) {
            $set = (string) $set;
            foreach ($numbers as $number) {
                $artifact = $shelf->artifact($number);
                if ($artifact !== null) {
                    $diagnostics += $this->card($report, $set, $number, $artifact);
                }
            }
        }
        $total = $report->total();
        $report->found = $total['nodes'] + $total['anonymous'] + $total['no_face'];
        $report->seen[] = \sprintf(
            'Diagnostics `unresolved` : %d — %d sur un nœud `cause`, %d sans nœud (pas de face anglaise). Nœuds'
            . ' `resolved: false` : %d, dont %d sans diagnostic `unresolved` à eux.',
            $diagnostics,
            $total['cause'],
            $total['no_face'],
            $total['nodes'],
            $total['nodes'] - $total['cause'],
        );
        $report->seen[] = \sprintf(
            'Cartes dont tous les effets sont résolus : %d sur %d à texte.',
            $total['all_resolved'],
            $total['with_text'],
        );

        return $report;
    }

    /**
     * @param array<string, mixed> $artifact
     *
     * @return int the card's `unresolved` diagnostics
     */
    private function card(CompilerReport $report, string $set, string $number, array $artifact): int
    {
        $codes = [];
        $unresolved = 0;
        foreach ((array) ($artifact['diagnostics'] ?? []) as $diagnostic) {
            $codes[(string) ($diagnostic['node'] ?? '')][(string) $diagnostic['code']] = true;
            if ($diagnostic['code'] === 'unresolved') {
                ++$unresolved;
                if ($diagnostic['node'] === null) {
                    $report->count($set, 'no_face');
                    $report->row(['card' => $number, 'set' => $set, 'section' => (string) $diagnostic['section'],
                        'node' => '-', 'kind' => 'card', 'class' => 'no_face', 'source' => '']);
                }
            }
        }
        $report->count($set, 'cards');
        $tree = new ArtifactNodes($artifact);
        $effects = array_filter($tree->nodes, static fn (ReportNode $n): bool => $n->kind === 'effect');
        if ($effects !== []) {
            $report->count($set, 'with_text');
            $allResolved = array_filter($effects, static fn (ReportNode $n): bool => !$n->resolved) === [];
            $report->count($set, 'all_resolved', (int) $allResolved);
        }
        $failed = array_filter($tree->nodes, static fn (ReportNode $n): bool => !$n->resolved);
        $report->count($set, 'cards_unresolved', (int) ($failed !== [] || isset($codes['']['unresolved'])));
        foreach ($failed as $node) {
            $this->node($report, $set, $number, $node, $codes);
        }

        return $unresolved;
    }

    /** @param array<string, array<string, true>> $codes node => its diagnostic codes */
    private function node(CompilerReport $report, string $set, string $number, ReportNode $node, array $codes): void
    {
        if ($node->withoutCategory) {
            $report->count($set, 'no_category');
        }
        if ($node->anonymous) {
            $report->count($set, 'anonymous');
            $report->tally('Nœuds sans identifiant non résolus, par genre', $node->kind);

            return;
        }
        $own = $codes[(string) $node->node] ?? [];
        $class = match (true) {
            isset($own['unresolved']) => 'cause',
            isset($own['unparsed']) => 'unparsed',
            $this->reportedBelow($node, $codes) => 'ancestor',
            default => 'silent',
        };
        $report->count($set, 'nodes');
        $report->count($set, $class);
        $report->tally('Nœuds non résolus, par genre', $node->kind);
        if ($class === 'cause' || $class === 'silent') {
            $report->tally("Nœuds `{$class}`, par genre", $node->kind);
            $report->row(['card' => $number, 'set' => $set, 'section' => $node->section, 'node' => (string) $node->node,
                'kind' => $node->kind, 'class' => $class, 'source' => $node->text()]);
        }
    }

    /** @param array<string, array<string, true>> $codes */
    private function reportedBelow(ReportNode $node, array $codes): bool
    {
        foreach ($node->below as $id) {
            if (isset($codes[$id]['unresolved']) || isset($codes[$id]['unparsed'])) {
                return true;
            }
        }

        return false;
    }
}
