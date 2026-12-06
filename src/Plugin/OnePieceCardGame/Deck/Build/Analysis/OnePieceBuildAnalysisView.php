<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build\Analysis;

use App\Core\Deck\Analysis\DeckAnalyseResult;
use App\Core\Deck\Baseline\CorpusBaseline;
use App\Core\Deck\Baseline\CorpusPositionReader;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckAnalyse;

/**
 * What the One Piece deck builder shows of a deck's analysis — one-piece E2/5.4: the STORED analysis, read as it was
 * produced, each KPI field situated in the tracked corpus baseline by {@see CorpusPositionReader}, the reader
 * `app:deck:position` uses. Nothing here computes a KPI: the numbers are `OnePieceDeckAnalyse`'s, and a position is a
 * rank and its denominator (`atOrBelow` of `of`), never a grade — the share is deliberately not served.
 *
 * Three states, said by the server and only drawn by the screen:
 * - `refused`: the analysis refuses the deck as it is now (its population's reason, cited) — no number is shown, even
 *   an older one, since it would describe a deck the analysis no longer accepts;
 * - `never`: no analysis is stored yet;
 * - `analysed`: the stored analysis, with its freshness — `stale` and its causes, the two of
 *   `DeckAnalysisFreshness::isStale()`: the deck moved since (`deck`), or the code that would answer today is not the
 *   one that answered (`algorithm`). A revision never noted (`null`, an analysis of `make db`) is not a cause.
 */
final readonly class OnePieceBuildAnalysisView
{
    public function __construct(private CorpusPositionReader $reader)
    {
    }

    /**
     * @param array{code: string, message: string}|null $refusal
     *
     * @return array<string, mixed>
     */
    public function view(
        Deck $deck,
        ?DeckAnalyse $analysis,
        ?CorpusBaseline $baseline,
        string $algorithmVersion,
        ?array $refusal,
    ): array {
        $view = [
            'status' => 'never',
            'revision' => $deck->getRevision(),
            'refusal' => $refusal,
            'analysis' => null,
            'baseline' => null,
            'families' => [],
        ];
        if ($refusal !== null) {
            return ['status' => 'refused'] + $view;
        }
        if ($analysis === null) {
            return $view;
        }

        $result = new DeckAnalyseResult(
            cards: $analysis->getCards(),
            parameters: $analysis->getParameters(),
            payloads: $analysis->getPayloads(),
        );

        return [
            'status' => 'analysed',
            'analysis' => $this->meta($deck, $analysis, $algorithmVersion),
            'baseline' => $baseline === null ? null : $this->baselineMeta($baseline, $analysis),
            'families' => $this->families($result, $baseline, (string) $analysis->getAlgorithmVersion()),
        ] + $view;
    }

    /**
     * @return array<string, mixed>
     */
    private function meta(Deck $deck, DeckAnalyse $analysis, string $algorithmVersion): array
    {
        $because = [];
        $analysed = $analysis->getDeckRevision();
        if ($analysed !== null && $analysed !== $deck->getRevision()) {
            $because[] = 'deck';
        }
        if ($analysis->getAlgorithmVersion() !== $algorithmVersion) {
            $because[] = 'algorithm';
        }

        return [
            'version' => $analysis->getVersion(),
            'algorithmVersion' => $analysis->getAlgorithmVersion(),
            'currentAlgorithmVersion' => $algorithmVersion,
            'computedAt' => $analysis->getComputedAt()?->format(\DATE_ATOM),
            'analysedRevision' => $analysed,
            'stale' => $because !== [],
            'staleBecause' => $because,
            'onThePlay' => $analysis->getParameters()['onThePlay'] ?? null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function baselineMeta(CorpusBaseline $baseline, DeckAnalyse $analysis): array
    {
        return [
            'deckCount' => $baseline->deckCount(),
            'generatedAt' => $baseline->generatedAt->format(\DATE_ATOM),
            'algorithmVersion' => $baseline->algorithmVersion,
            'algorithmDrift' => $baseline->algorithmVersion !== $analysis->getAlgorithmVersion(),
            'provenance' => $baseline->provenance,
        ];
    }

    /**
     * @return list<array{label: string, kpis: list<array<string, mixed>>}>
     */
    private function families(DeckAnalyseResult $result, ?CorpusBaseline $baseline, string $algorithmVersion): array
    {
        $report = $baseline === null ? null : $this->reader->report($result, $baseline, $algorithmVersion);
        $families = [];
        foreach (OnePieceKpiFamilies::group(array_map('strval', array_keys($result->payloads))) as $family) {
            $families[] = [
                'label' => $family['label'],
                'kpis' => array_map(
                    fn (string $id): array => $this->kpi($id, $result->payloads[$id], $report),
                    $family['kpis'],
                ),
            ];
        }

        return $families;
    }

    /**
     * One KPI: its own `status` and `reason` when its payload says them (« not measured » is the KPI's word, never a
     * zero), its situated fields by path below the identifier, and how many of its fields the baseline cannot situate.
     *
     * @param array<mixed>              $payload
     * @param array<string, mixed>|null $report
     *
     * @return array<string, mixed>
     */
    private function kpi(string $id, array $payload, ?array $report): array
    {
        $prefix = $id . '.';
        $fields = [];
        foreach ($report['positions'] ?? [] as $path => $position) {
            if (str_starts_with((string) $path, $prefix)) {
                $fields[] = [
                    'path' => substr((string) $path, \strlen($prefix)),
                    'value' => $position['value'],
                    'atOrBelow' => $position['atOrBelow'],
                    'of' => $position['of'],
                    'undefined' => $position['undefined'],
                    'outsideRange' => $position['outsideRange'],
                    'min' => $position['min'],
                    'median' => $position['median'],
                    'max' => $position['max'],
                ];
            }
        }
        $unsituated = array_filter(
            $report['unknownPaths'] ?? [],
            static fn (string $path): bool => str_starts_with($path, $prefix),
        );

        return [
            'id' => $id,
            'status' => \is_string($payload['status'] ?? null) ? $payload['status'] : null,
            'reason' => \is_string($payload['reason'] ?? null) ? $payload['reason'] : null,
            'fields' => $fields,
            'unsituated' => \count($unsituated),
        ];
    }
}
