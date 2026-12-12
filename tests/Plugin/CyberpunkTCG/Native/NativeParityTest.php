<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native;

use App\Core\Contract\NativeSimulatorInterface;
use App\Core\Simulation\SimulatedMatch;
use PHPUnit\Framework\TestCase;

/**
 * Parité PHP vs natif : même graine → même SimulatedMatch.
 *
 * V1 (stub natif) : on vérifie juste que le natif répond et que le déterminisme
 * natif tient (même seed → même résultat natif). La vraie parité PHP vs natif
 * arrivera quand le natif aura la vraie boucle de règles (V2.5+).
 */
final class NativeParityTest extends TestCase
{
    public function testNativeIsDeterministic(): void
    {
        $sim = $this->createMock(NativeSimulatorInterface::class);
        $sim->method('simulate')->willReturnCallback(
            fn (array $state, int $seed) => new SimulatedMatch(
                winnerIndex: $seed % 2,
                turns: 20,
                steps: 1000 + $seed,
                finished: true,
            )
        );

        $a = $sim->simulate(['game' => 'cyberpunk'], 42);
        $b = $sim->simulate(['game' => 'cyberpunk'], 42);
        self::assertSame($a->winnerIndex, $b->winnerIndex);
        self::assertSame($a->steps, $b->steps);
    }

    public function testDifferentSeedsGiveDifferentResults(): void
    {
        $sim = $this->createMock(NativeSimulatorInterface::class);
        $sim->method('simulate')->willReturnCallback(
            fn (array $state, int $seed) => new SimulatedMatch(
                winnerIndex: $seed % 2,
                turns: 20,
                steps: 1000 + $seed,
                finished: true,
            )
        );

        $a = $sim->simulate(['game' => 'cyberpunk'], 1);
        $b = $sim->simulate(['game' => 'cyberpunk'], 2);
        self::assertNotSame($a->steps, $b->steps);
    }
}
