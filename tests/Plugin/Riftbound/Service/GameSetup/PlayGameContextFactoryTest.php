<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Core\Session\Entity\SessionStatus;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Exception\InformationNotChecked;
use App\Plugin\Riftbound\Exception\SeatWithoutDeck;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Belief\Knowledge;
use App\Plugin\Riftbound\Game\Decision\Context\PlayGameContext;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Information\InformationLevel;
use App\Plugin\Riftbound\Game\Decision\Projection\Projection;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;
use App\Plugin\Riftbound\Service\GameSetup\PublicHistoryFactory;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * La fabrique du contexte `PlayGame` d'un siège, contre les fiches 3.1 (les decklists, les refus) et 3.9 (la
 * Connaissance). Les tests de la Connaissance jouent une partie persistée (`PlayedSessionFixture`) : la fabrique lit
 * l'historique public du siège en base. Les refus de la 3.1 tombent avant toute lecture et gardent une session de
 * fixture, sans base.
 *
 * **Le critère de la 3.9** : la Connaissance d'un siège ne contient rien que son masque n'ait montré — vérifié en
 * marchant le graphe entier de ses faits publics et de ses cartes vues, propriétés privées comprises, contre les
 * chaînes de TOUS les masques que ce siège a reçus jusqu'au rang.
 */
final class PlayGameContextFactoryTest extends KernelTestCase
{
    use PlayedSessionFixture;

    /** Assez de pas pour que des cartes soient jouées des deux côtés, assez peu pour un test. */
    private const STEPS = 90;

    /** Niveau 1 : les faits publics et les trois hypothèses ; ni cartes vues, ni pioche, ni liste adverse. */
    public function testAtLevelOneTheKnowledgeCarriesThePublicFactsAndTheThreeHypothesesOnly(): void
    {
        $session = $this->playedSession(self::STEPS);
        $snapshot = $this->lastSnapshot($session);
        $boxes = InformationBoxes::fromLevel(InformationLevel::One, true);

        foreach ([0, 1] as $seat) {
            $context = $this->contextFactory()->contextFor($session, $snapshot, $seat, $boxes);
            $knowledge = $context->knowledge;

            self::assertTrue($knowledge->has(InformationBox::PublicInformation));
            self::assertSame([0, 1], $knowledge->publicFacts()->seatIndexes());
            self::assertCount(3, $knowledge->opponentPlans());
            foreach ([InformationBox::SeenCardsCount, InformationBox::DrawProbabilities] as $absent) {
                self::assertFalse($knowledge->has($absent), $absent->value);
            }
            self::assertFalse($knowledge->has(InformationBox::OpponentDecklist));
            self::assertSame($snapshot->getSequence(), $knowledge->trail()?->lastRank);
            self::assertEquals(Projection::none(), $context->projection);
            self::assertNotEquals(Knowledge::empty(), $knowledge);

            // RFT-IA-003 : aucune composition adverse dans tout le graphe du contexte — seule la sienne.
            $compositions = [];
            $this->collect($context, $compositions);
            self::assertCount(1, $compositions, 'the context holds only its own composition');
            self::assertSame($context->ownDecklist, $compositions[0]);
            self::assertNull((new \ReflectionProperty($context, 'opponentDecklist'))->getValue($context));

            // E3/3.2 : Lux et Garen Proving Grounds n'ont ni Playbook ni index — absents, et la classification portée.
            self::assertFalse($context->hasDeckIndex(), 'a deck without a playbook has no deck index');
            self::assertFalse($context->hasPlaybook(), 'Lux / Garen Proving Grounds have no playbook');
            self::assertTrue($context->hasClassification(), 'the classification of the general index is carried');
        }

        $this->expectException(InformationNotChecked::class);
        $this->contextFactory()->contextFor($session, $snapshot, 0, $boxes)->knowledge->seenCards();
    }

