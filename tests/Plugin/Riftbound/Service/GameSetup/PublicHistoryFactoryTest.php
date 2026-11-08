<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Plugin\Riftbound\Exception\InvalidPublicHistory;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicHistory;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicStep;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\PublicHistoryFactory;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * `PublicHistoryFactory` (fiche 3.7) — **un pas d'historique est, octet pour octet, ce que
 * `GET /api/sessions/{id}/state?sequence=N` rend au compte qui tient ce siège** (⚖️ D2 de la 1.14).
 *
 * La partie est montée comme celle de `GameSessionAdvanceControllerTest` (la 117 faite, deux sièges humains, un
 * compte chacun), puis avancée de six pas par `POST /advance` : sept snapshots, du début du tour à la Main Phase.
 * Le test appelle les deux chemins — la route et la fabrique — et cherche l'encodage JSON de chaque pas dans la
 * réponse BRUTE, sous `"projection":`, plutôt que de le comparer à un tableau redécodé.
 */
final class PublicHistoryFactoryTest extends WebTestCase
{
    /** Les six tâches imposées d'un début de tour (315.1 à 316.2) : six snapshots de plus que le 0. */
    private const ADVANCES = 6;

    /** @var list<int> */
    private array $sessionIds = [];

    /** @var list<int> */
    private array $userIds = [];

    protected function tearDown(): void
    {
        if (static::$kernel !== null && $this->sessionIds !== []) {
            $entityManager = $this->entityManager();
            foreach ([
                'App\Core\Session\Entity\SessionDecision d WHERE d.session IN (:ids)',
                'App\Core\Session\Entity\GameSnapshot s WHERE s.session IN (:ids)',
                'App\Core\Session\Entity\GameSessionSeat s WHERE s.session IN (:ids)',
                'App\Core\Session\Entity\GameSession s WHERE s.id IN (:ids)',
            ] as $target) {
                $entityManager->createQuery("DELETE FROM {$target}")
                    ->setParameter('ids', $this->sessionIds)->execute();
            }
            if ($this->userIds !== []) {
                $entityManager->createQuery('DELETE FROM App\User\Entity\User u WHERE u.id IN (:ids)')
                    ->setParameter('ids', $this->userIds)->execute();
            }
        }

        $this->sessionIds = [];
        $this->userIds = [];

        parent::tearDown();
    }

    /** Autant de pas que de snapshots, chacun au rang de son `sequence`, pour chacun des deux sièges. */
    public function testOneStepPerSnapshotInSequenceOrder(): void
    {
        [, $sessionId] = $this->advancedGame();

        foreach ([0, 1] as $seat) {
            $history = $this->factory()->forSeat($this->session($sessionId), $seat);

            self::assertSame($seat, $history->seatIndex);
            self::assertCount(self::ADVANCES + 1, $history);
            self::assertSame(range(0, self::ADVANCES), self::ranks($history));
        }
    }

    /**
     * Le critère d'acceptation : chaque pas, encodé, est la sous-chaîne exacte que la route a servie sous
     * `data.projection` au compte qui tient ce siège, au même rang.
     */
    public function testEachStepIsByteForByteTheMaskTheStateRouteServesToThatSeat(): void
    {
        [$client, $sessionId, $users] = $this->advancedGame();

        foreach ([0, 1] as $seat) {
            $client->loginUser($users[$seat]);
            $history = $this->factory()->forSeat($this->session($sessionId), $seat);
            foreach ($history->steps as $step) {
                $raw = $this->rawState($client, $sessionId, $step->rank);
                $encoded = json_encode(
                    $step->projection,
                    JsonResponse::DEFAULT_ENCODING_OPTIONS | \JSON_THROW_ON_ERROR,
                );

                self::assertStringContainsString(
                    '"projection":' . $encoded . '},"meta":',
                    $raw,
                    sprintf('seat %d, rank %d', $seat, $step->rank),
                );
            }
        }
    }

