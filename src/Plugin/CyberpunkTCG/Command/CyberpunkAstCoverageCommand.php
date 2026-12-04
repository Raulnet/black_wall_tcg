<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Ast\Coverage\CyberpunkAstCoverage;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstRun;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console cyberpunk:ast:coverage` — **the tracked coverage of the compiler, per Set, and its ledger, per
 * card** (cyberpunk E2/2.1): `resources/ast-coverage/cyberpunk_tcg.json` and `cyberpunk_tcg.cards.json`.
 *
 * ```bash
 * php bin/console cyberpunk:ast:coverage            # rewrites both files from a fresh compilation
 * php bin/console cyberpunk:ast:coverage --check    # the guard: writes nothing, fails on any difference
 * make cyberpunk-ast-coverage
 * make cyberpunk-ast-coverage-check
 * ```
 *
 * Both files are recompiled from the tracked corpus, never read from artifacts left on disk: the guard sees what the
 * grammar does NOW. A difference is the result of a change, never a defect of the guard — it is regenerated and
 * committed with the change that moved it.
 */
#[AsCommand(name: 'cyberpunk:ast:coverage', description: 'Writes (or checks) the tracked per-Set coverage of the Cyberpunk CardAst')]
final class CyberpunkAstCoverageCommand extends Command
{
    public function __construct(
        private readonly string $projectDir,
        private readonly CyberpunkAstRun $run,
        private readonly CyberpunkAstCoverage $coverage,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('check', null, InputOption::VALUE_NONE, 'Write nothing; fail when a tracked file differs');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $compiled = $this->run->compile();
        $files = [
            CyberpunkAstCoverage::COVERAGE => CyberpunkAstRun::encode($this->coverage->coverage($compiled)),
            CyberpunkAstCoverage::LEDGER => CyberpunkAstRun::encode($this->coverage->ledger($compiled)),
        ];
        $stale = [];
        foreach ($files as $path => $content) {
            $file = $this->projectDir.'/'.$path;
            if ($input->getOption('check')) {
                if (!is_file($file) || file_get_contents($file) !== $content) {
                    $stale[] = $path;
                }
                continue;
            }
            is_dir(\dirname($file)) || mkdir(\dirname($file), 0o775, true);
            file_put_contents($file, $content);
            $io->writeln('Écrit : '.$path);
        }
        if ($stale !== []) {
            $io->error("La recompilation diffère du fichier suivi :\n".implode("\n", $stale)
                ."\nRégénérer par `make cyberpunk-ast-coverage` et commiter le diff avec le changement qui l'a produit.");

            return Command::FAILURE;
        }
        if ($input->getOption('check')) {
            $io->success('La couverture suivie est celle de la recompilation.');
        }

        return Command::SUCCESS;
    }
}
