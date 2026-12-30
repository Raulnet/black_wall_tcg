<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Playbook;

use App\Core\Math\Hypergeometric;
use App\Plugin\CyberpunkTCG\Playbook\DeckDraws;
use App\Plugin\CyberpunkTCG\Playbook\HandWeights;
use PHPUnit\Framework\TestCase;

/**
 * {@see DeckDraws} and {@see HandWeights} (cyberpunk E18/2.3, `document/playbook/README.md#calcul-main`): against every
 * hand of a small list, dealt one by one, then on the numbers the example of the opening hand writes.
 */
final class HandWeightsTest extends TestCase
{
    private const string EXAMPLE = __DIR__.'/../../../../src/Plugin/CyberpunkTCG/document/playbook/hands-example.json';

    /** Eleven cards: 462 hands of six. */
    private const array COPIES = ['a' => 3, 'b' => 2, 'c' => 3, 'd' => 1, 'e' => 2];
    private const array WEIGHTS = ['a' => 12.5, 'b' => -4.96, 'c' => 0, 'd' => 7.44, 'e' => -17.65];

    public function testARedrawIsTheAverageOfEveryHand(): void
    {
        $weights = new HandWeights(new DeckDraws(self::COPIES), self::WEIGHTS);
        $hands = self::draws(self::cards(), 6);
        self::assertCount(462, $hands);
        $sum = array_sum(array_map(static fn (array $hand): int|float|null => $weights->value($hand), $hands));
        self::assertSame(round($sum / 462, 2), $weights->redraw());
        self::assertLessThan(0, $weights->redraw());
    }

    public function testAChanceIsTheShareOfTheHands(): void
    {
        $draws = new DeckDraws(self::COPIES);
        $hands = self::draws(self::cards(), 6);
        foreach ([[], ['a'], ['d'], ['a', 'b'], ['b', 'd', 'e'], ['a', 'b', 'c', 'd', 'e']] as $wanted) {
            $with = array_filter($hands, static fn (array $hand): bool => [] === array_diff($wanted, $hand));
            self::assertEqualsWithDelta(\count($with) / 462, $draws->opening($wanted), 1e-12, implode(' ', $wanted));
        }
        // No draw brings a card that is not of the main deck.
        self::assertSame(0.0, $draws->opening(['a', 'a-legend']));
    }

    /** The hand holds a, a, c, c, c, e: it leaves a, b, b, d, e, and a turn draws one. */
    public function testAMissingCardIsDrawnFromWhatTheHandLeaves(): void
    {
        $draws = new DeckDraws(self::COPIES);
        foreach ([1, 2, 3, 5] as $turn) {
            $drawn = self::draws(['a', 'b', 'b', 'd', 'e'], $turn);
            foreach ([['b'], ['d'], ['b', 'd']] as $missing) {
                $with = array_filter($drawn, static fn (array $of): bool => [] === array_diff($missing, $of));
                self::assertEqualsWithDelta(\count($with) / \count($drawn), $draws->by($missing, $turn), 1e-12);
            }
        }
        self::assertSame(0.0, $draws->by(['b', 'd'], 1));
        // The deck has no more to give.
        self::assertSame(1.0, $draws->by(['b', 'd'], 9));
    }

    /** With the opening hand before it, it is `seen_by_turn`: one copy at least among the 6 + T cards seen. */
    public function testItIsTheChanceOfTheDeckAnalysisOnceTheHandIsKnown(): void
    {
        $draws = new DeckDraws(['wanted' => 3, 'others' => 37]);
        $opening = $draws->opening(['wanted']);
        foreach (range(1, 10) as $turn) {
            self::assertEqualsWithDelta(
                (new Hypergeometric())->atLeastOne(40, 3, 6 + $turn),
                $opening + (1 - $opening) * $draws->by(['wanted'], $turn),
                1e-12,
            );
        }
    }

    public function testTheNumbersOfTheExampleAreThoseItWrites(): void
    {
        ['hands' => $hands, 'plans' => $plans] = json_decode(
            (string) file_get_contents(self::EXAMPLE),
            true,
            512,
            \JSON_THROW_ON_ERROR,
        );
        $draws = new DeckDraws(array_column($hands['cards'], 'copies', 'card'));
        $positions = [
            [$hands['matchups'][0]['second'], $plans['matchups'][0]['second']['plans']],
            [$hands['matchups'][1]['second'], []],
            [$hands['generalist']['second'], $plans['generalist']['second']['plans']],
        ];
        foreach ($positions as [$answer, $of]) {
            $weights = new HandWeights($draws, array_column($answer['cards'], 'weight', 'card'));
            self::assertSame($answer['redraw'], $weights->redraw());
            $ultimate = [];
            foreach ($of as $rank => $plan) {
                $ultimate[] = ['plan' => $rank] + $weights->ultimate($plan);
            }
            self::assertSame($answer['ultimate'], $ultimate);
        }
        $legends = [
            'adam-smasher-ender-of-legends', 'river-ward-detective-on-the-hunt', 'viktor-vektor-sit-down-and-relax',
        ];
        self::assertSame($hands['functional'], [
            'first' => $draws->functional(null, $legends),
            'second' => $draws->functional($plans['generalist']['second']['plans'][0], $legends),
        ]);
    }

    public function testAnUltimateHandIsTheSixHeaviestPieces(): void
    {
        $copies = array_fill_keys(range('a', 'g'), 2);
        $pools = [['a', 'b', 'c', 'legend'], ['a', 'd', 'e', 'f'], ['g']];
        $plan = ['steps' => array_map(static fn (array $pool): array => ['pool' => $pool], $pools)];
        $weighed = ['a' => 1, 'b' => 2, 'c' => 2, 'd' => -3, 'e' => 0, 'f' => 5, 'g' => -1];
        $ultimate = static fn (array $weights, array $of): array
            => (new HandWeights(new DeckDraws($copies), $weights))->ultimate($of);
        self::assertSame(['f', 'b', 'c', 'a', 'e', 'g'], $ultimate($weighed, $plan)['cards']);
        self::assertSame(['cards' => null, 'chance' => null], $ultimate(['b' => null] + $weighed, $plan));

        // Six pieces or fewer are all of it, weighed or not: the one without a weight comes last.
        $shorter = ['steps' => \array_slice($plan['steps'], 0, 2)];
        self::assertSame(['f', 'c', 'a', 'e', 'd', 'b'], $ultimate(['b' => null] + $weighed, $shorter)['cards']);
        // A plan of Legends alone has no piece.
        self::assertSame(['cards' => [], 'chance' => 1], $ultimate($weighed, ['steps' => [['pool' => ['legend']]]]));
    }

    public function testAListThatDealsNoHandIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new DeckDraws(['a' => 3, 'b' => 2]);
    }

    /** @return list<string> the small list, copy by copy */
    private static function cards(): array
    {
        $cards = [];
        foreach (self::COPIES as $card => $copies) {
            array_push($cards, ...array_fill(0, $copies, $card));
        }

        return $cards;
    }

    /**
     * @param list<string> $cards
     *
     * @return list<list<string>> every way to take that many of them, two copies being two cards
     */
    private static function draws(array $cards, int $size): array
    {
        if (0 === $size) {
            return [[]];
        }
        $draws = [];
        foreach ($cards as $at => $card) {
            foreach (self::draws(\array_slice($cards, $at + 1), $size - 1) as $rest) {
                $draws[] = [$card, ...$rest];
            }
        }

        return $draws;
    }
}
