<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Build\Analysis;

use App\Core\Deck\Analysis\DeckAnalyseResult;
use App\Core\Deck\Baseline\CorpusBaseline;
use App\Core\Deck\Baseline\CorpusPositionReader;
use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckAnalyse;

/**
 * What the Cyberpunk deck builder serves of a STORED analysis — cyberpunk E5/4.3 (ADR 0586): its freshness, its
 * `parameters`, each KPI's payload carried as stored, and beside it the values the tracked baseline situates, read by
 * the Core's {@see CorpusPositionReader} — the reader `app:deck:position` uses. Nothing here computes a KPI, and a
 * position is a rank and its denominator (`atOrBelow` of `of`), never a grade.
 *
 * **A payload is transported, never read**: its shape is the KPI's (a table may be a list of rows or a keyed map), and
 * this class walks it only to find the values the reader situated. Each position carries `keys`, the list of keys from
 * the KPI's payload down to the value, so the client reaches it without splitting a dotted path — a key holding a dot
 * would make that split ambiguous. The dotted path is not served beside them: on the reference deck it would add
 * one string to each of ~2 100 positions for what `keys.join('.')` gives.
 *
 * Freshness says the two causes a stored analysis no longer answers for the deck: the deck moved since (`deck`), or
 * the code that would answer today is not the one that answered (`algorithm`). A revision never noted (`null`, an
 * analysis of `make db`) is not a cause.
 */
final readonly class CyberpunkBuildAnalysisView
{
    public function __construct(private CorpusPositionReader $reader)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function view(
        Deck $deck,
        DeckAnalyse $analysis,
        ?CorpusBaseline $baseline,
        string $algorithmVersion,
    ): array {
        $result = new DeckAnalyseResult(
            cards: $analysis->getCards(),
            parameters: $analysis->getParameters(),
            payloads: $analysis->getPayloads(),
        );
        $report = $baseline === null
            ? null
            : $this->reader->report($result, $baseline, (string) $analysis->getAlgorithmVersion());

        return [
            'analysis' => $this->meta($deck, $analysis, $algorithmVersion),
            'baseline' => $report === null
                ? null
                : $report['baseline'] + ['algorithmDrift' => $report['algorithmDrift']],
            'parameters' => $analysis->getParameters(),
            'kpis' => $this->kpis($result->payloads, $report),
        ];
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
        ];
    }

    /**
     * One entry per payload, in the analyser's order: its identifier, its payload as stored, its situated values and
     * how many of its values the baseline cannot situate (`unsituated`, the reader's `unknownPaths`).
     *
     * @param array<mixed>              $payloads
     * @param array<string, mixed>|null $report
     *
     * @return list<array<string, mixed>>
     */
    private function kpis(array $payloads, ?array $report): array
    {
        /** @var array<string, array<string, mixed>> $positions */
        $positions = $report['positions'] ?? [];
        /** @var list<string> $unknown */
        $unknown = $report['unknownPaths'] ?? [];
        $kpis = [];
        foreach ($payloads as $id => $payload) {
            $id = (string) $id;
            $situated = [];
            if (\is_array($payload)) {
                $this->situate($payload, $id, [], $positions, $situated);
            }
            $kpis[] = [
                'id' => $id,
                'payload' => $payload,
                'positions' => $situated,
                'unsituated' => \count(array_filter(
                    $unknown,
                    static fn (string $path): bool => str_starts_with($path, $id . '.'),
                )),
            ];
        }

        return $kpis;
    }

    /**
     * Walks a payload whatever its shape, and keeps the leaves whose dotted path the reader situated.
     *
     * @param array<mixed>                        $node
     * @param list<string>                        $keys
     * @param array<string, array<string, mixed>> $positions
     * @param list<array<string, mixed>>          $situated
     */
    private function situate(array $node, string $prefix, array $keys, array $positions, array &$situated): void
    {
        foreach ($node as $key => $value) {
            $here = [...$keys, (string) $key];
            $path = $prefix . '.' . implode('.', $here);
            if (\is_array($value)) {
                $this->situate($value, $prefix, $here, $positions, $situated);
            } elseif (isset($positions[$path])) {
                $situated[] = self::position($here, $positions[$path]);
            }
        }
    }

    /**
     * @param list<string>         $keys
     * @param array<string, mixed> $position
     *
     * @return array<string, mixed>
     */
    private static function position(array $keys, array $position): array
    {
        return [
            'keys' => $keys,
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