    /** Niveau 2 : les cartes vues, la pioche des deux côtés, et la liste adverse — celle de l'autre siège. */
    public function testAtLevelTwoTheKnowledgeCarriesSeenCardsDrawProbabilitiesAndTheOpponentDecklist(): void
    {
        $session = $this->playedSession(self::STEPS);
        $snapshot = $this->lastSnapshot($session);
        $boxes = InformationBoxes::fromLevel(InformationLevel::Two, true);
        $builder = new RiftboundDeckCompositionBuilder();

        foreach ([0 => 1, 1 => 0] as $seat => $opponent) {
            $context = $this->contextFactory()->contextFor($session, $snapshot, $seat, $boxes);
            $knowledge = $context->knowledge;
            $ownDeck = $session->getSeat($seat)?->getDeck();
            $opponentDeck = $session->getSeat($opponent)?->getDeck();
            \assert($ownDeck instanceof Deck && $opponentDeck instanceof Deck);

            foreach ($boxes->ids() as $id) {
                self::assertTrue($knowledge->has(InformationBox::from($id)), $id);
            }
            self::assertEquals($builder->build($ownDeck), $context->ownDecklist);
            self::assertEquals($builder->build($opponentDeck), $context->opponentDecklist());
            self::assertSame($context->opponentDecklist(), $knowledge->opponentDecklist());
            self::assertNotSame([], $knowledge->seenCards()->of($opponent), 'cards of the opponent were seen');
            self::assertCount(\count($context->ownDecklist->mainCards), $knowledge->drawProbabilities()->own());
            self::assertCount(
                \count($context->opponentDecklist()->mainCards),
                $knowledge->drawProbabilities()->opponent(),
            );
            self::assertCount(3, $knowledge->opponentPlans());
        }
    }

    /** Sans `opponent_decklist`, le niveau 2 calcule la pioche de soi seulement, et ne tient pas la liste d'en face. */
    public function testWithoutTheOpponentDecklistBoxNoOpponentDrawIsComputed(): void
    {
        $session = $this->playedSession(self::STEPS);
        $boxes = InformationBoxes::forPlay(
            InformationBox::OwnDecklist,
            InformationBox::PublicInformation,
            InformationBox::SeenCardsCount,
            InformationBox::DrawProbabilities,
        );

        $knowledge = $this->contextFactory()->contextFor($session, $this->lastSnapshot($session), 0, $boxes)->knowledge;

        self::assertFalse($knowledge->has(InformationBox::OpponentDecklist));
        self::assertFalse($knowledge->drawProbabilities()->hasOpponent());
        self::assertNotSame([], $knowledge->drawProbabilities()->own());
    }

    /** L'historique s'arrête au rang du snapshot demandé, pas au dernier : la Connaissance est son recalcul. */
    public function testTheKnowledgeIsTheRebuildOfTheSeatsHistoryUpToTheSnapshotsRank(): void
    {
        $session = $this->playedSession(self::STEPS);
        $last = $this->lastSnapshot($session)->getSequence();
        $rank = intdiv($last, 2);
        $histories = static::getContainer()->get(PublicHistoryFactory::class);
        \assert($histories instanceof PublicHistoryFactory);
        $boxes = InformationBoxes::fromLevel(InformationLevel::Two, true);

        foreach ([0, 1] as $seat) {
            $context = $this->contextFactory()->contextFor($session, $this->snapshotAt($session, $rank), $seat, $boxes);
            $expected = $this->beliefService()->rebuild(
                $histories->forSeat($session, $seat, $rank),
                $boxes,
                $context->ownDecklist,
                $context->opponentDecklist(),
            );

            self::assertSame($rank, $context->knowledge->trail()?->lastRank);
            self::assertEquals($expected, $context->knowledge);
            self::assertNotEquals(
                $this->contextFactory()->contextFor($session, $this->lastSnapshot($session), $seat, $boxes)->knowledge,
                $context->knowledge,
                'a later rank is a different knowledge',
            );
        }
    }

    /**
     * **Le contexte d'un siège et celui de l'autre ne partagent aucune information non publique** : au même rang,
     * les faits publics et les cartes vues d'un siège ne portent aucune chaîne que ses masques ne lui ont pas
     * montrée — en particulier ni une instance de la main d'en face, ni une carte de cette main qu'il n'a jamais vue.
     */
    public function testTheTwoSeatsShareNoNonPublicInformation(): void
    {
        $session = $this->playedSession(self::STEPS);
        $snapshot = $this->lastSnapshot($session);
        $boxes = InformationBoxes::fromLevel(InformationLevel::Two, true);
        $histories = static::getContainer()->get(PublicHistoryFactory::class);
        \assert($histories instanceof PublicHistoryFactory);
        $hiddenCards = 0;

        foreach ([0 => 1, 1 => 0] as $seat => $other) {
            $knowledge = $this->contextFactory()->contextFor($session, $snapshot, $seat, $boxes)->knowledge;
            $held = [];
            $this->collectStrings([$knowledge->publicFacts(), $knowledge->seenCards()], $held);
            $shown = [];
            foreach ($histories->forSeat($session, $seat, $snapshot->getSequence())->steps as $step) {
                $this->collectStrings($step->projection, $shown);
            }

            self::assertSame([], array_values(array_diff($held, $shown)), "seat {$seat} holds only what it was shown");

            $hand = $this->hand($snapshot, $other);
            self::assertNotSame([], $hand, "seat {$other} has a hand");
            foreach ($hand as $instanceId => $cardId) {
                self::assertNotContains($instanceId, $held, "seat {$seat} holds no instance of seat {$other}'s hand");
                if (!\in_array($cardId, $shown, true)) {
                    ++$hiddenCards;
                    self::assertNotContains($cardId, $held, "seat {$seat} never saw {$cardId}");
                }
            }
        }

        self::assertGreaterThan(0, $hiddenCards, 'at least one card in hand was never shown to the other seat');
    }

