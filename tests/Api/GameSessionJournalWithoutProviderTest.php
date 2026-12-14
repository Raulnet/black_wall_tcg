<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Exception\UnsupportedGameSessionException;
use App\Core\Session\RecordedDecision;
use App\Core\Session\Service\GameSessionJournalService;
use App\Core\Session\Service\SessionDecisionRecorder;
use App\Plugin\OnePieceCardGame\OnePieceGame;
use App\Repository\UserRepository;
use App\User\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * <a id="sans-fournisseur"></a>
 * A GAME WITHOUT A JOURNAL PROVIDER SERVES ITS JOURNAL AS BEFORE — cyberpunk E9/4.3, ADR 0819. Riftbound and One Piece
 * implement no `GameSessionJournalInterface`: `GET /journal` serves each line exactly as the Core describes it, the
 * thirteen keys and their values, to the seated human as to an account that is no seat; and the service, asked to
 * serve it anyway, refuses rather than answering an empty journal (two answers).
 *
 * Everything is written inside one transaction rolled back after each test.
 */
final class GameSessionJournalWithoutProviderTest extends WebTestCase
{
    private const array KEYS = ['sequence', 'seat', 'controller', 'kind', 'rule', 'actionId', 'decidedBy',
        'alternatives', 'detail', 'outcome', 'refusedReason', 'refusedCode', 'at'];

    private KernelBrowser $client;

    private Connection $connection;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->connection = $this->entityManager()->getConnection();
        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (isset($this->connection) && $this->connection->isTransactionActive()) {
            $this->connection->rollBack();
        }
        parent::tearDown();
    }

    public function test_riftbound_serves_its_journal_whole(): void
    {
        $game = $this->entityManager()->getRepository(Game::class)->findOneBy(['slug' => 'riftbound'])
            ?? self::markTestSkipped('No riftbound game in the test database (make db-test).');
        $this->assertServedWhole($game);
    }

    /** `make db-test` loads no One Piece game: its row is written here, as `OnePieceSessions` does. */
    public function test_one_piece_serves_its_journal_whole(): void
    {
        $game = $this->entityManager()->getRepository(Game::class)->findOneBy(['slug' => OnePieceGame::SLUG])
            ?? (new Game())->setName(OnePieceGame::NAME)->setSlug(OnePieceGame::SLUG);
        $this->entityManager()->persist($game);
        $this->entityManager()->flush();
        $this->assertServedWhole($game);
    }

    private function assertServedWhole(Game $game): void
    {
        $slug = (string) $game->getSlug();
        $journals = static::getContainer()->get(GameSessionJournalService::class);
        \assert($journals instanceof GameSessionJournalService);
        self::assertFalse($journals->supports($game), $slug . ' has no journal provider');

        $player = $this->user('player');
        $session = $this->session($game, $player);
        $expected = [
            [1, 0, 'human', 'mulligan', '117', 'keep', null, [['id' => 'keep'], ['id' => 'redraw']],
                ['hand' => ['s1-card-03']], 'accepted', null, null],
            [1, 1, 'cpu', 'main', '8.10', 'play:card-9', 'baseline', [], [], 'refused', 'Not offered.', 'not_offered'],
        ];
        foreach ([$player, $this->user('admin')] as $reader) {
            $this->client->loginUser($reader);
            $this->client->request('GET', sprintf('/api/sessions/%d/journal', (int) $session->getId()));
            self::assertResponseIsSuccessful();
            $data = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR)
                ['data'];
            self::assertCount(2, $data, $slug);
            foreach ($data as $index => $line) {
                self::assertSame(self::KEYS, array_keys($line), $slug . ': the keys the Core describes, no other');
                unset($line['at']);
                self::assertSame($expected[$index], array_values($line), $slug);
            }
        }

        $this->expectException(UnsupportedGameSessionException::class);
        $journals->serve($session, [], 0);
    }

    private function session(Game $game, User $player): GameSession
    {
        $entityManager = $this->entityManager();
        $session = (new GameSession())->setGame($game)->setMode('test');
        $session->addSeat((new GameSessionSeat())->setPosition(0)->setController(SeatController::Human)
            ->setUser($player));
        $session->addSeat((new GameSessionSeat())->setPosition(1)->setController(SeatController::Cpu)
            ->setBehaviour('baseline'));
        $snapshot = (new GameSnapshot())->setSequence(1)->setState([])->setSchemaVersion('test')->setPhase('test');
        $session->addSnapshot($snapshot);
        $entityManager->persist($session);
        $entityManager->persist($snapshot);
        $recorder = static::getContainer()->get(SessionDecisionRecorder::class);
        \assert($recorder instanceof SessionDecisionRecorder);
        $recorder->record($session, $snapshot, new RecordedDecision(
            0,
            SeatController::Human,
            'mulligan',
            '117',
            'keep',
            null,
            [['id' => 'keep'], ['id' => 'redraw']],
            ['hand' => ['s1-card-03']],
        ));
        $recorder->refuse($session, 1, new RecordedDecision(
            1,
            SeatController::Cpu,
            'main',
            '8.10',
            'play:card-9',
            'baseline',
        ), 'Not offered.', 'not_offered');
        $entityManager->flush();

        return $session;
    }

    private function user(string $name): User
    {
        $repository = static::getContainer()->get(UserRepository::class);
        \assert($repository instanceof UserRepository);

        return $repository->findOneBy(['username' => $name])
            ?? self::markTestSkipped(sprintf('No user « %s » (make db-test).', $name));
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
