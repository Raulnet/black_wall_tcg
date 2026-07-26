<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Command;

use App\Core\Game\Entity\CardSet;
use App\Core\Game\Entity\Game;
use App\Repository\CardSetRepository;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * `php bin/console app:riftbound:game:create` - creates (or reuses) the
 * Riftbound `Game` row, then reads `Resources/Cards/cards.json` and creates
 * one `CardSet` per distinct `card.set.value` (originId = value.id,
 * name = value.label) found in the corpus, linked to that Game.
 *
 * Idempotent: re-running does not create duplicate Game/CardSet rows.
 */
#[AsCommand(
    name: 'riftbound:game:create',
    description: 'Creates the Riftbound Game and its CardSets from cards.json',
)]
final class RiftboundCreateGameCommand extends Command
{
    private const GAME_NAME = 'Riftbound';

    public function __construct(
        private readonly string $projectDir,
        private readonly EntityManagerInterface $entityManager,
        private readonly GameRepository $gameRepository,
        private readonly CardSetRepository $cardSetRepository,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $cards = $this->loadCards($io);
        if ($cards === null) {
            return Command::FAILURE;
        }

        $game = $this->resolveGame($io);
        $sets = $this->extractSets($cards);
        [$created, $reused] = $this->syncCardSets($sets, $game);

        $this->entityManager->flush();

        $io->success(sprintf(
            'Game "%s" ready. CardSets: %d created, %d already existed (%d total in cards.json).',
            self::GAME_NAME,
            $created,
            $reused,
            count($sets),
        ));

        return Command::SUCCESS;
    }

    /**
     * @return list<array<string, mixed>>|null
     */
    private function loadCards(SymfonyStyle $io): ?array
    {
        $cardsPath = $this->projectDir . '/src/Plugin/Riftbound/Resources/Cards/cards.json';
        if (!is_file($cardsPath)) {
            $io->error(sprintf('Cards file not found: %s', $cardsPath));

            return null;
        }

        $data = json_decode(file_get_contents($cardsPath), true, flags: JSON_THROW_ON_ERROR);
        $cards = $data['cards'] ?? null;
        if (!is_array($cards)) {
            $io->error('Expected a top-level "cards" array in cards.json');

            return null;
        }

        return $cards;
    }

    private function resolveGame(SymfonyStyle $io): Game
    {
        $game = $this->gameRepository->findOneBy(['name' => self::GAME_NAME]);
        if ($game === null) {
            $game = new Game();
            $game->setName(self::GAME_NAME);
            $this->entityManager->persist($game);
            $io->writeln(sprintf('<info>Created Game "%s"</info>', self::GAME_NAME));

            return $game;
        }

        $io->writeln(sprintf(
            '<comment>Reusing existing Game "%s" (id=%d)</comment>',
            self::GAME_NAME,
            $game->getId(),
        ));

        return $game;
    }

    /**
     * @param list<array<string, mixed>> $cards
     * @return array<string, string> origin id => label
     */
    private function extractSets(array $cards): array
    {
        $sets = [];
        foreach ($cards as $card) {
            $setValue = $card['set']['value'] ?? null;
            if (!is_array($setValue) || !isset($setValue['id'], $setValue['label'])) {
                continue;
            }
            $sets[$setValue['id']] = $setValue['label'];
        }

        return $sets;
    }

    /**
     * @param array<string, string> $sets origin id => label
     * @return array{0: int, 1: int} [created, reused]
     */
    private function syncCardSets(array $sets, Game $game): array
    {
        $created = 0;
        $reused = 0;
        foreach ($sets as $originId => $label) {
            $cardSet = $this->cardSetRepository->findOneBy(['originId' => $originId]);
            if ($cardSet === null) {
                $cardSet = new CardSet();
                $cardSet->setOriginId((string) $originId);
                $cardSet->setName((string) $label);
                $cardSet->setGame($game);
                $this->entityManager->persist($cardSet);
                $created++;
            } else {
                $cardSet->setName((string) $label);
                $cardSet->setGame($game);
                $reused++;
            }
        }

        return [$created, $reused];
    }
}
