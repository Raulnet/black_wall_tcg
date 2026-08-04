<?php

declare(strict_types=1);

namespace App\Core\Deck\Baseline;

use App\Core\Deck\Analysis\DeckAnalyseResult;

/**
 * Turns a set of analysed decks into a `CorpusBaseline`.
 *
 * It knows no game: it walks the payloads through `CorpusValueWalker` and distributes what
 * comes out. That is what lets a second game get a baseline the day it gets an analyser,
 * without a line here changing (`.agent/architecture.md`).
 *
 * **A path missing from a deck is not a zero.** `combatModifiers.byKeyword.shield.copies`
 * exists on the fourteen decks that play a `Shield` and nowhere else; counting the other six
 * as 0 would publish a median of 0 for a field whose median, among the decks that have it, is
 * 3. The distribution therefore carries its own `count`, and it is that count — not the
 * corpus size — that the caller must read beside the quantiles. This is rule 3 of the step
 * ("l'effectif est publié avec le seuil") applied per path rather than per corpus.
 */
final class CorpusBaselineBuilder
{
    /**
     * Decimals kept on every stored value.
     *
     * Six, and it is measured rather than picked: on the twenty Riftbound decks, rounding
     * here merges **zero** pairs of distinct values across the 669 paths that have any, and
     * the smallest gap between two distinct values of one path is exactly 1e-6
     * (`screwRisk.2.probability`). That floor is not a coincidence — the plugin already
     * publishes its probabilities at six decimals (`RiftboundAnalysisWindow::round()`), so
     * this rounding takes back nothing the analysis ever offered.
     *
     * What it buys is a tracked file that does not churn on floating-point noise. A baseline
     * whose diff only shows what genuinely moved is the entire reason it is in git rather
     * than in `var/`.
     *
     * A game whose analyser published more decimals would lose rank here. The precision is
     * therefore stored **in the file** (`method.precision`) rather than assumed by readers,
     * so the day that happens the file says what it did.
     */
    public const PRECISION = 6;

    public function __construct(private readonly CorpusValueWalker $walker)
    {
    }

    /**
     * @param array<string, DeckAnalyseResult> $corpus deck name => its analysis
     */
    public function build(
        string $game,
        string $algorithmVersion,
        array $corpus,
        string $provenance,
        ?\DateTimeImmutable $generatedAt = null,
    ): CorpusBaseline {
        $observations = [];
        foreach ($corpus as $result) {
            foreach ($this->walker->values($result) as $path => $value) {
                $observations[$path][] = $value;
            }
        }

        ksort($observations);

        $distributions = [];
        foreach ($observations as $path => $values) {
            $distributions[$path] = CorpusDistribution::of($values, self::PRECISION);
        }

        return new CorpusBaseline(
            game: $game,
            algorithmVersion: $algorithmVersion,
            generatedAt: $generatedAt ?? new \DateTimeImmutable(),
            decks: array_keys($corpus),
            provenance: $provenance,
            precision: self::PRECISION,
            distributions: $distributions,
        );
    }
}
