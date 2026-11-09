<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Belief;

use App\Plugin\Riftbound\Game\Decision\Belief\DrawProbabilities;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFacts;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicTurn;
use App\Plugin\Riftbound\Game\Decision\Belief\SeatPublicFacts;
use App\Plugin\Riftbound\Game\Decision\Belief\SeenCard;
use App\Plugin\Riftbound\Game\Decision\Belief\SeenCards;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * Les objets valeur que la Connaissance porte — `PublicFacts`, `SeenCards`, `DrawProbabilities` : ils portent
 * et refusent ce qui ne tient pas, ils ne calculent rien (fiche 1.12).
 */
final class KnowledgeValuesTest extends TestCase
{
    public function testPublicFactsCarryEachSeatAndTheSharedTable(): void
    {
        $seat = $this->seat(units: [0 => ['ogn-010']], hiddenAt: [1], deployedGear: [0 => ['ogn-020']]);
        $facts = new PublicFacts([0 => $seat], ['ogn-bf1', 'ogn-bf2'], ['ogn-030'], $this->turn(), [0, null]);

        self::assertSame($seat, $facts->seat(0));
        self::assertSame([0], $facts->seatIndexes());
        self::assertSame(['ogn-bf1', 'ogn-bf2'], $facts->battlefields);
        self::assertSame(['ogn-030'], $facts->chain);
        self::assertSame([0, 1], $seat->battlefieldIndexes());
        self::assertSame([0, null], $facts->battlefieldHolders);
        self::assertSame(['number' => 3, 'player' => 1, 'phase' => 'main'], (array) $facts->turn);
        self::assertSame(0, $seat->points);
    }

    /** 190.2.b — un tenant, ou personne, par Battlefield en jeu ; et un tenant est un siège connu. */
    public function testAHolderPerBattlefieldAndOfAKnownSeat(): void
    {
        foreach ([[0], [0 => null, 1 => 1]] as $holders) {
            try {
                new PublicFacts([0 => $this->seat()], ['ogn-bf1', 'ogn-bf2'], [], $this->turn(), $holders);
                self::fail(sprintf('holders %s were accepted', json_encode($holders)));
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    /** 194.4 — jamais moins de zéro point. */
    public function testNegativePointsAreRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('points');

        new SeatPublicFacts(4, 30, 10, [], [], [], [], [], [], [], [], [], 0, -1, [], [], []);
    }

    /** 302 compte à partir de 1, 304 nomme un siège, 314 nomme les phases de l'enum `Phase`. */
    public function testATurnOffTheRulesIsRefused(): void
    {
        foreach (['302' => [0, 0, 'main'], '304' => [1, -1, 'main'], '314' => [1, 0, 'cleanup']] as $rule => $args) {
            try {
                new PublicTurn(...$args);
                self::fail(sprintf('rule %s did not refuse', $rule));
            } catch (\InvalidArgumentException $refused) {
                self::assertStringContainsString((string) $rule, $refused->getMessage());
            }
        }
    }

    private function turn(): PublicTurn
    {
        return new PublicTurn(3, 1, 'main');
    }

    public function testAnUnknownSeatIsRefusedNotEmpty(): void
    {
        $this->expectException(\OutOfBoundsException::class);

        (new PublicFacts([0 => $this->seat()], [], [], $this->turn(), []))->seat(1);
    }

    public function testABattlefieldNotInPlayIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('battlefield 2');

        new PublicFacts([0 => $this->seat(hiddenAt: [2])], ['ogn-bf1', 'ogn-bf2'], [], $this->turn(), [null, null]);
    }

    /** 811.1.b — au plus une carte cachée par Battlefield pour un joueur. */
    public function testTwoHiddenCardsAtOneBattlefieldAreRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('811.1.b');

        $this->seat(hiddenAt: [0, 0]);
    }

    /** 117.1 — jusqu'à deux cartes mises de côté. */
    public function testAMulliganOfThreeCardsIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('117.1');

        new SeatPublicFacts(4, 30, 10, [], [], [], [], [], [], [], [], [], 3, 0, [], [], []);
    }

    public function testANegativeCountIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('handSize');

        new SeatPublicFacts(-1, 30, 10, [], [], [], [], [], [], [], [], [], 0, 0, [], [], []);
    }

    public function testSeenCardsCountAndRefuseAnUncountedSeat(): void
    {
        $seen = new SeenCards([1 => [new SeenCard('ogn-777', 2, ZoneId::Trash)]]);

        self::assertSame(2, $seen->count(1, 'ogn-777'));
        self::assertSame(0, $seen->count(1, 'ogn-778'));
        self::assertSame(ZoneId::Trash, $seen->of(1)[0]->firstZone);
        self::assertSame([1], $seen->seatIndexes());

        $this->expectException(\OutOfBoundsException::class);
        $seen->of(0);
    }

    public function testACardCountedTwiceIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new SeenCards([1 => [new SeenCard('ogn-777', 1, ZoneId::Trash), new SeenCard('ogn-777', 1, ZoneId::Chain)]]);
    }

    public function testASeenCardIsSeenAtLeastOnce(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new SeenCard('ogn-777', 0, ZoneId::Trash);
    }

    public function testADrawProbabilityOffItsScaleIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new DrawProbabilities(['ogn-001' => 1.2]);
    }

    /**
     * @param array<int, list<string>> $units
     * @param list<int>                $hiddenAt
     * @param array<int, list<string>> $deployedGear
     */
    private function seat(array $units = [], array $hiddenAt = [], array $deployedGear = []): SeatPublicFacts
    {
        return new SeatPublicFacts(
            4,
            30,
            10,
            [],
            [],
            [],
            [],
            [],
            [],
            $units,
            $hiddenAt,
            $deployedGear,
            0,
            0,
            [],
            [],
            [],
        );
    }
}
