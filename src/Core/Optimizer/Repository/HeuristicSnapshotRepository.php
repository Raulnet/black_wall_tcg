<?php

declare(strict_types=1);

namespace App\Core\Optimizer\Repository;

use App\Core\Optimizer\Entity\HeuristicSnapshot;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * La courbe d'un run — une ligne par génération.
 *
 * Elle n'a **aucune méthode** au-delà de celles du parent, et c'est un fait plutôt qu'une lacune :
 * un `HeuristicSnapshot` se lit toujours par son run (`OptimizerRun::getSnapshots()`, déjà ordonné
 * par génération), donc une requête qui les chercherait autrement demanderait « quelles générations
 * de quels runs », c'est-à-dire une question que personne ne pose. Elle existe pour que l'entité ait
 * son dépôt, comme le reste du schéma.
 *
 * @extends ServiceEntityRepository<HeuristicSnapshot>
 */
class HeuristicSnapshotRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, HeuristicSnapshot::class);
    }
}
