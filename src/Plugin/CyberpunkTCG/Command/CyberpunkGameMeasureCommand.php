<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Core\Simulation\Native\NativeGameEngineUnavailable;
use App\Plugin\CyberpunkTCG\Game\Measure\GameReport;
use App\Plugin\CyberpunkTCG\Game\Measure\GameRun;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupCampaign;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupPlan;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupReport;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupRun;
use App\Plugin\CyberpunkTCG\Native\Measure\MeasuredPair;
use App\Plugin\CyberpunkTCG\Native\Measure\MeasuredPairs;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeGameCheck;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeGameFailed;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeGameMeasure;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeGameSpeed;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeParallelSpeed;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeSpeedPass;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console cyberpunk:game:measure` — a Cyberpunk game measured CPU against CPU on every ordered pair of the
 * tracked lists, and replayed to the byte: its setup (cyberpunk E8/5.1), then the whole game to its end (E8/5.2).
 *
 * ```bash
 * php bin/console cyberpunk:game:measure                    # the summary, and how long it took
 * php bin/console cyberpunk:game:measure --format=markdown  # the tracked report, printed
 * php bin/console cyberpunk:game:measure --format=json      # every run
 * php bin/console cyberpunk:game:measure --write            # rewrites document/engine/measure.md
 * php bin/console cyberpunk:game:measure --check            # the guard: writes nothing, fails on any difference
 * php bin/console cyberpunk:game:measure --speed=3          # the engine's speed only, three passes (E8/5.3)
 * php bin/console cyberpunk:game:measure --speed=3 --engine=rust   # the Rust engine's, on the same games (E11/4.4)
 * php bin/console cyberpunk:game:measure --speed=3 --engine=rust --no-fingerprint   # as a simulation asks them (E13/1.2)
 * php bin/console cyberpunk:game:measure --speed=3 --engine=rust --parallel=8   # eight at once (E13/3.1)
 * php bin/console cyberpunk:game:measure --seed=7           # the whole game of that seed only
 * php bin/console cyberpunk:game:measure --engine=rust      # the whole games on the Rust engine (E11/4.3); --seed too
 * php bin/console cyberpunk:game:measure --check --engine=rust    # its guard: the 81 games on Rust, against the report
 * ```
 *
 * <a id="la-vitesse"></a>
 * **`--speed=N` times the engine and measures nothing else** (cyberpunk E8/5.3): N passes over the pairs and seeds
 * of the measure, each timing the setup only, the whole game once and the replay of its facts, apart
 * ([what is counted](../Game/Measure/EngineSpeed.php#ce-qui-est-compte)); then the spread over the passes, PHP's
 * version, its JIT and the machine. A duration depends on the machine: it never enters the tracked report. With
 * `--engine=rust`, the same N passes over the same games are asked to the service, and each gives three durations: the
 * engine alone, the only one to compare with PHP's whole game, the service alone, and the game as PHP sees it
 * ([what is counted](../Native/Measure/NativeGameSpeed.php#ce-qui-est-compte)). `--no-fingerprint` asks those games
 * without their fingerprint, as a simulation does ([how they are checked then](
 * ../Native/Measure/NativeGameSpeed.php#sans-empreinte)); nothing else takes it, the measure and its guard being the
 * fingerprint itself. `--parallel=K` keeps K of those games asked at once, with or without the fingerprint, and times
 * the pass as a whole ([what is counted](../Native/Measure/NativeParallelSpeed.php#ce-qui-est-compte)): a throughput,
 * bounded by the threads of the service and by this one PHP process. The service has ONE thread unless it is started
 * with more: `ENGINE_THREADS=8 docker compose up -d engine`. Without the option, one game at a time.
 *
 * <a id="le-moteur"></a>
 * **`--engine=rust` plays the whole games on the native engine** (cyberpunk E11/4.3), through the Core contract
 * ([how a game is played and replayed](../Native/Measure/NativeGameMeasure.php#le-rejeu)), and LABELS its output: the
 * section of the whole games under a line naming the engine, `{"engine": "rust", "games": …}` in JSON. The setup's
 * section is absent, since only the PHP engine measures it. A service that does not answer is a failure that says so,
 * never a fall back on PHP. `--speed` times every game of either, so never with `--seed`.
 *
 * <a id="le-garde-rust"></a>
 * **`--check --engine=rust` is the guard of the native engine** (cyberpunk E11/5.1): every game of the measure played
 * on it, the section of the whole games compared to the byte to the tracked report's, a game that differs named
 * ([how](../Native/Measure/NativeGameCheck.php#la-comparaison)). `--write` stays the PHP engine's: the report is the
 * reference the Rust is held to, so the Rust never writes it.
 *
 * Without `--engine=rust`, no database and no network: the engine of `Game/` alone, on `Cards/cards.json` and
 * `Resources/Decks/*.txt`. Both seats answer as `baseline`; eight scripted plans cross the mulligan besides
 * (`SetupPlan`). **It exits non-zero when a setup or a game does not replay to the byte**, whatever the options, and
 * with `--check` when the tracked report differs; a game that does not end within its bound throws, naming its pair
 * and its seed (`GameMeasure`).
 */
