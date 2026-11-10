<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFactsReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundLookahead;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSessionProjection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Task E3/1.2 — les lectures par lieu de l'arbitre (`RiftboundLookahead` `#par-lieu`, la Might du `LayersResolver`
 * sur le plateau) et celles des faits publics (`SeatPublicFacts::mightAt()`, la projection masquée) rendent le même
 * nombre, lieu par lieu, sur la partie de `PlayedSessionFixture` (Lux contre Garen, graine 38).
 */
final class LookaheadBattlefieldReadingsTest extends KernelTestCase
{
    use PlayedSessionFixture;

    private const STEPS = 80;

    public function testTheBoardAndThePublicFactsReadTheSameNumbersAtEachPlace(): void
    {
        $session = $this->playedSession(self::STEPS);
        $lookahead = static::getContainer()->get(RiftboundLookahead::class);
        \assert($lookahead instanceof RiftboundLookahead);
        $projection = static::getContainer()->get(RiftboundSessionProjection::class);
        \assert($projection instanceof RiftboundSessionProjection);

        $placed = 0;
        foreach ([50, 75] as $rank) {
            $snapshot = $this->snapshotAt($session, $rank);
            $board = Boardgame::fromArray($snapshot->getState());
            foreach ([0, 1] as $seat) {
                $facts = (new PublicFactsReader())->read($projection->project($session, $snapshot, $seat));
                $me = $facts->seat($seat);
                $him = $facts->seat(1 - $seat);
                $readings = $lookahead->battlefieldReadings($board, $seat);
                $where = sprintf('rank %d, seat %d', $rank, $seat);

                foreach (array_keys($board->battlefields()) as $b) {
                    $at = $readings->at($b);
                    $mine = $me->mightAt($b);
                    $his = $him->mightAt($b);
                    self::assertNotNull($mine, $where);
                    self::assertNotNull($his, $where);
                    self::assertSame($mine - $his, $at['battlefield_might'], $where);
                    self::assertSame(
                        $this->unitsAt($me->unitBattlefields, $b) - $this->unitsAt($him->unitBattlefields, $b),
                        $at['battlefield_units'],
                        $where,
                    );
                    self::assertSame(
                        \count($me->deployedGear[$b] ?? []) - \count($him->deployedGear[$b] ?? []),
                        $at['battlefield_deployed_gear'],
                        $where,
                    );
                    $placed += \count($me->unitBattlefields);
                }
                self::assertSame(
                    (\count($me->unitMight) - \count($me->unitBattlefields))
                        - (\count($him->unitMight) - \count($him->unitBattlefields)),
                    $readings->baseUnits,
                    $where,
                );
            }
        }
        // la comparaison porte sur de vraies unités à un Battlefield, pas sur des lieux vides
        self::assertGreaterThan(0, $placed);
    }

    /** @param array<string, int> $unitBattlefields */
    private function unitsAt(array $unitBattlefields, int $battlefield): int
    {
        return \count(array_filter($unitBattlefields, static fn (int $at): bool => $at === $battlefield));
    }
}
