<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Belief;

use App\Plugin\Riftbound\Exception\InvalidPublicHistory;
use App\Plugin\Riftbound\Game\Decision\Belief\PublicFactsReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSessionProjection;
use App\Tests\Plugin\Riftbound\Service\GameSetup\PlayedSessionFixture;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Le tour, le score et le tenant lus du masque** (task E2/1.6.1) — sur la projection réelle de la partie de
 * `PlayedSessionFixture` (Lux contre Garen, graine 38), à deux rangs entre lesquels les trois ont changé :
 *
 * | Rang | Tour | Turn Player | Phase | Points 0-1 | Tenants |
 * |---|---|---|---|---|---|
 * | 50 | 3 | 0 | `main` | 1-0 | `[0, null]` |
 * | 75 | 4 | 1 | `main` | 1-1 | `[1, null]` |
 *
 * Les deux sièges lisent les mêmes faits : le tour, les points et le contrôle d'un Battlefield sont servis à l'un
 * comme à l'autre. Puis les deux refus du lecteur (`PublicFactsReader.php#refus`).
 */
final class PublicFactsReaderTest extends KernelTestCase
{
    use PlayedSessionFixture;

    private const STEPS = 80;

    public function testTheTurnThePointsAndTheHoldersAreReadFromTheMaskAtTwoRanks(): void
    {
        $session = $this->playedSession(self::STEPS);
        $projection = static::getContainer()->get(RiftboundSessionProjection::class);
        \assert($projection instanceof RiftboundSessionProjection);

        $expected = [
            50 => [['number' => 3, 'player' => 0, 'phase' => 'main'], [1, 0], [0, null]],
            75 => [['number' => 4, 'player' => 1, 'phase' => 'main'], [1, 1], [1, null]],
        ];
        foreach ($expected as $rank => [$turn, $points, $holders]) {
            foreach ([0, 1] as $seat) {
                $facts = (new PublicFactsReader())->read(
                    $projection->project($session, $this->snapshotAt($session, $rank), $seat),
                );
                $where = sprintf('rank %d, seen by seat %d', $rank, $seat);
                self::assertSame($turn, (array) $facts->turn, $where);
                self::assertSame($points, [$facts->seat(0)->points, $facts->seat(1)->points], $where);
                self::assertSame($holders, $facts->battlefieldHolders, $where);
            }
        }
    }

    public function testAMaskWithoutTurnIsRefused(): void
    {
        $mask = $this->mask();
        unset($mask['turn']);

        $this->assertRefused($mask, InvalidPublicHistory::MISSING_TURN);
    }

    public function testASeatWithoutPointsIsRefused(): void
    {
        $mask = $this->mask();
        unset($mask['seats'][1]['points']);

        $this->assertRefused($mask, InvalidPublicHistory::MISSING_POINTS);
    }

    public function testTheHandWrittenMaskIsReadWhole(): void
    {
        $facts = (new PublicFactsReader())->read($this->mask());

        self::assertSame([null], $facts->battlefieldHolders);
        self::assertSame(2, $facts->seat(1)->points);
    }

    /** @param array<string, mixed> $mask */
    private function assertRefused(array $mask, string $refusal): void
    {
        try {
            (new PublicFactsReader())->read($mask);
            self::fail(sprintf('the mask was read without being refused (%s)', $refusal));
        } catch (InvalidPublicHistory $refused) {
            self::assertSame($refusal, $refused->refusal);
        }
    }

    /** @return array<string, mixed> */
    private function mask(): array
    {
        return [
            'turn' => ['n' => 2, 'player' => 1, 'phase' => 'beginning'],
            'battlefields' => [['card' => ['cardId' => 'ogn-bf1'], 'controller' => null, 'units' => []]],
            'chain' => ['items' => []],
            'seats' => [
                ['index' => 0, 'points' => 0, 'handCount' => 4, 'mainDeckCount' => 30, 'runeDeckCount' => 10],
                ['index' => 1, 'points' => 2, 'handCount' => 5, 'mainDeckCount' => 29, 'runeDeckCount' => 10],
            ],
        ];
    }
}
