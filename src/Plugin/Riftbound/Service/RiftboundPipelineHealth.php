<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service;

use App\Core\Contract\PipelineBreakdownInterface;
use App\Core\Contract\PipelineHealthInterface;
use App\Core\Health\HealthBreakdown;
use App\Core\Health\HealthCheck;

/**
 * Ce que le plugin Riftbound sait dire de sa chaîne hors ligne — **l'unique** implémentation
 * des contrats côté Riftbound, et c'est le point de cette classe.
 *
 * `PipelineHealthInterface` prévoit un jour un service locator indexé par `Game::getSlug()`,
 * quand un second jeu en fournira une. Ce plan tient tant qu'un jeu = une implémentation ;
 * deux classes du même plugin implémentant l'interface l'auraient cassé avant même qu'il
 * serve — et auraient cassé l'autowiring tout de suite. D'où la composition : les lecteurs
 * (`CardAstPipelineHealth`, `KpiCoverageHealth`, `EffectsCoverageHealth`,
 * `EffectsCoverageRefusals`) sont des classes ordinaires, celle-ci est le point d'entrée du
 * jeu.
 *
 * **Elle en implémente DEUX depuis la task-49, et c'est le même raisonnement une seconde
 * fois** : `PipelineBreakdownInterface` est un contrat de plus, donc une seconde clef pour le
 * même locator — la porter sur une seconde classe du plugin aurait rouvert exactement ce que
 * la composition ferme.
 *
 * L'ordre des lignes est l'ordre d'affichage, et il va **de la grammaire vers l'usage** : ce
 * que le pipeline a su construire, ce qu'un KPI en lit, puis ce que le MOTEUR sait en jouer.
 * Les trois couvrent trois coutures différentes — celle du milieu a laissé passer `Empower`,
 * et celle du bas est le chiffre que chaque tranche du chantier moteur déplace (task-50).
 */
final readonly class RiftboundPipelineHealth implements PipelineHealthInterface, PipelineBreakdownInterface
{
    public function __construct(
        private CardAstPipelineHealth $cardAst,
        private KpiCoverageHealth $kpiCoverage,
        private EffectsCoverageHealth $effectsCoverage,
        private EffectsCoverageRefusals $effectsRefusals,
    ) {
    }

    /**
     * @return HealthCheck[]
     */
    public function checks(): array
    {
        return [
            ...$this->cardAst->checks(),
            ...$this->kpiCoverage->checks(),
            ...$this->effectsCoverage->checks(),
        ];
    }

    /**
     * @return HealthBreakdown[]
     */
    public function breakdowns(): array
    {
        return $this->effectsRefusals->breakdowns();
    }
}
