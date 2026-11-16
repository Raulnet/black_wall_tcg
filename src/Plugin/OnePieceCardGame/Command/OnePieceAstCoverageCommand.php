<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Command;

use App\Plugin\OnePieceCardGame\Ast\Generation\CardSetIndex;
use App\Plugin\OnePieceCardGame\Ast\Report\ArtifactShelf;
use App\Plugin\OnePieceCardGame\Ast\Report\CoverageFile;
use App\Plugin\OnePieceCardGame\Ast\Report\ReportScope;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * `php bin/console onepiece:ast:coverage` (one-piece E4/4.3) — writes the tracked coverage file
 * `resources/ast-coverage/one_piece.json` ({@see CoverageFile}) from the artifacts `onepiece:ast:generate` left, over
 * the whole corpus; `--check` writes nothing and compares, the guard.
 *
 * **The artifacts are ignored by git**, so the guard can lack its source. It never answers green then:
 *
 * - no artifact directory, no run log, or a last run that was partial or a dry-run — the artifacts are not one
 *   complete output of the pipeline: `--check` says « RIEN N'EST VÉRIFIÉ » with the reason and exits `SUCCESS` (an
 *   untracked artefact a fresh clone lacks is not a diff), and writing is refused (`INVALID`);
 * - the tracked file absent: `--check` fails;
 * - a difference, by value or by byte: `--check` fails and names every leaf that moved.
 *
 * What it cannot see: an artifact older than the compiler — it reads the disk as the last full run left it.
 */
#[AsCommand(
    name: 'onepiece:ast:coverage',
    description: 'Writes (or, with --check, verifies) the tracked One Piece compiler coverage, per Set',
)]
final class OnePieceAstCoverageCommand extends Command
{
    public const FILE = '/resources/ast-coverage/' . CoverageFile::GAME . '.json';

    public function __construct(
        private readonly string $projectDir,
        private readonly CardSetIndex $sets,
        private readonly CoverageFile $coverage,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('check', null, InputOption::VALUE_NONE, 'Compare with the tracked file, write nothing')
            ->addOption('dir', null, InputOption::VALUE_REQUIRED, 'The artifact directory read')
            ->addOption('file', null, InputOption::VALUE_REQUIRED, 'The coverage file written or compared');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $check = (bool) $input->getOption('check');
        $dir = $input->getOption('dir');
        $file = $input->getOption('file');
        $file = \is_string($file) ? $file : $this->projectDir . self::FILE;
        try {
            $shelf = ArtifactShelf::open(\is_string($dir) ? $dir : $this->projectDir
                . OnePieceAstGenerateCommand::OUTPUT_DIR);
            $this->assertComplete($shelf);
        } catch (\InvalidArgumentException $e) {
            if ($check) {
                $output->writeln("onepiece:ast:coverage : RIEN N'EST VÉRIFIÉ — {$e->getMessage()}");

                return Command::SUCCESS;
            }
            $output->writeln("<error>{$e->getMessage()}</error>");

            return Command::INVALID;
        }
        $document = $this->coverage->build($shelf, ReportScope::of($this->sets, []));
        $produced = $this->coverage->encode($document);

        return $check ? $this->check($output, $file, $produced) : $this->write($output, $file, $document, $produced);
    }

    /** @throws \InvalidArgumentException when the artifacts are not one complete output of the pipeline */
    private function assertComplete(ArtifactShelf $shelf): void
    {
        $log = $shelf->runLog();
        $scope = (array) ($log['scope'] ?? []);
        $reason = match (true) {
            $log === null => 'aucun journal de run (_run.json) à côté des artefacts',
            ($scope['full'] ?? false) !== true => 'le dernier onepiece:ast:generate a une portée partielle',
            ($scope['dryRun'] ?? false) === true => 'le dernier onepiece:ast:generate est un dry-run',
            default => null,
        };
        if ($reason !== null) {
            throw new \InvalidArgumentException("{$reason} : lancer onepiece:ast:generate sur tout le corpus"
                . ' (make onepiece-ast-generate) d\'abord.');
        }
    }

    private function check(OutputInterface $output, string $file, string $produced): int
    {
        if (!is_file($file)) {
            $output->writeln("<error>onepiece:ast:coverage --check : {$file} n'existe pas.</error>");

            return Command::FAILURE;
        }
        $differences = $this->coverage->differences((string) file_get_contents($file), $produced);
        if ($differences === []) {
            $output->writeln("onepiece:ast:coverage --check : {$file} correspond aux artefacts.");

            return Command::SUCCESS;
        }
        $output->writeln(\sprintf(
            '<error>onepiece:ast:coverage --check : %s ne correspond plus aux artefacts — %d écart(s) ;'
            . ' relire puis régénérer (make onepiece-ast-coverage).</error>',
            $file,
            \count($differences),
        ));
        foreach ($differences as $line) {
            $output->writeln("  {$line}");
        }

        return Command::FAILURE;
    }

    /** @param array<string, mixed> $document */
    private function write(OutputInterface $output, string $file, array $document, string $produced): int
    {
        if (!is_dir(\dirname($file))) {
            mkdir(\dirname($file), 0o775, true);
        }
        $changed = !is_file($file) || file_get_contents($file) !== $produced;
        file_put_contents($file, $produced);
        /** @var array{numbers: int, artifacts: int, withoutDiagnostic: int, found: array<string, int>} $total */
        $total = $document['total'];
        $output->writeln(\sprintf(
            '%s %s : %d Sets, %d numéros, %d artefacts, %d sans diagnostic ; trouvés — non résolu %d, non parsé %d,'
            . ' écarts %d.',
            $changed ? 'Écrit' : 'Inchangé',
            $file,
            \count((array) $document['bySet']),
            $total['numbers'],
            $total['artifacts'],
            $total['withoutDiagnostic'],
            $total['found']['unresolved'],
            $total['found']['unparsed'],
            $total['found']['gaps'],
        ));

        return Command::SUCCESS;
    }
}
