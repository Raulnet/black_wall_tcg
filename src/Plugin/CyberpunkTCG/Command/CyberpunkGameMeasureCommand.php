<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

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
 * `php bin/console cyberpunk:game:measure` — the setup of a Cyberpunk game measured CPU against CPU on every ordered
 * pair of the tracked lists, and replayed to the byte (cyberpunk E8/5.1).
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
 * setup does not replay to the byte**, whatever the options, and with `--check` when the tracked report differs.
 * The palier A has no turn: this measures the setup, from the origin to the start of the first turn.
 */
#[AsCommand(
    name: 'cyberpunk:game:measure',
    description: 'Measures the Cyberpunk TCG setup, CPU against CPU, on every ordered pair of the tracked lists',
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
        $report = new SetupReport($campaign->lists(), $baseline, $plans);
        $this->print($output, $format, $report, $baseline, $plans);
        if ('table' === $format) {
            $io->writeln(sprintf(
                'Durée : lecture du corpus et des listes %.1f ms ; %d mises en place baseline %.1f ms ; %d des plans '
                    . '%.1f ms (chacune jouée deux fois et rejouée de ses faits).',
                ($read - $started) / 1e6,
                count($baseline),
                ($measured - $read) / 1e6,
                count($plans),
                (hrtime(true) - $measured) / 1e6,
            ));
        }

        return $this->conclude($io, $input, $report);
    }

    /**
     * @param list<SetupRun> $baseline
     * @param list<SetupRun> $plans
     */
    private function print(
        OutputInterface $output,
        string $format,
        SetupReport $report,
        array $baseline,
        array $plans,
    ): void {
        if ('json' === $format) {
            $output->writeln(json_encode([
                'baseline' => array_map(static fn (SetupRun $run): array => $run->toArray(), $baseline),
                'plans' => array_map(static fn (SetupRun $run): array => $run->toArray(), $plans),
            ], self::FLAGS));

            return;
        }
        $markdown = $report->markdown();
        if ('table' === $format) {
            $markdown = substr($markdown, 0, (int) strpos($markdown, '<a id="paires"></a>'));
        }
        $output->write($markdown);
    }

    private function conclude(SymfonyStyle $io, InputInterface $input, SetupReport $report): int
    {
        $status = Command::SUCCESS;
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
        if (true === $input->getOption('check')) {
            if (!is_file($file) || file_get_contents($file) !== $report->markdown()) {
                $io->error('La mesure diffère du rapport suivi ' . SetupReport::PATH . ' : le régénérer par '
                    . '`make cyberpunk-game-measure ARGS=--write` et commiter le diff avec le changement qui l\'a '
                    . 'produit.');

                return Command::FAILURE;
            }
            $io->success('Le rapport suivi est celui du moteur.');
        } elseif (true === $input->getOption('write') && Command::SUCCESS === $status) {
            file_put_contents($file, $report->markdown());
            $io->writeln('Écrit : ' . SetupReport::PATH);
        }

        return $status;
    }

    private function pluginDir(): string
    {
        return $this->projectDir . '/src/Plugin/CyberpunkTCG';
    }
}
