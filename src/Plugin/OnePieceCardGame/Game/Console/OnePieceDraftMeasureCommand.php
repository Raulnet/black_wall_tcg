<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Console;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyName;
use App\Plugin\OnePieceCardGame\Game\Run\DeckLists;
use App\Plugin\OnePieceCardGame\Game\Run\DraftBench;
use App\Plugin\OnePieceCardGame\Game\Run\DraftGame;
use App\Plugin\OnePieceCardGame\Game\Run\GameLimits;
use App\Plugin\OnePieceCardGame\Game\Run\ProtocolPairs;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * `php bin/console onepiece:draft:measure` — the measurement of the Draft (fiche 5.1), on the seven pairs of the
 * protocol (`Run/ProtocolPairs`), graines `--seed` onwards, the default policy: the games `onepiece:game:draft` writes
 * and `onepiece:game:skipped` reports, played again in memory and measured by `Run/DraftBench` — how they end, the
 * replay and the invariants after each fact, the sizes, what the payment buffer keeps out of the log, the offers, the
 * windows. It writes nothing; its json has no duration (same bytes twice), the text and markdown show the throughput.
 * No win rate: `random_legal` measures no deck.
 */
#[AsCommand(
    name: 'onepiece:draft:measure',
    description: 'The measurement of the One Piece Draft engine on the seven pairs: ends, replay, sizes, buffer, offers',
)]
#[Draft]
final class OnePieceDraftMeasureCommand extends Command
{
    protected function configure(): void
    {
        $this
            ->addOption('seed', null, InputOption::VALUE_REQUIRED, 'The first seed', '1')
            ->addOption('runs', null, InputOption::VALUE_REQUIRED, 'Games per pair, on consecutive seeds', '10')
            ->addOption('turns', null, InputOption::VALUE_REQUIRED, 'Stop a game after this many turns', '200')
            ->addOption('format', null, InputOption::VALUE_REQUIRED, implode('|', ReportTables::FORMATS), 'text');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $format = (string) $input->getOption('format');
        $numbers = array_map(
            static fn (string $name): string => (string) $input->getOption($name),
            ['seed', 'runs', 'turns'],
        );
        if (!in_array($format, ReportTables::FORMATS, true)
            || 1 !== preg_match('/^\d+ [1-9]\d* [1-9]\d*$/', implode(' ', $numbers))) {
            $output->writeln('<error>--format, --seed, --runs or --turns invalid.</error>');

            return Command::INVALID;
        }
        [$seed, $runs, $turns] = array_map(intval(...), $numbers);
        $cards = new TrackedCorpus();
        $texts = new ArtefactFiles();
        $lists = new DeckLists();
        $draft = DraftGame::create($cards, $texts);
        $policy = PolicyName::default();
        $games = [];
        $start = hrtime(true);
        foreach (ProtocolPairs::of($lists) as $pair) {
            for ($game = $seed; $game < $seed + $runs; ++$game) {
                $origin = DraftRules::origin($cards, $game, $lists->text($pair[0]), $lists->text($pair[1]));
                $result = $draft->play($origin, [$policy->policy(), $policy->policy()], new GameLimits($turns));
                $games[] = ['decks' => $pair, 'seed' => $game, 'result' => $result];
            }
        }
        $seconds = (hrtime(true) - $start) / 1e9;
        $report = (new DraftBench(DraftRules::referee($cards, $texts)))->measure($games);
        if (ReportTables::JSON === $format) {
            ReportTables::json($output, $report);
        } else {
            BenchRender::render(new ReportTables($output, $format), $report, $seconds);
        }

        $defects = preg_grep('/^defect/', array_keys($report['ends']));

        return [] !== $defects || [] !== $report['replay']['violations']
            || $report['replay']['identical'] !== $report['games'] ? Command::FAILURE : Command::SUCCESS;
    }
}
