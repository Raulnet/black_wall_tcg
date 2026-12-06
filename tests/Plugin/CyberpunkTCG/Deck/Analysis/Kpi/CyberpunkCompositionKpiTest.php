<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Core\Deck\Legality\LegalityCheck;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationCard;
use App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi\CyberpunkCompositionKpi;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkColor;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkRamLimits;
use App\Tests\Plugin\CyberpunkTCG\Deck\TrackedCorpus;
use PHPUnit\Framework\TestCase;

/**
 * `CyberpunkCompositionKpi` on populations built by hand (cyberpunk E5/2.6): the RAM Limits by E4's
 * `CyberpunkRamLimits`, the main deck counted by type, color, cost, Sell Tag and power, and the checklist copied.
 */
final class CyberpunkCompositionKpiTest extends TestCase
{
    public function testTheRamProfileGivesTheLimitTheHighestRamUsedAndTheMarginByColor(): void
    {
        $population = new CyberpunkDeckPopulation(
            [
                self::card('l1', 1, 'Legend', CyberpunkColor::Green, null, null, 2),
                self::card('l2', 1, 'Legend', CyberpunkColor::Green, 5, null, 2),
                self::card('l3', 1, 'Legend', CyberpunkColor::Yellow, null, null, null),
            ],
            [
                self::card('a', 3, 'Unit', CyberpunkColor::Green, 2, 4, 3),
                self::card('b', 2, 'Gear', CyberpunkColor::Green, 1, null, 1),
                self::card('c', 1, 'Program', CyberpunkColor::Yellow, 4, null, 1),
            ],
        );

        $payload = self::kpi()->ramProfile($population);

        self::assertSame([
            'Red' => ['limit' => 0, 'max_used' => null, 'margin' => null],
            'Green' => ['limit' => 4, 'max_used' => 3, 'margin' => 1],
            'Blue' => ['limit' => 0, 'max_used' => null, 'margin' => null],
            'Yellow' => ['limit' => 0, 'max_used' => 1, 'margin' => -1],
        ], $payload['colors']);
        self::assertSame(0, $payload['no_ram']);
    }

    public function testTheCompositionCountsTheMainDeckCopiesOnly(): void
    {
        $population = new CyberpunkDeckPopulation(
            [self::card('l1', 3, 'Legend', CyberpunkColor::Red, 9, 15, 2)],
            [
                self::card('a', 3, 'Unit', CyberpunkColor::Red, 2, 8, 2, false),
                self::card('b', 2, 'Unit', CyberpunkColor::Blue, 2, 0, 1, false),
                self::card('c', 3, 'Program', CyberpunkColor::Red, 1, null, 1),
                self::card('d', 1, 'Legend', CyberpunkColor::Red, null, null, 2),
            ],
        );

        $payload = self::kpi()->composition($population);

        self::assertSame(9, $payload['main_size']);
        self::assertSame(['Legend' => 1, 'Unit' => 5, 'Gear' => 0, 'Program' => 3], $payload['by_type']);
        self::assertSame(['Red' => 7, 'Green' => 0, 'Blue' => 2, 'Yellow' => 0], $payload['by_color']);
        self::assertSame(
            [['cost' => 1, 'copies' => 3], ['cost' => 2, 'copies' => 5], ['cost' => null, 'copies' => 1]],
            $payload['by_cost'],
        );
        self::assertSame(['with' => 4, 'without' => 5], $payload['by_sell_tag']);
        self::assertSame(
            [['power' => 0, 'copies' => 2], ['power' => 8, 'copies' => 3], ['power' => null, 'copies' => 4]],
            $payload['by_power'],
        );
        self::assertSame(['adr-0592'], $payload['assumptions']);
    }

    public function testThePayloadsAreRamProfileAndCompositionAndSerialiseAsJson(): void
    {
        $population = new CyberpunkDeckPopulation(
            [self::card('l1', 3, 'Legend', CyberpunkColor::Red, null, null, 2)],
            [self::card('a', 3, 'Unit', CyberpunkColor::Red, 0, 0, 2, false)],
        );

        $payloads = self::kpi()->payloads($population);

        self::assertSame(
            [CyberpunkCompositionKpi::RAM_PROFILE, CyberpunkCompositionKpi::COMPOSITION],
            array_keys($payloads),
        );
        self::assertSame($payloads, json_decode((string) json_encode($payloads, \JSON_PRESERVE_ZERO_FRACTION), true));
        self::assertSame([['cost' => 0, 'copies' => 3]], $payloads[CyberpunkCompositionKpi::COMPOSITION]['by_cost']);
    }

    public function testTheLegalityIsTheChecklistCopiedLineByLineWithItsRule(): void
    {
        $payloads = self::kpi()->legality([
            new LegalityCheck('3 Legends', LegalityCheck::PASS, '7.3', [], 'legends', 3, 3),
            new LegalityCheck('RAM', LegalityCheck::FAIL, '7.3.4', [12, 14], 'ramLimits', 2, 0),
            new LegalityCheck('Hors sections', LegalityCheck::OPEN, null, [], 'unread', 1, 0),
            new LegalityCheck('Trois Legends, un nom', LegalityCheck::PASS, '7.3', [], 'legendNames', 0, 0),
        ]);

        self::assertSame([CyberpunkCompositionKpi::LEGALITY], array_keys($payloads));
        $payload = $payloads[CyberpunkCompositionKpi::LEGALITY];
        self::assertSame(['7.3', '7.3.4'], $payload['rules']);
        self::assertSame(['pass' => 2, 'fail' => 1, 'open' => 1], $payload['statuses']);
        self::assertSame([
            'subject' => 'ramLimits',
            'status' => 'fail',
            'rule' => '7.3.4',
            'label' => 'RAM',
            'actual' => 2,
            'expected' => 0,
            'card_ids' => [12, 14],
        ], $payload['checks'][1]);
        $subjects = array_column($payload['checks'], 'subject');
        self::assertSame(['legends', 'ramLimits', 'unread', 'legendNames'], $subjects);
    }

    public function testEveryCitedRuleIsInTheRulebook(): void
    {
        $corpus = new TrackedCorpus();
        $population = new CyberpunkDeckPopulation([], [self::card('a', 1, 'Unit', CyberpunkColor::Red, 1, 1, 1)]);

        foreach (self::kpi()->payloads($population) as $payload) {
            foreach ($payload['rules'] as $number) {
                self::assertNotNull($corpus->rule($number), $number);
            }
        }
        self::assertStringContainsString('sum of its Legends’ RAM', (string) $corpus->rule('3.20.5.1'));
        self::assertStringContainsString('do not dictate ability to play', (string) $corpus->rule('3.20.6.1'));
        self::assertStringContainsString('Legend, Unit, Gear, or Program', (string) $corpus->rule('3.21.1'));
    }

    private static function kpi(): CyberpunkCompositionKpi
    {
        return new CyberpunkCompositionKpi(new CyberpunkRamLimits());
    }

    private static function card(
        string $id,
        int $copies,
        string $type,
        CyberpunkColor $color,
        ?int $cost,
        ?int $power,
        ?int $ram,
        bool $sellTag = true,
    ): CyberpunkPopulationCard {
        return new CyberpunkPopulationCard($id, $id, $copies, $type, $color, $cost, $power, $ram, $sellTag, []);
    }
}
