<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Core\Contract\CampaignAggregatorInterface;
use App\Core\Contract\CampaignInterface;
use App\Core\Contract\CampaignReportFormatterInterface;
use App\Core\Contract\PairParserInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'riftbound:game:campagne',
    description: 'Lance une campagne sur plusieurs paires de decks et publie un rapport agrégé (débit PHP inclus).',
)]
final class RiftboundCampaignCommand extends Command
{
    public function __construct(
        private PairParserInterface $pairParser,
        private CampaignInterface $campaign,
        private CampaignReportFormatterInterface $formatter,
        private CampaignAggregatorInterface $aggregator,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('paire', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, 'Paire "deck1,deck2" — répétable')
            ->addOption('runs', null, InputOption::VALUE_REQUIRED, 'Nombre de parties par paire (graines 1..N)', '30')
            ->addOption('with-snapshots', null, InputOption::VALUE_NONE, 'Mode measure (snapshots écrits) au lieu de simulate')
            ->addOption('output', null, InputOption::VALUE_REQUIRED, 'Fichier de sortie du rapport markdown')
            ->addOption('output-json', null, InputOption::VALUE_REQUIRED, 'Fichier de sortie du rapport JSON (interne, workers)')
            ->addOption('workers', null, InputOption::VALUE_REQUIRED, 'Nombre de workers parallèles (1 worker = 1 cœur)', '1')
            ->addOption('engine', null, InputOption::VALUE_REQUIRED, 'Moteur de simulation: php ou native', 'php')
            ->addOption('worker-id', null, InputOption::VALUE_REQUIRED, 'Index du worker (interne)', '0')
            ->addOption('is-child', null, InputOption::VALUE_NONE, 'Indique un sous-processus worker (interne)')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $rawPairs = $input->getOption('paire');
        if ($rawPairs === []) {
            $io->error('Aucune paire fournie. Utilisez --paire="deck1,deck2" (répétable).');
            return Command::INVALID;
        }

        try {
            $pairs = $this->pairParser->parse($rawPairs);
        } catch (\InvalidArgumentException $e) {
            $io->error($e->getMessage());
            return Command::INVALID;
        }

        $runs = (int) $input->getOption('runs');
        $withSnapshots = (bool) $input->getOption('with-snapshots');
        $workers = max(1, (int) $input->getOption('workers'));
        $workerId = (int) $input->getOption('worker-id');

        // Mode parallèle : seul le processus parent (non-child) lance les sous-processus
        if ($workers > 1 && !$input->getOption('is-child')) {
            return $this->runParallel($io, $rawPairs, $runs, $withSnapshots, $workers, $input->getOption('output'), (string) $input->getOption('engine'));
        }

        // Sélection des paires de ce worker : index % workers == workerId
        // En mode worker isolé (workers=1), workerId est ignoré : toutes les paires sont jouées
        $workerPairs = $pairs;
        if ($workers > 1) {
            $workerPairs = [];
            foreach ($pairs as $i => $pair) {
                if ($i % $workers === $workerId) {
                    $workerPairs[] = $pair;
                }
            }
        }

        $io->info(sprintf('Campagne : %d paires × %d parties (worker %d/%d)', count($workerPairs), $runs, $workerId + 1, $workers));

        $report = $this->campaign->run($workerPairs, $runs, $withSnapshots, (string) $input->getOption('engine'));

        $markdown = $this->formatter->formatMarkdown($report);
        $outputPath = $input->getOption('output');
        if (is_string($outputPath) && $outputPath !== '') {
            file_put_contents($outputPath, $markdown);
            // Le JSON va toujours à côté du markdown (nom fixe) : lu par la homepage et le parent worker
            $jsonPath = dirname($outputPath) . '/campaign-latest.json';
            file_put_contents($jsonPath, $this->formatter->formatJson($report));
            $io->success(sprintf('Rapport écrit dans %s', $outputPath));
        }
        $outputJson = $input->getOption('output-json');
        if (is_string($outputJson) && $outputJson !== '') {
            file_put_contents($outputJson, $this->formatter->formatJson($report));
        }

        $io->writeln($markdown);

        return Command::SUCCESS;
    }

