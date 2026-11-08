<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Domain;
use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSessionSeat;
use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SeatController;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Exception\InformationNotChecked;
use App\Plugin\Riftbound\Exception\SeatWithoutDeck;
use App\Plugin\Riftbound\Game\Decision\Belief\Knowledge;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBoxes;
use App\Plugin\Riftbound\Game\Decision\Information\InformationLevel;
use App\Plugin\Riftbound\Game\Decision\Projection\Projection;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckCompositionBuilder;
use App\Plugin\Riftbound\Service\GameSetup\PlayGameContextFactory;
use PHPUnit\Framework\TestCase;

/**
 * La fabrique du contexte `PlayGame` d'un siège, contre la fiche 3.1 — sur une session et un snapshot de
 * fixture, sans base ni `Boardgame`. Chaque siège a des identifiants de cartes préfixés par sa position
 * (`s0-…`, `s1-…`), ce qui permet de chercher une trace de l'adversaire dans tout le graphe du contexte.
 */
final class PlayGameContextFactoryTest extends TestCase
{
    public function testAtLevelTwoTheOpponentDecklistIsTheOtherSeats(): void
    {
        $session = $this->session($this->deck(0), $this->deck(1));
        $boxes = InformationBoxes::fromLevel(InformationLevel::Two, true);

        foreach ([0 => 1, 1 => 0] as $seat => $opponent) {
            $context = $this->factory()->contextFor($session, $this->snapshot($session), $seat, $boxes);

            self::assertSame($seat, $context->seatIndex);
            self::assertSame(["s{$opponent}-main"], array_keys($context->opponentDecklist()->mainCards));
            self::assertSame("s{$opponent}-legend", $context->opponentDecklist()->championLegend?->getOriginId());
            self::assertSame(["s{$seat}-main"], array_keys($context->ownDecklist->mainCards));

            // Le témoin du test de niveau 1 : la même marche, ici, trouve bien le siège d'en face.
            $strings = [];
            $seen = [];
            $this->collectStrings($context, $strings, $seen);
            self::assertContains("s{$opponent}-main", $strings);
        }
    }

    /**
     * Le critère de la fiche : au niveau 1, le contexte ne tient la decklist adverse **sous aucune forme**.
     * Vérifié par réflexion sur tout le graphe d'objets qu'il atteint — propriétés privées comprises — et non
     * par son seul accesseur, qui refuserait aussi bien une decklist présente et masquée.
     */
    public function testAtLevelOneTheContextHoldsNoTraceOfTheOpponentDecklist(): void
    {
        $session = $this->session($this->deck(0), $this->deck(1));
        $context = $this->factory()->contextFor(
            $session,
            $this->snapshot($session),
            0,
            InformationBoxes::fromLevel(InformationLevel::One, true),
        );

        $strings = [];
        $seen = [];
        $this->collectStrings($context, $strings, $seen);

        self::assertContains('s0-main', $strings, 'the walk does reach the own decklist');
        foreach ($strings as $string) {
            self::assertStringStartsNotWith('s1-', $string, 'nothing of seat 1 is held at level 1');
        }

        $property = new \ReflectionProperty($context, 'opponentDecklist');
        self::assertNull($property->getValue($context));
        self::assertFalse($context->knowledge->has(InformationBox::OpponentDecklist));

        $this->expectException(InformationNotChecked::class);
        $context->opponentDecklist();
    }

    /** La réserve est lue mais jamais comptée : `ownDecklist` est la composition que le constructeur rend. */
    public function testTheOwnDecklistIsThePostSubstitutionComposition(): void
    {
        $session = $this->session($this->deck(0), $this->deck(1));
        $context = $this->factory()->contextFor(
            $session,
            $this->snapshot($session),
            0,
            InformationBoxes::fromLevel(InformationLevel::One, true),
        );
        $expected = (new RiftboundDeckCompositionBuilder())->build($this->deck(0));

        $own = $context->ownDecklist;
        self::assertSame(39, $own->mainDeckSize);
        self::assertSame(['s0-main'], array_keys($own->mainCards));
        self::assertSame(['s0-side'], array_keys($own->sideboardCards), 'the sideboard is held, not counted');
        self::assertSame(['calm' => 6, 'fury' => 6], $own->runeSplit);
        self::assertSame('s0-champion', $own->chosenChampion?->getOriginId());
        self::assertSame($expected->mainDeckSize, $own->mainDeckSize);
        self::assertSame($expected->runeDeckSize, $own->runeDeckSize);
        self::assertSame(array_keys($expected->battlefields), array_keys($own->battlefields));
        self::assertEquals(Projection::none(), $context->projection);
        self::assertEquals(Knowledge::empty(), $context->knowledge);
    }

    public function testASeatWithoutADeckIsRefusedByName(): void
    {
        foreach ([[null, $this->deck(1), 0], [$this->deck(0), null, 1]] as [$deckZero, $deckOne, $missing]) {
            $session = $this->session($deckZero, $deckOne);
            try {
                $this->factory()->contextFor(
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
        $this->factory()->contextFor(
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
        $this->factory()->contextFor(
            $session,
            $this->snapshot($session),
            2,
            InformationBoxes::fromLevel(InformationLevel::Two, true),
        );
    }

    private function factory(): PlayGameContextFactory
    {
        return new PlayGameContextFactory(new RiftboundDeckCompositionBuilder());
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

    /** Un snapshot de fixture : la fabrique ne lit que son appartenance à la session (`#sans-boardgame`). */
    private function snapshot(GameSession $session): GameSnapshot
    {
        $snapshot = (new GameSnapshot())
            ->setSequence(3)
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

        $this->add($deck, 'main', 39, "s{$seat}-main", 'fury');
        $this->add($deck, 'rune', 6, "s{$seat}-rune-fury", 'fury');
        $this->add($deck, 'rune', 6, "s{$seat}-rune-calm", 'calm');
        for ($i = 0; $i < 3; $i++) {
            $this->add($deck, 'battlefield', 1, "s{$seat}-field-{$i}");
        }
        $this->add($deck, 'legend', 1, "s{$seat}-legend");
        $this->add($deck, 'champion', 1, "s{$seat}-champion");
        $this->add($deck, 'sideboard', 2, "s{$seat}-side");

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

    /**
     * Toutes les chaînes atteignables depuis `$value`, propriétés privées et collections comprises.
     *
     * @param list<string>     $strings
     * @param array<int, true> $seen
     */
    private function collectStrings(mixed $value, array &$strings, array &$seen): void
    {
        if (\is_string($value)) {
            $strings[] = $value;

            return;
        }

        if ($value instanceof \Traversable) {
            $value = iterator_to_array($value);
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
        for ($class = new \ReflectionClass($value); $class !== false; $class = $class->getParentClass()) {
            foreach ($class->getProperties() as $property) {
                if (!$property->isStatic() && $property->isInitialized($value)) {
                    $this->collectStrings($property->getValue($value), $strings, $seen);
                }
            }
        }
    }
}
