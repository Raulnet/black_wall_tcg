<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SessionDecision;
use App\Core\Session\Fixture\E2eFixtureCopy;
use App\Core\Session\Fixture\E2eFixtureFile;
use App\Core\Session\SeatRequest;
use App\Plugin\CyberpunkTCG\CyberpunkGame;
use App\Plugin\CyberpunkTCG\Game\Declared\Declaration;
use App\Plugin\CyberpunkTCG\Game\State\GameStateVersion;
use App\Plugin\CyberpunkTCG\Repository\CyberpunkDeclarationRowRepository;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkDeclaredGames;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkPointCopy;
use App\Repository\DeckRepository;
use App\Repository\SessionDecisionRepository;
use App\Repository\UserRepository;
use App\User\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * A declared Cyberpunk game played through the Core's session routes — cyberpunk E8/4.5, ADR 0665: its draws and its
 * CPU seat's answers come from the declaration stored beside it (`decided_by` `declared`).
 *
 * The fixture `cyberpunk-setup` is the position: its point « mulligan » is written as rank 0 of a new game
 * (`CyberpunkPointCopy`, what the copy door of the e2e writes), and the test answers it — nothing before it is played
 * again. Everything is written inside one transaction rolled back after each test.
 */
final class GameSessionCyberpunkFixtureTest extends WebTestCase
{
    private const string FIXTURE = __DIR__ . '/../js/e2e/fixtures/cyberpunk-setup.json';

    private KernelBrowser $client;

    private Connection $connection;

    private Game $game;

    private User $player;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $game = $this->entityManager()->getRepository(Game::class)->findOneBy(['slug' => CyberpunkGame::SLUG]);
        if (!$game instanceof Game) {
            self::markTestSkipped('The Cyberpunk corpus is not in the test database (make db-test).');
        }
        $this->game = $game;
        $users = static::getContainer()->get(UserRepository::class);
        \assert($users instanceof UserRepository);
        $this->player = $users->findOneBy(['username' => 'player'])
            ?? self::markTestSkipped('Fixtures absentes — `make db-test`.');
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

    /**
     * From the point « before the mulligan » of the human seat: the human keeps, the CPU answers its declared
     * `keep_hand`, the Legends are spent, the first turn begins — on the state the fixture recorded at
     * « first turn », to the byte —, then its Start Phase is taken step by step (E8/2.6) up to the roll in of the
     * first player.
     */
    public function test_a_game_copied_before_the_mulligan_is_answered_without_playing_what_precedes_it(): void
    {
        $session = $this->copy('mulligan');
        $id = (int) $session->getId();
        $row = $this->rows()->findOfSession($session);
        self::assertNotNull($row);
        self::assertSame([['keep_hand'], ['keep_hand']], $row->getDeclaration()['answers'], 'resumed at the point');
        self::assertNotNull($row->getOrigin(), 'the snapshot 0 is the point, not the origin');
        self::assertSame('setup', $session->getStatus()->value);

        $this->post(sprintf('/api/sessions/%d/action', $id), ['seq' => 0, 'actionId' => 'keep_hand']);
        self::assertResponseIsSuccessful();
        $cpu = $this->post(sprintf('/api/sessions/%d/advance', $id), ['seq' => 1])['data']['step'];
        self::assertSame(['keep_hand', 'declared'], [$cpu['actionId'], $cpu['decidedBy']]);
        $spent = $this->post(sprintf('/api/sessions/%d/advance', $id), ['seq' => 2])['data']['step'];
        self::assertSame('imposed:spend_legends', $spent['actionId'], '7.7.4 after the mulligans, ADR 0674');
        $turn = $this->post(sprintf('/api/sessions/%d/advance', $id), ['seq' => 3])['data']['step'];
        self::assertSame('imposed:begin_first_turn', $turn['actionId']);
        self::assertSame($this->pointState('first-turn'), $this->latestState($session));
        $start = [];
        for ($seq = 4; null !== $step = $this->post(sprintf('/api/sessions/%d/advance', $id), ['seq' => $seq])['data']
            ['step']; ++$seq) {
            $start[] = $step['actionId'];
        }
        self::assertSame(
            ['imposed:check_seven_gigs', 'imposed:start_of_turn_effects', 'imposed:ready', 'imposed:draw'],
            $start,
        );
        self::assertSame('roll_in', $this->latest($session)->getState()['request']['kind'] ?? null);

        self::assertSame(
            [['human', 'mulligan', 'keep_hand', null], ['cpu', 'mulligan', 'keep_hand', 'declared']],
            array_map(static fn (SessionDecision $line): array => [$line->getController()->value, $line->getKind(),
                $line->getActionId(), $line->getDecidedBy()], $this->lines($session)),
        );
        self::assertSame('in_progress', $this->session($id)->getStatus()->value);
    }

