<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\Analysis;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Domain;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Exception\InformationBoxesException;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Information\InformationLevel;
use App\Plugin\Riftbound\Service\Analysis\AnalyseGameContextFactory;
use App\Tests\Plugin\Riftbound\Service\GameSetup\PlayedSessionFixture;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Le contexte d'analyse contre la fiche 3.3 : il tient l'état complet restauré du snapshot, et sa vue de siège est
 * celle que la 3.1 construit — égale, siège par siège et niveau par niveau, ce qui prouve la composition. Depuis la
 * 3.9 la vue de siège porte la Connaissance, lue dans l'historique public persisté : ce test-là joue une partie
 * (`PlayedSessionFixture`) ; les autres ne lisent aucun historique et gardent une session de fixture.
 */
final class AnalyseGameContextTest extends KernelTestCase
{
    use PlayedSessionFixture;

    public function testForSeatIsTheContextThePlayPathBuilds(): void
    {
        $session = $this->playedSession(20);
        $snapshot = $session->getSnapshots()->last();
        \assert($snapshot instanceof GameSnapshot);
        $analyse = $this->factory()->contextFor($session, $snapshot);

        foreach ([InformationLevel::One, InformationLevel::Two] as $level) {
            $boxes = InformationBoxes::fromLevel($level, true);
            foreach ([0, 1] as $seat) {
                $expected = $this->contextFactory()->contextFor($session, $snapshot, $seat, $boxes);

                self::assertEquals($expected, $analyse->forSeat($seat, $boxes), "seat {$seat}, {$level->name}");
            }
        }
    }

    /** L'état complet est celui du snapshot, graine comprise : la restauration ne perd rien. */
    public function testTheContextHoldsTheRestoredBoard(): void
    {
        $board = $this->board();
        $session = $this->session();
        $snapshot = $this->snapshot($session, $board);

        $analyse = $this->factory()->contextFor($session, $snapshot);

        self::assertSame($snapshot->getState(), $this->state($analyse->board));
        self::assertSame(42, $analyse->board->jsonSerialize()['rngSeed']);
        self::assertSame($session, $analyse->session);
        self::assertSame($snapshot, $analyse->snapshot);
    }

    /** `forSeat()` rend un contexte de jeu : `full_state` y est refusée, même validée par le chemin d'analyse. */
    public function testForSeatRefusesFullState(): void
    {
        $session = $this->session();
        $analyse = $this->factory()->contextFor($session, $this->snapshot($session, $this->board()));

        $this->expectException(InformationBoxesException::class);
        $this->expectExceptionMessageMatches('/full_state/');
        $analyse->forSeat(0, InformationBoxes::fromLevel(InformationLevel::Three, false));
    }

    public function testASnapshotOfAnotherSessionIsRefusedBeforeRestoring(): void
    {
        $other = $this->session();

        $this->expectException(\InvalidArgumentException::class);
        $this->factory()->contextFor($this->session(), $this->snapshot($other, $this->board()));
    }

    private function factory(): AnalyseGameContextFactory
    {
        return new AnalyseGameContextFactory($this->contextFactory());
    }

    private function board(): Boardgame
    {
        return Boardgame::newDuel('m-3-3', 'Alice', 'Bo', rngSeed: 42, firstPlayerIndex: 0);
    }

    /** @return array<string, mixed> */
    private function state(Boardgame $board): array
    {
        /** @var array<string, mixed> $state */
        $state = json_decode(json_encode($board, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);

        return $state;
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

    private function snapshot(GameSession $session, Boardgame $board): GameSnapshot
    {
        $snapshot = (new GameSnapshot())
            ->setSequence(0)
            ->setTurnNumber(0)
            ->setPhase('setup')
            ->setSchemaVersion(Boardgame::SCHEMA_VERSION)
            ->setState($this->state($board))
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
