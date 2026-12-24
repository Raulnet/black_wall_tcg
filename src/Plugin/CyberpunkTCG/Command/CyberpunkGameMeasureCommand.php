<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Core\Simulation\Native\NativeGameEngineUnavailable;
use App\Plugin\CyberpunkTCG\Native\Measure\MeasuredPair;
use App\Plugin\CyberpunkTCG\Native\Measure\MeasuredPairs;
use App\Plugin\CyberpunkTCG\Native\Measure\Measurement;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeGameCheck;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeGameFailed;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeGameSpeed;
use App\Plugin\CyberpunkTCG\Native\Measure\NativeMeasure;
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
 * php bin/console cyberpunk:game:measure --check            # the guard: writes nothing, names every difference
 * php bin/console cyberpunk:game:measure --seed=7           # the whole game of that seed only
 * php bin/console cyberpunk:game:measure --speed=3          # the speed only, three passes (E11/4.4)
 * php bin/console cyberpunk:game:measure --speed=3 --no-fingerprint   # as a simulation (E13/1.2)
 * php bin/console cyberpunk:game:measure --speed=3 --parallel=8       # eight at once (E13/3.1)
 * ```
 *
 * <a id="le-moteur"></a>
 * **The Rust engine plays the whole measure** (cyberpunk E12/4.5), through the Core contract: the nine setups of every
 * pair ([how](../Native/Measure/NativeSetupMeasure.php#le-rejeu)), then its whole game
 * ([how](../Native/Measure/NativeGameMeasure.php#le-rejeu)), on the lists of `Resources/Decks/*.txt`
 * ([the pairs and their seeds](../Native/Measure/MeasuredPairs.php#la-campagne)). No database; the `engine` service must
 * answer, and one that does not is a failure that says so. Both seats answer as `baseline`; eight scripted plans cross
 * the mulligan besides. **It exits non-zero when a setup or a game does not replay to the byte**, whatever the options,
 * and with `--check` when the tracked report differs, what differs named
 * ([how](../Native/Measure/NativeGameCheck.php#la-comparaison)); a game that does not end within its bound is no measure
 * either, its pair and its seed named.
 *
 * <a id="la-vitesse"></a>
 * **`--speed=N` times the games and measures nothing else**: N passes over the pairs and seeds of the measure, three
 * durations each — the engine alone, the service alone, the game as PHP sees it
 * ([what is counted](../Native/Measure/NativeGameSpeed.php#ce-qui-est-compte)) —, then the spread over the passes, PHP's
 * version, its JIT and the machine. A duration depends on the machine: it never enters the tracked report.
 * `--no-fingerprint` asks those games without their fingerprint, as a simulation does ([how they are checked then](
 * ../Native/Measure/NativeGameSpeed.php#sans-empreinte)); nothing else takes it, the measure and its guard being the
 * fingerprint itself. `--parallel=K` keeps K of those games asked at once, with or without the fingerprint, and times
 * the pass as a whole ([what is counted](../Native/Measure/NativeParallelSpeed.php#ce-qui-est-compte)): a throughput,
 * bounded by the threads of the service and by this one PHP process. The service has ONE thread unless it is started
 * with more: `ENGINE_THREADS=8 docker compose up -d engine`. Without the option, one game at a time. `--speed` times
 * every game, so never with `--seed`.
 */
#[AsCommand(
    name: 'cyberpunk:game:measure',
    description: 'Measures Cyberpunk TCG games, CPU against CPU, on every ordered pair of the tracked lists',
)]
final class CyberpunkGameMeasureCommand extends Command
{
    private const int FLAGS = \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES
        | \JSON_THROW_ON_ERROR;

    public function __construct(
        private readonly string $projectDir,
        private readonly NativeMeasure $native,
        private readonly NativeGameSpeed $nativeSpeed,
        private readonly NativeParallelSpeed $parallelSpeed,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'table, markdown or json', 'table')
            ->addOption('write', null, InputOption::VALUE_NONE, 'Rewrite the tracked report ' . Measurement::PATH)
            ->addOption('check', null, InputOption::VALUE_NONE, 'Write nothing; fail when the tracked report differs')
            ->addOption('speed', null, InputOption::VALUE_REQUIRED, 'Time the games only, over N passes')
            ->addOption('no-fingerprint', null, InputOption::VALUE_NONE, 'Time the games without their fingerprint')
            ->addOption('parallel', null, InputOption::VALUE_REQUIRED, 'Time K games asked at once to the service')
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
        if (true === $input->getOption('no-fingerprint') && null === $speed) {
            $io->error('--no-fingerprint : seulement avec --speed.');

            return Command::INVALID;
        }
        $parallel = $input->getOption('parallel');
        if (null !== $parallel && (null === $speed || !ctype_digit($parallel) || (int) $parallel < 1)) {
            $io->error('--parallel : un nombre de parties à la fois, au moins 1, avec --speed.');

            return Command::INVALID;
        }
        $refused = self::refusal($input);
        if (null !== $refused) {
            $io->error($refused);

            return Command::INVALID;
        }

