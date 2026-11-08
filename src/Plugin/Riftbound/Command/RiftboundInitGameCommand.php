<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\SeatRequest;
use App\Core\Session\SeedFactory;
use App\Plugin\Riftbound\Exception\DeclaredBehaviourOnSessionPath;
use App\Plugin\Riftbound\Exception\GameSetupFailedException;
use App\Plugin\Riftbound\Exception\MulliganPolicyViolationException;
use App\Plugin\Riftbound\Game\Action\MulliganOutcome;
use App\Plugin\Riftbound\Game\Decision\Mulligan\MulliganPolicyCatalog;
use App\Plugin\Riftbound\Service\GameSetup\DeclaredBehaviourGuard;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundGameSetup;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatPolicyResolver;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSetupResult;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundStartGameSession;
use App\Repository\DeckRepository;
use App\Repository\GameRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console riftbound:game:init` — runs the Setup Process on two imported deck lists and
 * stores the resulting state as snapshot 0 of a new `GameSession`.
 *
 * This is where the offline half of the project first produces a *game* rather than an analysis.
 * It runs rules 110 to **117** when told how each seat decides its Mulligan, and stops at 116
 * when it is not; either way the session is left in `SessionStatus::Setup`, a finished state for
 * what it claims to be rather than a half-written one. Rule 118 stays out.
 *
 * **`--seat1` and `--seat2` say who plays**, and that is now what decides whether rule 117 runs at
 * all. `human` leaves the seat waiting to be asked; `cpu:{behaviour}` names the strategy that will
 * answer for it. A session always stops at rule 116 — the Mulligan is a player decision and a
 * session that took it at the player's place would not be their game — so the behaviour recorded
 * here is what the *decision step* will use, not something this command plays.
 *
 * The one-shot 110 → 117 path still exists and is untouched: it is `RiftboundGameSetup`'s own, the
 * one `riftbound:mulligan:measure` and `riftbound:mulligan:oracle` call 7 000 times a second with
 * nobody to consult.
 *
 * Requires `riftbound:decks:import` to have run — decks are looked up by name.
 *
 * **Not idempotent, unlike the other commands here**, and that is correct: two runs of the same
 * seed describe two matches that happen to start identically, not one match imported twice.
 * `--dry-run` prints the state without writing a row.
 */
#[AsCommand(
    name: 'riftbound:game:init',
    description: 'Sets up a Riftbound match from two decks and stores its opening state as a snapshot',
)]
final class RiftboundInitGameCommand extends Command
{
    private const GAME_NAME = 'Riftbound';

    public function __construct(
        private readonly GameRepository $gameRepository,
        private readonly DeckRepository $deckRepository,
        private readonly RiftboundGameSetup $setup,
        private readonly RiftboundStartGameSession $startGame,
        private readonly SeedFactory $seeds,
        private readonly MulliganPolicyCatalog $policies,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('deck1', null, InputOption::VALUE_REQUIRED, 'Name of the first player\'s deck');
        $this->addOption('deck2', null, InputOption::VALUE_REQUIRED, 'Name of the second player\'s deck');
        $this->addOption('seed', null, InputOption::VALUE_REQUIRED, 'RNG seed; a random one is drawn when omitted');
        $this->addOption('match-id', null, InputOption::VALUE_REQUIRED, 'Identifier carried inside the state payload');
        $this->addOption('output', null, InputOption::VALUE_REQUIRED, 'Write the state JSON to this file instead of stdout');
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Run setup and print the state without writing a session');

        $behaviours = implode('|', $this->policies->names());
        foreach ([1, 2] as $seat) {
            $this->addOption(
                "seat{$seat}",
                null,
                InputOption::VALUE_REQUIRED,
                sprintf(
                    'Who plays seat %d: "human" (default), or "cpu:BEHAVIOUR" with BEHAVIOUR one '
                    .'of %s, or hand positions such as "0,2".',
                    $seat,
                    $behaviours,
                ),
            );
        }
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $game = $this->gameRepository->findOneBy(['name' => self::GAME_NAME]);
        if ($game === null) {
            $io->error('Game "'.self::GAME_NAME.'" not found — run `php bin/console riftbound:game:create` first.');

            return Command::FAILURE;
        }

        try {
            $deckOne = $this->requireDeck($game, (string) $input->getOption('deck1'));
            $deckTwo = $this->requireDeck($game, (string) $input->getOption('deck2'));
        } catch (\InvalidArgumentException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        $seedOption = $input->getOption('seed');

        try {
            $seed = $this->seeds->resolve(($seedOption === null || $seedOption === '') ? null : (int) $seedOption);
            $seats = $this->resolveSeats($input, $deckOne, $deckTwo);
        } catch (\InvalidArgumentException|MulliganPolicyViolationException|DeclaredBehaviourOnSessionPath $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        $matchId = $this->seeds->matchId((string) ($input->getOption('match-id') ?? ''));
        $dryRun = (bool) $input->getOption('dry-run');

        try {
            // **Un dry-run monte la manche sans ouvrir de session** : c'est la règle du jeu
            // seule, donc `RiftboundGameSetup` directement — le même service que le simulateur
            // appelle, et pour la même raison. Dès qu'il y a une session à écrire, c'est le cas
            // d'usage qui s'en charge, celui que la route HTTP appellera aussi.
            if ($dryRun) {
                $started = null;
                $result = $this->setup->setUp($matchId, $seed, $deckOne, $deckTwo);
            } else {
                $started = $this->startGame->start($game, $seats, $seed, $matchId);
                $result = $started->result;
            }
        } catch (GameSetupFailedException|MulliganPolicyViolationException $e) {
            $io->error(sprintf('Setup refused on rule %s: %s', $e->rule, $e->getMessage()));

            return Command::FAILURE;
        }

        $json = json_encode($result->game, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $this->emit($io, $json, $input->getOption('output'));
        $this->summarize($io, $result, $seed, $matchId, $seats);

        if ($started === null) {
            $io->note('Dry run — no session written.');

            return Command::SUCCESS;
        }

        $io->success(sprintf('Session %d created, snapshot 0 stored.', (int) $started->session->getId()));

        return Command::SUCCESS;
    }

    /**
     * The two seats, from `--seat1` / `--seat2`.
     *
     * **A behaviour is resolved here even though nothing plays it yet**, and that is the point:
     * `cpu:typo` must fail while a human is still reading the command line, not three screens
     * later when the decision step tries to honour it. The catalog is the one place that decides
     * what a behaviour name means.
     *
     * @return array<int, SeatRequest>
     */
    private function resolveSeats(InputInterface $input, Deck $deckOne, Deck $deckTwo): array
    {
        $decks = [$deckOne, $deckTwo];
        $seats = [];

        foreach ([0, 1] as $position) {
            $spec = trim((string) ($input->getOption('seat'.($position + 1)) ?? ''));
            $deck = $decks[$position];

            if ($spec === '' || $spec === SeatController::Human->value) {
                $seats[$position] = SeatRequest::human($position, $deck);
                continue;
            }

            if ($spec === SeatController::Cpu->value) {
                // `cpu` tout court prend le défaut du plugin, comme l'écran de création qui ne
                // pose plus la question. La commande garde la forme `cpu:NOM` parce qu'elle sert
                // à mesurer : une mesure nomme la stratégie qu'elle compare, un défaut ne sert
                // qu'à jouer.
                $seats[$position] = SeatRequest::cpu($position, RiftboundSeatPolicyResolver::DEFAULT, $deck);
                continue;
            }

            if (!str_starts_with($spec, SeatController::Cpu->value.':')) {
                throw new \InvalidArgumentException(sprintf(
                    '--seat%d must be "human", "cpu" or "cpu:BEHAVIOUR", got "%s".',
                    $position + 1,
                    $spec,
                ));
            }

            $behaviour = substr($spec, strlen(SeatController::Cpu->value) + 1);
            // task 3.6 — refusé AVANT le catalogue, qui lirait `declared:0,2` comme un mulligan : même un
            // `--dry-run` n'accepte pas une entrée déclarée (`DeclaredBehaviourGuard`).
            DeclaredBehaviourGuard::assertNotDeclared($position, $behaviour);
            $this->policies->fromSpec($behaviour, $position);

            $seats[$position] = SeatRequest::cpu($position, $behaviour, $deck);
        }

        return $seats;
    }

    private function requireDeck(Game $game, string $name): Deck
    {
        if ($name === '') {
            throw new \InvalidArgumentException('Both --deck1 and --deck2 are required.');
        }

        $deck = $this->deckRepository->findOneBy(['game' => $game, 'name' => $name]);
        if ($deck === null) {
            throw new \InvalidArgumentException(sprintf('No deck named "%s" for %s — run `riftbound:decks:import` first.', $name, self::GAME_NAME));
        }

        return $deck;
    }

    private function emit(SymfonyStyle $io, string $json, mixed $path): void
    {
        if (is_string($path) && $path !== '') {
            file_put_contents($path, $json.PHP_EOL);
            $io->comment(sprintf('State written to %s', $path));

            return;
        }

        $io->writeln($json);
    }

    /** @param array<int, SeatRequest> $seats */
    private function summarize(SymfonyStyle $io, RiftboundSetupResult $result, int $seed, string $matchId, array $seats): void
    {
        $game = $result->game;
        $rows = [
            ['Match', $matchId],
            ['Seed', (string) $seed],
            ['First player (115)', sprintf('%d — %s', $result->firstPlayerIndex, $game->player($result->firstPlayerIndex)->displayName)],
        ];
        foreach ($game->players() as $player) {
            $rows[] = [
                sprintf('Player %d', $player->index),
                sprintf(
                    '%s — hand %d, main deck %d, rune deck %d',
                    $player->displayName,
                    $player->hand->count(),
                    $player->mainDeck->count(),
                    $player->runeDeck->count(),
                ),
            ];
            $rows[] = [
                '  Battlefield (487.5)',
                sprintf(
                    '%s selected, %s removed',
                    $result->selectedBattlefields[$player->index],
                    implode(', ', $result->removedBattlefields[$player->index]),
                ),
            ];

            $seat = $seats[$player->index] ?? null;
            if ($seat !== null) {
                $rows[] = [
                    '  Seat',
                    $seat->controller === SeatController::Cpu
                        ? sprintf('cpu — %s', (string) $seat->behaviour)
                        : 'human',
                ];
            }

            $outcome = $result->mulliganOutcomes[$player->index] ?? null;
            if ($outcome !== null) {
                $rows[] = ['  Mulligan (117)', $this->describeMulligan($outcome)];
            }
        }

        $io->table(['', ''], $rows);
        $io->note($this->stopNote($result));
    }

    /**
     * Names the policy first and the cards second, in that order on purpose: a mulligan that
     * cannot be attributed to a named strategy is not comparable to another one.
     */
    private function describeMulligan(MulliganOutcome $outcome): string
    {
        if ($outcome->isKeep()) {
            return sprintf('%s — kept', $outcome->policyName);
        }

        return sprintf(
            '%s — set aside %s, drew %s (recycled to the bottom, 417.1)',
            $outcome->policyName,
            implode(', ', $outcome->setAsideCardIds),
            implode(', ', $outcome->drawnCardIds),
        );
    }

    /**
     * The line this command used to print — *"a player decision, with no decision layer to make
     * it"* — was true until there was one, and then wrong again once a seat could be human. A
     * session stops at 116 whatever its seats hold: the Mulligan is the players' to perform, and
     * the state now says *who* will perform each one rather than that nobody was asked.
     */
    private function stopNote(RiftboundSetupResult $result): string
    {
        if ($result->wentThroughMulligan()) {
            return 'Stopped before rule 118 (begin play): the Mulligan is done, a turn needs the rest of the engine.';
        }

        return 'Stopped before rule 117 (Mulligan): each seat performs its own, and this is where '
            .'the session waits for them.';
    }
}
