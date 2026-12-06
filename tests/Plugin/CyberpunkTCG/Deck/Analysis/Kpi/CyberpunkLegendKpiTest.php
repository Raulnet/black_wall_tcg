<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationCard;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkLegendKpi;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkColor;
use App\Tests\Plugin\CyberpunkTCG\Deck\TrackedCorpus;
use PHPUnit\Framework\TestCase;

/**
 * `CyberpunkLegendKpi` on populations built by hand (cyberpunk E5/2.6): the cost decides whether a Legend can join the
 * field, never its keyword, and a given Legend is face up after k calls with probability k / 3.
 */
final class CyberpunkLegendKpiTest extends TestCase
{
    public function testALegendWithACostCanJoinTheFieldAndOneWithoutCannot(): void
    {
        $payload = (new CyberpunkLegendKpi())->legendProfile(self::population([
            self::legend('a', null, []),
            self::legend('b', 5, []),
            self::legend('c', null, ['go_solo']),
        ]));

        self::assertSame([false, true, false], array_column($payload['legends'], 'can_join_field'));
        self::assertSame(1, $payload['can_join_field']);
        self::assertSame(['adr-0581'], $payload['assumptions']);
    }

    public function testEachLegendCarriesItsPrintedCharacteristicsAndItsCompiledKeywords(): void
    {
        $payloads = (new CyberpunkLegendKpi())->payloads(self::population([
            self::legend('a', 9, ['go_solo', 'play']),
            self::legend('b', null, []),
            self::legend('c', null, []),
        ]));

        self::assertSame([CyberpunkLegendKpi::LEGEND_PROFILE], array_keys($payloads));
        self::assertSame([
            'card_id' => 'a',
            'name' => 'Legend a',
            'copies' => 1,
            'color' => 'Red',
            'cost' => 9,
            'can_join_field' => true,
            'keywords' => ['go_solo', 'play'],
            'sell_tag' => true,
            'ram' => 2,
        ], $payloads[CyberpunkLegendKpi::LEGEND_PROFILE]['legends'][0]);
    }

    public function testAGivenLegendIsFaceUpAfterKCallsWithProbabilityKOverThree(): void
    {
        $payload = (new CyberpunkLegendKpi())->legendProfile(self::population([]));

        self::assertSame([
            ['calls' => 0, 'probability' => 0.0],
            ['calls' => 1, 'probability' => 0.333333],
            ['calls' => 2, 'probability' => 0.666667],
            ['calls' => 3, 'probability' => 1.0],
        ], $payload['face_up_after_calls']);
    }

    public function testACardOfTheLegendsSectionThatIsNoLegendIsNotProfiled(): void
    {
        $unit = new CyberpunkPopulationCard('u', 'Unit u', 1, 'Unit', CyberpunkColor::Red, 3, 4, 2, false, []);

        $payload = (new CyberpunkLegendKpi())->legendProfile(self::population([self::legend('a', 5, []), $unit]));

        self::assertSame(['a'], array_column($payload['legends'], 'card_id'));
    }

    public function testThePayloadIsJsonSerialisable(): void
    {
        $payload = (new CyberpunkLegendKpi())->payloads(self::population([self::legend('a', 5, ['call'])]));

        self::assertSame($payload, json_decode((string) json_encode($payload, \JSON_PRESERVE_ZERO_FRACTION), true));
    }

    public function testEveryCitedRuleIsInTheRulebook(): void
    {
        $corpus = new TrackedCorpus();
        $payload = (new CyberpunkLegendKpi())->legendProfile(self::population([]));

        foreach ($payload['rules'] as $number) {
            self::assertNotNull($corpus->rule($number), $number);
        }
        self::assertStringContainsString('cannot be played to the field', (string) $corpus->rule('4.5.3'));
        self::assertStringContainsString('by paying its cost', (string) $corpus->rule('4.5'));
        self::assertStringContainsString('You cannot look at them', (string) $corpus->rule('5.7.4.1'));
        self::assertStringContainsString('choose any one', (string) $corpus->rule('11.14.1.1'));
        self::assertStringContainsString('face-down', (string) $corpus->rule('7.7.3'));
    }

    /** @param list<CyberpunkPopulationCard> $legends */
    private static function population(array $legends): CyberpunkDeckPopulation
    {
        return new CyberpunkDeckPopulation($legends, []);
    }

    /** @param list<string> $keywords */
    private static function legend(string $id, ?int $cost, array $keywords): CyberpunkPopulationCard
    {
        return new CyberpunkPopulationCard(
            $id,
            'Legend '.$id,
            1,
            'Legend',
            CyberpunkColor::Red,
            $cost,
            null,
            2,
            true,
            ['status' => 'complete', 'lines' => array_map(
                static fn (string $keyword): array => ['kind' => 'keyword', 'keyword' => $keyword],
                $keywords,
            )],
        );
    }
}
