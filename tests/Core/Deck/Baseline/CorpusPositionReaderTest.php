<?php

declare(strict_types=1);

namespace App\Tests\Core\Deck\Baseline;

use App\Core\Deck\Analysis\DeckAnalyseResult;
use App\Core\Deck\Baseline\CorpusBaseline;
use App\Core\Deck\Baseline\CorpusBaselineBuilder;
use App\Core\Deck\Baseline\CorpusPositionReader;
use App\Core\Deck\Baseline\CorpusValueWalker;
use PHPUnit\Framework\TestCase;

/**
 * Situer un deck, et rien d'autre.
 *
 * Le test le plus important de ce fichier est celui qui vérifie une **absence** :
 * `testNothingInThePayloadGradesTheDeck`. Toute la doctrine de l'étape tient à ce qu'aucune
 * appréciation ne se glisse à côté du rang — la première fois qu'un champ `severity` ou
 * `status` apparaîtra ici, il paraîtra utile, et il aura fait de la position un verdict.
 */
final class CorpusPositionReaderTest extends TestCase
{
    public function testAPositionIsARankAndItsDenominator(): void
    {
        $baseline = $this->baseline([
            'a' => ['runeEconomy' => ['curveClearedTurn' => 3]],
            'b' => ['runeEconomy' => ['curveClearedTurn' => 4]],
            'c' => ['runeEconomy' => ['curveClearedTurn' => 6]],
        ]);

        $position = $this->reader()->position(
            AnalysisFactory::of(['runeEconomy' => ['curveClearedTurn' => 4]]),
            $baseline,
            'runeEconomy.curveClearedTurn',
        );

        self::assertNotNull($position);
        self::assertSame(4.0, $position->value);
        self::assertSame(2, $position->atOrBelow);
        self::assertSame(3, $position->of);
        self::assertFalse($position->outsideRange);
        self::assertEqualsWithDelta(2 / 3, $position->share(), 1e-9);
    }

    /**
     * Un analyseur qui publie plus de décimales que la ligne de base n'en garde ne fait pas
     * passer un deck du corpus sous sa propre valeur stockée (relevé sur One Piece, E3/4.2).
     */
    public function testTheValueIsRankedAtThePrecisionTheBaselineStores(): void
    {
        $baseline = $this->baseline([
            'a' => ['runeEconomy' => ['atLeast' => 0.999717]],
            'b' => ['runeEconomy' => ['atLeast' => 0.99999999999893]],
            'c' => ['runeEconomy' => ['atLeast' => 1.0]],
        ]);

        $position = $this->reader()->position(
            AnalysisFactory::of(['runeEconomy' => ['atLeast' => 0.99999999999893]]),
            $baseline,
            'runeEconomy.atLeast',
        );

        self::assertNotNull($position);
        self::assertSame(1.0, $position->value);
        self::assertSame(3, $position->atOrBelow);
        self::assertFalse($position->outsideRange);
    }

    public function testADeckBeyondTheCorpusIsFlaggedAsSuchRatherThanCappedAtTheTop(): void
    {
        $baseline = $this->baseline([
            'a' => ['boardPressure' => ['mightPerRune' => 0.9]],
            'b' => ['boardPressure' => ['mightPerRune' => 1.0]],
        ]);

        $position = $this->reader()->position(
            AnalysisFactory::of(['boardPressure' => ['mightPerRune' => 2.5]]),
            $baseline,
            'boardPressure.mightPerRune',
        );

        self::assertNotNull($position);
        self::assertTrue($position->outsideRange);
        self::assertSame(2, $position->atOrBelow);
        self::assertSame(1.0, $position->share(), 'Premier de deux reste premier de deux.');
    }

