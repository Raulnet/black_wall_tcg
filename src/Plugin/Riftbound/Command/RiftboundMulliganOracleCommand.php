<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Exception\GameSetupFailedException;
use App\Plugin\Riftbound\Exception\MulliganPolicyViolationException;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicyCatalog;
use App\Plugin\Riftbound\Service\Simulation\MulliganCounterfactual;
use App\Plugin\Riftbound\Service\Simulation\MulliganCounterfactualRunner;
use App\Repository\DeckRepository;
use App\Repository\GameRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console riftbound:mulligan:oracle` — replays every mulligan a hand allowed and reports
 * how far a policy fell short of the best of them.
 *
 * **The oracle is a ceiling, not a strategy, and this command says so on every screen.** It picks
 * by looking at what the deck holds next, which no player can do. Reading its number as a target
 * would be the worst kind of wrong: one that looks reachable.
 *
 * What the pair is for is the difference. **`cost of not knowing`** is the share of hands where the
 * policy came away with nothing and another choice on the *same* hand would have found something —
 * the answer to "can the mulligan rule be improved, and by how much".
 *
 * Eleven branches per hand: keep, any one of four, any two of six. Every branch reads the same
 * shuffled deck, so what separates them is the decision and nothing else.
 *
 * Later turns are where it gets interesting. The closed form treats a mulligan as free extra draws
 * and never charges for the cards sent to the bottom (416.1); over a window wider than the opening
 * hand, a branch that binned the wrong card starts paying for it.
 */
#[AsCommand(
    name: 'riftbound:mulligan:oracle',
    description: 'Replays every possible mulligan and reports the cost of not knowing the future',
)]
final class RiftboundMulliganOracleCommand extends Command
{
    private const GAME_NAME = 'Riftbound';
    private const DEFAULT_RUNS = 500;

    public function __construct(
        private readonly GameRepository $gameRepository,
        private readonly DeckRepository $deckRepository,
        private readonly MulliganCounterfactualRunner $runner,
        private readonly MulliganPolicyCatalog $policies,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $names = implode('|', $this->policies->names());

        $this->addOption('deck1', null, InputOption::VALUE_REQUIRED, 'Name of the first player\'s deck');
        $this->addOption('deck2', null, InputOption::VALUE_REQUIRED, 'Name of the second player\'s deck');
        $this->addOption('mulligan1', null, InputOption::VALUE_REQUIRED, "Player 1's policy: {$names}, or positions like \"0,2\"");
        $this->addOption('mulligan2', null, InputOption::VALUE_REQUIRED, "Player 2's policy: {$names}, or positions like \"0,2\"");
        $this->addOption('runs', null, InputOption::VALUE_REQUIRED, 'How many matches to replay', (string) self::DEFAULT_RUNS);
        $this->addOption('seed', null, InputOption::VALUE_REQUIRED, 'First seed; run i uses seed + i', '0');
        $this->addOption('turns', null, InputOption::VALUE_REQUIRED, 'Window to project over', '1,2,3,4,5,6');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $game = $this->gameRepository->findOneBy(['name' => self::GAME_NAME]);
        if ($game === null) {
            $io->error('Game "'.self::GAME_NAME.'" not found — run `php bin/console riftbound:game:create` first.');

            return Command::FAILURE;
        }

        $runs = max(1, (int) $input->getOption('runs'));
        $turns = $this->turns((string) $input->getOption('turns'));

        try {
            $deckOne = $this->requireDeck($game, (string) $input->getOption('deck1'));
            $deckTwo = $this->requireDeck($game, (string) $input->getOption('deck2'));

            $startedAt = microtime(true);
            $results = $this->runner->run(
                $deckOne,
                $deckTwo,
                $this->requirePolicies($input),
                $runs,
                (int) $input->getOption('seed'),
                $turns,
            );
            $elapsed = microtime(true) - $startedAt;
        } catch (\InvalidArgumentException|GameSetupFailedException|MulliganPolicyViolationException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        foreach ($results as $result) {
            $this->report($io, $result, $turns);
        }

        $io->writeln(sprintf(
            "\n%d runs x %d branches in %.2fs — <comment>%.0f branches/s</comment>.",
            $runs,
            $results[0]->branchesPerRun * count($results) / 2,
            $elapsed,
            $runs * $results[0]->branchesPerRun * 2 / max($elapsed, 1e-9),
        ));
        $io->warning(
            'The oracle chooses by looking at the deck. It is a CEILING, not a strategy: no player '
            .'can reach it. Only the gap means anything.',
        );

        return Command::SUCCESS;
    }

    /**
     * @param list<int> $turns
     */
    private function report(SymfonyStyle $io, MulliganCounterfactual $result, array $turns): void
    {
        $io->section(sprintf(
            'Seat %d — %s — policy "%s" — %s',
            $result->seatIndex,
            $result->deckName,
            $result->policyName,
            $result->side(),
        ));

        if ($result->runs === 0) {
            $io->writeln('  No run landed on this side — raise --runs.');

            return;
        }

        $cost = $result->costOfNotKnowing();
        $rows = [];
        foreach ($turns as $turn) {
            $rows[] = [
                sprintf('by turn %d', $turn),
                sprintf('%6.4f', $result->policyHolds[$turn] ?? 0.0),
                sprintf('%6.4f', $result->oracleHolds[$turn] ?? 0.0),
                sprintf('%+6.4f', $cost[$turn] ?? 0.0),
                sprintf('%6.2f%%', 100 * ($result->policyBestAtTurn[$turn] ?? 0.0)),
            ];
        }

        $io->table(['', 'policy', 'oracle (ceiling)', 'cost of not knowing', 'policy was optimal'], $rows);
        $io->writeln(sprintf('  %d runs from seed %d, %d branches each.', $result->runs, $result->baseSeed, $result->branchesPerRun));
    }

    /**
     * @return list<int>
     */
    private function turns(string $spec): array
    {
        $turns = [];
        foreach (explode(',', $spec) as $part) {
            $turn = (int) trim($part);
            if ($turn > 0) {
                $turns[] = $turn;
            }
        }

        if ($turns === []) {
            throw new \InvalidArgumentException('--turns must name at least one turn, e.g. "1,3,6".');
        }

        sort($turns);

        return $turns;
    }

    private function requireDeck(Game $game, string $name): Deck
    {
        if ($name === '') {
            throw new \InvalidArgumentException('Both --deck1 and --deck2 are required.');
        }

        $deck = $this->deckRepository->findOneBy(['game' => $game, 'name' => $name]);
        if ($deck === null) {
            throw new \InvalidArgumentException(sprintf('No deck named "%s" — run `riftbound:decks:import` first.', $name));
        }

        return $deck;
    }

    /**
     * @return array<int, MulliganPolicy>
     */
    private function requirePolicies(InputInterface $input): array
    {
        $policies = [];
        foreach ([0, 1] as $seat) {
            $spec = trim((string) ($input->getOption('mulligan'.($seat + 1)) ?? ''));
            if ($spec === '') {
                throw new \InvalidArgumentException(
                    'Both --mulligan1 and --mulligan2 are required: a ceiling is only meaningful against a named policy.',
                );
            }

            $policies[$seat] = $this->policies->fromSpec($spec, $seat);
        }

        return $policies;
    }
}
