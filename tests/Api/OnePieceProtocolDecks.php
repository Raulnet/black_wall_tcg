<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Run\DeckLists;
use App\Plugin\OnePieceCardGame\OnePieceGame;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporter;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporterSets;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporterValidator;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImportOptions;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckImporter;
use App\Plugin\OnePieceCardGame\Service\DeckImport\OnePieceDeckListParser;
use App\Repository\DeckRepository;
use App\Repository\UserRepository;
use App\User\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The fixture of the probe of one-piece E5/5.5 (`OnePieceHumanGames`): the game, the cards of the four real lists of
 * `Resources/Decks/` taken from the tracked corpus, and their decks — written inside a transaction rolled back after
 * each test, the technique of `OnePieceSessions`; each class's `tearDown` calls `release()`. The CardAst artefacts
 * must be on disk (`make onepiece-ast-generate`).
 *
 * @phpstan-require-extends \Symfony\Bundle\FrameworkBundle\Test\WebTestCase
 */
trait OnePieceProtocolDecks
{
    private ?Connection $connection = null;

    private ?Game $game = null;

    /** @var array<string, Deck> deck by list name */
    private array $decks = [];

    protected function setUp(): void
    {
        static::createClient()->disableReboot();
        $this->connection = $this->entityManager()->getConnection();
        $this->connection->beginTransaction();
        $this->game = $this->importCards();
        $this->decks = $this->importDecks($this->game);
    }

    /**
     * What each class's `tearDown` calls first (ADR 0459, 0466): the entities a game wrote let go, the transaction rolled
     * back, the fixture released.
     */
    private function release(): void
    {
        $this->entityManager()->clear();
        if (true === $this->connection?->isTransactionActive()) {
            $this->connection->rollBack();
        }
        [$this->connection, $this->game, $this->decks] = [null, null, []];
    }

    private function game(): Game
    {
        return $this->game ?? self::fail('No game: setUp did not run.');
    }

    private function deck(string $list): Deck
    {
        return $this->decks[$list] ?? self::fail('No deck ' . $list);
    }

    private function importCards(): Game
    {
        $entityManager = $this->entityManager();
        $game = (new Game())->setName(OnePieceGame::NAME)->setSlug(OnePieceGame::SLUG);
        $entityManager->persist($game);
        $entityManager->flush();
        $numbers = [];
        foreach (OnePieceHumanGames::LISTS as $list) {
            foreach ((new OnePieceDeckListParser())->parse((new DeckLists())->text($list))->lines as $line) {
                $numbers[$line->cardNumber] = true;
            }
        }
        $document = json_decode((string) file_get_contents(TrackedCorpus::PATH), true, flags: JSON_THROW_ON_ERROR);
        \assert(is_array($document) && is_array($document['cards']));
        $document['cards'] = array_values(array_filter(
            $document['cards'],
            static fn (array $card): bool => isset($numbers[$card['number']]),
        ));
        (new OnePieceCardImporter(
            $entityManager,
            new OnePieceCardImporterValidator(),
            new OnePieceCardImporterSets($entityManager),
        ))->import($game, $document, new OnePieceCardImportOptions());

        return $game;
    }

    /** @return array<string, Deck> */
    private function importDecks(Game $game): array
    {
        $importer = static::getContainer()->get(OnePieceDeckImporter::class);
        \assert($importer instanceof OnePieceDeckImporter);
        $repository = static::getContainer()->get(DeckRepository::class);
        \assert($repository instanceof DeckRepository);
        $decks = [];
        foreach (OnePieceHumanGames::LISTS as $list) {
            $parsed = (new OnePieceDeckListParser())->parse((new DeckLists())->text($list));
            $importer->import($parsed, $game);
            $this->entityManager()->flush();
            $decks[$list] = $repository->findOneBy(['name' => $parsed->name, 'game' => $game]) ?? self::fail($list);
        }

        return $decks;
    }

    private function player(): User
    {
        $users = static::getContainer()->get(UserRepository::class);
        \assert($users instanceof UserRepository);

        return $users->findOneBy(['username' => 'player'])
            ?? self::markTestSkipped('Fixtures absentes — `make db-test`.');
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
