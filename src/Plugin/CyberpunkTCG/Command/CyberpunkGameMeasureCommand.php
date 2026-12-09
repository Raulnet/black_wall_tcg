<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Plugin\CyberpunkTCG\Game\Measure\GameReport;
use App\Plugin\CyberpunkTCG\Game\Measure\GameRun;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupCampaign;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupPlan;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupReport;
use App\Plugin\CyberpunkTCG\Game\Measure\SetupRun;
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
 * ```
 *
 * No database and no network: the engine of `Game/` alone, on `Cards/cards.json` and `Resources/Decks/*.txt`. Both
 * seats answer as `baseline`; eight scripted plans cross the mulligan besides (`SetupPlan`). **It exits non-zero when a
 * setup or a game does not replay to the byte**, whatever the options, and with `--check` when the tracked report
 * differs; a game that does not end within its bound throws, naming its pair and its seed (`GameMeasure`).
 */
#[AsCommand(
    name: 'cyberpunk:game:measure',
    description: 'Measures Cyberpunk TCG games, CPU against CPU, on every ordered pair of the tracked lists',
)]
final class CyberpunkGameMeasureCommand extends Command
{
    private const int FLAGS = \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES
        | \JSON_THROW_ON_ERROR;

    public function __construct(private readonly string $projectDir)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('format', null, InputOption::VALUE_REQUIRED, 'table, markdown or json', 'table')
            ->addOption('write', null, InputOption::VALUE_NONE, 'Rewrite the tracked report ' . SetupReport::PATH)
            ->addOption('check', null, InputOption::VALUE_NONE, 'Write nothing; fail when the tracked report differs');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $format = (string) $input->getOption('format');
        if (!\in_array($format, ['table', 'markdown', 'json'], true)) {
            $io->error('--format : table, markdown, json');

            return Command::INVALID;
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

    private function conclude(SymfonyStyle $io, InputInterface $input, SetupReport $report, GameReport $games): int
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

    private function pluginDir(): string
    {
        return $this->projectDir . '/src/Plugin/CyberpunkTCG';
    }
}
