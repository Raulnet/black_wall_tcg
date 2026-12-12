<?php

declare(strict_types=1);

namespace App\Core\Native;

use App\Core\Contract\NativeSimulatorInterface;
use App\Core\Contract\NativeStateSerializerInterface;
use App\Core\Simulation\SimulatedMatch;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Orchestrateur Core : sérialise l'état via le plugin, appelle le natif, retourne SimulatedMatch.
 * Aucun nom de jeu en dur — dispatch par contrat {@see NativeStateSerializerInterface}.
 */
final class NativeSimulationOrchestrator
{
    /** @var array<string, NativeStateSerializerInterface> */
    private array $serializers = [];

    /**
     * @param iterable<NativeStateSerializerInterface> $serializers
     */
    public function __construct(
        #[AutowireIterator('app.native_state_serializer')]
        iterable $serializers,
        private NativeSimulatorInterface $nativeSimulator,
    ) {
        foreach ($serializers as $serializer) {
            $this->serializers[$serializer->gameName()] = $serializer;
        }
    }

    public function simulate(string $game, object $gameState, int $seed): SimulatedMatch
    {
        if (!isset($this->serializers[$game])) {
            throw new \InvalidArgumentException(sprintf('Aucun sérialiseur natif pour le jeu "%s".', $game));
        }
        $stateJson = $this->serializers[$game]->serialize($gameState);
        return $this->nativeSimulator->simulate(['game' => $game, 'state' => json_decode($stateJson, true)], $seed);
    }
}
