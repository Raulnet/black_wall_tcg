<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Campaign;

use App\Core\Campaign\CampaignReport;
use App\Core\Campaign\PairResult;
use App\Core\Contract\CampaignAggregatorInterface;
use App\Core\Contract\CampaignInterface;
use App\Core\Contract\DeckPairValidatorInterface;
use App\Core\Contract\GameSimulatorInterface;
use App\Core\Contract\PerformanceMeterInterface;
use App\Core\Game\Entity\Game;
use App\Core\Session\SeatRequest;
use App\Core\Simulation\SimulationRequest;
use App\Repository\DeckRepository;
use App\Repository\GameRepository;

/**
 * `CampaignInterface` pour Riftbound — boucle séquentielle sur les paires, graines 1..N identiques.
 */
final class RiftboundCampaignService implements CampaignInterface
{
    private const GAME_SLUG = 'riftbound';

    public function __construct(
        private GameRepository $gameRepository,
        private DeckRepository $deckRepository,
        private GameSimulatorInterface $simulator,
        private DeckPairValidatorInterface $validator,
        private CampaignAggregatorInterface $aggregator,
        private PerformanceMeterInterface $meter,
    ) {
    }

    public function run(array $pairs, int $runs, bool $withSnapshots, string $engine = 'php'): CampaignReport
    {
        $game = $this->gameRepository->findOneBy(['slug' => self::GAME_SLUG]);
        if ($game === null) {
            throw new \RuntimeException('Game "riftbound" not found.');
        }

        $this->meter->start();
        $results = [];

        foreach ($pairs as $pair) {
            $ids = $this->validator->validate($pair);
            $deck1 = $this->deckRepository->find($ids['deck1_id']);
            $deck2 = $this->deckRepository->find($ids['deck2_id']);

            $wins = 0;
            $pairStart = microtime(true);
            for ($seed = 1; $seed <= $runs; $seed++) {
                $request = new SimulationRequest(
                    game: $game,
                    seats: [
                        0 => SeatRequest::cpu(0, 'deck_plan', $deck1),
                        1 => SeatRequest::cpu(1, 'deck_plan', $deck2),
                    ],
                    seed: $seed,
                );
                $match = $this->simulator->simulate($request);
                if ($match->wonBy(0)) {
                    $wins++;
                }
            }
            $pairElapsed = microtime(true) - $pairStart;

            $results[] = new PairResult(
                deck1: $pair['deck1'],
                deck2: $pair['deck2'],
                wins: $wins,
                losses: $runs - $wins,
                winrate: $runs > 0 ? $wins / $runs : 0.0,
                gamesPerSecond: $pairElapsed > 0 ? $runs / $pairElapsed : 0.0,
                secondsPerGame: $runs > 0 ? $pairElapsed / $runs : 0.0,
            );
        }

        $perf = $this->meter->stop();
        return $this->aggregator->aggregate($results, $perf['elapsed_seconds'], $perf['peak_memory_mb'], $engine);
    }
}
