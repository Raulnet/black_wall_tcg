<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Native\Retirement\EngineReaders;
use App\Plugin\CyberpunkTCG\Native\Retirement\ReaderLine;
use App\Plugin\CyberpunkTCG\Native\Retirement\RetirementReport;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console cyberpunk:engine:readers` — **what still depends on the PHP engine**, outside its directory, and the
 * sheet of E12 that treats each line (cyberpunk E12/0.1).
 *
 * ```bash
 * php bin/console cyberpunk:engine:readers                    # the counts per family
 * php bin/console cyberpunk:engine:readers --format=markdown  # the tracked report, printed; json for every line
 * php bin/console cyberpunk:engine:readers --write            # rewrites document/engine/retrait.md
 * php bin/console cyberpunk:engine:readers --check            # the guard: writes nothing, fails on any difference
 * php bin/console cyberpunk:engine:readers --strict           # fails as well while a gap of the framing is declared
 * make cyberpunk-engine-readers
 * make cyberpunk-engine-readers-check
 * ```
 *
 * <a id="le-garde"></a>
 * **It exits non-zero, whatever the options, when a line has no sheet**, or names a sheet the stage does not have: a
 * new import of the engine cannot appear in silence while the stage runs
 * ([the map](../Native/Retirement/RetirementSheets.php#la-correspondance)). A written file no sheet covers may be
 * declared as a gap, with its reason (`WrittenFiles`): the guard warns and passes, `--strict` refuses. No
 * database, no network; the engine is read as files and never loaded.
 */
#[AsCommand(
    name: 'cyberpunk:engine:readers',
    description: 'Counts (or checks) what still depends on the PHP engine of Cyberpunk, and the sheet that treats it',
)]
final class CyberpunkEngineReadersCommand extends Command
{
    public function __construct(private readonly string $projectDir)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'table, json or markdown', 'table')
            ->addOption('write', null, InputOption::VALUE_NONE, 'Rewrite the tracked report ' . RetirementReport::PATH)
            ->addOption('check', null, InputOption::VALUE_NONE, 'Write nothing; fail when the tracked report differs')
            ->addOption('strict', null, InputOption::VALUE_NONE, 'Fail while a gap of the framing is declared');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $format = (string) $input->getOption('format');
        if (!\in_array($format, ['table', 'json', 'markdown'], true)) {
            $io->error('--format : table, json, markdown');

            return Command::INVALID;
        }
        $readers = new EngineReaders($this->projectDir);
        $lines = $readers->lines();
        $report = new RetirementReport($lines, $readers->sheets());
        match ($format) {
            'json' => $output->writeln(
                self::json($report, $lines, $readers->mentions()),
                OutputInterface::OUTPUT_RAW,
            ),
            'markdown' => $output->write($report->markdown(), false, OutputInterface::OUTPUT_RAW),
            default => self::table($io, $report, $readers->mentions()),
        };
        $status = self::judge($io->getErrorStyle(), $report, (bool) $input->getOption('strict'));
        if ($input->getOption('check')) {
            return max($status, $this->check($io->getErrorStyle(), $report));
        }
        if ($input->getOption('write')) {
            file_put_contents($this->projectDir . '/' . RetirementReport::PATH, $report->markdown());
            $io->getErrorStyle()->writeln('Écrit : ' . RetirementReport::PATH);
        }

        return $status;
    }

    private static function judge(SymfonyStyle $io, RetirementReport $report, bool $strict): int
    {
        $refused = $report->refused();
        if ([] !== $refused) {
            $io->error(sprintf("%d ligne(s) sans fiche d'E12 :\n", \count($refused)) . self::names($refused)
                . "\nDéclarer la fiche qui la traite, ou le trou et sa raison, dans `RetirementSheets`.");
        }
        $gaps = $report->gaps();
        if ([] !== $gaps) {
            $io->warning(sprintf(
                '%d ligne(s), %d fichier(s), déclarées sans fiche : les trous du cadrage.',
                \count($gaps),
                array_sum(array_map(static fn (ReaderLine $line): int => $line->files, $gaps)),
            ));
        }

        return [] !== $refused || ($strict && [] !== $gaps) ? Command::FAILURE : Command::SUCCESS;
    }

    private function check(SymfonyStyle $io, RetirementReport $report): int
    {
        $file = $this->projectDir . '/' . RetirementReport::PATH;
        if (!is_file($file) || file_get_contents($file) !== $report->markdown()) {
            $io->error(RetirementReport::PATH . " n'est plus l'inventaire du dépôt.\nLe réécrire par "
                . '`make cyberpunk-engine-readers ARGS=--write` et commiter le diff avec le changement qui l\'a '
                . 'produit.');

            return Command::FAILURE;
        }
        $io->success('Le rapport suivi est l\'inventaire du dépôt.');

        return Command::SUCCESS;
    }

    /** @param array<string, int> $mentions */
    private static function table(SymfonyStyle $io, RetirementReport $report, array $mentions): void
    {
        $io->table(['Famille', 'Fichiers', 'Fiches'], [...$report->summary(), ['Total', $report->total(), '']]);
        $io->writeln(sprintf('Hors total : %d fichiers de `docs/` le nomment sans lien.', array_sum($mentions)));
    }

    /**
     * @param list<ReaderLine>   $lines
     * @param array<string, int> $mentions
     */
    private static function json(RetirementReport $report, array $lines, array $mentions): string
    {
        return json_encode([
            'total' => $report->total(),
            'lines' => array_map(static fn (ReaderLine $line): array => $line->toArray(), $lines),
            'mentions' => $mentions,
        ], \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR);
    }

    /** @param list<ReaderLine> $lines */
    private static function names(array $lines): string
    {
        return implode("\n", array_map(static fn (ReaderLine $line): string => $line->name, $lines));
    }
}
