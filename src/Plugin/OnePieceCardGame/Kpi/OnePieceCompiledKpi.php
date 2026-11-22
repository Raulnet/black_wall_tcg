<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

/**
 * The five KPI that read the compiled effect — one-piece E3/2.8, the first lot of ADR 0322, documented in
 * `document/deck-analyse/kpi-effect.md`, `kpi-leader-conditions.md` and `kpi-engine-coverage.md`.
 *
 * It reads the deck's compiled knowledge once ({@see OnePieceCompiledKnowledge}) and hands it to the five families.
 * Without artifacts or index, the four that read them return « not measured » (ADR 0323) and the analysis goes on:
 * the fourteen KPI that read no effect are computed as before, and nothing throws.
 */
final class OnePieceCompiledKpi
{
    public function __construct(
        private readonly OnePieceCompiledKnowledge $knowledge,
        private readonly OnePieceEffectDrawKpi $draw,
        private readonly OnePieceEffectRemovalKpi $removal,
        private readonly OnePieceEffectDonKpi $don,
        private readonly OnePieceLeaderConditionKpi $leaderConditions,
        private readonly OnePieceEngineCoverageKpi $engine,
    ) {
    }

    /** @return array<string, array<string, mixed>> */
    public function payloads(OnePiecePopulation $population): array
    {
        $deck = $this->knowledge->of($population);
        $leaderNumber = (string) $population->leader->getCardNumber();
        $leader = OnePieceLeaderConditions::of($population->leader, $deck->artifacts[$leaderNumber] ?? null);

        return [
            OnePieceEffectDonKpi::ID => $this->don->payload($deck, $population, $leader),
            OnePieceEffectDrawKpi::ID => $this->draw->payload($deck, $population, $leader),
            OnePieceEffectRemovalKpi::ID => $this->removal->payload($deck, $population, $leader),
            OnePieceEngineCoverageKpi::ID => $this->engine->payload($deck, $population),
            OnePieceLeaderConditionKpi::ID => $this->leaderConditions->payload($deck, $population, $leader),
        ];
    }
}
