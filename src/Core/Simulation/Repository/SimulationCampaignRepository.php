<?php

declare(strict_types=1);

namespace App\Core\Simulation\Repository;

use App\Core\Game\Entity\Game;
use App\Core\Simulation\Entity\SimulationCampaign;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Les campagnes d'**un** jeu, jamais d'un autre (`.agent/database.md`).
 *
 * @extends ServiceEntityRepository<SimulationCampaign>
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
}
