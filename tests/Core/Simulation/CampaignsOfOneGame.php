<?php

declare(strict_types=1);

namespace App\Tests\Core\Simulation;

use App\Core\Contract\SimulationCampaignInterface;
use App\Core\Game\Entity\Game;
use App\Core\Simulation\CampaignProgress;
use App\Core\Simulation\PlayedCampaign;

/** Les campagnes d'un jeu qui n'existe pas : `refusée` dans une configuration la refuse, `$play` la joue. */
final readonly class CampaignsOfOneGame implements SimulationCampaignInterface
{
    /** @param (\Closure(array<string, mixed>, int, array<string, mixed>, float, mixed): PlayedCampaign)|null $play */
    public function __construct(private string $slug, private ?\Closure $play = null)
    {
    }

    public function supports(Game $game): bool
    {
        return $this->slug === $game->getSlug();
    }

    public function violations(array $configuration): array
    {
        return isset($configuration['refusée'])
            ? [['path' => '$.refusée', 'schema' => '#', 'message' => 'clef inconnue']]
            : [];
    }

    public function settings(float $timeout): array
    {
        return ['fils' => 12];
    }

    public function settingsViolations(array $settings): array
    {
        return $this->violations($settings);
    }

    public function compare(array $one, array $other): array
    {
        return ['côte à côte' => [$one, $other]];
    }

    public function shown(array $synthesis): array
    {
        return ['montré' => $synthesis];
    }

    public function play(
        array $configuration,
        int $seed,
        array $settings,
        float $timeout,
        ?CampaignProgress $progress = null,
    ): PlayedCampaign {
        return null === $this->play
            ? new PlayedCampaign(0, [])
            : ($this->play)($configuration, $seed, $settings, $timeout, $progress);
    }
}
