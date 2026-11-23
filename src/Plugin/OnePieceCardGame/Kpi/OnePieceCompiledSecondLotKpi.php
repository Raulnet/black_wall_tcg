<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

/**
 * The five KPI of the second lot that read the compiled effect — one-piece E3/2.9 (ADR 0322), documented in
 * `document/deck-analyse/kpi-search.md`, `kpi-defense-effect.md`, `kpi-triggers.md`, `kpi-chains.md` and
 * `kpi-trash-life.md`.
 *
 * {@see OnePieceCompiledKpi} reads the deck's compiled knowledge once and hands it here with the Leader read, so that
 * the analysis keeps one dependency per lot instead of one per KPI. Without artifacts or index, the five return « not
 * measured » (ADR 0323).
 */
final class OnePieceCompiledSecondLotKpi
{
    public function __construct(
        private readonly OnePieceSearchTargetKpi $search,
        private readonly OnePieceEffectDefenseKpi $defense,
        private readonly OnePieceTriggerEffectKpi $triggers,
        private readonly OnePieceEffectChainKpi $chains,
        private readonly OnePieceTrashLifeKpi $trashLife,
    ) {
    }

    /** @return array<string, array<string, mixed>> */
    public function payloads(
        OnePieceCompiledDeck $deck,
        OnePiecePopulation $population,
        OnePieceLeaderConditions $leader,
    ): array {
        return [
            OnePieceEffectChainKpi::ID => $this->chains->payload($deck, $population, $leader),
            OnePieceEffectDefenseKpi::ID => $this->defense->payload($deck, $population, $leader),
            OnePieceSearchTargetKpi::ID => $this->search->payload($deck, $population, $leader),
            OnePieceTrashLifeKpi::ID => $this->trashLife->payload($deck, $population, $leader),
            OnePieceTriggerEffectKpi::ID => $this->triggers->payload($deck, $population, $leader),
        ];
    }
}
