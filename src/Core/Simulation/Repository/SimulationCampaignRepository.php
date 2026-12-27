<?php

declare(strict_types=1);

namespace App\Core\Simulation\Repository;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Entity\SimulationCampaign;
use App\Core\Simulation\SimulationCampaignStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Les campagnes d'**un** jeu, jamais d'un autre (`.agent/database.md`).
 *
 * @extends ServiceEntityRepository<SimulationCampaign>
 *
 * @phpstan-type Summary array{id: int, status: SimulationCampaignStatus, seed: int, scenario: string|null,
 *     games: int|null, progress: int|null, progressAt: \DateTimeImmutable|null,
 *     configuration: array<string, mixed>, settings: array<string, mixed>|null, createdAt: \DateTimeImmutable}
 */
class SimulationCampaignRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SimulationCampaign::class);
    }

    /** @return list<SimulationCampaign> de la plus récente à la plus ancienne */
    public function forGame(Game $game): array
    {
        return $this->findBy(['game' => $game], ['id' => 'DESC']);
    }

    /**
     * Les mêmes sans leur synthèse, qui pèse des mégaoctets et qu'une liste ne montre pas.
     *
     * @return list<Summary>
     */
    public function summaries(Game $game): array
    {
        /** @var list<Summary> $summaries */
        $summaries = $this->createQueryBuilder('c')
            ->select('c.id, c.status, c.seed, c.scenario, c.games, c.progress, c.progressAt')
            ->addSelect('c.configuration, c.settings, c.createdAt')
            ->where('c.game = :game')
            ->setParameter('game', $game)
            ->orderBy('c.id', 'DESC')
            ->getQuery()
            ->getArrayResult();

        return $summaries;
    }
}
