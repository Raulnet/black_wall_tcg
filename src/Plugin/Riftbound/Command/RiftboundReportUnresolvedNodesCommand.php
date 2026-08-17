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
 * Scan CardAst JSON files and report diagnostics with code "UNRESOLVED_NODE".
 */
#[AsCommand(name: 'app:riftbound:cards:report-unresolved', description: 'Report CardAst files that contain diagnostics with code UNRESOLVED_NODE')]
final class RiftboundReportUnresolvedNodesCommand extends Command
{
    private string $root;

    public function __construct(private readonly JsonDecoder $json)
    {
        // Initialize before calling parent constructor to avoid early configure() access issues
        $this->root = \dirname(__DIR__, 3);
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('dir', null, InputOption::VALUE_REQUIRED, 'Directory to scan for CardAst JSON files')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Maximum number of distinct files to include (with UNRESOLVED_NODE)', '10')
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'Report format: text|json|csv', 'text')
            ->addOption('output', null, InputOption::VALUE_REQUIRED, 'Optional file path to write the report instead of stdout')
            ->addOption('fail-on-find', null, InputOption::VALUE_NONE, 'Exit with failure code if any UNRESOLVED_NODE diagnostics are found');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $dirOpt = $input->getOption('dir');
        $dir = is_string($dirOpt) && $dirOpt !== ''
            ? $dirOpt
            : $this->root . '/Plugin/Riftbound/Resources/Knowledge/CardAst';
        $format = strtolower((string) $input->getOption('format'));
        $outputPath = $input->getOption('output');
        $failOnFind = (bool) $input->getOption('fail-on-find');
        $limitOpt = $input->getOption('limit');
        $limit = is_numeric($limitOpt) ? max(1, (int) $limitOpt) : 10;

        if (!is_dir($dir)) {
            $output->writeln('<error>Directory not found: ' . $dir . '</error>');
            return Command::FAILURE;
        }

        $files = glob(rtrim($dir, '/'). '/*.json') ?: [];

        $rows = [];
        // Total number of matching diagnostics across ALL files (not limited)
        $totalDiagnostics = 0;
        // Number of distinct files actually included in the logs (subject to --limit)
        $distinctFilesCount = 0;

        foreach ($files as $file) {
            try {
                $data = $this->json->decode((string) file_get_contents($file));
            } catch (\Throwable $e) {
                $rows[] = [
                    'file' => pathinfo($file),
                    'cardId' => null,
                    'code' => 'DECODE_ERROR',
                    'severity' => 'error',
                    'message' => $e->getMessage(),
                    'path' => null,
                ];
                $totalDiagnostics++;
                continue;
            }

            $cardId = is_array($data) ? (string) ($data['cardId'] ?? '') : '';
            $diagnostics = is_array($data) ? ($data['diagnostics'] ?? []) : [];
            if (!is_array($diagnostics)) {
                $diagnostics = [];
            }

            // Collect rows for this file
            $fileRows = [];
            foreach ($diagnostics as $diag) {
                if (!is_array($diag)) {
                    continue;
                }
                if (($diag['code'] ?? null) !== 'UNRESOLVED_NODE') {
                    continue;
                }
                $fileRows[] = [
                    'file' => pathinfo($file)['basename'],
                    'cardId' => $cardId !== '' ? $cardId : null,
                    'code' => (string) ($diag['code'] ?? ''),
                    'severity' => (string) ($diag['severity'] ?? ''),
                    'message' => (string) ($diag['message'] ?? ''),
                    // De QUELLE section parle ce diagnostic (schéma 2.151) : `rules_text` ou
                    // `effect_text`. Un `abilityIndex` seul a cessé d'être une adresse le jour où
                    // l'artefact a porté deux listes, et l'ambiguïté aurait été silencieuse — un
                    // nœud non résolu du Rules Text et un de l'Effect Text se seraient lus pareil.
                    'section' => (string) ($diag['section'] ?? ''),
                    'path' => (string) ($diag['path'] ?? ''),
                ];
            }
            if (count($fileRows) > 0) {
                // Always increment the global total, regardless of the output limit
                $totalDiagnostics += count($fileRows);
                // Enforce the output limit only for what we return/log
                if ($distinctFilesCount < $limit) {
                    foreach ($fileRows as $r) {
                        $rows[] = $r;
                    }
                    $distinctFilesCount++;
                }
            }
        }

        // Build report contents
        $report = '';
        if ($format === 'json') {
            $payload = [
                'directory' => $dir,
                'found' => $totalDiagnostics,
                'distinctFiles' => $distinctFilesCount,
                'limit' => $limit,
                'items' => $rows,
            ];
            $report = $this->json->encodeReadable($payload);
        } elseif ($format === 'csv') {
            $headers = ['file','cardId','code','severity','message','section','path','abilityIndex'];
            $lines = [];
            $lines[] = implode(',', array_map([$this, 'csvEscape'], $headers));
            foreach ($rows as $r) {
                $ordered = [];
                foreach ($headers as $h) {
                    $ordered[] = $r[$h] ?? '';
                }
                $lines[] = implode(',', array_map([$this, 'csvEscape'], $ordered));
            }
            $report = implode("\n", $lines) . "\n";
        } else { // text
            if ($totalDiagnostics === 0) {
                $report .= sprintf("No UNRESOLVED_NODE diagnostics found in %s\n", $dir);
            } else {
                $report .= sprintf(
                    "Found %d UNRESOLVED_NODE diagnostics in %s (distinct files: %d, limit: %d)\n",
                    $totalDiagnostics,
                    $dir,
                    $distinctFilesCount,
                    $limit,
                );
                foreach ($rows as $r) {
                    $report .= sprintf(
                        "- %s | %s | %s | %s | %s | %s\n",
                        $r['file'],
                        $r['cardId'] ?? 'n/a',
                        $r['code'] ?? 'n/a',
                        $r['severity'] ?? 'n/a',
                        $r['section'] ?? 'n/a',
                        $r['path'] ?? 'n/a',
                    );
                }
            }
        }

        // Output
        if ($outputPath) {
            $dirName = \dirname((string) $outputPath);
            if (!is_dir($dirName)) {
                if (!@mkdir($dirName, 0775, true) && !is_dir($dirName)) {
                    $output->writeln('<error>Cannot create output directory: ' . $dirName . '</error>');
                    return Command::FAILURE;
                }
            }
            $ok = @file_put_contents((string) $outputPath, $report) !== false;
            if (!$ok) {
                $output->writeln('<error>Failed to write report to: ' . $outputPath . '</error>');
                return Command::FAILURE;
            }
            $output->writeln('Report written to: ' . $outputPath);
        } else {
            $output->writeln($report);
        }

        if ($failOnFind && $totalDiagnostics > 0) {
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }

    private function csvEscape(string $value): string
    {
        $needQuotes = str_contains($value, ',') || str_contains($value, '"') || str_contains($value, "\n") || str_contains($value, "\r");
        $escaped = str_replace('"', '""', $value);
        return $needQuotes ? '"' . $escaped . '"' : $escaped;
    }
}
