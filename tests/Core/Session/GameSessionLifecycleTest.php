<?php

declare(strict_types=1);

namespace App\Tests\Core\Session;

use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Core\Session\Exception\SessionTransitionRefusedException;
use App\Core\Session\Service\GameSessionLifecycle;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Repository\GameRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Le cycle de vie d'une partie, déclaré en `state_machine` Symfony Workflow.
 *
 * Ce que ces tests éprouvent n'est **pas** que Symfony sait passer d'une place à l'autre — c'est
 * que le franchissement demande sa permission au bon endroit. La valeur de la machine tient
 * entière dans le fait qu'une garde de plugin puisse refuser : sans elle, `setStatus()` suffisait
 * et la déclaration ne serait qu'un fichier de configuration en plus.
 *
 * Les trois faits gardés ici :
 *
 * - **la 118 est refusée tant que la 117 ne l'est pas**, et le refus nomme les sièges ;
 * - **le refus est une exception**, pas un booléen ignoré — c'est ce que le `setStatus()` direct
 *   ne pouvait pas offrir ;
 * - **la transition est persistée**, sans quoi la partie recommencerait sa mise en place au
 *   chargement suivant.
 *
 * Les plateaux sont construits par `Boardgame::newDuel()` plutôt que par un vrai montage : ce
 * qu'on éprouve est la garde, et un montage réel lierait ces tests à la présence du corpus.
 */
final class GameSessionLifecycleTest extends KernelTestCase
{
    /** @var list<int> */
    private array $sessionIds = [];

    protected function tearDown(): void
    {
        if (static::$kernel !== null && $this->sessionIds !== []) {
            $entityManager = static::getContainer()->get(EntityManagerInterface::class);
            \assert($entityManager instanceof EntityManagerInterface);

            $entityManager->createQuery('DELETE FROM App\Core\Session\Entity\GameSnapshot s WHERE s.session IN (:ids)')
                ->setParameter('ids', $this->sessionIds)->execute();
            $entityManager->createQuery('DELETE FROM App\Core\Session\Entity\GameSessionSeat s WHERE s.session IN (:ids)')
                ->setParameter('ids', $this->sessionIds)->execute();
            $entityManager->createQuery('DELETE FROM App\Core\Session\Entity\GameSession s WHERE s.id IN (:ids)')
                ->setParameter('ids', $this->sessionIds)->execute();
        }

        $this->sessionIds = [];

        parent::tearDown();
    }

    /** Une partie neuve est en `setup`, et rien d'autre n'est franchissable depuis là. */
    public function test_a_fresh_session_starts_in_setup_and_cannot_conclude(): void
    {
        self::bootKernel();
        $session = $this->persistSession($this->boardWithNobodyDecided());

        self::assertSame(SessionStatus::Setup, $session->getStatus());
        self::assertNotContains(GameSessionLifecycle::CONCLUDE, $this->lifecycle()->enabledTransitions($session));
    }

    /**
     * Le cœur : la 118 attend la 117, et le refus **nomme les sièges** qui n'ont pas décidé.
     *
     * C'est ce qu'un booléen ne sait pas dire, et ce dont l'interface a besoin — §12.12 fait de
     * `awaiting` le seul champ que le front consulte pour savoir quoi demander.
     */
    public function test_play_cannot_begin_while_a_seat_still_owes_its_mulligan(): void
    {
        self::bootKernel();
        $session = $this->persistSession($this->boardWithNobodyDecided());
        $lifecycle = $this->lifecycle();

        self::assertFalse($lifecycle->canBeginPlay($session));

        $blockers = $lifecycle->blockers($session, GameSessionLifecycle::BEGIN_PLAY);
        self::assertNotSame([], $blockers, 'a refusal that gives no reason leaves a game stuck in silence');
        self::assertStringContainsString('117', implode(' ', $blockers), 'the blocker cites its rule');
    }

