<?php

declare(strict_types=1);

namespace App\Core\Contract;

/**
 * **Mesurer le temps et la mémoire d'une campagne** — contrat Core, générique.
 */
interface PerformanceMeterInterface
{
    public function start(): void;

    /**
     * @return array{elapsed_seconds: float, peak_memory_mb: int}
     */
    public function stop(): array;
}
