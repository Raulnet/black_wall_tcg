<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Drawing;

use App\Plugin\CyberpunkTCG\Deck\Analysis\StandsOut\CyberpunkStandOutLine;
use App\Plugin\CyberpunkTCG\Deck\Analysis\StandsOut\CyberpunkStandsOut;
use App\Plugin\CyberpunkTCG\Deck\Build\Analysis\CyberpunkBuildAnalysisView;

/**
 * The synthesis of a Cyberpunk deck's analysis, prepared for its drawing on the server — cyberpunk E6/3.4, the design's
 * `ASIDE` frame and the « Summary » tab of its drawer (ADR 0630, ADR 0636, ADR 0639, ADR 0642). Pure: it receives what
 * is already served and written by `templates/deck/cyberpunk_tcg/analysis/_synthesis.html.twig`.
 *
 * - **Its inputs**: what {@see CyberpunkBuildAnalysisView} serves, `null` when the deck has no stored analysis; the
 *   lines of « What stands out » ({@see CyberpunkStandsOut::lines()}); and the families of the analysis drawn beside
 *   it (`CyberpunkAnalysisDrawing::draw()['families']`), from which the link to the full analysis counts its KPI.
 * - **Three states**: `none` (no stored analysis — the frame says so, no figure, no chart), `stale` (the stored
 *   figures, under the sentence that says why they are outdated) and `current`. No state invents a figure.
 * - **Every line of « What stands out » leads to its family** by the anchor of the 3.2 (`{prefix}an-{family}`) and
 *   `data-goto`; the family `legal` leads to the legality summary, which carries the anchor `{prefix}an-legal`.
 */
final readonly class CyberpunkSynthesis
{
    public const string NONE = 'none';

    public const string STALE = 'stale';

    public const string CURRENT = 'current';

    public function __construct(
        private CyberpunkSynthesisStats $stats = new CyberpunkSynthesisStats(),
        private CyberpunkSynthesisCharts $charts = new CyberpunkSynthesisCharts(),
        private CyberpunkAnalysisHead $head = new CyberpunkAnalysisHead(),
    ) {
    }

    /**
     * @param array<string, mixed>|null       $view     what `CyberpunkBuildAnalysisView::view()` returns, null when
     *                                                  the deck has no stored analysis
     * @param list<CyberpunkStandOutLine>     $lines    what `CyberpunkStandsOut::lines()` returns for the same deck
     * @param list<array<string, mixed>>      $families `CyberpunkAnalysisDrawing::draw()['families']`, [] without
     *
     * @return array<string, mixed>
     */
    public function synthesis(?array $view, array $lines, array $families = []): array
    {
        $signals = [
            'signals' => array_map(self::signal(...), $lines),
            'empty' => 'None of the sorts of fact of this list applies to this deck.',
        ];
        if (null === $view) {
            return [
                'state' => self::NONE,
                'title' => 'Analysis',
                'notice' => 'No analysis is stored for this deck: no figure is shown.',
                'stats' => [],
                'curve' => null,
                'bars' => [],
                'provenance' => null,
                'full' => null,
            ] + $signals;
        }
        $served = new CyberpunkServedAnalysis($view);
        $head = $this->head->head($served);
        $computedAt = $served->meta()['computedAt'] ?? null;

        return [
            'state' => null === $head['stale'] ? self::CURRENT : self::STALE,
            'title' => 'Analysis' . (\is_string($computedAt) ? ' · ' . substr($computedAt, 0, 10) : ''),
            'notice' => $head['stale'],
            'stats' => $this->stats->stats($served),
            'curve' => $this->charts->curve($served),
            'bars' => array_values(array_filter([$this->charts->types($served), $this->charts->colours($served)])),
            'provenance' => $head['provenance'],
            'full' => self::full($families),
        ] + $signals;
    }

    /** @return array<string, mixed> */
    private static function signal(CyberpunkStandOutLine $line): array
    {
        return [
            'kind' => $line->kind->value,
            'mark' => $line->mark(),
            'title' => $line->title,
            'subtitle' => $line->subtitle,
            'family' => $line->family->value,
        ];
    }

    /**
     * The link to the full analysis, its counts read on what is drawn: the KPI each family counts, and the families.
     *
     * @param list<array<string, mixed>> $families
     */
    private static function full(array $families): ?string
    {
        if ([] === $families) {
            return null;
        }
        $kpis = array_sum(array_map(static fn (array $family): int => (int) ($family['count'] ?? 0), $families));

        return sprintf('Full analysis ↓ · %d KPI in %d families', $kpis, \count($families));
    }
}
