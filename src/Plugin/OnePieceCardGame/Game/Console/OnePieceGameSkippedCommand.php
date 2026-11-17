<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Console;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\DeckCopies;
use App\Plugin\OnePieceCardGame\Game\Coverage\SkipReport;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyName;
use App\Plugin\OnePieceCardGame\Game\Run\DeckLists;
use App\Plugin\OnePieceCardGame\Game\Run\DraftGame;
use App\Plugin\OnePieceCardGame\Game\Run\GameLimits;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * `php bin/console onepiece:game:skipped` — what N games of the Draft engine did not execute (fiche 4.2), by cause, by
 * missing capability, by card, the open questions of rule first.
 *
 * <a id="elle-joue-ses-parties"></a>
 * **It plays its games itself, at the seeds it is given, and writes nothing** — rather than reading the traces of
 * `var/onepiece/games/`: a trace keeps the skips (`skippedEffects`) but not what each card EXECUTED or which rule kept
 * an effect from activating, and adding them would move the bytes of every trace. The same seeds and policies give the
 * same games as `onepiece:game:draft`, so the report speaks of the very games a trace records.
 *
 * Without `--deck1`/`--deck2`, the seven pairs of the measurement protocol: every pair of the real lists, and the two
 * demonstration lists together. A report: it exits zero whatever it finds, non-zero only on a defect of the engine.
 */
#[AsCommand(
    name: 'onepiece:game:skipped',
    description: 'What One Piece Draft games did not execute: by cause, by missing capability, by card, no threshold',
)]
#[Draft]
final class OnePieceGameSkippedCommand extends Command
{
    protected function configure(): void
    {
        $this
            ->addOption('deck1', null, InputOption::VALUE_REQUIRED, 'Seat 0 (with --deck2); none: the seven pairs')
            ->addOption('deck2', null, InputOption::VALUE_REQUIRED, 'Seat 1')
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
        $valid = 1 === preg_match('/^\d+ [1-9]\d* [1-9]\d*$/', implode(' ', $numbers));
        if (!in_array($format, ReportTables::FORMATS, true) || !$valid) {
            $output->writeln('<error>--format, --seed, --runs or --turns invalid.</error>');

            return Command::INVALID;
        }
        [$seed, $runs, $turns] = array_map(intval(...), $numbers);
        $lists = new DeckLists();
        $cards = new TrackedCorpus();
        $draft = DraftGame::create($cards, new ArtefactFiles());
        $policy = PolicyName::default();
        $games = [];
        try {
            foreach ($this->pairs($input, $lists) as $pair) {
                for ($game = $seed; $game < $seed + $runs; ++$game) {
                    $origin = DraftRules::origin($cards, $game, $lists->text($pair[0]), $lists->text($pair[1]));
                    $result = $draft->play($origin, [$policy->policy(), $policy->policy()], new GameLimits($turns));
                    $games[] = ['decks' => $pair, 'seed' => $game, 'tally' => $result->tally,
                        'end' => $result->end->kind->value];
                }
            }
        } catch (\InvalidArgumentException|\DomainException $exception) {
            $output->writeln(sprintf('<error>%s</error>', $exception->getMessage()));

            return Command::INVALID;
        }
        $report = SkipReport::of($games);
        if (ReportTables::JSON === $format) {
            ReportTables::json($output, $report);
        } else {
            SkipRender::render($output, $format, $report);
        }

        return isset($report['ends']['defect']) ? Command::FAILURE : Command::SUCCESS;
    }

    /** @return list<array{0: string, 1: string}> */
    private function pairs(InputInterface $input, DeckLists $lists): array
    {
        $deck1 = $input->getOption('deck1');
        $deck2 = $input->getOption('deck2');
        if (is_string($deck1) || is_string($deck2)) {
            if (!is_string($deck1) || !is_string($deck2)) {
                throw new \InvalidArgumentException('--deck1 and --deck2 go together.');
            }

            return [[$deck1, $deck2]];
        }
        $real = array_values(array_filter($lists->names(), static fn (string $name): bool
            => DeckCopies::REAL === DeckCopies::group($name)));
        $demo = array_values(array_diff($lists->names(), $real));
        $pairs = [];
        foreach ($real as $index => $first) {
            foreach (array_slice($real, $index + 1) as $second) {
                $pairs[] = [$first, $second];
            }
        }

        return 2 === count($demo) ? [...$pairs, [$demo[0], $demo[1]]] : $pairs;
    }
}
