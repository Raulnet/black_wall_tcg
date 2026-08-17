<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Core\Json\JsonDecoder;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * `php bin/console app:riftbound:cards:report-unparsed` — the companion of
 * `report-unresolved`, and the one that still has something to say.
 *
 * **Why a second report exists.** `report-unresolved` counts `UNRESOLVED_NODE` diagnostics,
 * and the corpus has been at **zero** of them for a while: the command now returns empty
 * whatever the grammar does, so it can neither detect a regression nor credit a fix. Its
 * metric is saturated, and a saturated metric gives a false sense of completeness.
 *
 * Resolving a node is not the same as understanding it. A parser can recognise `deal_damage`,
 * emit a perfectly valid node, and drop the clause that said *which* unit — the leftover
 * words land in `_unparsedContext` and nothing looks at them. That is the rate this command
 * reports, and it is the honest measure of how much of the corpus is actually modelled.
 *
 * The consequences are not hypothetical. `banish` had to be excluded from the removal KPI
 * entirely because the zone it banishes from is not modelled; "channel 1 rune **exhausted**"
 * produces the same node as "channel 1 rune", though only one of them can pay for something
 * this turn; "kill a unit **with total Might 4 or less**" is a threshold no KPI can read.
 *
 * **Not every leftover is a loss.** Some are tokenisation residue — `gain_point` keeps the
 * bare word `point` next to an amount it already parsed. Grouping by effect is what separates
 * the two: an effect whose leftovers are all the same short word is noise, an effect with
 * long and varied leftovers is meaning on the floor. The `--effect` filter exists to work on
 * one of those at a time.
 *
 * ```bash
 * php bin/console app:riftbound:cards:report-unparsed
 * php bin/console app:riftbound:cards:report-unparsed --effect=channel --limit=40
 * php bin/console app:riftbound:cards:report-unparsed --format=json --output=var/unparsed.json
 * ```
 */
#[AsCommand(
    name: 'app:riftbound:cards:report-unparsed',
    description: 'Report CardAst nodes that resolved but dropped part of their text into _unparsedContext',
)]
final class RiftboundReportUnparsedContextCommand extends Command
{
    private string $root;

    public function __construct(private readonly JsonDecoder $json)
    {
        // Set before the parent constructor, like the sibling command: `configure()` can be
        // reached early and must not see an uninitialised property.
        $this->root = \dirname(__DIR__, 3);
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('dir', null, InputOption::VALUE_REQUIRED, 'Directory to scan for CardAst JSON files')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Maximum number of node rows to list', '20')
            ->addOption('effect', null, InputOption::VALUE_REQUIRED, 'Only report nodes of that effect id or node kind')
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'Report format: text|json|csv', 'text')
            ->addOption('output', null, InputOption::VALUE_REQUIRED, 'Optional file path to write the report instead of stdout')
            ->addOption('fail-on-find', null, InputOption::VALUE_NONE, 'Exit with failure code if any unparsed context is found')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $dirOpt = $input->getOption('dir');
        $dir = is_string($dirOpt) && $dirOpt !== ''
            ? $dirOpt
            : $this->root . '/Plugin/Riftbound/Resources/Knowledge/CardAst';

        if (!is_dir($dir)) {
            $output->writeln('<error>Directory not found: ' . $dir . '</error>');

            return Command::FAILURE;
        }

        $limitOpt = $input->getOption('limit');
        $limit = is_numeric($limitOpt) ? max(1, (int) $limitOpt) : 20;
        $effect = $input->getOption('effect');
        $effect = is_string($effect) && $effect !== '' ? $effect : null;

        $scan = $this->scan($dir, $effect);
        $report = $this->render(
            strtolower((string) $input->getOption('format')),
            $dir,
            $effect,
            $scan,
            $limit,
        );

        if (!$this->emit($output, $report, $input->getOption('output'))) {
            return Command::FAILURE;
        }

