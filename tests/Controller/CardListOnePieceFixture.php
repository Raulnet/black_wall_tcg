<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Core\Game\Entity\Game;
use App\Plugin\OnePieceCardGame\Query\OnePieceCardCatalog;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporter;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporterSets;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImporterValidator;
use App\Plugin\OnePieceCardGame\Service\CardImport\OnePieceCardImportOptions;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/**
 * A One Piece game and its cards on the test database, for the `/cards` page tests (one-piece E1/4.5, E1/5.1).
 *
 * `make db-test` loads no One Piece game. The game and its cards are written inside a transaction that
 * {@see self::rollBackOnePiece()} rolls back, through the client's own kernel, which is never rebooted
 * (`disableReboot()`) — so the requests read the same connection, hence the same uncommitted rows (the technique of
 * `RulebookLocaleTest`). The cards are the six of the 1.4 fixture (OP-16: two Leaders, an Event, a Stage, two
 * Characters — ten printings, ten rows since E1/3.1.1) plus {@see self::GENERATED} generated Characters in a second Set, enough for two pages of 36 — one of
 * which carries HTML in its text, to prove it is escaped.
 */
trait CardListOnePieceFixture
{
    private const ONE_PIECE_FIXTURE = __DIR__ . '/../Plugin/OnePieceCardGame/Fixtures/cards.normalized.sample.json';

    private const TEST_SET = '699999';

    private const GENERATED = 40;

    private const SCRIPT_TEXT = '<script>alert("op")</script> Piochez 1 carte.';

    private KernelBrowser $client;

    private Connection $connection;

    private function startOnePiece(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->connection = $this->entityManager()->getConnection();
        $this->connection->beginTransaction();
    }

    private function rollBackOnePiece(): void
    {
        if (isset($this->connection) && $this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }
    }

    private function onePieceGame(bool $withCards = true): Game
    {
        $entityManager = $this->entityManager();
        $game = (new Game())->setName('One Piece Card Game')->setSlug(OnePieceCardCatalog::GAME_SLUG);
        $entityManager->persist($game);
        $entityManager->flush();

        if ($withCards) {
            $importer = new OnePieceCardImporter(
                $entityManager,
                new OnePieceCardImporterValidator(),
                new OnePieceCardImporterSets($entityManager),
            );
            $importer->import($game, self::onePieceDocument(), new OnePieceCardImportOptions());
        }
        $entityManager->clear();

        return $game;
    }

    /** @return array<string, mixed> */
    private static function onePieceDocument(): array
    {
        $document = json_decode((string) file_get_contents(self::ONE_PIECE_FIXTURE), true, 512, \JSON_THROW_ON_ERROR);
        \assert(\is_array($document));
        $document['sets'][] = [
            'seriesId' => self::TEST_SET, 'code' => 'OP-99',
            'name' => 'BOOSTER -SET DE TEST- [OP-99]',
            'source' => 'fr',
        ];
        for ($i = 0; $i < self::GENERATED; ++$i) {
            $number = sprintf('OP99-%03d', $i + 1);
            $document['cards'][] = [
                'number' => $number, 'set' => self::TEST_SET, 'language' => 'fr', 'name' => 'Carte d\'essai ' . $i,
                'category' => 'personnage', 'colors' => ['noir'], 'types' => ['Essai'], 'attributes' => ['distance'],
                'power' => 1000 * ($i % 10 + 1), 'cost' => $i % 5 + 2, 'life' => null,
                'counter' => $i % 2 === 0 ? 2000 : null,
                'text' => $i === 0 ? self::SCRIPT_TEXT : 'Texte neutre.',
                'triggerText' => $i % 4 === 0 ? '[Déclenchement] Piochez 1 carte.' : null, 'block' => '4',
                'keywords' => $i < 10 ? [['id' => 'blocker']] : [],
                'printings' => [[
                    'id' => $number, 'base' => true, 'set' => self::TEST_SET, 'extension' => 'Set de test [OP-99]',
                    'rarity' => 'SEC', 'image' => 'https://example.test/' . $number . '.webp',
                ]],
            ];
        }

        return $document;
    }

    /** The id of a row of the One Piece game, by its printing id — a base printing's is its card's number. */
    private function onePieceCardId(Game $game, string $number): int
    {
        $id = $this->connection->fetchOne(
            'SELECT c.id FROM card c JOIN card_one_piece op ON op.id = c.id WHERE c.game_id = ? AND c.origin_id = ?',
            [$game->getId(), $number],
        );
        self::assertNotFalse($id, $number);

        return (int) $id;
    }

    private function body(string $url): string
    {
        $this->client->request('GET', $url);
        self::assertResponseIsSuccessful($url);

        return (string) $this->client->getResponse()->getContent();
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
