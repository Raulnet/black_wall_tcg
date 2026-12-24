<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Exception\SessionSetupRefusedException;
use App\Core\Session\Exception\UnsupportedGameSessionException;
use App\Core\Session\SeatRequest;
use App\Core\Session\SeedFactory;
use App\Core\Session\Service\GameSessionService;
use App\Core\Session\StartedSession;
use App\Core\Simulation\Native\NativeGameEngineFailed;
use App\Core\Simulation\Native\NativeGameEngineUnavailable;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Repository\DeckRepository;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console cyberpunk:game:init` — cyberpunk E8/4.4: starts a game of Cyberpunk TCG on two imported decks, by
 * the SAME service as `POST /api/sessions` (`GameSessionService::start()`, which hands it to `CyberpunkSessionSetup`).
 * It prints the session, its seats and a summary of the snapshot 0, the origin (ADR 0669). It does not advance the
 * game: the first step, 7.5.1, is `advance`'s (4.2).
 *
 * <a id="les-sieges"></a>
 * **`--seat1` and `--seat2` say who plays**: `human`, `cpu` (the plugin's default behaviour, `baseline`) or
 * `cpu:BEHAVIOUR`. An omitted seat is `cpu`, the plugin's default: the command authenticates nobody, and a game a
 * command opens is first a CPU game. The default is applied HERE, since only the HTTP controller applies it before the
 * service; a behaviour outside the plugin's list and a second human seat are refused as the route refuses them.
 *
 * <a id="le-dry-run"></a>
 * **`--dry-run` runs the same service inside a transaction rolled back**: the deck reading, the refusals and the
 * snapshot 0 are those of a real start, and no row outlives the command. The state is printed (or written to
 * `--output`), never a session id: the one allocated inside the transaction does not exist.
 *
 * Not idempotent, like `riftbound:game:init`: two runs on the same seed are two games that start identically.
 */
#[AsCommand(
    name: 'cyberpunk:game:init',
    description: 'Starts a Cyberpunk TCG game on two imported decks and stores its snapshot 0',
)]
final class CyberpunkInitGameCommand extends Command
{
    public function __construct(
        private readonly GameRepository $games,
        private readonly DeckRepository $decks,
        private readonly GameSessionService $sessions,
        private readonly SeedFactory $seeds,
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('deck1', null, InputOption::VALUE_REQUIRED, 'Name of the imported deck of seat 1');
        $this->addOption('deck2', null, InputOption::VALUE_REQUIRED, 'Name of the imported deck of seat 2');
        $this->addOption('seed', null, InputOption::VALUE_REQUIRED, 'The game seed; a random one when omitted');
        $this->addOption('output', null, InputOption::VALUE_REQUIRED, 'Write the snapshot 0 state JSON to this file');
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Start the game and write nothing to the database');
        foreach ([1, 2] as $seat) {
            $this->addOption("seat{$seat}", null, InputOption::VALUE_REQUIRED, sprintf(
                'Who plays seat %d: "human", "cpu" (default: the plugin\'s behaviour) or "cpu:BEHAVIOUR"',
                $seat,
            ));
        }
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $game = $this->games->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (!$game instanceof Game) {
            $io->error('The game Cyberpunk TCG is not in the database: run `cyberpunk:game:create` first.');

            return Command::FAILURE;
        }

        $dryRun = (bool) $input->getOption('dry-run');
        try {
            $seats = $this->seats($input, $game);
            $seed = $this->seeds->resolve($this->seedOption($input));
            $started = $this->start($game, $seats, $seed, $dryRun);
        } catch (\InvalidArgumentException|UnsupportedGameSessionException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        } catch (NativeGameEngineUnavailable|NativeGameEngineFailed $e) { // under `rust`, nothing was written
            $io->error($e->getMessage());

            return Command::FAILURE;
        } catch (SessionSetupRefusedException $e) {
            $io->error(sprintf('Setup refused (rule %s): %s', $e->rule, $e->getMessage()));

            return Command::FAILURE;
        }

        $this->emit($io, $started, $input->getOption('output'), $dryRun);
        $this->summarize($io, $started, $seats, $dryRun);

        return Command::SUCCESS;
    }

    /**
     * The route's path: `GameSessionService::start()`. A dry run is the same call inside a transaction rolled back.
     *
     * @param array<int, SeatRequest> $seats
     */
    private function start(Game $game, array $seats, int $seed, bool $dryRun): StartedSession
    {
        if (!$dryRun) {
            return $this->sessions->start($game, $seats, $seed, $this->seeds->matchId(null));
        }

        $connection = $this->entityManager->getConnection();
        $connection->beginTransaction();
        try {
            return $this->sessions->start($game, $seats, $seed, $this->seeds->matchId(null));
        } finally {
            $connection->rollBack();
            $this->entityManager->clear();
        }
    }

    /**
     * The two seats, the plugin's default given to a CPU seat that names no behaviour — what the controller does
     * before the service, and the refusals it makes there: an unknown behaviour, a second human.
     *
     * @return array<int, SeatRequest>
     */
    private function seats(InputInterface $input, Game $game): array
    {
        $known = array_map(static fn ($behaviour): string => $behaviour->id, $this->sessions->seatBehaviours($game));
        $default = $this->sessions->defaultSeatBehaviour($game);
        $decks = array_map(
            fn (int $seat): Deck => $this->deck($game, (string) ($input->getOption('deck' . $seat) ?? '')),
            [1, 2],
        );
        $seats = [];
        foreach ([0, 1] as $position) {
            $deck = $decks[$position];
            $spec = trim((string) ($input->getOption('seat' . ($position + 1)) ?? ''));
            $seats[$position] = $this->seat($position, '' === $spec ? SeatController::Cpu->value : $spec, $deck)
                ->withDefaultBehaviour($default);
            $behaviour = $seats[$position]->behaviour;
            if (null !== $behaviour && !\in_array($behaviour, $known, true)) {
                throw new \InvalidArgumentException(sprintf(
                    'Seat %d asks for behaviour "%s"; Cyberpunk TCG offers %s.',
                    $position + 1,
                    $behaviour,
                    implode(', ', $known),
                ));
            }
        }
        if (SeatController::Human === $seats[0]->controller && SeatController::Human === $seats[1]->controller) {
            throw new \InvalidArgumentException('Only one seat can be human; hand the other to a CPU behaviour.');
        }

        return $seats;
    }

    private function seat(int $position, string $spec, Deck $deck): SeatRequest
    {
        $cpu = SeatController::Cpu->value;
        if (SeatController::Human->value === $spec) {
            return SeatRequest::human($position, $deck);
        }
        if ($cpu === $spec) {
            return new SeatRequest($position, SeatController::Cpu, $deck);
        }
        if (!str_starts_with($spec, $cpu . ':') || '' === substr($spec, \strlen($cpu) + 1)) {
            throw new \InvalidArgumentException(sprintf(
                '--seat%d must be "human", "cpu" or "cpu:BEHAVIOUR", got "%s".',
                $position + 1,
                $spec,
            ));
        }

        return SeatRequest::cpu($position, substr($spec, \strlen($cpu) + 1), $deck);
    }

    /** A deck of this game, by its name; an unknown name is refused with the names the game has. */
    private function deck(Game $game, string $name): Deck
    {
        if ('' === $name) {
            throw new \InvalidArgumentException('Both --deck1 and --deck2 are required.');
        }
        $deck = $this->decks->findOneBy(['game' => $game, 'name' => $name], ['id' => 'ASC']);
        if ($deck instanceof Deck) {
            return $deck;
        }
        $names = array_map(
            static fn (Deck $deck): string => sprintf('"%s"', (string) $deck->getName()),
            $this->decks->findBy(['game' => $game, 'imported' => true], ['name' => 'ASC']),
        );

        throw new \InvalidArgumentException(sprintf(
            'No Cyberpunk TCG deck named "%s". Imported decks: %s.',
            $name,
            [] === $names ? 'none (run `cyberpunk:decks:import`)' : implode(', ', $names),
        ));
    }

    private function seedOption(InputInterface $input): ?int
    {
        $seed = $input->getOption('seed');
        if (null === $seed || '' === $seed) {
            return null;
        }
        if (!is_numeric($seed)) {
            throw new \InvalidArgumentException(sprintf('--seed must be an integer, got "%s".', (string) $seed));
        }

        return (int) $seed;
    }

    /** The state of the snapshot 0: to `--output` when given, printed on a dry run, left to the database otherwise. */
    private function emit(SymfonyStyle $io, StartedSession $started, mixed $path, bool $dryRun): void
    {
        $json = json_encode(
            $started->snapshot->getState(),
            JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        );
        if (\is_string($path) && '' !== $path) {
            file_put_contents($path, $json . PHP_EOL);
            $io->comment(sprintf('State written to %s', $path));

            return;
        }
        if ($dryRun) {
            $io->writeln($json);
        }
    }

    /** @param array<int, SeatRequest> $seats */
    private function summarize(SymfonyStyle $io, StartedSession $started, array $seats, bool $dryRun): void
    {
        $state = $started->snapshot->getState();
        $rows = [
            ['Session', $dryRun ? 'none (dry run)' : (string) $started->session->getId()],
            ['Seed', (string) $started->session->getRngSeed()],
            ['Snapshot 0', sprintf(
                'schema %s, turn %d, next step %s',
                (string) $started->snapshot->getSchemaVersion(),
                (int) $started->snapshot->getTurnNumber(),
                (string) ($started->summary['next'] ?? '?'),
            )],
        ];
        foreach ($seats as $position => $seat) {
            $rows[] = [sprintf('Seat %d', $position + 1), $this->describeSeat($seat)];
            $rows[] = ['', $this->describeZones($state['seats'][$position]['zones'] ?? [])];
        }
        $io->createTable()->setRows($rows)->render();
        $io->newLine();

        if ($dryRun) {
            $io->note('Dry run — the game was started inside a transaction rolled back: nothing was written.');

            return;
        }
        $io->success(sprintf(
            'Session %d created, snapshot 0 stored; `advance` plays its first step.',
            (int) $started->session->getId(),
        ));
    }

    private function describeSeat(SeatRequest $seat): string
    {
        return sprintf(
            '%s — deck "%s"',
            SeatController::Cpu === $seat->controller ? 'cpu:' . (string) $seat->behaviour : 'human',
            (string) $seat->deck?->getName(),
        );
    }

    /** @param array<string, mixed> $zones */
    private function describeZones(array $zones): string
    {
        $legends = array_map(
            static fn (array $card): string => (string) $card['card'],
            (array) ($zones['legends'] ?? []),
        );

        return sprintf(
            'legends %s (face down), deck %d, hand %d, dice at the Fixer %d',
            implode(', ', $legends),
            \count((array) ($zones['deck'] ?? [])),
            \count((array) ($zones['hand'] ?? [])),
            \count((array) ($zones['fixer'] ?? [])),
        );
    }
}
