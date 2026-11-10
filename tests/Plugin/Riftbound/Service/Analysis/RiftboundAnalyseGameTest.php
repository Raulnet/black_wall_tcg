<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\Analysis;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Evaluation\AnalyseGameService;
use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use App\Core\Game\Entity\Domain;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Service\Analysis\AnalyseGameContextFactory;
use App\Plugin\Riftbound\Service\Analysis\RiftboundAnalyseGame;
use App\Plugin\Riftbound\Service\GameSetup\PlayGameContextFactory;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Le contexte d'analyse Riftbound contre la fiche 3.4 : un seul terme, l'aveu `no_evaluator` ; le contexte est
 * construit par la 3.3, donc ses refus jouent ; et le conteneur le livre à {@see AnalyseGameService} pour le jeu
 * `riftbound`.
 */
final class RiftboundAnalyseGameTest extends KernelTestCase
{
    public function testItAnswersExactlyTheNoEvaluatorTerm(): void
    {
        $session = $this->session();
        $terms = $this->analyseGame()->analyseGame($session, $this->snapshot($session));

        self::assertSame(['evaluation'], array_keys($terms));
        self::assertEquals(Term::unavailable('evaluation', 'no_evaluator'), $terms['evaluation']);
        self::assertSame(TermStatus::Unavailable, $terms['evaluation']->status);
    }

    /** Le contexte de la 3.3 est construit, donc ses refus jouent : un snapshot d'une autre session est refusé. */
    public function testASnapshotOfAnotherSessionIsRefused(): void
    {
        $other = $this->session();

        $this->expectException(\InvalidArgumentException::class);
        $this->analyseGame()->analyseGame($this->session(), $this->snapshot($other));
    }

    public function testItSupportsOnlyItsOwnGame(): void
    {
        self::assertTrue($this->analyseGame()->supports((new Game())->setSlug('riftbound')));
        self::assertFalse($this->analyseGame()->supports((new Game())->setSlug('magic')));
    }

    /** Le test de conteneur : `AnalyseGameService` trouve ce fournisseur par le tag du contrat. */
    public function testTheAnalyseGameServiceResolvesItForRiftbound(): void
    {
        self::bootKernel();
        /** @var AnalyseGameService $service */
        $service = self::getContainer()->get(AnalyseGameService::class);
        $session = $this->session();

        self::assertTrue($service->supports((new Game())->setSlug('riftbound')));
        self::assertFalse($service->supports((new Game())->setSlug('magic')));

        $terms = $service->analyseGame($session, $this->snapshot($session));
        self::assertNotNull($terms);
        self::assertCount(1, $terms);
        self::assertSame('no_evaluator', $terms['evaluation']->reason);
    }

    private function analyseGame(): RiftboundAnalyseGame
    {
        // Depuis la 3.9 la fabrique de vue de siège lit l'historique en base : celle du conteneur. Aucun test ici
        // n'ouvre de vue de siège, le terme rendu n'en dépend pas.
        $seatContexts = static::getContainer()->get(PlayGameContextFactory::class);
        \assert($seatContexts instanceof PlayGameContextFactory);

        return new RiftboundAnalyseGame(new AnalyseGameContextFactory($seatContexts));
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
        $board = Boardgame::newDuel('m-3-4', 'Alice', 'Bo', rngSeed: 42, firstPlayerIndex: 0);
        /** @var array<string, mixed> $state */
        $state = json_decode(json_encode($board, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);

        $snapshot = (new GameSnapshot())
            ->setSequence(0)
            ->setTurnNumber(0)
            ->setPhase('setup')
            ->setSchemaVersion(Boardgame::SCHEMA_VERSION)
            ->setState($state)
        ;
        $session->addSnapshot($snapshot);

        return $snapshot;
    }

    private function deck(int $seat): Deck
    {
        $deck = (new Deck())->setName("Seat {$seat}")->setGame((new Game())->setSlug('riftbound'));

        $this->add($deck, 'main', 40, "s{$seat}-main", 'fury');
        $this->add($deck, 'rune', 12, "s{$seat}-rune", 'fury');
        for ($i = 0; $i < 3; $i++) {
            $this->add($deck, 'battlefield', 1, "s{$seat}-field-{$i}");
        }
        $this->add($deck, 'legend', 1, "s{$seat}-legend");

        return $deck;
    }

    private function add(Deck $deck, string $section, int $quantity, string $originId, ?string $domain = null): void
    {
        $card = (new CardRiftbound())->setName($originId);
        $card->setOriginId($originId);
        if ($domain !== null) {
            $card->addDomain((new Domain())->setOriginId($domain)->setName(ucfirst($domain)));
        }

        $deck->addDeckCard((new DeckCard())->setCard($card)->setQuantity($quantity)->setSection($section));
    }
}
