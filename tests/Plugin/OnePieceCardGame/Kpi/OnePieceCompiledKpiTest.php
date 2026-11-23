<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Kpi;

use App\Core\Math\Hypergeometric;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceCompiledKnowledge;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceCompiledKpi;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceCompiledSecondLotKpi;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceEffectChainKpi;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceEffectDefenseKpi;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceEffectDonKpi;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceEffectDrawKpi;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceEffectRemovalKpi;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceEffectRows;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceEngineCoverageKpi;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceLeaderConditionKpi;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulation;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceSearchTargetKpi;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceTrashLifeKpi;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceTriggerEffectKpi;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceTurnModel;
use PHPUnit\Framework\TestCase;

/**
 * The five KPI that read the compiled effect (one-piece E3/2.8), each held to its EXACT value on the demonstration
 * deck and the synthetic artifacts of {@see OnePieceCompiledFixture}: the counts by `assertSame`, every probability as
 * a fraction of binomials computed here in integers (`verification.md#discipline`), and the « not measured » case.
 */
final class OnePieceCompiledKpiTest extends TestCase
{
    private const EPSILON = 1e-12;

    private OnePieceCompiledFixture $fixture;

    public static function compiled(Hypergeometric $h, OnePieceTurnModel $turns, string $dir): OnePieceCompiledKpi
    {
        $rows = new OnePieceEffectRows($h, $turns);

        return new OnePieceCompiledKpi(
            new OnePieceCompiledKnowledge($dir),
            new OnePieceEffectDrawKpi($rows),
            new OnePieceEffectRemovalKpi($rows),
            new OnePieceEffectDonKpi($rows, $turns),
            new OnePieceLeaderConditionKpi(),
            new OnePieceEngineCoverageKpi($dir),
            new OnePieceCompiledSecondLotKpi(
                new OnePieceSearchTargetKpi($rows, $h),
                new OnePieceEffectDefenseKpi($rows),
                new OnePieceTriggerEffectKpi($rows, $h),
                new OnePieceEffectChainKpi($rows),
                new OnePieceTrashLifeKpi($rows),
            ),
        );
    }

    protected function setUp(): void
    {
        $this->fixture = new OnePieceCompiledFixture();
    }

    protected function tearDown(): void
    {
        $this->fixture->remove();
    }

    public function test_draw_and_search_count_three_groups_and_draw_them_by_turn(): void
    {
        $payload = $this->payloads()[OnePieceEffectDrawKpi::ID];

        self::assertSame('measured', $payload['status']);
        self::assertSame(['all' => 11, 'possible' => 8, 'unconditional' => 4], $payload['copies']);
        self::assertSame([
            'card_draw' => ['all' => 7, 'possible' => 4, 'unconditional' => 4],
            'deck_search' => ['all' => 4, 'possible' => 4, 'unconditional' => 0],
        ], $payload['by_family']);
        self::assertSame(['OP16-002', 'OP17-013', 'OP16-118'], array_column($payload['cards'], 'number'));
        self::assertSame(['kind' => 'up_to_n', 'value' => 2], $payload['cards'][1]['entries'][0]['quantity']);
        self::assertTrue($payload['cards'][1]['entries'][0]['never']);
        self::assertSame(['OP16-001'], array_column($payload['leader'], 'number'));
        self::assertSame(self::unread(), $payload['unread']);
        $first = $payload['seen_by_turn']['first'];
        self::assertEqualsWithDelta(1 - self::c(42, 5) / self::c(50, 5), $first[1]['possible'], self::EPSILON);
        self::assertEqualsWithDelta(1 - self::c(46, 5) / self::c(50, 5), $first[1]['unconditional'], self::EPSILON);
        $second = $payload['seen_by_turn']['second'][3];
        self::assertSame(8, $second['cards_seen']);
        self::assertEqualsWithDelta(1 - self::c(42, 8) / self::c(50, 8), $second['possible'], self::EPSILON);
    }