    /** Les deux sièges ne voient pas la même chose : le masque est celui du siège, pas celui d'un spectateur. */
    public function testTheTwoSeatsDoNotSeeTheSameState(): void
    {
        [, $sessionId] = $this->advancedGame();

        $zero = $this->factory()->forSeat($this->session($sessionId), 0)->last()->projection;
        $one = $this->factory()->forSeat($this->session($sessionId), 1)->last()->projection;

        self::assertNotSame($zero, $one);
    }

    /** `upToRank` borne, inclus ; au-delà du dernier rang, tout ce qui existe ; et le préfixe est le même. */
    public function testUpToRankTruncatesInclusivelyAndBeyondTheLastRendersAll(): void
    {
        [, $sessionId] = $this->advancedGame();
        $session = $this->session($sessionId);
        $all = $this->factory()->forSeat($session, 0);

        $truncated = $this->factory()->forSeat($session, 0, 3);
        self::assertSame([0, 1, 2, 3], self::ranks($truncated));
        self::assertEquals($all->upTo(3), $truncated);

        self::assertEquals($all, $this->factory()->forSeat($session, 0, 99));
        self::assertCount(1, $this->factory()->forSeat($session, 0, 0));
    }

    public function testASeatOutsideTheDuelIsRefusedByName(): void
    {
        [, $sessionId] = $this->advancedGame();

        foreach ([-1, 2] as $seat) {
            self::assertSame(
                InvalidPublicHistory::SEAT_OUTSIDE_DUEL,
                $this->refusal(fn () => $this->factory()->forSeat($this->session($sessionId), $seat)),
            );
        }
    }

    public function testANegativeRankIsRefusedByName(): void
    {
        [, $sessionId] = $this->advancedGame();

        self::assertSame(
            InvalidPublicHistory::NEGATIVE_RANK,
            $this->refusal(fn () => $this->factory()->forSeat($this->session($sessionId), 0, -1)),
        );
    }

    /** Une session sans snapshot est une session cassée : refusée, jamais un historique vide. */
    public function testASessionWithoutSnapshotIsRefusedByName(): void
    {
        static::createClient();
        $session = $this->persistedSession(null);

        self::assertSame(
            InvalidPublicHistory::NO_SNAPSHOT,
            $this->refusal(fn () => $this->factory()->forSeat($session, 0)),
        );
    }

    /** Un rang antérieur au premier snapshot existant laisserait l'historique vide : `before_first`. */
    public function testARankBeforeTheFirstSnapshotIsRefusedByName(): void
    {
        static::createClient();
        $session = $this->persistedSession(3);

        self::assertSame(
            InvalidPublicHistory::BEFORE_FIRST,
            $this->refusal(fn () => $this->factory()->forSeat($session, 0, 1)),
        );
        self::assertSame([3], self::ranks($this->factory()->forSeat($session, 0)));
    }

    /** @return list<int> */
    private static function ranks(PublicHistory $history): array
    {
        return array_map(static fn (PublicStep $step): int => $step->rank, $history->steps);
    }

    private function refusal(callable $build): ?string
    {
        try {
            $build();
        } catch (InvalidPublicHistory $refused) {
            return $refused->refusal;
        }

        return null;
    }

    private function rawState(KernelBrowser $client, int $sessionId, int $sequence): string
    {
        $client->request('GET', sprintf('/api/sessions/%d/state?sequence=%d', $sessionId, $sequence));
        self::assertResponseIsSuccessful();

        return (string) $client->getResponse()->getContent();
    }

    private function factory(): PublicHistoryFactory
    {
        $factory = static::getContainer()->get(PublicHistoryFactory::class);
        \assert($factory instanceof PublicHistoryFactory);

        return $factory;
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }

    private function session(int $id): GameSession
    {
        $session = $this->entityManager()->find(GameSession::class, $id);
        \assert($session instanceof GameSession);

        return $session;
    }