    /** Le refus est une exception, et la session ne bouge pas. */
    public function test_forcing_the_transition_throws_and_leaves_the_status_alone(): void
    {
        self::bootKernel();
        $session = $this->persistSession($this->boardWithNobodyDecided());

        try {
            $this->lifecycle()->beginPlay($session);
            self::fail('Beginning play before rule 117 should be refused.');
        } catch (SessionTransitionRefusedException $e) {
            self::assertSame(GameSessionLifecycle::BEGIN_PLAY, $e->transition);
            self::assertSame(SessionStatus::Setup, $e->from);
            self::assertNotSame([], $e->blockers);
            self::assertSame(SessionStatus::Setup, $session->getStatus());
        }
    }

    /** Les deux sièges ont décidé : la partie commence, et l'état est écrit. */
    public function test_play_begins_once_every_seat_has_mulliganed_and_the_move_is_persisted(): void
    {
        self::bootKernel();
        $session = $this->persistSession($this->boardWithEverybodyDecided());
        $lifecycle = $this->lifecycle();

        self::assertTrue($lifecycle->canBeginPlay($session));
        $lifecycle->beginPlay($session);

        self::assertSame(SessionStatus::InProgress, $session->getStatus());

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);
        $entityManager->clear();

        $reloaded = $entityManager->find(GameSession::class, $session->getId());
        \assert($reloaded instanceof GameSession);
        self::assertSame(SessionStatus::InProgress, $reloaded->getStatus(), 'an unwritten transition is a lost one');
    }

    /**
     * Conclure est déclaré et reste infranchissable, ce qui est la réponse juste : la victoire
     * (472) demande le moteur de tour, et rien ne l'a encore joué.
     */
    public function test_a_started_game_cannot_conclude_while_nobody_has_won(): void
    {
        self::bootKernel();
        $session = $this->persistSession($this->boardWithEverybodyDecided());
        $lifecycle = $this->lifecycle();
        $lifecycle->beginPlay($session);

        $blockers = $lifecycle->blockers($session, GameSessionLifecycle::CONCLUDE);
        self::assertNotSame([], $blockers);
        self::assertStringContainsString('474', implode(' ', $blockers));
    }

    private function boardWithNobodyDecided(): Boardgame
    {
        return Boardgame::newDuel('m-lifecycle', 'Seat zero', 'Seat one', rngSeed: 42);
    }

    private function boardWithEverybodyDecided(): Boardgame
    {
        $game = $this->boardWithNobodyDecided();
        foreach ($game->seatsAwaitingMulligan() as $seat) {
            $game->markMulliganed($seat);
        }

        return $game;
    }

    private function lifecycle(): GameSessionLifecycle
    {
        $lifecycle = static::getContainer()->get(GameSessionLifecycle::class);
        \assert($lifecycle instanceof GameSessionLifecycle);

        return $lifecycle;
    }

    private function persistSession(Boardgame $board): GameSession
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        \assert($entityManager instanceof EntityManagerInterface);

        $session = (new GameSession())
            ->setGame($this->riftbound())
            ->setMode('1v1_duel')
            ->setRngSeed($board->replaySeed())
            ->setStatus(SessionStatus::Setup)
        ;

        foreach ([0, 1] as $position) {
            $session->addSeat(
                (new GameSessionSeat())
                    ->setPosition($position)
                    ->setController(SeatController::Cpu)
                    ->setBehaviour('keep'),
            );
        }

        /** @var array<string, mixed> $state */
        $state = json_decode(json_encode($board, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);

        $session->addSnapshot(
            (new GameSnapshot())
                ->setSequence(0)
                ->setState($state)
                ->setSchemaVersion(Boardgame::SCHEMA_VERSION)
                ->setTurnNumber($board->turnNumber())
                ->setPhase($board->currentPhase()->value),
        );

        $entityManager->persist($session);
        foreach ($session->getSeats() as $seat) {
            $entityManager->persist($seat);
        }
        foreach ($session->getSnapshots() as $snapshot) {
            $entityManager->persist($snapshot);
        }
        $entityManager->flush();

        $this->sessionIds[] = (int) $session->getId();

        return $session;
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
