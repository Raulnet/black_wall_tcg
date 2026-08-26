<?php

declare(strict_types=1);

namespace App\Core\Optimizer\Repository;

use App\Core\Game\Entity\Game;
use App\Core\Optimizer\Entity\OptimizerRun;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Les runs d'optimisation d'**un** jeu — et jamais d'un autre.
 *
 * `.agent/database.md` : « *les requêtes cross-game sont interdites — toujours filtrer par `game_id`
 * en premier* ». Les deux méthodes prennent donc un `Game` et n'ont pas de variante sans.
 *
 * @extends ServiceEntityRepository<OptimizerRun>
 */
class OptimizerRunRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, OptimizerRun::class);
    }

    public function findNamed(Game $game, string $name): ?OptimizerRun
    {
        return $this->findOneBy(['game' => $game, 'name' => $name]);
    }

    /**
     * Les runs d'un jeu, du plus récent au plus ancien.
     *
     * @return list<OptimizerRun>
     */
    public function forGame(Game $game): array
    {
        /** @var list<OptimizerRun> $runs */
        $runs = $this->createQueryBuilder('r')
            ->andWhere('r.game = :game')->setParameter('game', $game)
            ->orderBy('r.ranAt', 'DESC')
            ->getQuery()
            ->getResult();

        return $runs;
    }
}
