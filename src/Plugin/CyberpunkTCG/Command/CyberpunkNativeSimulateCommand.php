<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Core\Contract\NativeSimulatorInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'cyberpunk:native:simulate',
    description: 'Simule N parties via le moteur natif C++ (orchestrateur Core) et publie le débit (s/partie).',
)]
final class CyberpunkNativeSimulateCommand extends Command
{
    public function __construct(
        private NativeSimulatorInterface $nativeSimulator,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('runs', null, InputOption::VALUE_REQUIRED, 'Nombre de parties (graines 1..N)', '30');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $runs = max(1, (int) $input->getOption('runs'));

        $io->info(sprintf('Simulation native : %d parties (graines 1..%d)', $runs, $runs));
        $start = microtime(true);
        $wins = 0;
        for ($seed = 1; $seed <= $runs; $seed++) {
            // V1: état stub — l'orchestrateur Core (3.1) sera branché quand un vrai GameState sera sérialisé
            $match = $this->nativeSimulator->simulate(['game' => 'cyberpunk', 'state' => ['seed' => $seed]], $seed);
            if ($match->wonBy(0)) {
                $wins++;
            }
        }
        $elapsed = microtime(true) - $start;

        $io->table(
            ['Métrique', 'Valeur'],
            [
                ['Parties', $runs],
                ['Durée', sprintf('%.2f s', $elapsed)],
                ['s/partie', sprintf('%.4f s', $elapsed / $runs)],
                ['parties/s', sprintf('%.2f', $runs / $elapsed)],
                ['Victoires siège 0', $wins],
            ]
        );

        return Command::SUCCESS;
    }
}
