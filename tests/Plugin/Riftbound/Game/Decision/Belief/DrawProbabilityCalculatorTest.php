<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Belief;

use App\Core\Math\Hypergeometric;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Decision\Belief\DrawProbabilities;
use App\Plugin\Riftbound\Game\Decision\Belief\DrawProbabilityCalculator;
use App\Plugin\Riftbound\Game\Decision\Belief\SeenCard;
use App\Plugin\Riftbound\Game\Decision\Belief\SeenCards;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;
use PHPUnit\Framework\TestCase;

/**
 * Les probabilités de pioche contre la fiche 2.14. Chaque valeur attendue est écrite À LA MAIN comme un quotient de
 * coefficients binomiaux — `1 − C(N − K, n) / C(N, n)` —, jamais recopiée d'une sortie de `Hypergeometric`.
 */
final class DrawProbabilityCalculatorTest extends TestCase
{
    private const DELTA = 1e-12;
    private const OPPONENT = 1;

    private DrawProbabilityCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new DrawProbabilityCalculator(new Hypergeometric());
    }

    public function testFourCopiesInFortyOneDraw(): void
    {
        $probabilities = $this->calculator->forSeat($this->forty(), [], 40, 1);

        // 1 − C(36,1)/C(40,1) = 1 − 36/40
        self::assertEqualsWithDelta(1 - 36 / 40, $probabilities->own()['card-a'], self::DELTA);
        self::assertEqualsWithDelta(0.1, $probabilities->own()['card-a'], self::DELTA);
        self::assertFalse($probabilities->hasOpponent());
    }

    public function testFourCopiesInFortyTwoDraws(): void
    {
        $probabilities = $this->calculator->forSeat($this->forty(), [], 40, 2);

        // 1 − C(36,2)/C(40,2) = 1 − 630/780 = 5/26
        self::assertEqualsWithDelta(5 / 26, $probabilities->own()['card-a'], self::DELTA);
    }

    public function testEveryCopyOutOfTheDeckIsZero(): void
    {
        $probabilities = $this->calculator->forSeat($this->forty(), ['card-a' => 4], 36, 1);

        self::assertSame(0.0, $probabilities->own()['card-a']);
        // l'autre carte, 4 copies sur un deck de 36 : 1 − 32/36
        self::assertEqualsWithDelta(1 - 32 / 36, $probabilities->own()['card-b'], self::DELTA);
    }

    public function testTheDeckShrinksWithTheCardsOutOfIt(): void
    {
        $probabilities = $this->calculator->forSeat($this->forty(), ['card-a' => 2, 'card-b' => 1], 30, 1);

        // card-a : 2 restantes sur 30 → 1 − 28/30 ; card-b : 3 sur 30 → 1 − 27/30
        self::assertEqualsWithDelta(1 - 28 / 30, $probabilities->own()['card-a'], self::DELTA);
        self::assertEqualsWithDelta(1 - 27 / 30, $probabilities->own()['card-b'], self::DELTA);
    }

    public function testWantedIsBoundedByThePopulation(): void
    {
        // 4 copies déclarées, aucune sortie, mais un deck de 3 : wanted = 3 → toute pioche en tient une
        $probabilities = $this->calculator->forSeat($this->forty(), [], 3, 1);

        self::assertSame(1.0, $probabilities->own()['card-a']);
    }

    public function testTheOpponentFromItsSeenCards(): void
    {
        $own = $this->calculator->forSeat($this->forty(), [], 40, 1);
        $seen = new SeenCards([self::OPPONENT => [
            new SeenCard('card-a', 1, ZoneId::Trash),
            new SeenCard('legend', 1, ZoneId::LegendZone),
        ]]);

        $probabilities = $this->calculator->forOpponent($own, $this->forty(), $seen, self::OPPONENT, 35, 1);

        self::assertSame($own->own(), $probabilities->own());
        // card-a : 3 restantes sur 35 → 1 − 32/35 ; card-b, jamais vue : 4 sur 35 → 1 − 31/35
        self::assertEqualsWithDelta(1 - 32 / 35, $probabilities->opponent()['card-a'], self::DELTA);
        self::assertEqualsWithDelta(1 - 31 / 35, $probabilities->opponent()['card-b'], self::DELTA);
        self::assertArrayNotHasKey('legend', $probabilities->opponent());
    }

    public function testTheChosenChampionSeenInItsZoneNeverLeftTheDeck(): void
    {
        $decklist = $this->withChampion();
        $own = new DrawProbabilities([]);

        $setAside = new SeenCards([self::OPPONENT => [new SeenCard('champ', 1, ZoneId::ChampionZone)]]);
        $probabilities = $this->calculator->forOpponent($own, $decklist, $setAside, self::OPPONENT, 38, 1);
        // les 2 copies du deck principal restent : 1 − 36/38
        self::assertEqualsWithDelta(1 - 36 / 38, $probabilities->opponent()['champ'], self::DELTA);

        $all = new SeenCards([self::OPPONENT => [new SeenCard('champ', 3, ZoneId::ChampionZone)]]);
        $probabilities = $this->calculator->forOpponent($own, $decklist, $all, self::OPPONENT, 36, 1);
        self::assertSame(0.0, $probabilities->opponent()['champ']);
    }

    public function testAnEmptyDeckIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('deck size 0');

        $this->calculator->forSeat($this->forty(), [], 0, 1);
    }

    public function testDrawingPastTheDeckIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Cannot draw 41 cards from a deck of 40.');

        $this->calculator->forSeat($this->forty(), [], 40, 41);
    }

    public function testMoreCopiesSeenThanDeclaredIsRefusedByName(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Card "card-a" left the deck 5 times but the list declares 4 copies');

        $this->calculator->forSeat($this->forty(), ['card-a' => 5], 35, 1);
    }

    public function testAnOpponentListContradictedByWhatWasSeenIsRefused(): void
    {
        $seen = new SeenCards([self::OPPONENT => [new SeenCard('card-b', 5, ZoneId::Trash)]]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Card "card-b" left the deck 5 times');

        $this->calculator->forOpponent(new DrawProbabilities([]), $this->forty(), $seen, self::OPPONENT, 35, 1);
    }

    public function testRunesAreNotComputed(): void
    {
        $probabilities = $this->calculator->forSeat($this->forty(), [], 40, 1);

        self::assertSame(['card-a', 'card-b'], array_keys($probabilities->own()));
    }

    /** Deux cartes à 4 copies, 32 autres non suivies, et un deck de runes qui n'est pas pioché. */
    private function forty(): RiftboundDeckComposition
    {
        return new RiftboundDeckComposition(
            mainCards: [
                'card-a' => ['card' => self::card('card-a'), 'quantity' => 4],
                'card-b' => ['card' => self::card('card-b'), 'quantity' => 4],
            ],
            mainDeckSize: 40,
            runeSplit: ['fury' => 12],
            runeDeckSize: 12,
            runeCards: ['rune-fury' => ['card' => self::card('rune-fury'), 'quantity' => 12]],
        );
    }

    private function withChampion(): RiftboundDeckComposition
    {
        return new RiftboundDeckComposition(
            mainCards: ['champ' => ['card' => self::card('champ'), 'quantity' => 2]],
            mainDeckSize: 39,
            runeSplit: ['fury' => 12],
            runeDeckSize: 12,
            chosenChampion: self::card('champ'),
        );
    }

    private static function card(string $originId): CardRiftbound
    {
        $card = new CardRiftbound();
        $card->setName($originId)->setOriginId($originId);

        return $card;
    }
}
