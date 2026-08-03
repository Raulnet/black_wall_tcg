<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckAnalyse;

use App\Core\Deck\Analysis\DeckAnalyseResult;
use App\Core\Deck\Entity\Deck;
use App\Repository\DeckRepository;

/**
 * Measures the numbers the documentation publishes against the corpus as it stands now.
 *
 * The accident this exists for is written down twice in the documents it reads: a CardAst
 * grammar fix moved Jayce's `mightUplift` from +0,357 to +0,500 and Garen's from +0,089 to
 * +0,178, and `Right of Conquest` doubled its potential — **without a single test going
 * red**, because no test asserts on the real corpus and the documents are prose. Every
 * enrichment of the AST can therefore make the documentation false in silence. That is the
 * gap this closes, and it closes it in the only direction that scales: the documents keep
 * publishing whatever they publish, and the corpus is asked whether it still agrees.
 *
 * It **does not persist anything**. `DeckAnalyseService` appends a version on every run by
 * design, and a check that wrote twenty rows into the history each time it was run would
 * make the history unreadable. The analyser is called directly, and the result is thrown
 * away — which also means the check reads today's corpus rather than the last stored run.
 */
final class RiftboundDocumentedValueChecker
{
    public const OK = 'ok';
    public const DRIFT = 'drift';
    public const NO_DECK = 'no-deck';
    public const NO_FIELD = 'no-field';

    public function __construct(
        private readonly DeckRepository $deckRepository,
        private readonly RiftboundDeckAnalyse $analyser,
    ) {
    }

    /**
     * @param list<RiftboundDocumentedValue> $values
     *
     * @return list<array{value: RiftboundDocumentedValue, status: string, measured: float|null}>
     */
    public function check(array $values): array
    {
        // One analysis per deck, not one per published value: a single table publishes four
        // columns about the same deck, and re-running twenty-seven KPI for each cell would
        // turn a check into a wait.
        $analyses = [];

        $results = [];
        foreach ($values as $value) {
            if (!\array_key_exists($value->deck, $analyses)) {
                $analyses[$value->deck] = $this->analyse($value->deck);
            }

            $results[] = $this->one($value, $analyses[$value->deck]);
        }

        return $results;
    }

    /**
     * @param list<array{value: RiftboundDocumentedValue, status: string, measured: float|null}> $results
     *
     * @return array<string, int>
     */
    public function tally(array $results): array
    {
        $tally = [self::OK => 0, self::DRIFT => 0, self::NO_DECK => 0, self::NO_FIELD => 0];
        foreach ($results as $result) {
            ++$tally[$result['status']];
        }

        return $tally;
    }

    /**
     * @return array{value: RiftboundDocumentedValue, status: string, measured: float|null}
     */
    private function one(RiftboundDocumentedValue $value, ?DeckAnalyseResult $analysis): array
    {
        if ($analysis === null) {
            return ['value' => $value, 'status' => self::NO_DECK, 'measured' => null];
        }

        $measured = $this->resolve($analysis, $value->kpi, $value->path);
        if ($measured === null) {
            return ['value' => $value, 'status' => self::NO_FIELD, 'measured' => null];
        }

        return [
            'value' => $value,
            'status' => $value->matches($measured) ? self::OK : self::DRIFT,
            'measured' => $measured,
        ];
    }

    /**
     * Walks a dotted path into a KPI payload. `null` when any step is missing — a path that
     * no longer resolves is itself a documented value going stale, so it is reported rather
     * than skipped.
     */
    private function resolve(DeckAnalyseResult $analysis, string $kpi, string $path): ?float
    {
        if (!property_exists($analysis, $kpi)) {
            return null;
        }

        /** @var mixed $node */
        $node = $analysis->{$kpi};
        foreach (explode('.', $path) as $step) {
            if (!\is_array($node) || !\array_key_exists($step, $node)) {
                return null;
            }

            /** @var mixed $node */
            $node = $node[$step];
        }

        return \is_int($node) || \is_float($node) ? (float) $node : null;
    }

    private function analyse(string $name): ?DeckAnalyseResult
    {
        $deck = $this->deckRepository->findOneBy(['name' => $name]);
        if (!$deck instanceof Deck) {
            return null;
        }

        return $this->analyser->analyse($deck, []);
    }
}
