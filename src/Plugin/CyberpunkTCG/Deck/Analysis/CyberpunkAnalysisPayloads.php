<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis;

use App\Core\Deck\Legality\LegalityCheck;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkAstKpi;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkAttackKpi;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkCompositionKpi;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkCostKpi;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkDrawKpi;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkGigKpi;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkLegendKpi;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkSellKpi;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkTextKpi;

/**
 * The KPI of one population, merged into the `payloads` of the analysis — cyberpunk E5/3.1.
 *
 * In the order of the families (fiches 2.3 to 2.8): Draw, Sell, Cost, Legend, Composition then `legality`, Text,
 * Ast, Attack, Gig — that order is the stored one, never sorted. A KPI identifier is the plugin's and names one
 * payload: an identifier two families would both publish is a defect of the code, never a merge, and throws.
 */
final readonly class CyberpunkAnalysisPayloads
{
    public function __construct(
        private CyberpunkDrawKpi $draw,
        private CyberpunkSellKpi $sell,
        private CyberpunkCostKpi $cost,
        private CyberpunkLegendKpi $legend,
        private CyberpunkCompositionKpi $composition,
        private CyberpunkTextKpi $text,
        private CyberpunkAstKpi $ast,
        private CyberpunkAttackKpi $attack,
        private CyberpunkGigKpi $gig,
    ) {
    }

    /**
     * @param array<LegalityCheck> $checks the deck's checklist (`CyberpunkDeckLegality::checks()`)
     *
     * @return array<string, array<mixed>> KPI identifier => payload, in the order of the families
     *
     * @throws \LogicException when two families publish the same identifier
     */
    public function of(CyberpunkDeckPopulation $population, array $checks): array
    {
        return self::merge([
            $this->draw->payloads($population),
            $this->sell->payloads($population),
            $this->cost->payloads($population),
            $this->legend->payloads($population),
            $this->composition->payloads($population),
            $this->composition->legality($checks),
            $this->text->payloads($population),
            $this->ast->payloads($population),
            $this->attack->payloads($population),
            $this->gig->payloads($population),
        ]);
    }

    /**
     * @param list<array<string, array<mixed>>> $families
     *
     * @return array<string, array<mixed>>
     */
    public static function merge(array $families): array
    {
        $payloads = [];
        foreach ($families as $family) {
            foreach ($family as $identifier => $payload) {
                if (\array_key_exists($identifier, $payloads)) {
                    throw new \LogicException(\sprintf('Le KPI « %s » est publié deux fois.', $identifier));
                }
                $payloads[$identifier] = $payload;
            }
        }

        return $payloads;
    }
}