    /**
     * Un Main Deck vide (`#deck-vide`) : `draw_probabilities` lève le refus nommé du calculateur (2.14), et les
     * cases du niveau 1 se servent sur ce même rang.
     */
    public function testAnEmptyMainDeckRefusesTheDrawProbabilitiesAndServesLevelOne(): void
    {
        $session = $this->sessionOverEmptyDecks();
        $snapshot = $this->lastSnapshot($session);

        $knowledge = $this->contextFactory()
            ->contextFor($session, $snapshot, 0, InformationBoxes::fromLevel(InformationLevel::One, true))
            ->knowledge;
        self::assertSame(0, $knowledge->publicFacts()->seat(0)->mainDeckSize);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('A draw probability needs a deck to draw from: deck size 0.');
        $this->contextFactory()
            ->contextFor($session, $snapshot, 0, InformationBoxes::fromLevel(InformationLevel::Two, true));
    }

    public function testASeatWithoutADeckIsRefusedByName(): void
    {
        foreach ([[null, $this->deck(1), 0], [$this->deck(0), null, 1]] as [$deckZero, $deckOne, $missing]) {
            $session = $this->session($deckZero, $deckOne);
            try {
                $this->contextFactory()->contextFor(
                    $session,
                    $this->snapshot($session),
                    0,
                    InformationBoxes::fromLevel(InformationLevel::One, true),
                );
                self::fail("seat {$missing} has no deck");
            } catch (SeatWithoutDeck $e) {
                self::assertSame($missing, $e->position);
                self::assertStringContainsString("Seat {$missing}", $e->getMessage());
            }
        }
    }

    public function testASnapshotOfAnotherSessionIsRefused(): void
    {
        $session = $this->session($this->deck(0), $this->deck(1));
        $other = $this->session($this->deck(0), $this->deck(1));

        $this->expectException(\InvalidArgumentException::class);
        $this->contextFactory()->contextFor(
            $session,
            $this->snapshot($other),
            0,
            InformationBoxes::fromLevel(InformationLevel::One, true),
        );
    }

    public function testASeatOutsideTheDuelIsRefused(): void
    {
        $session = $this->session($this->deck(0), $this->deck(1));

        $this->expectException(\InvalidArgumentException::class);
        $this->contextFactory()->contextFor(
            $session,
            $this->snapshot($session),
            2,
            InformationBoxes::fromLevel(InformationLevel::Two, true),
        );
    }

    private function lastSnapshot(GameSession $session): GameSnapshot
    {
        $last = null;
        foreach ($session->getSnapshots() as $snapshot) {
            if ($last === null || $snapshot->getSequence() > $last->getSequence()) {
                $last = $snapshot;
            }
        }
        \assert($last instanceof GameSnapshot);

        return $last;
    }

    /**
     * La main d'un siège, lue dans l'état COMPLET du snapshot — ce que le test sait et que la fabrique ne lit pas.
     *
     * @return array<string, string> instance → carte
     */
    private function hand(GameSnapshot $snapshot, int $seat): array
    {
        $cards = $snapshot->getState()['players'][$seat]['hand']['cards'] ?? [];
        \assert(\is_array($cards));
        $hand = [];
        foreach ($cards as $card) {
            \assert(\is_array($card));
            $hand[(string) $card['instanceId']] = (string) $card['cardId'];
        }

        return $hand;
    }

