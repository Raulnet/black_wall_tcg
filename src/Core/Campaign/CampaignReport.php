<?php

declare(strict_types=1);

namespace App\Core\Campaign;

/**
 * **Ce qu'une campagne a produit** — le rapport agrégé, sérialisable en JSON pour la homepage.
 *
 * La moyenne pondérée (`winrate`) est le chiffre global ; l'écart-type (`stdDev`) dit si les paires
 * sont homogènes ou si une seule fait monter/descendre la moyenne. Le débit (`gamesPerSecond`) est
 * la métrique de pertinence PHP : à chaque évolution, on relance la campagne et on publie l'écart.
 */
final readonly class CampaignReport implements \JsonSerializable
{
    /**
     * @param list<PairResult> $pairs
     */
    public function __construct(
        public array $pairs,
        public float $winrate,
        public float $stdDev,
        public float $gamesPerSecond,
        public float $secondsPerGame,
        public int $peakMemoryMb,
        public float $elapsedSeconds,
        public string $engine = 'php',
    ) {
    }

    public function jsonSerialize(): array
    {
        return [
            'pairs' => array_map(fn (PairResult $p) => [
                'deck1' => $p->deck1,
                'deck2' => $p->deck2,
                'wins' => $p->wins,
                'losses' => $p->losses,
                'winrate' => $p->winrate,
                'games_per_second' => $p->gamesPerSecond,
                'seconds_per_game' => $p->secondsPerGame,
            ], $this->pairs),
            'winrate' => $this->winrate,
            'std_dev' => $this->stdDev,
            'games_per_second' => $this->gamesPerSecond,
            'seconds_per_game' => $this->secondsPerGame,
            'peak_memory_mb' => $this->peakMemoryMb,
            'elapsed_seconds' => $this->elapsedSeconds,
            'engine' => $this->engine,
        ];
    }
}