        return $input->getOption('fail-on-find') && $scan['nodes'] > 0 ? Command::FAILURE : Command::SUCCESS;
    }

    /**
     * One pass over the corpus. `corpus` counts every artifact so the rate has a denominator
     * — a count of affected cards means nothing without one.
     *
     * @return array{
     *     corpus: int,
     *     cards: int,
     *     nodes: int,
     *     byEffect: array<string, array{nodes: int, cards: int, words: int, sample: string}>,
     *     rows: list<array{file: string, cardId: string, effect: string, path: string, context: string}>
     * }
     */
    private function scan(string $dir, ?string $effect): array
    {
        $files = glob(rtrim($dir, '/') . '/*.json') ?: [];

        $cards = 0;
        $nodes = 0;
        $byEffect = [];
        $rows = [];

        foreach ($files as $file) {
            $data = $this->decode($file);
            if ($data === null) {
                continue;
            }

            $cardId = (string) ($data['cardId'] ?? '');
            // LES DEUX SECTIONS, et c'est la leçon de la task-04 appliquée avant de la repayer :
            // ce rapport a déjà annoncé zéro sur un corpus qui jetait ~300 restrictions, parce
            // qu'il lisait un endroit où l'assembleur n'écrivait pas. Un Effect Text (136) est du
            // texte de carte comme un autre — s'il perd des mots, ce rapport doit le dire, et le
            // chemin (`effectTextAbilities[…]`) dit d'emblée de quelle section il parle.
            $found = [
                ...$this->walk($data['abilities'] ?? [], 'abilities'),
                ...$this->walk($data['effectTextAbilities'] ?? [], 'effectTextAbilities'),
            ];

            $touched = false;
            foreach ($found as $node) {
                if ($effect !== null && $node['effect'] !== $effect) {
                    continue;
                }

                $touched = true;
                ++$nodes;

                $seen = $byEffect[$node['effect']] ?? ['nodes' => 0, 'cards' => 0, 'words' => 0, 'sample' => ''];
                $words = count(explode(' ', $node['context']));
                $byEffect[$node['effect']] = [
                    'nodes' => $seen['nodes'] + 1,
                    // Counted once per card below; the running value is corrected there.
                    'cards' => $seen['cards'],
                    'words' => $seen['words'] + $words,
                    // The longest leftover seen, because that is the one that shows what a
                    // reader is missing — a short one may well be tokenisation residue.
                    'sample' => $words > count(explode(' ', $seen['sample'])) || $seen['sample'] === ''
                        ? $node['context']
                        : $seen['sample'],
                ];

                $rows[] = [
                    'file' => basename($file),
                    'cardId' => $cardId,
                    'effect' => $node['effect'],
                    'path' => $node['path'],
                    'context' => $node['context'],
                ];
            }

            $cards += $touched ? 1 : 0;
            foreach ($this->distinctEffects($found, $effect) as $effectId) {
                ++$byEffect[$effectId]['cards'];
            }
        }

        uasort($byEffect, static fn (array $a, array $b): int => $b['nodes'] <=> $a['nodes']);

        return [
            'corpus' => count($files),
            'cards' => $cards,
            'nodes' => $nodes,
            'byEffect' => $byEffect,
            'rows' => $rows,
        ];
    }

    /**
     * @param list<array{effect: string, path: string, context: string}> $found
     *
     * @return list<string>
     */
    private function distinctEffects(array $found, ?string $effect): array
    {
        $ids = [];
        foreach ($found as $node) {
            if ($effect === null || $node['effect'] === $effect) {
                $ids[] = $node['effect'];
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Every node carrying a non-empty `_unparsedContext`, with the path that reaches it.
     *
     * The path is what makes the report usable for grammar work rather than merely
     * informative: it says *where* in the ability tree the loss happened, which is the first
     * thing anyone fixing a parser needs and the one thing a card id cannot give.
     *
     * @param mixed $node
     *
     * @return list<array{effect: string, path: string, context: string}>
     */
    private function walk($node, string $path): array
    {
        if (is_array($node) && array_is_list($node)) {
            $found = [];
            foreach ($node as $index => $child) {
                $found = [...$found, ...$this->walk($child, $path . '[' . $index . ']')];
            }

            return $found;
        }

        if (!is_array($node)) {
            return [];
        }

        $found = [];
        $context = $node['_unparsedContext'] ?? null;
        if (is_array($context) && $context !== []) {
            $found[] = [
                // The effect id when there is one, the node kind otherwise: a `create_token`
                // has no effect id but can still drop words.
                'effect' => (string) ($node['effectId'] ?? $node['kind'] ?? 'unknown'),
                'path' => $path,
                'context' => implode(' ', array_map('strval', $context)),
            ];
        }

        foreach ($node as $key => $child) {
            if ($key === '_unparsedContext') {
                continue;
            }

            $found = [...$found, ...$this->walk($child, $path . '.' . $key)];
        }

        return $found;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decode(string $file): ?array
    {
        try {
            $data = $this->json->decode((string) file_get_contents($file));
        } catch (\Throwable) {
            return null;
        }

        return is_array($data) ? $data : null;
    }

    /**
     * @param array{
     *     corpus: int,
     *     cards: int,
     *     nodes: int,
     *     byEffect: array<string, array{nodes: int, cards: int, words: int, sample: string}>,
     *     rows: list<array{file: string, cardId: string, effect: string, path: string, context: string}>
     * } $scan
     */
    private function render(string $format, string $dir, ?string $effect, array $scan, int $limit): string
    {
        $rows = array_slice($scan['rows'], 0, $limit);

        if ($format === 'json') {
            return $this->json->encodeReadable([
                'directory' => $dir,
                'effect' => $effect,
                'corpus' => $scan['corpus'],
                'cards' => $scan['cards'],
                'nodes' => $scan['nodes'],
                'rate' => $scan['corpus'] > 0 ? round($scan['cards'] / $scan['corpus'], 4) : 0.0,
                'byEffect' => $scan['byEffect'],
                'limit' => $limit,
                'items' => $rows,
            ]);
        }

        if ($format === 'csv') {
            $headers = ['file', 'cardId', 'effect', 'path', 'context'];
            $lines = [implode(',', array_map($this->csvEscape(...), $headers))];
            foreach ($rows as $row) {
                $ordered = array_map(static fn (string $h): string => (string) ($row[$h] ?? ''), $headers);
                $lines[] = implode(',', array_map($this->csvEscape(...), $ordered));
            }

            return implode("\n", $lines) . "\n";
        }

        return $this->renderText($dir, $effect, $scan, $rows, $limit);
    }

    /**
     * @param array{
     *     corpus: int,
     *     cards: int,
     *     nodes: int,
     *     byEffect: array<string, array{nodes: int, cards: int, words: int, sample: string}>,
     *     rows: list<array{file: string, cardId: string, effect: string, path: string, context: string}>
     * } $scan
     * @param list<array{file: string, cardId: string, effect: string, path: string, context: string}> $rows
     */
    private function renderText(string $dir, ?string $effect, array $scan, array $rows, int $limit): string
    {
        if ($scan['nodes'] === 0) {
            return sprintf(
                "No unparsed context found in %s%s (%d artifacts scanned)\n",
                $dir,
                $effect === null ? '' : sprintf(' for effect "%s"', $effect),
                $scan['corpus'],
            );
        }

        $rate = $scan['corpus'] > 0 ? 100 * $scan['cards'] / $scan['corpus'] : 0.0;
        $report = sprintf(
            "%d cards of %d (%.1f%%) drop text into _unparsedContext, over %d nodes%s\n\n",
            $scan['cards'],
            $scan['corpus'],
            $rate,
            $scan['nodes'],
            $effect === null ? '' : sprintf(' (effect "%s" only)', $effect),
        );

        $report .= sprintf("%-18s %6s %6s %6s  %s\n", 'EFFECT', 'NODES', 'CARDS', 'WORDS', 'LONGEST LEFTOVER');
        foreach ($scan['byEffect'] as $effectId => $stats) {
            $report .= sprintf(
                "%-18s %6d %6d %6d  %s\n",
                $effectId,
                $stats['nodes'],
                $stats['cards'],
                $stats['words'],
                $this->truncate($stats['sample'], 58),
            );
        }

        $report .= sprintf("\nFirst %d nodes (limit: %d)\n", count($rows), $limit);
        foreach ($rows as $row) {
            $report .= sprintf(
                "- %s | %s | %s\n    %s\n",
                $row['cardId'] !== '' ? $row['cardId'] : $row['file'],
                $row['effect'],
                $row['path'],
                $this->truncate($row['context'], 100),
            );
        }

        return rtrim($report) . "\n";
    }

    private function emit(OutputInterface $output, string $report, mixed $outputPath): bool
    {
        if (!is_string($outputPath) || $outputPath === '') {
            $output->writeln($report);

            return true;
        }

        $dirName = \dirname($outputPath);
        if (!is_dir($dirName) && !@mkdir($dirName, 0775, true) && !is_dir($dirName)) {
            $output->writeln('<error>Cannot create output directory: ' . $dirName . '</error>');

            return false;
        }

        if (@file_put_contents($outputPath, $report) === false) {
            $output->writeln('<error>Failed to write report to: ' . $outputPath . '</error>');

            return false;
        }

        $output->writeln('Report written to: ' . $outputPath);

        return true;
    }

    private function truncate(string $value, int $length): string
    {
        return mb_strlen($value) <= $length ? $value : mb_substr($value, 0, $length - 1) . '…';
    }

    private function csvEscape(string $value): string
    {
        $needsQuotes = str_contains($value, ',')
            || str_contains($value, '"')
            || str_contains($value, "\n")
            || str_contains($value, "\r");

        return $needsQuotes ? '"' . str_replace('"', '""', $value) . '"' : $value;
    }
}
