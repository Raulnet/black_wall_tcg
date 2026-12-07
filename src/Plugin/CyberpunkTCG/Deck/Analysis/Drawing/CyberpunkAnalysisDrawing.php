<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

use App\Plugin\CyberpunkTCG\Deck\Build\Analysis\CyberpunkBuildAnalysisView;

/**
 * The analysis of a Cyberpunk deck, prepared for its drawing on the server — cyberpunk E6/3.2 (ADR 0633, ADR 0638,
 * ADR 0642). Pure: it receives what {@see CyberpunkBuildAnalysisView} serves and returns what the templates under
 * `templates/deck/cyberpunk_tcg/analysis/` write, every geometry carried by a value (a height, a width, a position in
 * percent) computed here. No KPI is added and no value is recomputed.
 *
 * - **Seven families**, in the order and with the names of the design's `FAMS`: six drawn from the stored analysis,
 *   for EACH seat it publishes (the switch between them is the screens' task), and « Interactions », which reads the
 *   deck as it is now: it has its place and its named template, its content is cyberpunk E6/3.3.
 * - **No « composition » block** (ADR 0639) and no checklist: `composition` and `legality` are served and drawn
 *   elsewhere — the column's bars, the legality summary.
 * - **A family counts the KPI it draws that the analysis carries** (ADR 0638): « Interactions » counts none here.
 */
final readonly class CyberpunkAnalysisDrawing
{
    public const string INTERACTIONS = 'inter';

    /** @var list<CyberpunkAnalysisFamily> */
    private array $families;

    public function __construct(
        private CyberpunkAnalysisHead $head = new CyberpunkAnalysisHead(),
        private CyberpunkAnalysisWords $words = new CyberpunkAnalysisWords(),
        CyberpunkDrawFamily $draw = new CyberpunkDrawFamily(),
        CyberpunkCostFamily $cost = new CyberpunkCostFamily(),
        CyberpunkLegendsFamily $legends = new CyberpunkLegendsFamily(),
        CyberpunkGigsFamily $gigs = new CyberpunkGigsFamily(),
        CyberpunkEffectsFamily $effects = new CyberpunkEffectsFamily(),
        CyberpunkAttackFamily $attack = new CyberpunkAttackFamily(),
    ) {
        $this->families = [$draw, $cost, $legends, $gigs, $effects, $attack];
    }

    /**
     * @param array<string, mixed> $view what `CyberpunkBuildAnalysisView::view()` returns
     *
     * @return array<string, mixed>
     */
    public function draw(array $view): array
    {
        $served = new CyberpunkServedAnalysis($view);
        $seats = [];
        foreach ($served->seats() as $seat) {
            $seats[] = [
                'id' => $seat,
                'label' => $this->words->seat($seat),
                'families' => array_map(fn (CyberpunkAnalysisFamily $family): array => [
                    ...$this->entry($family, $served),
                    'question' => $family->question(),
                    'blocks' => $family->blocks($served, $seat),
                ], $this->families),
            ];
        }

        return [
            'head' => $this->head->head($served),
            'families' => [
                ...array_map(
                    fn (CyberpunkAnalysisFamily $family): array => $this->entry($family, $served),
                    $this->families,
                ),
                ['id' => self::INTERACTIONS, 'name' => 'Interactions', 'count' => null],
            ],
            'seats' => $seats,
            'interactions' => [
                'id' => self::INTERACTIONS,
                'name' => 'Interactions',
                'question' => 'Which cards feed which? The keys a card demands against what the deck provides.',
                'mention' => 'Reads the deck as it is now, not the stored analysis.',
            ],
        ];
    }

    /**
     * @return array{id: string, name: string, count: int}
     */
    private function entry(CyberpunkAnalysisFamily $family, CyberpunkServedAnalysis $served): array
    {
        return [
            'id' => $family->id(),
            'name' => $family->name(),
            'count' => \count(array_filter(
                $family->kpis(),
                static fn (string $kpi): bool => null !== $served->payload($kpi),
            )),
        ];
    }
}
