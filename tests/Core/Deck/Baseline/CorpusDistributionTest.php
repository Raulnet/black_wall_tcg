<?php

declare(strict_types=1);

namespace App\Tests\Core\Deck\Baseline;

use App\Core\Deck\Baseline\CorpusDistribution;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Les quantiles sont des **statistiques d'ordre**, jamais des interpolations.
 *
 * C'est la propriété que tout le reste de l'étape 2 suppose : un seuil publié doit être une
 * valeur qu'un deck a réellement produite, sinon la ligne de base invente un nombre — ce que
 * `PROJECT_GUIDELINES.md` interdit et ce que la médiane linéaire habituelle ferait sur tout
 * effectif pair.
 */
final class CorpusDistributionTest extends TestCase
{
    private const PRECISION = 6;

    /**
     * @param list<float> $values
     */
    #[DataProvider('quantileCases')]
    public function testQuantilesAreObservedValues(array $values, float $q1, float $median, float $q3): void
    {
        $distribution = CorpusDistribution::of($values, self::PRECISION);

        self::assertSame($q1, $distribution->q1);
        self::assertSame($median, $distribution->median);
        self::assertSame($q3, $distribution->q3);

        foreach ([$distribution->q1, $distribution->median, $distribution->q3] as $quantile) {
            self::assertContains($quantile, $distribution->values, 'Un quantile doit être une valeur observée.');
        }
    }

    /**
     * @return iterable<string, array{list<float>, float, float, float}>
     */
    public static function quantileCases(): iterable
    {
        // rang = ceil(p × n), 1-indexé. Sur 4 valeurs : 1, 2, 3.
        yield 'effectif pair' => [[4.0, 1.0, 3.0, 2.0], 1.0, 2.0, 3.0];
        // Sur 5 valeurs : ceil(1,25)=2, ceil(2,5)=3, ceil(3,75)=4.
        yield 'effectif impair' => [[5.0, 4.0, 3.0, 2.0, 1.0], 2.0, 3.0, 4.0];
        yield 'valeur unique' => [[7.5], 7.5, 7.5, 7.5];
        yield 'corpus constant' => [[2.0, 2.0, 2.0], 2.0, 2.0, 2.0];
    }

    public function testMedianOfAnEvenCorpusIsTheLowerMiddleValueNotTheirMean(): void
    {
        // La contrepartie assumée du rang le plus proche : 0,5 n'est ici la valeur d'aucun
        // deck, donc la médiane ne peut pas y tomber. `rank = ceil(0,5 × 2) = 1`.
        $distribution = CorpusDistribution::of([0.0, 1.0], self::PRECISION);

        self::assertSame(0.0, $distribution->median);
    }

    public function testNullIsCountedRatherThanDropped(): void
    {
        $distribution = CorpusDistribution::of([1.0, null, 3.0, null, null], self::PRECISION);

        self::assertSame(2, $distribution->count());
        self::assertSame(3, $distribution->undefined);
        self::assertSame(1.0, $distribution->min);
        self::assertSame(3.0, $distribution->max);
    }

    /**
     * `exhaustionTurn` est `null` sur les vingt decks du corpus : « aucun deck ne s'épuise
     * dans la fenêtre » est une réponse, et elle doit survivre au stockage.
     */
    public function testAPathThatIsNullEverywhereKeepsItsCount(): void
    {
        $distribution = CorpusDistribution::of([null, null, null], self::PRECISION);

        self::assertSame(0, $distribution->count());
        self::assertSame(3, $distribution->undefined);
        self::assertNull($distribution->median);
        self::assertTrue($distribution->outsideRange(0.0), 'Sans étendue, tout est hors étendue.');
    }

    public function testAtOrBelowCountsTiesWithTheDeck(): void
    {
        $distribution = CorpusDistribution::of([1.0, 2.0, 2.0, 5.0], self::PRECISION);

        self::assertSame(0, $distribution->atOrBelow(0.5));
        self::assertSame(3, $distribution->atOrBelow(2.0), 'Un ex æquo compte avec le deck, pas contre lui.');
        self::assertSame(4, $distribution->atOrBelow(9.0));
    }

    public function testOutsideRangeSeparatesHighestFromBeyond(): void
    {
        $distribution = CorpusDistribution::of([1.0, 2.0, 3.0], self::PRECISION);

        self::assertFalse($distribution->outsideRange(3.0), 'Le plus haut du corpus est dans le corpus.');
        self::assertTrue($distribution->outsideRange(3.5));
        self::assertTrue($distribution->outsideRange(0.5));
    }

    public function testValuesSurviveARoundTripThroughTheStoredShape(): void
    {
        $distribution = CorpusDistribution::of([0.3452, null, 0.6415, 0.1], self::PRECISION);

        $restored = CorpusDistribution::fromArray([
            'values' => $distribution->values,
            'undefined' => $distribution->undefined,
        ]);

        self::assertSame($distribution->values, $restored->values);
        self::assertSame($distribution->undefined, $restored->undefined);
        self::assertSame($distribution->median, $restored->median);
    }

    public function testRoundingHappensOnceAtTheDeclaredPrecision(): void
    {
        $distribution = CorpusDistribution::of([0.12345649, 0.1234565], self::PRECISION);

        self::assertSame([0.123456, 0.123457], $distribution->values);
    }
}
