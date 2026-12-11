<?php

declare(strict_types=1);

namespace App\Core\Campaign\Service;

use App\Core\Contract\PerformanceMeterInterface;

/**
 * Implémentation Core du mètre de performance — temps écoulé et pic mémoire.
 */
final class CorePerformanceMeter implements PerformanceMeterInterface
{
    private ?float $startTime = null;

    public function start(): void
    {
        $this->startTime = microtime(true);
    }

    public function stop(): array
    {
        if ($this->startTime === null) {
            throw new \RuntimeException('PerformanceMeter::stop() called before start().');
        }
        $elapsed = microtime(true) - $this->startTime;
        $this->startTime = null;

        return [
            'elapsed_seconds' => $elapsed,
            'peak_memory_mb' => (int) round(memory_get_peak_usage(true) / 1024 / 1024),
        ];
    }
}
