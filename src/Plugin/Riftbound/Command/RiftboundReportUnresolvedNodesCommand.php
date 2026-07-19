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

        if (!is_dir($dir)) {
            $output->writeln('<error>Directory not found: ' . $dir . '</error>');
            return Command::FAILURE;
        }

        $files = glob(rtrim($dir, '/'). '/*.json') ?: [];

        $rows = [];
        $totalDiagnostics = 0;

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
                    'abilityIndex' => null,
                ];
                $totalDiagnostics++;
                continue;
            }

            $cardId = is_array($data) ? (string) ($data['cardId'] ?? '') : '';
            $diagnostics = is_array($data) ? ($data['diagnostics'] ?? []) : [];
            if (!is_array($diagnostics)) { $diagnostics = []; }

            foreach ($diagnostics as $diag) {
                if (!is_array($diag)) { continue; }
                if (($diag['code'] ?? null) !== 'UNRESOLVED_NODE') { continue; }
                $rows[] = [
                    'file' => pathinfo($file)['basename'],
                    'cardId' => $cardId !== '' ? $cardId : null,
                    'code' => (string) ($diag['code'] ?? ''),
                    'severity' => (string) ($diag['severity'] ?? ''),
                    'message' => (string) ($diag['message'] ?? ''),
                    'path' => (string) ($diag['path'] ?? ''),
                    'abilityIndex' => is_int($diag['abilityIndex'] ?? null) ? (string) $diag['abilityIndex'] : null,
                ];
                $totalDiagnostics++;
            }
        }

        // Build report contents
        $report = '';
        if ($format === 'json') {
            $payload = [
                'directory' => $dir,
                'found' => $totalDiagnostics,
                'items' => $rows,
            ];
            $report = $this->json->encodeReadable($payload);
        } elseif ($format === 'csv') {
            $headers = ['file','cardId','code','severity','message','path','abilityIndex'];
            $lines = [];
            $lines[] = implode(',', array_map([$this, 'csvEscape'], $headers));
            foreach ($rows as $r) {
                $ordered = [];
                foreach ($headers as $h) { $ordered[] = $r[$h] ?? ''; }
                $lines[] = implode(',', array_map([$this, 'csvEscape'], $ordered));
            }
            $report = implode("\n", $lines) . "\n";
        } else { // text
            if ($totalDiagnostics === 0) {
                $report .= sprintf("No UNRESOLVED_NODE diagnostics found in %s\n", $dir);
            } else {
                $report .= sprintf("Found %d UNRESOLVED_NODE diagnostics in %s\n", $totalDiagnostics, $dir);
                foreach ($rows as $r) {
                    $report .= sprintf("- %s | %s | %s | %s | %s | ability=%s\n",
                        $r['file'],
                        $r['cardId'] ?? 'n/a',
                        $r['code'] ?? 'n/a',
                        $r['severity'] ?? 'n/a',
                        $r['path'] ?? 'n/a',
                        $r['abilityIndex'] ?? 'n/a',
                    );
                    if (!empty($r['message'])) {
                        $report .= sprintf("    %s\n", $r['message']);
                    }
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
