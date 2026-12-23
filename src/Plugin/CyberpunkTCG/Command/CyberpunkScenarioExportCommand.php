<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Native\Scenario\ScenarioExport;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Process\Process;

/**
 * `php bin/console cyberpunk:scenario:export` — **the scenarios of the tests of the PHP engine**, written as the cases
 * the Rust engine replays (cyberpunk E12/2.9, ADR 0898 point 3).
 *
 * ```bash
 * php bin/console cyberpunk:scenario:export            # rewrites the cases, their books and the register
 * php bin/console cyberpunk:scenario:export --check    # the guard: writes nothing, fails on any difference
 * make cyberpunk-scenario-export
 * make cyberpunk-scenario-export-check
 * ```
 *
 * It plays the tests of the engine in a PHPUnit of their own, the tape on ({@see
 * \App\Plugin\CyberpunkTCG\Native\Scenario\EngineCopies}), and writes what they did to the engine: the cases and their
 * books under `native/cyberpunk/tests/scenarios/`, the register of every test method in
 * `resources/engine-scenarios/cyberpunk_tcg.json`. A red test stops it, nothing written. No database, no network; the
 * CardAst artifacts on disk (`make cyberpunk-ast-generate`), as the tests themselves.
 *
 * The directory of the cases is the export's own: a file it no longer gives is removed.
 */
#[AsCommand(
    name: 'cyberpunk:scenario:export',
    description: 'Writes (or checks) the scenarios of the Cyberpunk engine tests, as the cases the Rust engine replays',
)]
final class CyberpunkScenarioExportCommand extends Command
{
    private const string TESTS = 'tests/Plugin/CyberpunkTCG/Game';
    private const string EXTENSION = 'App\\Tests\\Plugin\\CyberpunkTCG\\Native\\Scenario\\TapeExtension';
    private const string TAPE = 'var/cyberpunk/scenario/tape.jsonl';
    private const int LISTED = 20;

    public function __construct(private readonly string $projectDir)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('check', null, InputOption::VALUE_NONE, 'Write nothing; fail when a tracked file differs');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $began = hrtime(true);
        $tests = $this->play();
        if (!$tests->isSuccessful()) {
            $io->error("The tests of the engine do not pass: nothing is exported.\n" . $tests->getOutput()
                . $tests->getErrorOutput());

            return Command::FAILURE;
        }
        $export = new ScenarioExport($this->tape());
        $files = $export->files();
        $moved = $this->moved($files);
        $status = $input->getOption('check') ? self::judge($io, $moved) : $this->write($io, $files, $moved);
        $counts = $export->counts();
        $io->writeln(sprintf(
            '%d méthodes : %d exportées, %d sans geste ; %d cas, %d livres, %.1f Mo ; %.1f s.',
            $counts['methods'],
            $counts['exported'],
            $counts['absent'],
            $counts['cases'],
            \count($files) - $counts['cases'] - 1,
            array_sum(array_map(\strlen(...), $files)) / 1e6,
            (hrtime(true) - $began) / 1e9,
        ));

        return $status;
    }

    private function play(): Process
    {
        (new Filesystem())->mkdir(\dirname($this->projectDir . '/' . self::TAPE));
        $process = new Process(
            [\PHP_BINARY, 'vendor/bin/phpunit', '--do-not-cache-result', '--no-progress', '--colors=never',
                '--order-by=default', '--extension', self::EXTENSION, self::TESTS],
            $this->projectDir,
            ['APP_ENV' => 'test', 'CYBERPUNK_SCENARIO_TAPE' => $this->projectDir . '/' . self::TAPE],
            timeout: null,
        );
        $process->run();

        return $process;
    }

    /** @return \Generator<string> */
    private function tape(): \Generator
    {
        $tape = fopen($this->projectDir . '/' . self::TAPE, 'r')
            ?: throw new \RuntimeException('The tests left no tape at ' . self::TAPE . '.');
        while (false !== $line = fgets($tape)) {
            yield $line;
        }
        fclose($tape);
    }

    /**
     * @param array<string, string> $files
     *
     * @return array<string, string> by path, how the tracked file differs
     */
    private function moved(array $files): array
    {
        $moved = [];
        foreach ($files as $path => $content) {
            $file = $this->projectDir . '/' . $path;
            if (!is_file($file)) {
                $moved[$path] = 'manque';
            } elseif (file_get_contents($file) !== $content) {
                $moved[$path] = 'diffère';
            }
        }
        $directory = $this->projectDir . '/' . ScenarioExport::DIRECTORY;
        foreach (is_dir($directory) ? (new Finder())->files()->in($directory)->sortByName() : [] as $file) {
            $path = ScenarioExport::DIRECTORY . '/' . $file->getRelativePathname();
            if (!isset($files[$path])) {
                $moved[$path] = 'de trop';
            }
        }

        return $moved;
    }

    /**
     * @param array<string, string> $files
     * @param array<string, string> $moved
     */
    private function write(SymfonyStyle $io, array $files, array $moved): int
    {
        $system = new Filesystem();
        foreach ($moved as $path => $how) {
            if ('de trop' === $how) {
                $system->remove($this->projectDir . '/' . $path);
            } else {
                $system->dumpFile($this->projectDir . '/' . $path, $files[$path]);
            }
        }
        $io->writeln(sprintf(
            'Écrit : %s et %s, %d fichier(s) changé(s).',
            ScenarioExport::DIRECTORY,
            ScenarioExport::REGISTER,
            \count($moved),
        ));

        return Command::SUCCESS;
    }

    /** @param array<string, string> $moved */
    private static function judge(SymfonyStyle $io, array $moved): int
    {
        if ([] === $moved) {
            $io->success('Les cas suivis sont ceux des tests du moteur.');

            return Command::SUCCESS;
        }
        $lines = [];
        foreach (\array_slice($moved, 0, self::LISTED, true) as $path => $how) {
            $lines[] = $how . ' : ' . $path;
        }
        $io->error(sprintf("%d fichier(s) ne sont plus ceux des tests du moteur :\n", \count($moved))
            . implode("\n", $lines) . "\nLes réécrire par `make cyberpunk-scenario-export` et commiter le diff avec le "
            . 'changement de test.');

        return Command::FAILURE;
    }
}