        return null === $speed
            ? $this->measure($io, $input, $output, $format)
            : $this->time($io, $input, (int) $speed);
    }

    /** Why these options make no sense together, `null` when they do. */
    private static function refusal(InputInterface $input): ?string
    {
        $seeded = null !== $input->getOption('seed');
        $timed = null !== $input->getOption('speed');
        $check = true === $input->getOption('check');
        $write = true === $input->getOption('write');

        return match (true) {
            $write && $seeded => '--write : le rapport suivi porte toutes les parties ; pas de --seed.',
            $check && $seeded => '--check compare toutes les parties au rapport suivi : pas de --seed.',
            $timed && $seeded => '--speed chronomètre toutes les parties : pas de --seed.',
            $timed && ($check || $write) => '--speed chronomètre et ne touche aucun rapport : pas de --check ni de '
                . '--write.',
            default => null,
        };
    }

    /** The measure printed, then what did not replay, then the tracked report written or compared. */
    private function measure(SymfonyStyle $io, InputInterface $input, OutputInterface $output, string $format): int
    {
        $seed = $input->getOption('seed');
        $measured = MeasuredPairs::inPlugin($this->pluginDir());
        $pair = null !== $seed && ctype_digit($seed) ? $measured->seeded((int) $seed) : null;
        if (null !== $seed && null === $pair) {
            $io->error(sprintf('--seed : une graine de la mesure, de 0 à %d', count($measured->pairs) - 1));

            return Command::INVALID;
        }
        try {
            $measure = null === $pair ? $this->native->whole($measured) : $this->native->game($pair);
        } catch (NativeGameEngineUnavailable|NativeGameFailed $failed) {
            $io->error($failed->getMessage());

            return Command::FAILURE;
        }
        self::print($output, $format, $measure);
        foreach ($measure->failures() as $failure) {
            $io->error($failure);
        }
        $status = [] === $measure->failures() ? Command::SUCCESS : Command::FAILURE;

        return match (true) {
            true === $input->getOption('check') => max($status, $this->check($io, $measure)),
            true === $input->getOption('write') && Command::SUCCESS === $status => $this->write($io, $measure),
            default => $status,
        };
    }

    private static function print(OutputInterface $output, string $format, Measurement $measure): void
    {
        if ('json' === $format) {
            $output->writeln(json_encode($measure->runs, self::FLAGS));

            return;
        }
        $output->write('table' === $format ? $measure->summary() : $measure->report());
        if ('table' === $format && null !== $measure->spent) {
            $output->writeln($measure->spent);
        }
    }

    private function write(SymfonyStyle $io, Measurement $measure): int
    {
        file_put_contents($this->pluginDir() . '/' . Measurement::PATH, $measure->report());
        $io->writeln('Écrit : ' . Measurement::PATH);

        return Command::SUCCESS;
    }

    /** `--check`: the report the engine gives against the tracked one, every difference named. */
    private function check(SymfonyStyle $io, Measurement $measure): int
    {
        $tracked = $this->tracked();
        if ($tracked === $measure->report()) {
            $io->success(sprintf(
                '%d parties et %d mises en place jouées par le moteur Rust, à l\'octet du rapport suivi %s.',
                count($measure->runs['games']),
                count($measure->runs['baseline']) + count($measure->runs['plans']),
                Measurement::PATH,
            ));

            return Command::SUCCESS;
        }
        $differences = NativeGameCheck::differences($tracked, $measure->report());
        $io->error([
            sprintf(
                'Le moteur Rust ne rend pas le rapport suivi %s, %d différence(s) :',
                Measurement::PATH,
                count($differences),
            ),
            ...$differences,
            'Un changement voulu se régénère par `make cyberpunk-game-measure ARGS=--write`, son diff commité avec lui.',
        ]);

        return Command::FAILURE;
    }

    /** `--speed=N`, one game at a time or `--parallel` of them. */
    private function time(SymfonyStyle $io, InputInterface $input, int $passes): int
    {
        if ($passes < 1) {
            $io->error('--speed : un nombre de passages, au moins 1');

            return Command::INVALID;
        }
        $pairs = MeasuredPairs::inPlugin($this->pluginDir())->pairs;
        $fingerprint = true !== $input->getOption('no-fingerprint');
        $parallel = $input->getOption('parallel');

        return null === $parallel
            ? $this->speed($io, $pairs, $passes, $fingerprint)
            : $this->parallelSpeed($io, $pairs, $passes, $fingerprint, (int) $parallel);
    }

    /**
     * `--speed=N`: N passes of `NativeGameSpeed`, one row each, then the spread of its three rates.
     *
     * @param list<MeasuredPair> $pairs
     */
    private function speed(SymfonyStyle $io, array $pairs, int $passes, bool $fingerprint): int
    {
        $report = $this->tracked();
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
     * `--speed=N --parallel=K`: N passes of `NativeParallelSpeed`, one row each. Its two announced
     * durations are those of a game on its thread; only the last one is a share of the pass, so only it gives a rate.
     *
     * @param list<MeasuredPair> $pairs
     * @param positive-int       $passes
     */
    private function parallelSpeed(
        SymfonyStyle $io,
        array $pairs,
        int $passes,
        bool $fingerprint,
        int $parallel,
    ): int {
        $report = $this->tracked();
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

    /** The tracked report, empty when there is none. */
    private function tracked(): string
    {
        return (string) @file_get_contents($this->pluginDir() . '/' . Measurement::PATH);
    }

    private function pluginDir(): string
    {
        return $this->projectDir . '/src/Plugin/CyberpunkTCG';
    }
}
