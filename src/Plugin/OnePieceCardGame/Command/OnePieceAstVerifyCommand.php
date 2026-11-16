<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Command;

use App\Plugin\OnePieceCardGame\Ast\Generation\OnePieceAstRunLog;
use App\Plugin\OnePieceCardGame\Ast\Guard\CoverageGuard;
use App\Plugin\OnePieceCardGame\Ast\Guard\GuardSource;
use App\Plugin\OnePieceCardGame\Ast\Guard\GuardVerdict;
use App\Plugin\OnePieceCardGame\Ast\Guard\LedgerGuard;
use App\Plugin\OnePieceCardGame\Ast\Guard\RecompiledCorpus;
use App\Plugin\OnePieceCardGame\Ast\Report\ArtifactShelf;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * `php bin/console onepiece:ast:verify` (one-piece E4/4.3.2) — **the two guards of the tracked files against what the
 * compiler produces TODAY**: the whole corpus compiled once in a temporary directory ({@see RecompiledCorpus}), the
 * coverage (`resources/ast-coverage/one_piece.json`) and the ledger (`one_piece.cards.json`, with the attributions and
 * the golden column) built from it and compared, every difference named, the directory removed even on a failure.
 *
 * **A command of its own, not a `--recompile` option of each guard**: one compilation serves both comparisons, where
 * two options would compile the corpus twice in the same `make` target; and the guards that read the disk keep their
 * one job, the fast check of the working loop. This one never reads `Resources/Knowledge/CardAst/`, so it holds on a
 * fresh clone and is not fooled by artifacts older than the compiler — the guard that holds before a merge.
 *
 * Exits `FAILURE` when either file differs (both are always compared), `SUCCESS` otherwise. No database, no network,
 * no clock in its output: two runs print the same lines. Without the golden directory the ledger is NOT verified, and
 * it says so.
 */
#[AsCommand(
    name: 'onepiece:ast:verify',
    description: 'Recompiles the One Piece corpus in a temporary directory and checks the tracked coverage and ledger',
)]
final class OnePieceAstVerifyCommand extends Command
{
    private const NAME = 'onepiece:ast:verify';

    public function __construct(
        private readonly string $projectDir,
        private readonly RecompiledCorpus $corpus,
        private readonly CoverageGuard $coverage,
        private readonly LedgerGuard $ledger,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('coverage-file', null, InputOption::VALUE_REQUIRED, 'The tracked coverage compared')
            ->addOption('ledger-file', null, InputOption::VALUE_REQUIRED, 'The tracked ledger compared')
            ->addOption('work-dir', null, InputOption::VALUE_REQUIRED, 'Where the temporary directory goes (var/)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $files = [
            'coverage' => $this->option($input, 'coverage-file', OnePieceAstCoverageCommand::FILE),
            'ledger' => $this->option($input, 'ledger-file', OnePieceAstLedgerCommand::FILE),
        ];
        $workDir = $this->option($input, 'work-dir', '/var');
        if (!is_dir($workDir)) {
            mkdir($workDir, 0o775, true);
        }
        $verdicts = $this->corpus->within(
            $workDir,
            fn (ArtifactShelf $shelf, OnePieceAstRunLog $log): array => $this->verify($output, $shelf, $log, $files),
        );
        $output->writeln(self::NAME . ' : dossier temporaire retiré.');
        $failed = array_filter($verdicts, static fn (GuardVerdict $v): bool => !$v->passed);

        return $failed === [] ? Command::SUCCESS : Command::FAILURE;
    }

    /**
     * @param array{coverage: string, ledger: string} $files
     *
     * @return list<GuardVerdict>
     */
    private function verify(OutputInterface $output, ArtifactShelf $shelf, OnePieceAstRunLog $log, array $files): array
    {
        $output->writeln(\sprintf(
            '%s : corpus recompilé dans un dossier temporaire — %d numéros compilés, %d refusé(s) par le validateur.',
            self::NAME,
            $log->compiled,
            \count($log->refused),
        ));
        $verdicts = [$this->coverage->verify(
            $shelf,
            $files['coverage'],
            self::NAME . ' (couverture)',
            GuardSource::Recompiled,
        )];
        try {
            $verdicts[] = $this->ledger->verify(
                $shelf,
                $files['ledger'],
                self::NAME . ' (registre)',
                GuardSource::Recompiled,
            );
        } catch (\InvalidArgumentException $e) {
            $verdicts[] = new GuardVerdict(true, self::NAME . " (registre) : RIEN N'EST VÉRIFIÉ — {$e->getMessage()}");
        }
        foreach ($verdicts as $verdict) {
            $output->writeln($verdict->render());
        }

        return $verdicts;
    }

    private function option(InputInterface $input, string $name, string $default): string
    {
        $value = $input->getOption($name);

        return \is_string($value) ? $value : $this->projectDir . $default;
    }
}