    /**
     * Lance N workers en parallèle via proc_open, agrège les rapports partiels.
     */
    private function runParallel(SymfonyStyle $io, array $rawPairs, int $runs, bool $withSnapshots, int $workers, ?string $output, string $engine = 'php'): int
    {
        $io->info(sprintf('Campagne parallèle : %d workers', $workers));

        $processes = [];
        $partialDir = sys_get_temp_dir() . '/campaign-partials-' . getmypid();
        @mkdir($partialDir, 0777, true);

        $phpBin = PHP_BINARY;
        $console = dirname(__DIR__, 4) . '/bin/console';

        for ($w = 0; $w < $workers; $w++) {
            $partialOut = $partialDir . '/worker-' . $w . '.json';
            $cmd = array_merge(
                [$phpBin, $console, 'riftbound:game:campagne'],
                array_map(fn (string $p) => '--paire=' . $p, $rawPairs),
                ['--runs=' . $runs, '--workers=' . $workers, '--worker-id=' . $w, '--is-child', '--engine=' . $engine, '--output-json=' . $partialOut]
            );
            if ($withSnapshots) {
                $cmd[] = '--with-snapshots';
            }
            $cmdString = implode(' ', array_map('escapeshellarg', $cmd));
            $processes[$w] = proc_open($cmdString, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            $processes[$w . '_pipes'] = $pipes;
            $processes[$w . '_out'] = $partialOut;
            $processes[$w . '_cmd'] = $cmdString;
        }

        // Attend tous les workers et capture leur sortie
        foreach ($processes as $w => $proc) {
            if (is_int($w)) {
                $stdout = stream_get_contents($processes[$w . '_pipes'][1]);
                $stderr = stream_get_contents($processes[$w . '_pipes'][2]);
                fclose($processes[$w . '_pipes'][1]);
                fclose($processes[$w . '_pipes'][2]);
                $exitCode = proc_close($proc);
                $io->writeln(sprintf('<fg=gray>worker %d exit=%d out=%s</>', $w, $exitCode, $processes[$w . '_out']));
                if (trim($stderr) !== '') {
                    $io->writeln(sprintf('<fg=gray>worker %d stderr: %s</>', $w, trim($stderr)));
                }
            }
        }

        // Agrège les rapports partiels
        $allPairs = [];
        $totalElapsed = 0.0;
        $peakMem = 0;
        for ($w = 0; $w < $workers; $w++) {
            $path = $processes[$w . '_out'];
            if (!is_file($path)) {
                continue;
            }
            $data = json_decode((string) file_get_contents($path), true);
            if (!is_array($data)) {
                continue;
            }
            foreach ($data['pairs'] ?? [] as $p) {
                $allPairs[] = $p;
            }
            $totalElapsed += $data['elapsed_seconds'] ?? 0.0;
            $peakMem = max($peakMem, $data['peak_memory_mb'] ?? 0);
        }

        // Nettoie
        array_map('unlink', glob($partialDir . '/*') ?: []);
        @rmdir($partialDir);

        if ($allPairs === []) {
            $io->error('Aucun worker n\'a produit de rapport.');
            return Command::FAILURE;
        }

        // Reconstruit un CampaignReport agrégé
        $results = array_map(
            fn (array $p) => new \App\Core\Campaign\PairResult(
                deck1: $p['deck1'],
                deck2: $p['deck2'],
                wins: $p['wins'],
                losses: $p['losses'],
                winrate: $p['winrate'],
                gamesPerSecond: $p['games_per_second'],
                secondsPerGame: $p['seconds_per_game'] ?? 0.0,
            ),
            $allPairs
        );
        $report = $this->aggregator->aggregate($results, $totalElapsed, $peakMem, $engine);

        $markdown = $this->formatter->formatMarkdown($report);
        if (is_string($output) && $output !== '') {
            file_put_contents($output, $markdown);
            $jsonPath = dirname($output) . '/campaign-latest.json';
            file_put_contents($jsonPath, $this->formatter->formatJson($report));
            $io->success(sprintf('Rapport écrit dans %s', $output));
        }
        $io->writeln($markdown);

        return Command::SUCCESS;
    }
}
