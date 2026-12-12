<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Native;

use App\Core\Contract\NativeSimulatorInterface;
use PHPUnit\Framework\TestCase;

/**
 * Parité réelle PHP vs natif (task 5.4).
 *
 * V1: le natif a des stubs (pas encore toutes les règles), donc on vérifie:
 * - le natif répond (HTTP 200)
 * - le natif est déterministe (même seed → même résultat sur 30 graines)
 * La parité exacte PHP vs natif arrivera quand tous les effets seront portés.
 */
final class RealParityTest extends TestCase
{
    private ?NativeSimulatorInterface $simulator = null;

    protected function setUp(): void
    {
        $this->simulator = new \App\Plugin\CyberpunkTCG\Native\CyberpunkNativeSimulator();
    }

    public function testNativeRespondsAndIsDeterministic(): void
    {
        if (!$this->nativeIsUp()) {
            self::markTestSkipped('Moteur natif non lancé (cyberpunk:native:serve).');
        }

        $results = [];
        for ($seed = 1; $seed <= 30; $seed++) {
            $match = $this->simulator->simulate(['game' => 'cyberpunk'], $seed);
            $results[$seed] = [$match->winnerIndex, $match->turns, $match->steps];
        }

        // Déterminisme: relancer les 30 graines doit donner les mêmes résultats
        for ($seed = 1; $seed <= 30; $seed++) {
            $match = $this->simulator->simulate(['game' => 'cyberpunk'], $seed);
            self::assertSame($results[$seed], [$match->winnerIndex, $match->turns, $match->steps], "seed=$seed");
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
