<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Evaluation\PlayGameService;
use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Exception\InformationBoxesException;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayGame;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Le contexte de jeu Riftbound contre la fiche 3.2 : un seul terme, l'aveu `no_evaluator` ; les cases passent
 * par le chemin de partie (`full_state` et un identifiant inconnu refusés) ; et le conteneur le livre à
 * {@see PlayGameService} pour le jeu `riftbound`.
 */
final class RiftboundPlayGameTest extends KernelTestCase
{
    use PlayedSessionFixture;

    /**
     * Le terme ne change pas depuis que le contexte porte la Connaissance (3.9) : sur une partie jouée, aux trois
     * jeux de cases — aucun, des listes, le niveau 2 entier.
     */
    public function testItAnswersExactlyTheNoEvaluatorTerm(): void
    {
        $session = $this->playedSession(20);
        $snapshot = $session->getSnapshots()->last();
        \assert($snapshot instanceof GameSnapshot);
        $levelTwo = ['own_decklist', 'own_hand', 'public_information', 'opponent_decklist', 'seen_cards_count',
            'draw_probabilities'];

        foreach ([[], ['own_decklist', 'opponent_decklist'], $levelTwo] as $boxes) {
            $terms = $this->playGame()->playGame($session, $snapshot, 0, $boxes);

            self::assertSame(['evaluation'], array_keys($terms));
            self::assertEquals(Term::unavailable('evaluation', 'no_evaluator'), $terms['evaluation']);
            self::assertSame(TermStatus::Unavailable, $terms['evaluation']->status);
        }
    }

    public function testFullStateIsRefusedInPlay(): void
    {
        $session = $this->session();

        $this->expectException(InformationBoxesException::class);
        $this->playGame()->playGame($session, $this->snapshot($session), 0, ['own_decklist', 'full_state']);
    }

    public function testAnUnknownBoxIdIsRefused(): void
    {
        $session = $this->session();

        $this->expectException(InformationBoxesException::class);
        $this->expectExceptionMessage('no_such_box');
        $this->playGame()->playGame($session, $this->snapshot($session), 0, ['no_such_box']);
    }

    public function testItSupportsOnlyItsOwnGame(): void
    {
        self::assertTrue($this->playGame()->supports((new Game())->setSlug('riftbound')));
        self::assertFalse($this->playGame()->supports((new Game())->setSlug('magic')));
    }

    /** Le test de conteneur : `PlayGameService` trouve ce fournisseur par le tag du contrat. */
    public function testThePlayGameServiceResolvesItForRiftbound(): void
    {
        /** @var PlayGameService $service */
        $service = self::getContainer()->get(PlayGameService::class);
        $session = $this->playedSession(5);
        $snapshot = $session->getSnapshots()->last();
        \assert($snapshot instanceof GameSnapshot);

        self::assertTrue($service->supports((new Game())->setSlug('riftbound')));
        self::assertFalse($service->supports((new Game())->setSlug('magic')));

        // Le câblage du conteneur : la fabrique y reçoit `PublicHistoryFactory` et `BeliefService` (3.9).
        $terms = $service->playGame($session, $snapshot, 1, ['own_decklist', 'public_information']);
        self::assertNotNull($terms);
        self::assertCount(1, $terms);
        self::assertSame('no_evaluator', $terms['evaluation']->reason);
    }

    private function playGame(): RiftboundPlayGame
    {
        return new RiftboundPlayGame($this->contextFactory());
    }

    private function session(): GameSession
    {
        $session = (new GameSession())->setGame((new Game())->setSlug('riftbound'))->setMode('duel')->setRngSeed(42);
        foreach ([0, 1] as $position) {
            $session->addSeat(
                (new GameSessionSeat())
                    ->setPosition($position)
                    ->setController(SeatController::Cpu)
                    ->setBehaviour('deck_plan')
                    ->setDeck($this->deck($position)),
            );
        }

        return $session;
    }

    private function snapshot(GameSession $session): GameSnapshot
    {
        $snapshot = (new GameSnapshot())
            ->setSequence(0)
            ->setTurnNumber(1)
            ->setPhase('main')
            ->setSchemaVersion('1.106')
            ->setState(['turn' => 1, 'phase' => 'main'])
        ;
        $session->addSnapshot($snapshot);

        return $snapshot;
    }

    private function deck(int $seat): Deck
    {
        $deck = (new Deck())->setName("Seat {$seat}")->setGame((new Game())->setSlug('riftbound'));
        foreach (['main' => 40, 'rune' => 12, 'legend' => 1, 'champion' => 1, 'battlefield' => 3] as $section => $n) {
            $card = (new CardRiftbound())->setName("s{$seat}-{$section}");
            $card->setOriginId("s{$seat}-{$section}");
            $deck->addDeckCard((new DeckCard())->setCard($card)->setQuantity($n)->setSection($section));
        }

        return $deck;
    }
}
