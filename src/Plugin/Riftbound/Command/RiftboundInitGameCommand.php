<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SessionStatus;
use App\Plugin\Riftbound\Exception\GameSetupFailedException;
use App\Plugin\Riftbound\Game\GameMode;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundGameSetup;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSetupResult;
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
 * `php bin/console riftbound:game:init` — runs the Setup Process (rules 110-116) on two
 * imported deck lists and stores the resulting state as snapshot 0 of a new `GameSession`.
 *
 * This is where the offline half of the project first produces a *game* rather than an
 * analysis, and it deliberately produces only the opening state: setup stops before rule
 * 117's Mulligan, which needs a decision layer that does not exist. The session it writes is
 * therefore left in `SessionStatus::Setup`, which is a finished state for what it claims to
 * be, not a half-written one.
 *
 * Requires `riftbound:decks:import` to have run — decks are looked up by name.
 *
 * **Not idempotent, unlike the other commands here**, and that is correct: two runs of the
 * same seed describe two matches that happen to start identically, not one match imported
 * twice. `--dry-run` prints the state without writing a row.
 */
#[AsCommand(
    name: 'riftbound:game:init',
    description: 'Sets up a Riftbound match from two decks and stores its opening state as a snapshot',
)]
final class RiftboundInitGameCommand extends Command
{
    private const GAME_NAME = 'Riftbound';

    /**
     * `rng_seed` is a signed 32-bit column, so a generated seed stops here. A seed that
     * overflowed on write would name a match nobody could reproduce.
     */
    private const MAX_SEED = 2147483647;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly GameRepository $gameRepository,
        private readonly DeckRepository $deckRepository,
        private readonly RiftboundGameSetup $setup,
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

        $seed = $this->resolveSeed($input->getOption('seed'));
        $matchId = (string) ($input->getOption('match-id') ?? '') ?: bin2hex(random_bytes(8));

        try {
            $result = $this->setup->setUp($matchId, $seed, $deckOne, $deckTwo);
        } catch (GameSetupFailedException $e) {
            $io->error(sprintf('Setup refused on rule %s: %s', $e->rule, $e->getMessage()));

            return Command::FAILURE;
        }

        $json = json_encode($result->game, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $this->emit($io, $json, $input->getOption('output'));
        $this->summarize($io, $result, $seed, $matchId);

        if ($input->getOption('dry-run')) {
            $io->note('Dry run — no session written.');

            return Command::SUCCESS;
        }

        $session = $this->persist($game, $deckOne, $deckTwo, $seed, $result);
        $io->success(sprintf('Session %d created, snapshot 0 stored.', (int) $session->getId()));

        return Command::SUCCESS;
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

    private function resolveSeed(mixed $option): int
    {
        if ($option === null || $option === '') {
            return random_int(0, self::MAX_SEED);
        }

        $seed = (int) $option;
        if ($seed < 0 || $seed > self::MAX_SEED) {
            throw new \InvalidArgumentException(sprintf('--seed must be between 0 and %d.', self::MAX_SEED));
        }

        return $seed;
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

    private function summarize(SymfonyStyle $io, RiftboundSetupResult $result, int $seed, string $matchId): void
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
                '  Battlefield (485.5)',
                sprintf(
                    '%s selected, %s removed',
                    $result->selectedBattlefields[$player->index],
                    implode(', ', $result->removedBattlefields[$player->index]),
                ),
            ];
        }

        $io->table(['', ''], $rows);
        $io->note('Stopped before rule 117 (Mulligan): a player decision, with no decision layer to make it.');
    }

    private function persist(Game $game, Deck $deckOne, Deck $deckTwo, int $seed, RiftboundSetupResult $result): GameSession
    {
        $session = (new GameSession())
            ->setGame($game)
            ->setMode(GameMode::Duel1v1->value)
            ->setRngSeed($seed)
            ->setStatus(SessionStatus::Setup)
            ->setDeckOne($deckOne)
            ->setDeckTwo($deckTwo)
        ;

        $state = json_decode(json_encode($result->game, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
        $snapshot = (new GameSnapshot())
            ->setSequence(0)
            ->setState($state)
            ->setSchemaVersion($state['schemaVersion'])
            ->setTurnNumber($result->game->turnNumber())
            ->setPhase($result->game->currentPhase()->value)
        ;
        $session->addSnapshot($snapshot);

        $this->entityManager->persist($session);
        $this->entityManager->persist($snapshot);
        $this->entityManager->flush();

        return $session;
    }
}
