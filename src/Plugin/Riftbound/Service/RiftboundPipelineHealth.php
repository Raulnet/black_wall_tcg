<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service;

use App\Core\Contract\PipelineHealthInterface;
use App\Core\Health\HealthCheck;

/**
 * Ce que le plugin Riftbound sait dire de sa chaîne hors ligne — **l'unique** implémentation
 * du contrat côté Riftbound, et c'est le point de cette classe.
 *
 * `PipelineHealthInterface` prévoit un jour un service locator indexé par `Game::getSlug()`,
 * quand un second jeu en fournira une. Ce plan tient tant qu'un jeu = une implémentation ;
 * deux classes du même plugin implémentant l'interface l'auraient cassé avant même qu'il
 * serve — et auraient cassé l'autowiring tout de suite. D'où la composition : les lecteurs
 * (`CardAstPipelineHealth`, `KpiCoverageHealth`) sont des classes ordinaires, celle-ci est le
 * point d'entrée du jeu.
 *
 * L'ordre des lignes est l'ordre d'affichage, et il va **de la grammaire vers l'usage** : ce
 * que le pipeline a su construire, puis ce qu'un KPI en lit. Les deux couvrent deux coutures
 * différentes, et c'est celle du bas qui a laissé passer `Empower`.
 */
final readonly class RiftboundPipelineHealth implements PipelineHealthInterface
{
    public function __construct(
        private CardAstPipelineHealth $cardAst,
        private KpiCoverageHealth $kpiCoverage,
    ) {
    }

    /**
     * @return HealthCheck[]
     */
    public function checks(): array
    {
        return [...$this->cardAst->checks(), ...$this->kpiCoverage->checks()];
    }
}
