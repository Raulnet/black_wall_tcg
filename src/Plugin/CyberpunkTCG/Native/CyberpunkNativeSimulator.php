<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native;

use App\Core\Contract\NativeSimulatorInterface;
use App\Core\Simulation\SimulatedMatch;

/**
 * Pont HTTP vers le moteur natif Core (native-engine sur localhost:9100).
 * Le Core natif dispatche ensuite vers le bon plugin par le champ "game".
 */
final class CyberpunkNativeSimulator implements NativeSimulatorInterface
{
    public function __construct(
        private string $host = '127.0.0.1',
        private int $port = 9100,
        private float $timeout = 30.0,
    ) {
    }

    public function simulate(array $state, int $seed): SimulatedMatch
    {
        $payload = json_encode($state + ['seed' => $seed], JSON_UNESCAPED_SLASHES);
        if ($payload === false) {
            throw new \RuntimeException('Impossible de sérialiser la requête.');
        }

        $ch = curl_init(sprintf('http://%s:%d/simulate', $this->host, $this->port));
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
        ]);
        $response = curl_exec($ch);
        $error = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false || $status !== 200) {
            throw new \RuntimeException(sprintf('Moteur natif indisponible (HTTP %d): %s', $status, $error !== '' ? $error : 'pas de réponse'));
        }

        $data = json_decode((string) $response, true);
        if (!is_array($data)) {
            throw new \RuntimeException('Réponse du moteur natif illisible.');
        }

        return new SimulatedMatch(
            winnerIndex: isset($data['winner_index']) ? (int) $data['winner_index'] : null,
            turns: (int) ($data['turns'] ?? 0),
            steps: (int) ($data['steps'] ?? 0),
            finished: (bool) ($data['finished'] ?? false),
        );
    }
}
