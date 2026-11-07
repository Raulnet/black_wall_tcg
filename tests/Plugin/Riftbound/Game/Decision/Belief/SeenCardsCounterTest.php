<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Belief;

use App\Plugin\Riftbound\Game\Decision\Belief\PublicHistory;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicStep;
use App\Plugin\Riftbound\Game\Decision\Belief\SeenCardsCounter;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * Le comptage des cartes adverses vues contre la fiche 2.13 : des projections de fixture à la forme du masque
 * (`RiftboundSessionProjection::payload()` / `seat()`, une carte décrite par `RiftboundHandView::describe()`), le
 * siège 0 regardant, le siège 1 en face.
 */
final class SeenCardsCounterTest extends TestCase
{
    private const SELF = 0;
    private const OPPONENT = 1;

    /** @return array<string, mixed> une carte telle que `RiftboundHandView::describe()` la sert */
    private static function card(string $instanceId, string $cardId, int $position = 0): array
    {
        return [
            'position' => $position,
            'instanceId' => $instanceId,
            'cardId' => $cardId,
            'name' => $cardId,
            'energy' => 2,
            'power' => 0,
            'might' => 3,
            'domains' => ['fury'],
            'types' => ['unit'],
        ];
    }

    /**
     * Un siège à la forme de `seat()` : la main de l'adversaire est `null` dans le vrai masque.
     *
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private static function seat(int $index, array $overrides = []): array
    {
        return [
            'index' => $index,
            'name' => 'Seat '.$index,
            'points' => 0,
            'xp' => 0,
            'conditions' => [],
            'banishment' => [],
            'banishmentCount' => 0,
            'handCount' => 4,
            'mainDeckCount' => 30,
            'runeDeckCount' => 12,
            'trashCount' => 0,
            'trash' => [],
            'hasMulliganed' => true,
            'hand' => self::SELF === $index ? [] : null,
            'legend' => null,
            'champion' => null,
            'recycledRunes' => [],
            'runes' => [],
            'permanents' => [],
            'floating' => [],
            'adds' => [],
            'energy' => 0,
            'powerPool' => [],
            'pockets' => [],
            ...$overrides,
        ];
    }

    /**
     * @param array<string, mixed>       $self
     * @param array<string, mixed>       $opponent
     * @param list<array<string, mixed>> $battlefields
     * @param list<array<string, mixed>> $chainItems
     *
     * @return array<string, mixed>
     */
    private static function projection(
        int $seq,
        array $self = [],
        array $opponent = [],
        array $battlefields = [],
        array $chainItems = [],
    ): array {
        return [
            'seq' => $seq,
            'lifecycle' => 'in_progress',
            'viewerSeat' => self::SELF,
            'turn' => ['n' => 1, 'player' => self::OPPONENT, 'phase' => 'main', 'step' => null],
            'victoryScore' => 8,
            'state' => ['closed' => false, 'showdown' => false],
            'chain' => ['closed' => [] !== $chainItems, 'passes' => 0, 'items' => $chainItems],
            'shown' => [],
            'battlefields' => $battlefields,
            'awaiting' => ['kind' => 'none', 'seat' => null, 'rule' => null],
            'advance' => false,
            'seats' => [self::seat(self::SELF, $self), self::seat(self::OPPONENT, $opponent)],
        ];
    }

    /**
     * @param array<string, mixed> $card
     *
     * @return array<string, mixed>
     */
    private static function chainItem(int $controller, array $card): array
    {
        return [
            'instanceId' => $card['instanceId'],
            'controller' => $controller,
            'kind' => 'card',
            'status' => 'pending',
            'rule' => '354',
            'choices' => [],
            'suspended' => null,
            'card' => $card,
            'source' => null,
        ];
    }

    /** @param list<array<string, mixed>> $projections */
    private static function history(array $projections): PublicHistory
    {
        return new PublicHistory(
            self::SELF,
            array_map(
                static fn (int $rank, array $p): PublicStep => new PublicStep($rank, $p),
                array_keys($projections),
                $projections,
            ),
        );
    }

    /** @return array<string, array{int, ZoneId}> */
    private static function seen(PublicHistory $history): array
    {
        $out = [];
        foreach ((new SeenCardsCounter())->count($history)->of(self::OPPONENT) as $card) {
            $out[$card->cardId] = [$card->count, $card->firstZone];
        }

        return $out;
    }