    public function test_removal_counts_opponent_characters_by_kind_and_bound(): void
    {
        $payload = $this->payloads()[OnePieceEffectRemovalKpi::ID];

        self::assertSame(['all' => 11, 'possible' => 8, 'unconditional' => 4], $payload['copies']);
        self::assertSame([
            'hand' => ['all' => 4, 'possible' => 4, 'unconditional' => 0],
            'ko' => ['all' => 7, 'possible' => 4, 'unconditional' => 4],
            'rest' => ['all' => 4, 'possible' => 0, 'unconditional' => 0],
        ], self::sorted($payload['by_kind']));
        self::assertSame([
            'base_power_or_less_2000' => ['all' => 4, 'possible' => 4, 'unconditional' => 4],
            'cost_or_less_3' => ['all' => 3, 'possible' => 0, 'unconditional' => 0],
            'cost_or_less_4' => ['all' => 4, 'possible' => 4, 'unconditional' => 0],
            'none' => ['all' => 4, 'possible' => 0, 'unconditional' => 0],
        ], $payload['by_bound']);
        self::assertSame(
            [['effect' => 't0', 'node' => 't0.i0', 'number' => 'OP17-015', 'reason' => 'owner:this']],
            $payload['excluded'],
        );
        $first = $payload['seen_by_turn']['first'][1];
        self::assertEqualsWithDelta(1 - self::c(46, 5) / self::c(50, 5), $first['unconditional'], self::EPSILON);
    }

    public function test_don_acceleration_reads_the_amounts_and_the_turn_at_best(): void
    {
        $payload = $this->payloads()[OnePieceEffectDonKpi::ID];

        self::assertSame(['all' => 8, 'possible' => 8, 'unconditional' => 8], $payload['gain_copies']);
        self::assertSame(['all' => 4, 'possible' => 4, 'unconditional' => 4], $payload['return_copies']);
        self::assertSame(
            [['effect' => 't0', 'node' => 't0.i0', 'number' => 'OP17-009', 'reason' => 'also_returns']],
            $payload['not_in_best'],
        );
        $expected = [
            1 => [[1, 1, null], [1, 1, null]], 2 => [[2, 1, 'OP16-001'], [1, 1, null]],
            3 => [[2, 2, null], [2, 1, 'OP16-001']], 4 => [[3, 2, 'OP16-001'], [2, 2, null]],
            5 => [[3, 3, null], [3, 2, 'OP16-001']], 6 => [[4, 3, 'OP16-001'], [3, 3, null]],
            7 => [[4, 4, null], [4, 3, 'OP16-001']], 8 => [[5, 4, 'OP16-001'], [4, 3, 'OP16-009']],
        ];
        foreach ($expected as $cost => [$first, $second]) {
            self::assertSame(
                ['at_best' => $first[1], 'by' => $first[2], 'without' => $first[0]],
                $payload['by_cost'][$cost]['first'],
                "cost {$cost}, first",
            );
            self::assertSame(
                ['at_best' => $second[1], 'by' => $second[2], 'without' => $second[0]],
                $payload['by_cost'][$cost]['second'],
                "cost {$cost}, second",
            );
        }
    }

    public function test_leader_conditions_are_read_against_the_decks_leader(): void
    {
        $payload = $this->payloads()[OnePieceLeaderConditionKpi::ID];

        self::assertSame(['share' => 4 / 11, 'total' => 11, 'with_leader_condition' => 4], $payload['effects']);
        self::assertSame(['share' => 9 / 36, 'total' => 36, 'with_leader_condition' => 9], $payload['effect_copies']);
        self::assertSame(['met' => 1, 'never' => 1, 'other_branch' => 1, 'unread' => 1], $payload['by_verdict']);
        self::assertSame(['power' => 1], $payload['unread_forms']);
        self::assertSame([['effect' => 't0', 'number' => 'OP17-013', 'site' => 't0.i0']], $payload['never']);
        self::assertSame(
            [['OP16-001', 't0.i0', 'other_branch'], ['OP16-001', 't1.i0', 'unread'], ['OP16-118', 't0.i0', 'met'],
                ['OP17-013', 't0.i0', 'never']],
            array_map(static fn (array $s): array => [$s['number'], $s['site'], $s['verdict']], $payload['sites']),
        );
        self::assertSame(
            ['form' => 'name', 'value' => 'Edward.Newgate', 'verdict' => 'not_met'],
            $payload['sites'][3]['leaves'][0],
        );
    }