#[AsCommand(
    name: 'cyberpunk:game:measure',
    description: 'Measures Cyberpunk TCG games, CPU against CPU, on every ordered pair of the tracked lists',
)]
final class CyberpunkGameMeasureCommand extends Command
{
    private const int FLAGS = \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES
        | \JSON_THROW_ON_ERROR;

    /** The line above a report the native engine played. */
    private const string RUST_LABEL = '> Moteur : `rust` (service `engine`). Chaque partie est jouée par la route '
        . '`play`, puis rejouée de ses faits par les routes `advance` et `answer`, l\'état relu de son JSON à '
        . 'chaque pas ; `baseline` n\'y répond pas une seconde fois.';

    public function __construct(
        private readonly string $projectDir,
        private readonly NativeGameMeasure $native,
        private readonly NativeGameSpeed $nativeSpeed,
        private readonly NativeParallelSpeed $parallelSpeed,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'table, markdown or json', 'table')
            ->addOption('write', null, InputOption::VALUE_NONE, 'Rewrite the tracked report ' . SetupReport::PATH)
            ->addOption('check', null, InputOption::VALUE_NONE, 'Write nothing; fail when the tracked report differs')
            ->addOption('speed', null, InputOption::VALUE_REQUIRED, 'Time the engine only, over N passes')
            ->addOption('no-fingerprint', null, InputOption::VALUE_NONE, 'Time the games without their fingerprint')
            ->addOption('parallel', null, InputOption::VALUE_REQUIRED, 'Time K games asked at once to the service')
            ->addOption('engine', null, InputOption::VALUE_REQUIRED, 'Who plays the whole games: php or rust', 'php')
            ->addOption('seed', null, InputOption::VALUE_REQUIRED, 'Only the whole game of this seed of the measure');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $format = (string) $input->getOption('format');
        if (!\in_array($format, ['table', 'markdown', 'json'], true)) {
            $io->error('--format : table, markdown, json');

            return Command::INVALID;
        }
        $speed = $input->getOption('speed');
        $timesRust = 'rust' === $input->getOption('engine') && null !== $speed;
        if (true === $input->getOption('no-fingerprint') && !$timesRust) {
            $io->error('--no-fingerprint : seulement avec --speed et --engine=rust.');

            return Command::INVALID;
        }
        $parallel = $input->getOption('parallel');
        if (null !== $parallel && (!$timesRust || !ctype_digit($parallel) || (int) $parallel < 1)) {
            $io->error('--parallel : un nombre de parties à la fois, au moins 1, avec --speed et --engine=rust.');

            return Command::INVALID;
        }
        if ('php' !== $input->getOption('engine') || null !== $input->getOption('seed')) {
            return $this->wholeGames($io, $input, $output, $format);
        }
        if (null !== $speed) {
            return $this->speed($io, SetupCampaign::fromPluginDir($this->pluginDir()), (int) $speed);
        }
        $started = hrtime(true);
        $campaign = SetupCampaign::fromPluginDir($this->pluginDir());
        $read = hrtime(true);
        $baseline = $campaign->run(SetupPlan::baseline());
        $measured = hrtime(true);
        $plans = $campaign->run(...SetupPlan::all());
        $planned = hrtime(true);
        $games = $campaign->games();
        $report = new SetupReport($campaign->lists(), $baseline, $plans);
        $runs = ['baseline' => $baseline, 'plans' => $plans, 'games' => $games];
        $this->print($output, $format, [$report, new GameReport($games)], $runs);
        if ('table' === $format) {
            $io->writeln(sprintf(
                'Durée : lecture du corpus et des listes %.1f ms ; %d mises en place baseline %.1f ms ; %d des plans '
                    . '%.1f ms (chacune jouée deux fois et rejouée de ses faits) ; %d parties entières %.1f ms '
                    . '(chacune jouée deux fois et rejouée de ses faits).',
                ($read - $started) / 1e6,
                count($baseline),
                ($measured - $read) / 1e6,
                count($plans),
                ($planned - $measured) / 1e6,
                count($games),
                (hrtime(true) - $planned) / 1e6,
            ));
        }

