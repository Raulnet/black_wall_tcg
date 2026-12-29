<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\PlaybookSeries;

use App\Plugin\CyberpunkTCG\Simulation\NamedPlays;

/** One campaign of the series, before it is played: its seed and its configuration. */
final readonly class SeriesCampaign
{
    /** @param array<string, mixed> $configuration */
    public function __construct(public int $seed, public array $configuration)
    {
    }

    public function games(): int
    {
        return $this->configuration['seeds']
            * \count($this->configuration['opponents']['lists'])
            * \count($this->configuration['variants']);
    }

    /** As the command names it. */
    public function label(): string
    {
        $plays = \count($this->configuration[NamedPlays::KEY] ?? []);

        return \sprintf(
            '%s, graine %d%s',
            $this->configuration['deck'],
            $this->seed,
            0 === $plays ? '' : \sprintf(', %d play(s) nommé(s)', $plays),
        );
    }
}
