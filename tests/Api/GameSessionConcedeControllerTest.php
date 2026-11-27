<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Repository\GameRepository;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * One-piece E5/4.35 — the Core's route `POST /api/sessions/{id}/concede` on a game whose plugin does NOT implement
 * `GameSessionConcedeInterface`: Riftbound answers that it cannot concede (`422 CONCESSION_UNSUPPORTED`), before any
 * state is read — "this game does not know how" is not "this seat cannot now" (ADR 0425).
 */
final class GameSessionConcedeControllerTest extends WebTestCase
{
    public function test_a_game_without_the_contract_answers_that_it_cannot_concede(): void
    {
        $client = static::createClient();
        $client->disableReboot();
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $connection = $entityManager->getConnection();
        $connection->beginTransaction();
        try {
            $games = static::getContainer()->get(GameRepository::class);
            \assert($games instanceof GameRepository);
            $riftbound = $games->findOneBy(['slug' => 'riftbound'])
                ?? self::markTestSkipped('No Riftbound game in the database — run `make db-test` first.');
            $user = (new User())->setEmail('concede-4-35@example.test')->setUsername('concede-4-35')->setPassword('x');
            $seat = (new GameSessionSeat())->setPosition(0)->setController(SeatController::Human)->setUser($user);
            $session = (new GameSession())->setGame($riftbound)->setMode('1v1_duel')->setRngSeed(1)
                ->setStatus(SessionStatus::InProgress)->addSeat($seat);
            $entityManager->persist($user);
            $entityManager->persist($session);
            $entityManager->persist($seat);
            $entityManager->flush();

            $client->loginUser($user);
            $client->request('POST', sprintf('/api/sessions/%d/concede', (int) $session->getId()));

            self::assertResponseStatusCodeSame(422);
            $body = (array) json_decode((string) $client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
            self::assertSame(false, $body['success']);
            self::assertSame('CONCESSION_UNSUPPORTED', $body['error']['code']);
            self::assertSame('A game of "riftbound" cannot be conceded.', $body['error']['message']);
            self::assertSame(SessionStatus::InProgress, $session->getStatus());
        } finally {
            $connection->rollBack();
        }
    }
}
