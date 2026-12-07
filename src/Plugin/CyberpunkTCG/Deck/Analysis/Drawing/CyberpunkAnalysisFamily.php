<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

/**
 * One family of the analysis of a Cyberpunk deck — cyberpunk E6/3.2 (ADR 0638): its anchor, its name and its question
 * as the design's `FAMS` writes them, the KPI it draws, and its blocks for one seat.
 */
interface CyberpunkAnalysisFamily
{
    /** The anchor of the family (`draw`, `cost`, …), as in the design. */
    public function id(): string;

    public function name(): string;

    public function question(): string;

    /**
     * The KPI the family draws, in the order of its blocks.
     *
     * @return list<string>
     */
    public function kpis(): array;

    /**
     * @return list<array<string, mixed>>
     */
    public function blocks(CyberpunkServedAnalysis $served, string $seat): array;
}