    /** A declared game started at its origin draws its d20 from its declaration: the point « first or second ». */
    public function test_a_declared_game_started_at_its_origin_draws_from_its_declaration(): void
    {
        $factory = static::getContainer()->get(CyberpunkDeclaredGames::class);
        \assert($factory instanceof CyberpunkDeclaredGames);
        $declaration = Declaration::fromArray((array) $this->file()->data['declaration']);
        $id = (int) $factory->start($this->game, $this->seats(), $declaration, 'test')->session->getId();

        $roll = $this->post(sprintf('/api/sessions/%d/advance', $id), ['seq' => 0])['data']['step'];
        self::assertSame([14, 9], $roll['detail']['revealed']['rolls']);
        $waiting = $this->post(sprintf('/api/sessions/%d/advance', $id), ['seq' => 1])['data'];
        self::assertNull($waiting['step'], 'the human seat is asked');
        self::assertSame(
            $this->pointState('first-or-second'),
            $this->latestState($this->session($id)),
        );
    }

    private function copy(string $point): GameSession
    {
        $writer = static::getContainer()->get(CyberpunkPointCopy::class);
        \assert($writer instanceof CyberpunkPointCopy);

        return $writer->write($this->game, $this->seats(), new E2eFixtureCopy(
            $this->point($point),
            (array) $this->file()->data['declaration'],
        ));
    }

    /** @return list<SeatRequest> the fixture's seats: `gig control` for the human, `Hanako Control` for the CPU */
    private function seats(): array
    {
        $decks = static::getContainer()->get(DeckRepository::class);
        \assert($decks instanceof DeckRepository);
        $names = (array) $this->file()->data['decks'];
        $game = $this->game;
        $deck = static fn (string $name): Deck => $decks->findOneBy(['name' => $name, 'game' => $game])
            ?? self::markTestSkipped(sprintf('The list « %s » is not in the test database.', $name));

        return [
            SeatRequest::human(0, $deck((string) $names[0]), 'human', $this->player),
            SeatRequest::cpu(1, 'baseline', $deck((string) $names[1]), 'cpu'),
        ];
    }

    private function file(): E2eFixtureFile
    {
        return E2eFixtureFile::read(self::FIXTURE);
    }

    /**
     * @return array{name: string, rank: int, schemaVersion: string, turnNumber: int, phase: string|null,
     *               state: array<string, mixed>}
     */
    private function point(string $name): array
    {
        foreach ($this->file()->record()['points'] as $point) {
            if ($name === $point['name']) {
                return $point;
            }
        }

        self::fail('No point ' . $name);
    }

    /**
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    private function post(string $uri, array $payload): array
    {
        $this->client->loginUser($this->player);
        $this->client->request(
            'POST',
            $uri,
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode($payload, JSON_THROW_ON_ERROR),
        );
        $content = (string) $this->client->getResponse()->getContent();
        $body = (array) json_decode($content, true, flags: JSON_THROW_ON_ERROR);
        self::assertTrue($body['success'] ?? false, (string) json_encode($body));

        return $body;
    }

    /** @return list<SessionDecision> */
    private function lines(GameSession $session): array
    {
        $repository = static::getContainer()->get(SessionDecisionRepository::class);
        \assert($repository instanceof SessionDecisionRepository);

        return $repository->journalOf($session);
    }

    /**
     * A point of the fixture as the current contract reads it: a point recorded under an earlier version (1.0, the
     * palier A's) reads exactly, each key a later one adds at « nothing yet » (E8/1.4).
     */
    private function pointState(string $name): string
    {
        $point = $this->point($name);

        return (string) json_encode(GameStateVersion::read($point['schemaVersion'], $point['state'])->toArray());
    }

    private function latestState(GameSession $session): string
    {
        $latest = $this->latest($session);
        $state = GameStateVersion::read($latest->getSchemaVersion(), $latest->getState());

        return (string) json_encode($state->toArray());
    }

    private function latest(GameSession $session): GameSnapshot
    {
        return $this->entityManager()->getRepository(GameSnapshot::class)
            ->findBy(['session' => $session], ['sequence' => 'DESC'], 1)[0];
    }

    private function session(int $id): GameSession
    {
        $this->entityManager()->clear();
        $session = $this->entityManager()->find(GameSession::class, $id);
        \assert($session instanceof GameSession);

        return $session;
    }

    private function rows(): CyberpunkDeclarationRowRepository
    {
        $rows = static::getContainer()->get(CyberpunkDeclarationRowRepository::class);
        \assert($rows instanceof CyberpunkDeclarationRowRepository);

        return $rows;
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
