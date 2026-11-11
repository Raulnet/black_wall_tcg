<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * E3/3.3 — le temps atteint se DÉCLARE par la route existante `POST /api/sessions/{id}/action`
 * (`declare_time_reached`, aucun contrôleur neuf), et `GET /state` sert l'horloge : inerte et dite, puis le fait
 * déclaré. Acceptée sur une partie en cours, une seule fois ; refusée en `422` sinon, avec le code de la règle.
 */
final class GameSessionClockTest extends WebTestCase
{
    /** @var list<int> */
    private array $sessionIds = [];

    private ?User $user = null;

    protected function tearDown(): void
    {
        if (static::$kernel !== null && $this->sessionIds !== []) {
            $entityManager = static::getContainer()->get(EntityManagerInterface::class);
            \assert($entityManager instanceof EntityManagerInterface);
            foreach (['GameSnapshot s WHERE s.session', 'GameSessionSeat s WHERE s.session', 'GameSession s WHERE s.id'] as $what) {
                $entityManager->createQuery(sprintf('DELETE FROM App\Core\Session\Entity\%s IN (:ids)', $what))
                    ->setParameter('ids', $this->sessionIds)->execute();
            }
            if ($this->user !== null) {
                $entityManager->createQuery('DELETE FROM App\User\Entity\User u WHERE u.id = :id')
                    ->setParameter('id', $this->user->getId())->execute();
            }
        }
        $this->sessionIds = [];
        $this->user = null;

        parent::tearDown();
    }

    public function test_the_state_serves_an_inert_clock_then_the_declared_time(): void
    {
        [$client, $sessionId] = $this->game(SessionStatus::InProgress);

        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        self::assertResponseIsSuccessful();
        self::assertSame(['inert' => true], $this->body($client)['data']['projection']['clock']);

        $this->declare($client, $sessionId, 0);
        self::assertResponseIsSuccessful();
        self::assertSame([
            'timeReachedTurn' => 1,
            'timeReachedSeat' => 0,
            'additionalTurnsRemaining' => null,
            'overtimeRule' => 'standard_408_2',
            'endedBy' => null,
            'suddenDeath' => false,
            'result' => null,
        ], $this->body($client)['data']['clock']);
    }

    public function test_declaring_twice_is_refused(): void
    {
        [$client, $sessionId] = $this->game(SessionStatus::InProgress);
        $this->declare($client, $sessionId, 0);
        self::assertResponseIsSuccessful();

        $this->declare($client, $sessionId, 1);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(RefusalCode::ActionNotOffered->value, $this->body($client)['error']['code']);
    }

    public function test_declaring_outside_a_game_in_progress_is_refused(): void
    {
        [$client, $sessionId] = $this->game(SessionStatus::Setup);

        $this->declare($client, $sessionId, 0);

        self::assertResponseStatusCodeSame(422);
        self::assertSame(RefusalCode::ActionNotOffered->value, $this->body($client)['error']['code']);
        self::assertStringContainsString('game in progress', $this->body($client)['error']['message']);
    }

    private function declare(KernelBrowser $client, int $sessionId, int $seq): void
    {
        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $seq,
            'actionId' => 'declare_time_reached',
        ]);
    }

    /** @return array<string, mixed> */
    private function body(KernelBrowser $client): array
    {
        $body = json_decode((string) $client->getResponse()->getContent(), true);
        self::assertIsArray($body);

        return $body;
    }

    /** @return array{0: KernelBrowser, 1: int} */
    private function game(SessionStatus $status): array
    {
        $client = static::createClient();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $suffix = random_int(1, 999999999);
        $this->user = (new User())
            ->setEmail(sprintf('clock-%d@example.test', $suffix))
            ->setUsername(sprintf('clock-%d', $suffix))
            ->setPassword('x');
        $entityManager->persist($this->user);

        $board = Boardgame::newDuel('m-clock-http', 'Seat zero', 'Seat one', rngSeed: 4242, firstPlayerIndex: 0);
        if ($status === SessionStatus::InProgress) {
            $board->markMulliganed(0);
            $board->markMulliganed(1);
        }

        $session = (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed($board->replaySeed())
            ->setStatus($status);
        foreach ([0, 1] as $position) {
            $seat = (new GameSessionSeat())->setPosition($position);
            $position === 0
                ? $seat->setController(SeatController::Human)->setUser($this->user)
                : $seat->setController(SeatController::Cpu)->setBehaviour('deck_plan');
            $session->addSeat($seat);
        }

        /** @var array<string, mixed> $state */
        $state = json_decode(json_encode($board, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);
        $session->addSnapshot((new GameSnapshot())
            ->setSequence(0)
            ->setState($state)
            ->setSchemaVersion(Boardgame::SCHEMA_VERSION)
            ->setTurnNumber($board->turnNumber())
            ->setPhase($board->currentPhase()->value));

        $entityManager->persist($session);
        foreach ($session->getSeats() as $seat) {
            $entityManager->persist($seat);
        }
        foreach ($session->getSnapshots() as $snapshot) {
            $entityManager->persist($snapshot);
        }
        $entityManager->flush();
        $this->sessionIds[] = (int) $session->getId();
        $client->loginUser($this->user);

        return [$client, (int) $session->getId()];
    }

    private function riftbound(): Game
    {
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);

        return $games->findOneBy(['slug' => 'riftbound'])
            ?? self::markTestSkipped('No Riftbound game in the database — run `make db-test` first.');
    }
}
