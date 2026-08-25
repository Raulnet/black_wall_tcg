<?php

declare(strict_types=1);

namespace App\Core\AI\Repository;

use App\Core\AI\Entity\HeuristicWeight;
use App\Core\AI\WeightProvenance;
use App\Core\Game\Entity\Game;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Les poids d'un jeu, et **combien d'entre eux sont réellement mesurés**.
 *
 * La seconde question est la raison d'être de {@see WeightProvenance} : un dépôt qui interdit le
 * seuil choisi doit pouvoir compter ceux qu'il porte quand même. Aujourd'hui la réponse est
 * **zéro** — aucun optimiseur n'a jamais tourné —, et c'est un chiffre qu'un test affirme plutôt
 * qu'une phrase.
 *
 * @extends ServiceEntityRepository<HeuristicWeight>
 */
class HeuristicWeightRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, HeuristicWeight::class);
    }

    /** Combien de poids d'un jeu portent cette provenance — `game_id` en premier, comme partout. */
    public function countByProvenance(Game $game, WeightProvenance $provenance): int
    {
        return (int) $this->createQueryBuilder('w')
            ->select('COUNT(w.id)')
            ->andWhere('w.game = :game')->setParameter('game', $game)
            ->andWhere('w.provenance = :provenance')->setParameter('provenance', $provenance)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