    public function testADeckWithoutAnAnswerHasNoShareRatherThanAShareOfZero(): void
    {
        $baseline = $this->baseline([
            'a' => ['runeEconomy' => ['curveClearedTurn' => 3]],
            'b' => ['runeEconomy' => ['curveClearedTurn' => null]],
        ]);

        $position = $this->reader()->position(
            AnalysisFactory::of(['runeEconomy' => ['curveClearedTurn' => null]]),
            $baseline,
            'runeEconomy.curveClearedTurn',
        );

        self::assertNotNull($position);
        self::assertNull($position->value);
        self::assertNull($position->share());
        self::assertSame(1, $position->undefined, 'L’effectif sans réponse est publié, pas absorbé.');
    }

    /**
     * Une ligne de base plus ancienne qu'un KPI ne doit pas faire disparaître le champ en
     * silence : c'est exactement le mode de panne que l'étape 0.2 existe pour attraper, un
     * cran plus bas.
     */
    public function testFieldsTheBaselinePredatesAreReportedNotSwallowed(): void
    {
        $baseline = $this->baseline(['a' => ['floodRisk' => ['share' => 0.2]]]);

        $report = $this->reader()->report(
            AnalysisFactory::of(['floodRisk' => ['share' => 0.3], 'tokenPressure' => ['mightUplift' => 0.5]]),
            $baseline,
            $baseline->algorithmVersion,
        );

        self::assertSame(['tokenPressure.mightUplift'], $report['unknownPaths']);
        self::assertArrayNotHasKey('tokenPressure.mightUplift', $report['positions']);
        self::assertFalse($report['algorithmDrift']);
    }

    public function testAnAlgorithmMismatchIsReportedBecauseTheTwoAnswerDifferentQuestions(): void
    {
        $report = $this->reader()->report(
            AnalysisFactory::of(['floodRisk' => ['share' => 0.3]]),
            $this->baseline(['a' => ['floodRisk' => ['share' => 0.2]]], '3.0'),
            '4.0',
        );

        self::assertTrue($report['algorithmDrift']);
    }

    /**
     * L'effectif et la provenance voyagent avec la lecture : un rang dont on ne voit pas le
     * dénominateur invite précisément la lecture que l'étape interdit.
     */
    public function testTheReportCarriesTheSampleItIsARankIn(): void
    {
        $report = $this->reader()->report(
            AnalysisFactory::of(['floodRisk' => ['share' => 0.3]]),
            $this->baseline(['a' => ['floodRisk' => ['share' => 0.2]]]),
            '3.0',
        );

        self::assertSame(1, $report['baseline']['deckCount']);
        self::assertNotSame('', $report['baseline']['provenance']);
        self::assertArrayHasKey('generatedAt', $report['baseline']);
    }

    public function testNothingInThePayloadGradesTheDeck(): void
    {
        $report = $this->reader()->report(
            AnalysisFactory::of(['floodRisk' => ['share' => 0.9]]),
            $this->baseline([
                'a' => ['floodRisk' => ['share' => 0.1]],
                'b' => ['floodRisk' => ['share' => 0.2]],
            ]),
            '3.0',
        );

        $serialised = (string) json_encode($report);
        foreach (['severity', 'status', 'grade', 'score', 'good', 'bad', 'warning'] as $judgement) {
            self::assertStringNotContainsStringIgnoringCase(
                $judgement,
                $serialised,
                'Une position dit où, jamais si c’est bien.',
            );
        }
    }

    /**
     * @param array<string, array<string, array<string, mixed>>> $decks nom => payloads
     */
    private function baseline(array $decks, string $algorithmVersion = '3.0'): CorpusBaseline
    {
        $corpus = [];
        foreach ($decks as $name => $payloads) {
            $corpus[$name] = AnalysisFactory::of($payloads);
        }

        /** @var array<string, DeckAnalyseResult> $corpus */
        return (new CorpusBaselineBuilder(new CorpusValueWalker()))->build(
            game: 'riftbound',
            algorithmVersion: $algorithmVersion,
            corpus: $corpus,
            provenance: 'corpus de test',
        );
    }

    private function reader(): CorpusPositionReader
    {
        return new CorpusPositionReader(new CorpusValueWalker());
    }
}
