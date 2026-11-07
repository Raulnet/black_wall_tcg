<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Belief;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;
use App\Plugin\Riftbound\Exception\InvalidPublicHistory;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicHistory;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicStep;
use App\Plugin\Riftbound\Game\Player;
use App\Plugin\Riftbound\Game\Zone;
use PHPUnit\Framework\TestCase;

/**
 * L'historique public d'un siège contre la fiche 1.14 et son ⚖️ D2 : une suite de projections masquées, une par
 * snapshot, dans l'ordre des rangs — et rien qui tienne un plateau ou une session.
 */
final class PublicHistoryTest extends TestCase
{
    /** @param list<int> $ranks */
    private static function history(array $ranks, int $seat = 1): PublicHistory
    {
        return new PublicHistory(
            $seat,
            array_map(static fn (int $rank): PublicStep => new PublicStep($rank, ['turn' => $rank]), $ranks),
        );
    }

    private static function refusal(callable $build): string
    {
        try {
            $build();
        } catch (InvalidPublicHistory $refused) {
            return $refused->refusal;
        }
        self::fail('The public history was not refused.');
    }

    public function testTheOrderOfRanksIsKept(): void
    {
        $history = self::history([0, 2, 5]);

        self::assertSame(1, $history->seatIndex);
        self::assertSame([0, 2, 5], array_map(static fn (PublicStep $s): int => $s->rank, $history->steps));
        self::assertCount(3, $history);
        self::assertSame(3, $history->count());
    }

    public function testAProjectionIsCarriedAsGiven(): void
    {
        $projection = ['seat' => 1, 'opponent' => ['hand' => ['count' => 4]]];

        self::assertSame($projection, (new PublicStep(0, $projection))->projection);
    }

    public function testLastIsTheLatestStep(): void
    {
        $history = self::history([0, 3, 7]);

        self::assertSame(7, $history->last()->rank);
        self::assertSame(['turn' => 7], $history->last()->projection);
    }

    public function testUpToTruncatesInclusivelyAndKeepsTheOrder(): void
    {
        $history = self::history([0, 2, 5, 9]);

        $upTo5 = $history->upTo(5);
        self::assertSame([0, 2, 5], array_map(static fn (PublicStep $s): int => $s->rank, $upTo5->steps));
        self::assertSame(1, $upTo5->seatIndex);
        self::assertSame(5, $upTo5->last()->rank);

        // Un rang entre deux pas garde ce qui le précède ; un rang au-delà du dernier garde tout.
        self::assertSame([0, 2], array_map(static fn (PublicStep $s): int => $s->rank, $history->upTo(4)->steps));
        self::assertCount(4, $history->upTo(100));
        self::assertCount(1, $history->upTo(0));
        // L'historique tronqué est un autre objet : l'original n'a pas bougé.
        self::assertCount(4, $history);
    }

    public function testAnEmptyHistoryIsRefused(): void
    {
        self::assertSame(InvalidPublicHistory::EMPTY, self::refusal(static fn () => new PublicHistory(0, [])));
    }

    public function testTwoStepsOfTheSameRankAreRefused(): void
    {
        self::assertSame(
            InvalidPublicHistory::DUPLICATE_RANK,
            self::refusal(static fn () => self::history([0, 2, 2])),
        );
    }

    public function testDecreasingRanksAreRefused(): void
    {
        self::assertSame(InvalidPublicHistory::OUT_OF_ORDER, self::refusal(static fn () => self::history([0, 4, 3])));
    }

    public function testUpToBeforeTheFirstStepIsRefused(): void
    {
        $history = self::history([3, 4]);

        self::assertSame(InvalidPublicHistory::BEFORE_FIRST, self::refusal(static fn () => $history->upTo(2)));
    }

    public function testANegativeRankIsRefused(): void
    {
        self::assertSame(
            InvalidPublicHistory::NEGATIVE_RANK,
            self::refusal(static fn () => new PublicStep(-1, [])),
        );
    }

    /** L'objet ne connaît que des entiers et des tableaux : aucune signature ne reçoit un plateau ni une session. */
    public function testNoSignatureReceivesABoardOrASession(): void
    {
        $forbidden = [Boardgame::class, Player::class, Zone::class, GameSnapshot::class, GameSession::class];

        foreach ([PublicHistory::class, PublicStep::class] as $class) {
            $reflection = new \ReflectionClass($class);
            foreach ($reflection->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                $types = array_map(
                    static fn (\ReflectionParameter $p): string => (string) $p->getType(),
                    $method->getParameters(),
                );
                $types[] = (string) $method->getReturnType();
                foreach ($types as $type) {
                    foreach ($forbidden as $name) {
                        $where = sprintf('%s::%s', $class, $method->getName());
                        self::assertStringNotContainsString($name, $type, $where);
                    }
                }
            }
            foreach ($reflection->getProperties() as $property) {
                self::assertContains((string) $property->getType(), ['int', 'array'], $property->getName());
            }
        }
    }
}
