<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Belief;

use App\Plugin\Riftbound\Game\Decision\Belief\PublicFactsReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSessionProjection;
use App\Tests\Plugin\Riftbound\Service\GameSetup\PlayedSessionFixture;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **La Might courante et l'état des runes lus du masque** (task E3/1.1, `PublicFactsReader.php#non-servi`) : un
 * masque qui ne les porte pas rend `null` partout ; un masque qui les porte les rend à l'unité ; et la projection
 * réelle de `PlayedSessionFixture` (Lux contre Garen, graine 38) est lue telle qu'elle est servie aujourd'hui.
 */
final class PublicFactsReaderMightAndRunesTest extends KernelTestCase
{
    use PlayedSessionFixture;

    private const STEPS = 80;

    public function testAMaskWithoutThemReadsNullEverywhere(): void
    {
        $seat = (new PublicFactsReader())->read($this->mask(served: false))->seat(0);

        self::assertSame(['?0.0' => null, 'b1' => null], $seat->unitMight);
        self::assertSame(['?rune.0' => null, 'r2' => null], $seat->runeStates);
        self::assertSame(['?0.0' => 0], $seat->unitBattlefields);
        self::assertNull($seat->mightAt(0));
        self::assertNull($seat->readyRunes());
    }

    public function testAMaskThatServesThemIsReadUnitByUnit(): void
    {
        $facts = (new PublicFactsReader())->read($this->mask(served: true));
        $seat = $facts->seat(0);

        self::assertSame(['u1' => 0, 'b1' => 4], $seat->unitMight);
        self::assertSame(['u1' => 0], $seat->unitBattlefields);
        self::assertSame(['r1' => 'exhausted', 'r2' => 'ready'], $seat->runeStates);
        self::assertSame(0, $seat->mightAt(0));
        self::assertSame(1, $seat->readyRunes());
        // le Gear déployé n'est pas une unité : il n'a pas d'entrée de Might
        self::assertArrayNotHasKey('g1', $seat->unitMight);
        self::assertSame(['ogn-gear'], $seat->deployedGear[0]);
        // l'autre siège n'a rien : des faits vides, pas des inconnues
        self::assertSame([], $facts->seat(1)->unitMight);
        self::assertSame(0, $facts->seat(1)->mightAt(0));
        self::assertSame(0, $facts->seat(1)->readyRunes());
    }

    /**
     * La projection d'aujourd'hui sert déjà `might`, `exhausted` et `instanceId` sur les unités et les runes : la
     * lecture n'y rend aucun `null`, et la Might lue est celle que l'entrée du masque porte, entrée par entrée.
     */
    public function testTheRealProjectionIsReadAsItIsServed(): void
    {
        $session = $this->playedSession(self::STEPS);
        $projection = static::getContainer()->get(RiftboundSessionProjection::class);
        \assert($projection instanceof RiftboundSessionProjection);

        $count = ['base' => 0, 'battlefield' => 0, 'runes' => 0];
        foreach ([50, 75] as $rank) {
            foreach ([0, 1] as $viewer) {
                $mask = $projection->project($session, $this->snapshotAt($session, $rank), $viewer);
                $facts = (new PublicFactsReader())->read($mask);
                foreach ($facts->seatIndexes() as $seat) {
                    $where = sprintf('rank %d, seat %d seen by %d', $rank, $seat, $viewer);
                    $read = $facts->seat($seat);
                    self::assertSame($this->servedMight($mask, $seat), $read->unitMight, $where);
                    self::assertNotContains(null, $read->unitMight, $where);
                    self::assertNotContains(null, $read->runeStates, $where);
                    self::assertSame(\count($read->runes), \count($read->runeStates), $where);
                    self::assertNotNull($read->readyRunes(), $where);
                    $count['base'] += \count($read->unitMight) - \count($read->unitBattlefields);
                    $count['battlefield'] += \count($read->unitBattlefields);
                    $count['runes'] += \count($read->runeStates);
                    foreach (array_keys($facts->battlefields) as $b) {
                        self::assertNotNull($read->mightAt($b), $where);
                    }
                }
            }
        }
        // relevé le 2026-11-10 sur les 2 rangs × 2 regards : 6 unités en Base, 4 à un Battlefield, 30 runes — le
        // test porte sur de vraies entrées des trois sortes, pas sur un masque vide
        self::assertSame(['base' => 6, 'battlefield' => 4, 'runes' => 30], $count);
    }

    /**
     * Ce que le masque porte, relu indépendamment du lecteur.
     *
     * @param array<string, mixed> $mask
     *
     * @return array<string, mixed>
     */
    private function servedMight(array $mask, int $seat): array
    {
        $might = [];
        foreach ($mask['battlefields'] as $battlefield) {
            foreach ($battlefield['units'] as $unit) {
                if ($unit['controller'] === $seat && !\in_array('gear', (array) ($unit['types'] ?? []), true)) {
                    $might[$unit['instanceId']] = $unit['might'];
                }
            }
        }
        foreach ($mask['seats'] as $described) {
            if (($described['index'] ?? null) !== $seat) {
                continue;
            }
            foreach ($described['permanents'] ?? [] as $permanent) {
                if (\in_array('unit', (array) ($permanent['types'] ?? []), true)) {
                    $might[$permanent['instanceId']] = $permanent['might'];
                }
            }
        }

        return $might;
    }

    /** @return array<string, mixed> */
    private function mask(bool $served): array
    {
        $unit = ['cardId' => 'ogn-unit', 'controller' => 0, 'types' => ['unit']];
        $gear = ['cardId' => 'ogn-gear', 'controller' => 0, 'types' => ['gear'], 'instanceId' => 'g1'];
        $base = ['cardId' => 'ogn-base-unit', 'types' => ['unit'], 'instanceId' => 'b1'];
        $runes = [['cardId' => 'ogn-rune'], ['cardId' => 'ogn-rune', 'instanceId' => 'r2']];
        if ($served) {
            $unit += ['instanceId' => 'u1', 'might' => 0];
            $base += ['might' => 4];
            $runes = [
                ['cardId' => 'ogn-rune', 'instanceId' => 'r1', 'exhausted' => true],
                ['cardId' => 'ogn-rune', 'instanceId' => 'r2', 'exhausted' => false],
            ];
        }

        return [
            'turn' => ['n' => 2, 'player' => 0, 'phase' => 'main'],
            'battlefields' => [['card' => ['cardId' => 'ogn-bf1'], 'controller' => 0, 'units' => [$unit, $gear]]],
            'chain' => ['items' => []],
            'seats' => [
                ['index' => 0, 'points' => 0, 'handCount' => 4, 'permanents' => [$base], 'runes' => $runes],
                ['index' => 1, 'points' => 0, 'handCount' => 5],
            ],
        ];
    }
}
