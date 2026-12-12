<?php

declare(strict_types=1);

namespace App\Core\Contract;

use App\Core\Simulation\SimulatedMatch;

/**
 * **Simuler une partie via un moteur natif** (C++/Rust) exposé en HTTP local.
 *
 * Même contrat que {@see GameSimulatorInterface} : le Core ne sait pas que le calcul
 * se fait en natif, il reçoit un {@see SimulatedMatch}. La campagne multi-decks
 * mesure indifféremment PHP ou natif via ce contrat.
 */
interface NativeSimulatorInterface
{
    /**
     * @param array<string, mixed> $state  état sérialisé du jeu (JSON)
     * @param int $seed  graine de la partie
     */
    public function simulate(array $state, int $seed): SimulatedMatch;
}