    /**
     * Une partie au début d'un tour, avancée de six pas par la route : sept snapshots.
     *
     * @return array{0: KernelBrowser, 1: int, 2: array<int, User>}
     */
    private function advancedGame(): array
    {
        $client = static::createClient();
        $users = $this->users();
        $board = Boardgame::newDuel('m-public-history', 'Seat zero', 'Seat one', rngSeed: 4242);
        $this->fill($board);
        $board->markMulliganed(0);
        $board->markMulliganed(1);

        $session = $this->newSession();
        foreach ([0, 1] as $position) {
            $session->addSeat((new GameSessionSeat())
                ->setPosition($position)
                ->setController(SeatController::Human)
                ->setUser($users[$position]));
        }
        $session->addSnapshot($this->snapshot($board, 0));
        $this->persist($session);

        $client->loginUser($users[0]);
        for ($seq = 0; $seq < self::ADVANCES; $seq++) {
            $client->jsonRequest('POST', sprintf('/api/sessions/%d/advance', $session->getId()), ['seq' => $seq]);
            self::assertResponseIsSuccessful();
        }

        return [$client, (int) $session->getId(), $users];
    }

    /** Une session à deux sièges CPU, sans snapshot ou avec un seul, au rang donné. */
    private function persistedSession(?int $onlySequence): GameSession
    {
        $session = $this->newSession();
        foreach ([0, 1] as $position) {
            $session->addSeat((new GameSessionSeat())
                ->setPosition($position)
                ->setController(SeatController::Cpu)
                ->setBehaviour('keep'));
        }
        if ($onlySequence !== null) {
            $board = Boardgame::newDuel('m-public-history-lone', 'Seat zero', 'Seat one', rngSeed: 4242);
            $this->fill($board);
            $session->addSnapshot($this->snapshot($board, $onlySequence));
        }
        $this->persist($session);

        return $session;
    }

    private function newSession(): GameSession
    {
        return (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed(4242)
            ->setStatus(SessionStatus::Setup);
    }

    private function snapshot(Boardgame $board, int $sequence): GameSnapshot
    {
        /** @var array<string, mixed> $state */
        $state = json_decode(json_encode($board, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);

        return (new GameSnapshot())
            ->setSequence($sequence)
            ->setState($state)
            ->setSchemaVersion(Boardgame::SCHEMA_VERSION)
            ->setTurnNumber($board->turnNumber())
            ->setPhase($board->currentPhase()->value);
    }

    private function persist(GameSession $session): void
    {
        $entityManager = $this->entityManager();
        $entityManager->persist($session);
        foreach ($session->getSeats() as $seat) {
            $entityManager->persist($seat);
        }
        foreach ($session->getSnapshots() as $snapshot) {
            $entityManager->persist($snapshot);
        }
        $entityManager->flush();
        $this->sessionIds[] = (int) $session->getId();
    }

    /** @return array<int, User> */
    private function users(): array
    {
        $entityManager = $this->entityManager();
        $users = [];
        foreach ([0, 1] as $position) {
            $suffix = random_int(1, 999999999);
            $users[$position] = (new User())
                ->setEmail(sprintf('history-%d@example.test', $suffix))
                ->setUsername(sprintf('history-%d', $suffix))
                ->setPassword('x');
            $entityManager->persist($users[$position]);
        }
        $entityManager->flush();
        foreach ($users as $user) {
            $this->userIds[] = (int) $user->getId();
        }

        return $users;
    }

    /** Assez de cartes pour que la pioche et la canalisation du début de tour aient de quoi travailler. */
    private function fill(Boardgame $board): void
    {
        foreach ([0, 1] as $seat) {
            $player = $board->player($seat);
            for ($i = 0; $i < 10; $i++) {
                $player->mainDeck->add(new CardInstance(
                    sprintf('p%d:deck-%d:0', $seat, $i),
                    sprintf('deck-%d', $i),
                    $seat,
                    $seat,
                    ZoneId::MainDeck,
                ));
            }
            for ($i = 0; $i < 12; $i++) {
                $player->runeDeck->add(new CardInstance(
                    sprintf('p%d:rune-%d:0', $seat, $i),
                    sprintf('rune-%d', $i),
                    $seat,
                    $seat,
                    ZoneId::RuneDeck,
                ));
            }
        }
    }

    private function riftbound(): Game
    {
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);
        $game = $games->findOneBy(['slug' => 'riftbound']);
        if ($game === null) {
            self::markTestSkipped('No Riftbound game in the database — run `make db-test` first.');
        }

        return $game;
    }
}