    public function test_engine_coverage_copies_the_engine_ledger_card_by_card(): void
    {
        $payload = $this->payloads()[OnePieceEngineCoverageKpi::ID];

        self::assertSame([
            'jouable_en_entier' => ['cards' => 12, 'copies' => 40],
            'non_executee' => ['cards' => 1, 'copies' => 4],
            'partielle' => ['cards' => 1, 'copies' => 3],
            'sans_effet' => ['cards' => 1, 'copies' => 2],
        ], $payload['by_state']);
        self::assertSame(['OP16-021'], $payload['not_in_ledger']);
        $partial = array_values(array_filter($payload['cards'], static fn (array $c): bool => 'OP17-013'
            === $c['number']))[0];
        self::assertSame([['effect' => 't0', 'missing' => 'draw']], $partial['remainders']);
        self::assertSame(self::unread(), $payload['unread']);
    }

    public function test_without_the_index_the_four_effect_families_are_not_measured_and_nothing_throws(): void
    {
        $payloads = $this->payloads(index: false);

        foreach ([OnePieceEffectDrawKpi::ID, OnePieceEffectRemovalKpi::ID, OnePieceEffectDonKpi::ID,
            OnePieceLeaderConditionKpi::ID] as $id) {
            self::assertSame('not_measured', $payloads[$id]['status'], $id);
            self::assertSame(['reason', 'status'], array_keys($payloads[$id]), $id);
        }
        self::assertSame('measured', $payloads[OnePieceEngineCoverageKpi::ID]['status']);
        self::assertNull($payloads[OnePieceEngineCoverageKpi::ID]['unread']);
    }

    public function test_without_any_file_every_new_family_is_not_measured(): void
    {
        $payloads = self::compiled(new Hypergeometric(), new OnePieceTurnModel(), $this->fixture->dir)
            ->payloads($this->population());

        foreach ($payloads as $id => $payload) {
            self::assertSame('not_measured', $payload['status'], $id);
        }
        self::assertStringContainsString('artefacts absents', $payloads[OnePieceEffectDrawKpi::ID]['reason']);
    }

    public function test_the_payloads_are_identical_twice(): void
    {
        self::assertSame(json_encode($this->payloads()), json_encode($this->payloads()));
    }

    /** @return array<string, array<string, mixed>> */
    private function payloads(bool $index = true): array
    {
        if (!is_dir($this->fixture->dir)) {
            $this->fixture->write($index);
        }

        return self::compiled(new Hypergeometric(), new OnePieceTurnModel(), $this->fixture->dir)
            ->payloads($this->population());
    }

    private function population(): OnePiecePopulation
    {
        $population = (new OnePieceDemonstrationDeck())->ace();
        $population->leader->setEnglishName('Portgas.D.Ace')->setEnglishTypes(['Whitebeard Pirates']);

        return $population;
    }

    /** @return list<array{number: string, state: string}> */
    private static function unread(): array
    {
        return [['number' => 'OP16-021', 'state' => 'unread'], ['number' => 'OP17-012', 'state' => 'partial'],
            ['number' => 'OP18-014', 'state' => 'absent']];
    }

    /**
     * @param array<string, mixed> $map
     *
     * @return array<string, mixed>
     */
    private static function sorted(array $map): array
    {
        ksort($map, \SORT_STRING);

        return $map;
    }

    private static function c(int $n, int $k): int
    {
        $result = 1;
        for ($i = 1; $i <= $k; ++$i) {
            $result = intdiv($result * ($n - $k + $i), $i);
        }

        return $result;
    }
}