        return $this->conclude($io, $input, $report, new GameReport($games));
    }

    /** `--engine=rust`, `--seed=N`: the whole games alone, all or one, on the engine named. */
    private function wholeGames(SymfonyStyle $io, InputInterface $input, OutputInterface $output, string $format): int
    {
        $rust = 'rust' === $input->getOption('engine');
        if (!$rust && 'php' !== $input->getOption('engine')) {
            $io->error('--engine : php, rust');

            return Command::INVALID;
        }
        $speed = $input->getOption('speed');
        $seeded = null !== $input->getOption('seed');
        $check = true === $input->getOption('check');
        $refused = match (true) {
            true === $input->getOption('write') => '--write : le rapport suivi est écrit par le moteur PHP, sur toutes '
                . 'ses parties ; ni --engine=rust ni --seed.',
            $check && $seeded => '--check compare toutes les parties au rapport suivi : pas de --seed.',
            null !== $speed && $seeded => '--speed chronomètre toutes les parties : pas de --seed.',
            null !== $speed && $check => '--speed chronomètre et ne compare aucun rapport : pas de --check.',
            default => null,
        };
        if (null !== $refused) {
            $io->error($refused);

            return Command::INVALID;
        }
        $measured = MeasuredPairs::inPlugin($this->pluginDir());
        $pairs = self::pairs($measured, $input->getOption('seed'));
        if ([] === $pairs) {
            $io->error(sprintf('--seed : une graine de la mesure, de 0 à %d', count($measured->pairs) - 1));

            return Command::INVALID;
        }
        if (null !== $speed) {
            $fingerprint = true !== $input->getOption('no-fingerprint');
            $parallel = $input->getOption('parallel');

            return null === $parallel
                ? $this->rustSpeed($io, $pairs, (int) $speed, $fingerprint)
                : $this->rustParallelSpeed($io, $pairs, (int) $speed, $fingerprint, (int) $parallel);
        }
        try {
            $runs = array_map($rust ? $this->native->measure(...) : $measured->reference(...), $pairs);
        } catch (NativeGameEngineUnavailable|NativeGameFailed $failed) {
            $io->error($failed->getMessage());

            return Command::FAILURE;
        }
        $this->printGames($output, $format, $runs, $rust);
        $status = $this->gameFailures($io, new GameReport($runs));

        return $check ? max($status, $this->rustCheck($io, $measured, $runs)) : $status;
    }

    /**
     * `--check --engine=rust`: the games the native engine played against the tracked report, which stays PHP's.
     *
     * @param list<GameRun> $runs one per pair of the measure
     */
    private function rustCheck(SymfonyStyle $io, MeasuredPairs $measured, array $runs): int
    {
        $report = (string) @file_get_contents($this->pluginDir() . '/' . SetupReport::PATH);
        $differences = NativeGameCheck::differences($report, $measured->pairs, $runs, $measured->reference(...));
        if ([] === $differences) {
            $io->success(sprintf(
                '%1$d parties sur %1$d jouées par le moteur Rust, à l\'octet du rapport suivi %2$s.',
                count($runs),
                SetupReport::PATH,
            ));

            return Command::SUCCESS;
        }
        $io->error([
            sprintf(
                'Le moteur Rust ne rend pas le rapport suivi %s, %d différence(s) :',
                SetupReport::PATH,
                count($differences),
            ),
            ...$differences,
        ]);

        return Command::FAILURE;
    }

    /** @param list<GameRun> $runs */
    private function printGames(OutputInterface $output, string $format, array $runs, bool $rust): void
    {
        if ('json' === $format) {
            $games = array_map(static fn (GameRun $run): array => $run->toArray(), $runs);
            $output->writeln(json_encode(($rust ? ['engine' => 'rust'] : []) + ['games' => $games], self::FLAGS));

            return;
        }
        $markdown = (new GameReport($runs))->markdown();
        $output->write(($rust ? self::RUST_LABEL . "\n\n" : '') . ('table' === $format
            ? self::upTo($markdown, '<a id="effets-sautes-par-carte"></a>')
            : $markdown));
    }

    /** @return list<MeasuredPair> every pair, the one of the seed asked, or none when no pair has it */
    private static function pairs(MeasuredPairs $measured, ?string $seed): array
    {
        if (null === $seed) {
            return $measured->pairs;
        }
        $pair = ctype_digit($seed) ? $measured->seeded((int) $seed) : null;

        return null === $pair ? [] : [$pair];
    }

    /**
     * @param array{0: SetupReport, 1: GameReport}                                       $reports
     * @param array{baseline: list<SetupRun>, plans: list<SetupRun>, games: list<GameRun>} $runs
     */
    private function print(OutputInterface $output, string $format, array $reports, array $runs): void
    {
        if ('json' === $format) {
            $output->writeln(json_encode(array_map(
                static fn (array $list): array => array_map(
                    static fn (SetupRun|GameRun $run): array => $run->toArray(),
                    $list,
                ),
                $runs,
            ), self::FLAGS));

            return;
        }
        if ('table' === $format) {
            $output->write(self::upTo($reports[0]->markdown(), '<a id="paires"></a>'));
            $output->write(self::upTo($reports[1]->markdown(), '<a id="effets-sautes-par-carte"></a>'));

            return;
        }
        $output->write(self::markdown(...$reports));
    }

    /** The tracked report: the setup's section, then the whole game's. */
    private static function markdown(SetupReport $setup, GameReport $games): string
    {
        return $setup->markdown() . "\n" . $games->markdown();
    }

    private static function upTo(string $markdown, string $anchor): string
    {
        return substr($markdown, 0, (int) strpos($markdown, $anchor));
    }

    /** Every whole game that did not replay to the byte, named. */
    private function gameFailures(SymfonyStyle $io, GameReport $games): int
    {
        $status = Command::SUCCESS;
        foreach ($games->failures() as $run) {
            $io->error(sprintf(
                '%s contre %s, graine %d, partie entière : %s.',
                $run->first,
                $run->second,
                $run->seed,
                $run->failure,
            ));
            $status = Command::FAILURE;
        }

        return $status;
    }

    private function conclude(SymfonyStyle $io, InputInterface $input, SetupReport $report, GameReport $games): int
    {
        $status = $this->gameFailures($io, $games);
        foreach ($report->failures() as $run) {
            $io->error(sprintf(
                '%s contre %s, graine %d, plan %s : %s.',
                $run->first,
                $run->second,
                $run->seed,
                $run->plan,
                $run->failure,
            ));
            $status = Command::FAILURE;
        }
        $file = $this->pluginDir() . '/' . SetupReport::PATH;
        $markdown = self::markdown($report, $games);
        if (true === $input->getOption('check')) {
            if (!is_file($file) || file_get_contents($file) !== $markdown) {
                $io->error('La mesure diffère du rapport suivi ' . SetupReport::PATH . ' : le régénérer par '
                    . '`make cyberpunk-game-measure ARGS=--write` et commiter le diff avec le changement qui l\'a '
                    . 'produit.');

                return Command::FAILURE;
            }
            $io->success('Le rapport suivi est celui du moteur.');
        } elseif (true === $input->getOption('write') && Command::SUCCESS === $status) {
            file_put_contents($file, $markdown);
            $io->writeln('Écrit : ' . SetupReport::PATH);
        }

        return $status;
    }

    /** `--speed=N`: N passes of `EngineSpeed`, one row each, then the spread and the environment. */
    private function speed(SymfonyStyle $io, SetupCampaign $campaign, int $passes): int
    {
        if ($passes < 1) {
            return self::noPass($io);
        }
        $rows = [];
        $rates = [];
        for ($pass = 1; $pass <= $passes; ++$pass) {
            $run = $campaign->speed();
            $rates[] = $run->gamesPerSecond();
            $rows[] = [$pass, $run->games, sprintf('%.2f', $run->perGame($run->setupNs)),
                sprintf('%.2f', $run->perGame($run->gameNs)), sprintf('%.2f', $run->perGame($run->replayNs)),
                sprintf('%.1f', $run->gameNs / 1e6), sprintf('%.2f', $run->gamesPerSecond()), $run->facts,
                $run->steps];
        }
        $io->table(['Passage', 'Parties', 'Mise en place (ms/partie)', 'Partie entière (ms/partie)',
            'Rejeu des faits (ms/partie)', 'Parties entières (ms)', 'Parties/s', 'Faits', 'Pas'], $rows);
        $io->writeln(sprintf('%s. %s.', self::spread('Parties/s', $rates), self::environment()));

        return Command::SUCCESS;
    }

    /**
     * `--speed=N --engine=rust`: N passes of `NativeGameSpeed`, one row each, then the spread of its three rates.
     *
     * @param list<MeasuredPair> $pairs
     */
    private function rustSpeed(SymfonyStyle $io, array $pairs, int $passes, bool $fingerprint): int
    {
        if ($passes < 1) {
            return self::noPass($io);
        }
        $report = (string) @file_get_contents($this->pluginDir() . '/' . SetupReport::PATH);
        $pass = $fingerprint ? $this->nativeSpeed->pass(...) : $this->nativeSpeed->passUnrecorded(...);
        try {
            $runs = array_map(static fn (): NativeSpeedPass => $pass($pairs, $report), range(1, $passes));
        } catch (NativeGameEngineUnavailable|NativeGameFailed $failed) {
            $io->error($failed->getMessage());

            return Command::FAILURE;
        }
        $rows = [];
        $rates = ['Moteur seul' => [], 'Service seul' => [], 'Vu de PHP' => []];
        foreach ($runs as $index => $run) {
            $spent = array_combine(array_keys($rates), [$run->engineNs, $run->serviceNs, $run->phpNs]);
            $row = [$index + 1, $run->games];
            foreach ($spent as $name => $nanoseconds) {
                $rates[$name][] = $run->gamesPerSecond($nanoseconds);
                $row[] = sprintf('%.3f', $run->perGame($nanoseconds));
            }
            $rows[] = [...$row, ...array_map(static fn (array $r): string => sprintf('%.1f', end($r)), $rates),
                $run->facts];
        }
        $io->writeln('Moteur : rust (service `engine`), la route `play`, une partie à la fois'
            . ($fingerprint ? '.' : ', sans son empreinte.'));
        $io->table(['Passage', 'Parties', 'Moteur seul (ms/partie)', 'Service seul (ms/partie)',
            'Vu de PHP (ms/partie)', 'Moteur seul (parties/s)', 'Service seul (parties/s)', 'Vu de PHP (parties/s)',
            'Faits'], array_map(array_values(...), $rows));
        foreach ($rates as $name => $list) {
            $io->writeln(self::spread($name . ', parties/s', $list) . '.');
        }
        $io->writeln('Client : ' . self::environment() . '.');

        return Command::SUCCESS;
    }

    /**
     * `--speed=N --engine=rust --parallel=K`: N passes of `NativeParallelSpeed`, one row each. Its two announced
     * durations are those of a game on its thread; only the last one is a share of the pass, so only it gives a rate.
     *
     * @param list<MeasuredPair> $pairs
     */
    private function rustParallelSpeed(
        SymfonyStyle $io,
        array $pairs,
        int $passes,
        bool $fingerprint,
        int $parallel,
    ): int {
        if ($passes < 1) {
            return self::noPass($io);
        }
        $report = (string) @file_get_contents($this->pluginDir() . '/' . SetupReport::PATH);
        $rows = [];
        $rates = [];
        try {
            for ($pass = 1; $pass <= $passes; ++$pass) {
                $run = $this->parallelSpeed->pass($pairs, $report, $parallel, $fingerprint);
                $rates[] = $run->gamesPerSecond($run->phpNs);
                $rows[] = [$pass, $run->games, sprintf('%.3f', $run->perGame($run->engineNs)),
                    sprintf('%.3f', $run->perGame($run->serviceNs)), sprintf('%.3f', $run->perGame($run->phpNs)),
                    sprintf('%.1f', end($rates)), $run->facts];
            }
        } catch (NativeGameEngineUnavailable|NativeGameFailed $failed) {
            $io->error($failed->getMessage());

            return Command::FAILURE;
        }
        $io->writeln(sprintf(
            'Moteur : rust (service `engine`), la route `play`, %d partie(s) à la fois%s.',
            $parallel,
            $fingerprint ? '' : ', sans leur empreinte',
        ));
        $io->table(['Passage', 'Parties', 'Moteur, à son fil (ms/partie)', 'Service, à son fil (ms/partie)',
            'Vu de PHP, durée du passage (ms/partie)', 'Vu de PHP (parties/s)', 'Faits'], $rows);
        $io->writeln(self::spread('Vu de PHP, parties/s', $rates) . '.');
        $io->writeln('Client : un seul processus, ' . self::environment() . '.');

        return Command::SUCCESS;
    }

    private static function noPass(SymfonyStyle $io): int
    {
        $io->error('--speed : un nombre de passages, au moins 1');

        return Command::INVALID;
    }

    /** @param non-empty-list<float> $rates one per pass */
    private static function spread(string $what, array $rates): string
    {
        sort($rates);

        return sprintf(
            '%s sur %d passage(s) : min %.2f, médiane %.2f, max %.2f',
            $what,
            count($rates),
            $rates[0],
            $rates[intdiv(count($rates), 2)],
            $rates[count($rates) - 1],
        );
    }

    private static function environment(): string
    {
        return sprintf(
            'PHP %s (%s), JIT %s, Xdebug %s ; %s',
            \PHP_VERSION,
            \PHP_SAPI,
            (ini_get('opcache.jit') ?: 'off') . ('1' === ini_get('opcache.enable_cli') ? '' : ' (opcache CLI off)'),
            \extension_loaded('xdebug') ? 'chargé' : 'absent',
            php_uname('s') . ' ' . php_uname('r') . ' ' . php_uname('m'),
        );
    }

    private function pluginDir(): string
    {
        return $this->projectDir . '/src/Plugin/CyberpunkTCG';
    }
}
