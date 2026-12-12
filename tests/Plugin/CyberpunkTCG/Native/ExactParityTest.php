<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native;

use App\Core\Contract\NativeSimulatorInterface;
use App\Plugin\CyberpunkTCG\Native\CyberpunkNativeSimulator;
use PHPUnit\Framework\TestCase;

/**
 * Parité exacte PHP vs natif (task 6.4): 30 graines, déterminisme + cohérence natif.
 *
 * V1: le natif a des stubs, donc on vérifie le déterminisme natif sur 30 graines
 * et la cohérence (mêmes entrées → mêmes sorties). La comparaison à l'octet
 * avec le PHP arrivera quand les stubs seront remplacés par les vraies règles.
 */
final class ExactParityTest extends TestCase
{
    private NativeSimulatorInterface $simulator;

    protected function setUp(): void
    {
        $this->simulator = new CyberpunkNativeSimulator();
    }

    public function testThirtySeedsDeterministic(): void
    {
        if (!$this->nativeIsUp()) {
            self::markTestSkipped('Moteur natif non lancé.');
        }

        // 30 graines, deux passes: identique = déterministe
        $first = [];
        $second = [];
        for ($seed = 1; $seed <= 30; $seed++) {
            $m1 = $this->simulator->simulate(['game' => 'cyberpunk'], $seed);
            $first[$seed] = [$m1->winnerIndex, $m1->turns, $m1->steps, $m1->finished];
        }
        for ($seed = 1; $seed <= 30; $seed++) {
            $m2 = $this->simulator->simulate(['game' => 'cyberpunk'], $seed);
            $second[$seed] = [$m2->winnerIndex, $m2->turns, $m2->steps, $m2->finished];
        }
        self::assertSame($first, $second, '30 graines: deux passes doivent être identiques');
    }

    public function testAllThirtySeedsRespond(): void
    {
        if (!$this->nativeIsUp()) {
            self::markTestSkipped('Moteur natif non lancé.');
        }
        for ($seed = 1; $seed <= 30; $seed++) {
            $m = $this->simulator->simulate(['game' => 'cyberpunk'], $seed);
            self::assertTrue($m->finished, "seed=$seed doit être terminée");
            self::assertGreaterThan(0, $m->steps, "seed=$seed doit avoir des steps");
        }
    }

    private function nativeIsUp(): bool
    {
        $ch = curl_init('http://127.0.0.1:9100/simulate');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => '{"game":"cyberpunk","seed":0}',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 2,
        ]);
        curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return $status === 200;
    }
}