    /** Les decks importés, sur un plateau dont aucun deck n'a de carte : un seul snapshot, Main Decks vides. */
    private function sessionOverEmptyDecks(): GameSession
    {
        $game = $this->riftboundGame();
        $decks = $this->importedDecks($game);
        $session = (new GameSession())->setGame($game)->setMode('1v1_duel')->setRngSeed(4242)
            ->setStatus(SessionStatus::Setup);
        foreach ([0, 1] as $position) {
            $session->addSeat((new GameSessionSeat())->setPosition($position)->setController(SeatController::Cpu)
                ->setBehaviour('deck_plan')->setDeck($decks[$position]));
        }
        $board = Boardgame::newDuel('m-context-empty-deck', 'Seat zero', 'Seat one', rngSeed: 4242);
        /** @var array<string, mixed> $state */
        $state = json_decode(json_encode($board, \JSON_THROW_ON_ERROR), true, 512, \JSON_THROW_ON_ERROR);
        $session->addSnapshot((new GameSnapshot())->setSequence(0)->setState($state)
            ->setSchemaVersion(Boardgame::SCHEMA_VERSION)->setTurnNumber($board->turnNumber())
            ->setPhase($board->currentPhase()->value));

        $entityManager = $this->fixtureEntityManager();
        $entityManager->persist($session);
        foreach ($session->getSeats() as $seat) {
            $entityManager->persist($seat);
        }
        foreach ($session->getSnapshots() as $snapshot) {
            $entityManager->persist($snapshot);
        }
        $entityManager->flush();

        return $session;
    }

    private function session(?Deck $zero, ?Deck $one): GameSession
    {
        $session = (new GameSession())->setGame((new Game())->setSlug('riftbound'))->setMode('duel')->setRngSeed(42);
        foreach ([0 => $zero, 1 => $one] as $position => $deck) {
            $session->addSeat(
                (new GameSessionSeat())
                    ->setPosition($position)
                    ->setController(SeatController::Cpu)
                    ->setBehaviour('deck_plan')
                    ->setDeck($deck),
            );
        }

        return $session;
    }

    /** Un snapshot de fixture : les refus de la 3.1 tombent avant toute lecture de l'historique. */
    private function snapshot(GameSession $session): GameSnapshot
    {
        $snapshot = (new GameSnapshot())
            ->setSequence(3)
            ->setTurnNumber(1)
            ->setPhase('main')
            ->setSchemaVersion(Boardgame::SCHEMA_VERSION)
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

    /**
     * Toutes les compositions atteignables depuis `$value`, propriétés privées comprises.
     *
     * @param list<RiftboundDeckComposition> $found
     * @param array<int, true>               $seen
     */
    private function collect(mixed $value, array &$found, array &$seen = []): void
    {
        if (\is_array($value)) {
            foreach ($value as $item) {
                $this->collect($item, $found, $seen);
            }

            return;
        }
        if (!\is_object($value) || $value instanceof \UnitEnum || isset($seen[spl_object_id($value)])) {
            return;
        }
        $seen[spl_object_id($value)] = true;
        if ($value instanceof RiftboundDeckComposition) {
            $found[] = $value;

            return;
        }
        if ($value instanceof PlayGameContext || str_starts_with($value::class, 'App\\Plugin\\Riftbound\\Game\\')) {
            foreach ($this->properties($value) as $property) {
                $this->collect($property, $found, $seen);
            }
        }
    }

    /**
     * Toutes les chaînes atteignables depuis `$value` — clefs de tableau, valeurs, propriétés privées. Un enum est
     * du vocabulaire du plugin (la zone où une carte a été vue, `ZoneId`), pas une information : il n'est pas relevé.
     *
     * @param list<string>     $strings
     * @param array<int, true> $seen
     */
    private function collectStrings(mixed $value, array &$strings, array &$seen = []): void
    {
        if (\is_string($value)) {
            $strings[] = $value;

            return;
        }
        if (\is_array($value)) {
            foreach ($value as $key => $item) {
                if (\is_string($key)) {
                    $strings[] = $key;
                }
                $this->collectStrings($item, $strings, $seen);
            }

            return;
        }
        if (!\is_object($value) || $value instanceof \UnitEnum || isset($seen[spl_object_id($value)])) {
            return;
        }
        $seen[spl_object_id($value)] = true;
        foreach ($this->properties($value) as $property) {
            $this->collectStrings($property, $strings, $seen);
        }
    }

    /** @return list<mixed> */
    private function properties(object $value): array
    {
        $values = [];
        for ($class = new \ReflectionClass($value); $class !== false; $class = $class->getParentClass()) {
            foreach ($class->getProperties() as $property) {
                if (!$property->isStatic() && $property->isInitialized($value)) {
                    $values[] = $property->getValue($value);
                }
            }
        }

        return $values;
    }
}
