<?php

declare(strict_types=1);

namespace App\Tests\Core\Session;

use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Service\GameSessionRollback;
use App\Repository\GameRepository;
use App\Repository\GameSnapshotRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PostLoadEventArgs;
use Doctrine\ORM\Events;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Écrire un snapshot ne relit pas ceux de la partie (task-244).
 *
 * Le compte porte sur les **snapshots hydratés** et non sur un temps : chacun porte son état complet, et c'est leur
 * nombre qui faisait croître le coût d'un pas avec son rang.
 */
final class GameSnapshotWriteTest extends KernelTestCase
{
    private const int ALREADY_WRITTEN = 12;

    private ?int $sessionId = null;

    /** Incrémenté par {@see postLoad()}, que Doctrine appelle pour chaque entité hydratée. */
    private int $hydrated = 0;

    protected function tearDown(): void
    {
        if ($this->sessionId !== null) {
            $this->entityManager()->createQuery('DELETE FROM App\Core\Session\Entity\GameSnapshot s WHERE s.session = :id')
                ->setParameter('id', $this->sessionId)->execute();
            $this->entityManager()->createQuery('DELETE FROM App\Core\Session\Entity\GameSession s WHERE s.id = :id')
                ->setParameter('id', $this->sessionId)->execute();
        }
        $this->sessionId = null;

        parent::tearDown();
    }

    public function postLoad(PostLoadEventArgs $event): void
    {
        if ($event->getObject() instanceof GameSnapshot) {
            ++$this->hydrated;
        }
    }

    /** Le geste des trois jeux : le rang lu en base, `addSnapshot()`, `persist()`, `flush()`. */
    public function test_writing_a_snapshot_hydrates_none_of_the_previous_ones(): void
    {
        $session = $this->reloadedSession();

        $snapshot = $this->snapshot($this->snapshots()->nextSequenceFor($session));
        $session->addSnapshot($snapshot);
        $this->entityManager()->persist($snapshot);
        $this->entityManager()->flush();

        self::assertSame(0, $this->hydrated, 'Writing a snapshot must not load the previous ones.');
        self::assertSame(self::ALREADY_WRITTEN, $snapshot->getSequence());
        $this->assertHistory($session, self::ALREADY_WRITTEN + 1);
    }

    /** Le retour arrière lit l'état qu'il recopie et ceux que le cycle de vie interroge, jamais toute la partie. */
    public function test_a_rollback_hydrates_only_what_it_reads(): void
    {
        $session = $this->reloadedSession();
        $target = $this->snapshots()->findOneBySequence($session, 3);
        self::assertNotNull($target);

        $rollback = static::getContainer()->get(GameSessionRollback::class);
        \assert($rollback instanceof GameSessionRollback);
        $rolledBack = $rollback->rollback($session, $target);

        self::assertSame(1, $this->hydrated, 'Only the copied state is read.');
        self::assertSame(3, $rolledBack->snapshot->getRolledBackFrom());
        $this->assertHistory($session, self::ALREADY_WRITTEN + 1);
    }

    /** Un snapshot déjà attaché n'est pas ajouté une seconde fois, écrit ou non. */
    public function test_adding_the_same_snapshot_twice_writes_it_once(): void
    {
        $session = $this->reloadedSession();
        $snapshot = $this->snapshot(self::ALREADY_WRITTEN);

        $session->addSnapshot($snapshot)->addSnapshot($snapshot);
        $this->entityManager()->persist($snapshot);
        $this->entityManager()->flush();
        $session->addSnapshot($snapshot);
        $this->entityManager()->flush();

        $this->assertHistory($session, self::ALREADY_WRITTEN + 1);
    }

    /** Compter ne charge rien ; parcourir rend tous les rangs, dans l'ordre, l'état ajouté compris. */
    private function assertHistory(GameSession $session, int $expected): void
    {
        $before = $this->hydrated;
        self::assertCount($expected, $session->getSnapshots());
        self::assertSame($before, $this->hydrated, 'Counting the snapshots must not load them.');

        $ranks = [];
        foreach ($session->getSnapshots() as $snapshot) {
            $ranks[] = $snapshot->getSequence();
        }
        self::assertSame(range(0, $expected - 1), $ranks);
    }

    /** Une partie de plusieurs états, relue comme une requête HTTP la relit : rien d'elle n'est en mémoire. */
    private function reloadedSession(): GameSession
    {
        self::bootKernel();
        $entityManager = $this->entityManager();

        $session = (new GameSession())->setGame($this->game())->setMode('1v1_duel')->setRngSeed(7);
        foreach (range(0, self::ALREADY_WRITTEN - 1) as $sequence) {
            $session->addSnapshot($this->snapshot($sequence));
        }
        $entityManager->persist($session);
        $entityManager->flush();
        $this->sessionId = $session->getId();
        $entityManager->clear();

        $reloaded = $entityManager->find(GameSession::class, $this->sessionId);
        self::assertNotNull($reloaded);
        $this->hydrated = 0;
        $entityManager->getEventManager()->addEventListener(Events::postLoad, $this);

        return $reloaded;
    }

    private function snapshot(int $sequence): GameSnapshot
    {
        return (new GameSnapshot())
            ->setSequence($sequence)
            ->setState(['rank' => $sequence])
            ->setSchemaVersion('test')
            ->setPhase('main');
    }

    private function game(): Game
    {
        $games = static::getContainer()->get(GameRepository::class);
        \assert($games instanceof GameRepository);

        return $games->findOneBy(['slug' => 'riftbound'])
            ?? self::markTestSkipped('No Riftbound game in the database — run `make db-test` first.');
    }

    private function snapshots(): GameSnapshotRepository
    {
        $snapshots = static::getContainer()->get(GameSnapshotRepository::class);
        \assert($snapshots instanceof GameSnapshotRepository);

        return $snapshots;
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }
}