    public function testACardPlayedThenTrashedCountsOnce(): void
    {
        $bolt = self::card('i-7', 'ogn-001');
        $history = self::history([
            self::projection(0),
            self::projection(1, chainItems: [self::chainItem(self::OPPONENT, $bolt)]),
            self::projection(2, opponent: ['trash' => [$bolt], 'trashCount' => 1]),
        ]);

        self::assertSame(['ogn-001' => [1, ZoneId::Chain]], self::seen($history));
    }

    public function testTwoCopiesCountTwo(): void
    {
        $history = self::history([
            self::projection(0, opponent: ['trash' => [self::card('i-7', 'ogn-001')]]),
            self::projection(1, opponent: ['trash' => [self::card('i-7', 'ogn-001'), self::card('i-9', 'ogn-001', 1)]]),
        ]);

        self::assertSame(['ogn-001' => [2, ZoneId::Trash]], self::seen($history));
    }

    public function testOwnCardsDoNotCount(): void
    {
        $mine = self::card('i-1', 'ogn-050');
        $history = self::history([
            self::projection(0, self: ['hand' => [$mine], 'permanents' => [self::card('i-2', 'ogn-051')]]),
            self::projection(
                1,
                self: ['trash' => [$mine]],
                chainItems: [self::chainItem(self::SELF, self::card('i-3', 'ogn-052'))],
            ),
        ]);

        $seen = (new SeenCardsCounter())->count($history);
        self::assertSame([], $seen->of(self::OPPONENT));
        self::assertSame([self::OPPONENT], $seen->seatIndexes());
    }

    public function testAHiddenCardIsAnExistenceNotACard(): void
    {
        $hidden = ['index' => 0, 'card' => self::card('bf-1', 'ogn-275'), 'controller' => self::OPPONENT,
            'contestedBy' => null, 'units' => [], 'facedown' => ['count' => 1]];
        $revealed = self::card('i-4', 'ogn-120');
        $history = self::history([
            self::projection(0, battlefields: [$hidden]),
            self::projection(1, battlefields: [$hidden]),
            self::projection(2, chainItems: [self::chainItem(self::OPPONENT, $revealed)]),
        ]);

        self::assertSame([], self::seen($history->upTo(1)), 'a count and no identifier is not a card');
        self::assertSame(['ogn-120' => [1, ZoneId::Chain]], self::seen($history), 'once it comes out, it is one card');
    }

    public function testASingleStepHistory(): void
    {
        $history = self::history([self::projection(0, opponent: [
            'legend' => self::card('l-1', 'ogn-299'),
            'champion' => self::card('c-1', 'ogn-030'),
            'runes' => [self::card('r-1', 'ogn-rune'), self::card('r-2', 'ogn-rune', 1)],
        ])]);

        self::assertSame([
            'ogn-299' => [1, ZoneId::LegendZone],
            'ogn-030' => [1, ZoneId::ChampionZone],
            'ogn-rune' => [2, ZoneId::Base],
        ], self::seen($history));
    }

    public function testTheFirstZoneIsTheFirstAppearance(): void
    {
        $unit = self::card('i-5', 'ogn-010') + ['controller' => self::OPPONENT, 'attachments' => []];
        $history = self::history([
            self::projection(0),
            self::projection(1, battlefields: [['index' => 0, 'card' => self::card('bf-1', 'ogn-275'),
                'controller' => null, 'contestedBy' => null, 'units' => [$unit], 'facedown' => ['count' => 0]]]),
            self::projection(2, opponent: ['trash' => [$unit, self::card('i-6', 'ogn-010', 1)]]),
        ]);

        self::assertSame(['ogn-010' => [2, ZoneId::Battlefield]], self::seen($history));
    }

    public function testAnInjectedOpponentHandIsNotRead(): void
    {
        $projection = self::projection(0);
        // Ce que le vrai masque ne produit JAMAIS : la main d'en face, décrite carte à carte.
        $projection['seats'][self::OPPONENT]['hand'] = [self::card('h-1', 'ogn-900'), self::card('h-2', 'ogn-901', 1)];
        $projection['opponentHand'] = [self::card('h-3', 'ogn-902')];

        self::assertSame([], self::seen(self::history([$projection])));
    }

    public function testShownCardsAreSeen(): void
    {
        $projection = self::projection(0);
        $projection['shown'] = [['kind' => 'reveal', 'seat' => self::OPPONENT, 'rule' => '425.1',
            'cards' => [['instanceId' => 'i-8', 'cardId' => 'ogn-077', 'name' => 'x']]]];

        self::assertSame(['ogn-077' => [1, ZoneId::MainDeck]], self::seen(self::history([$projection])));
    }
}
