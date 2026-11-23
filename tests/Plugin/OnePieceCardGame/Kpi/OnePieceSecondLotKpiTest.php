<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Kpi;

use App\Core\Math\Hypergeometric;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceCompiledKnowledge;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceCompiledKpi;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceEffectChainKpi;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceEffectDefenseKpi;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceSearchTargetKpi;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceTrashLifeKpi;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceTriggerEffectKpi;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceTurnModel;
use PHPUnit\Framework\TestCase;

/**
 * The five KPI of the second lot that read the compiled effect (one-piece E3/2.9), each held to its EXACT value on the
 * demonstration deck and the synthetic artifacts of {@see OnePieceSecondLotFixture}: counts by `assertSame`, every
 * probability as a fraction of binomials computed here in integers (`verification.md#discipline`), and « not
 * measured » without the artifacts.
 */
final class OnePieceSecondLotKpiTest extends TestCase
{
    private const EPSILON = 1e-12;
    private const SECOND_LOT = [OnePieceEffectChainKpi::ID, OnePieceEffectDefenseKpi::ID, OnePieceSearchTargetKpi::ID,
        OnePieceTrashLifeKpi::ID, OnePieceTriggerEffectKpi::ID];

    private OnePieceSecondLotFixture $fixture;

    protected function setUp(): void
    {
        $this->fixture = new OnePieceSecondLotFixture();
    }

    protected function tearDown(): void
    {
        $this->fixture->remove();
    }

    public function test_search_targets_count_the_answering_cards_and_draw_none_among_the_looked_ones(): void
    {
        $payload = $this->payloads()[OnePieceSearchTargetKpi::ID];
        $sites = array_column($payload['sites'], null, 'number');

        self::assertSame('measured', $payload['status']);
        self::assertSame(['all' => 12, 'possible' => 12, 'unconditional' => 12], $payload['copies']);
        self::assertSame(5, $sites['OP17-019']['looked']);
        self::assertSame(12, $sites['OP17-019']['matches']);
        self::assertSame(49, $sites['OP17-019']['pool']);
        self::assertSame(['OP16-002', 'OP16-010', 'OP17-012'], array_column($sites['OP17-019']['matching'], 'number'));
        self::assertEqualsWithDelta(self::c(37, 5) / self::c(49, 5), $sites['OP17-019']['p_none'], self::EPSILON);
        self::assertSame(6, $sites['OP16-118']['matches'], 'Marco 3 + its own 3 other copies');
        self::assertEqualsWithDelta(self::c(43, 3) / self::c(49, 3), $sites['OP16-118']['p_none'], self::EPSILON);
        self::assertNull($sites['OP16-009']['p_none']);
        self::assertSame([
            ['effect' => 't0', 'node' => 't0.i0', 'number' => 'OP16-009', 'reason' => 'filter:state'],
            ['effect' => 't0', 'node' => 't0.i0', 'number' => 'OP16-021', 'reason' => 'no_selection'],
        ], self::sortedBy($payload['unread_descriptions']));
        self::assertSame([['number' => 'OP16-004', 'state' => 'partial']], $payload['unread']);
    }

    public function test_defense_counts_protection_power_and_blocker_by_timing(): void
    {
        $payload = $this->payloads()[OnePieceEffectDefenseKpi::ID];

        self::assertSame(
            ['all' => 10, 'possible' => 8, 'unconditional' => 4],
            $payload['copies'],
            'OP17-015, only permanent rows, leaves the total and stays in by_timing (ADR 0334)',
        );
        self::assertSame([
            'grants_blocker' => ['all' => 3, 'possible' => 3, 'unconditional' => 0],
            'power_gain' => ['all' => 10, 'possible' => 8, 'unconditional' => 4],
            'protection' => ['all' => 3, 'possible' => 3, 'unconditional' => 3],
        ], $payload['by_kind']);
        self::assertSame([
            'counter' => ['all' => 4, 'possible' => 4, 'unconditional' => 4],
            'opponents_turn' => ['all' => 4, 'possible' => 4, 'unconditional' => 0],
            'permanent' => ['all' => 3, 'possible' => 3, 'unconditional' => 3],
            'trigger' => ['all' => 2, 'possible' => 0, 'unconditional' => 0],
        ], $payload['by_timing']);
        self::assertSame([['effect' => 't0', 'family' => 'power_gain', 'node' => 't0.i0', 'number' => 'OP16-003',
            'reason' => 'own_turn']], $payload['excluded']);
        $first = $payload['seen_by_turn']['first'][1];
        self::assertEqualsWithDelta(1 - self::c(42, 5) / self::c(50, 5), $first['possible'], self::EPSILON);
        self::assertEqualsWithDelta(1 - self::c(46, 5) / self::c(50, 5), $first['unconditional'], self::EPSILON);
    }

    public function test_triggers_take_the_genre_of_their_first_useful_instruction(): void
    {
        $payload = $this->payloads()[OnePieceTriggerEffectKpi::ID];
        $triggers = array_column($payload['triggers'], null, 'number');

        self::assertSame(['all' => 10, 'possible' => 10, 'unconditional' => 6], $payload['copies']);
        self::assertSame(2, $payload['trigger_copies']);
        self::assertSame(5, $payload['life']);
        self::assertSame(['power', null], [$triggers['OP17-019']['genre'], $triggers['OP17-019']['via']]);
        self::assertSame(['removal', 'activate'], [$triggers['OP16-010']['genre'], $triggers['OP16-010']['via']]);
        self::assertSame(['play', true], [$triggers['OP17-016']['genre'], $triggers['OP17-016']['conditional']]);
        $play = $payload['by_genre']['play'];
        self::assertSame(['all' => 4, 'possible' => 4, 'unconditional' => 0], $play['copies']);
        self::assertEqualsWithDelta(4 / 50, $play['possible']['per_damage'], self::EPSILON);
        self::assertEqualsWithDelta(1 - self::c(46, 5) / self::c(50, 5), $play['possible']['in_life'], self::EPSILON);
        self::assertSame(0.0, $play['unconditional']['in_life']);
        self::assertSame(['all' => 0, 'possible' => 0, 'unconditional' => 0], $payload['by_genre']['other']['copies']);
    }

    public function test_chains_pair_distinct_cards_by_relation(): void
    {
        $payload = $this->payloads()[OnePieceEffectChainKpi::ID];
        $pairs = array_map(
            static fn (array $p): string => $p['from'] . '>' . $p['to'] . ':' . $p['relation'],
            $payload['pairs'],
        );

        self::assertSame([
            'OP16-002>OP16-003:recover_from_trash', 'OP16-002>OP16-004:recover_from_trash',
            'OP16-002>OP16-118:recover_from_trash', 'OP16-002>OP17-013:recover_from_trash',
            'OP16-002>OP17-015:recover_from_trash', 'OP16-118>OP17-015:search', 'OP17-012>OP16-002:play_from_hand',
            'OP17-012>OP16-010:play_from_hand', 'OP17-019>OP16-002:search', 'OP17-019>OP16-010:search',
            'OP17-019>OP17-012:search', 'OP18-014>OP17-015:requires_in_play',
        ], $pairs);
        self::assertSame(['play_from_deck' => 0, 'play_from_hand' => 2, 'play_from_trash' => 0,
            'recover_from_trash' => 5, 'requires_in_play' => 1, 'search' => 4], $payload['by_relation']);
        self::assertSame(12, $payload['distinct_pairs']);
        self::assertSame([4, 3], [$payload['pairs'][11]['from_copies'], $payload['pairs'][11]['to_copies']]);
        self::assertSame(['OP16-009'], array_column($payload['unread_descriptions'], 'number'));
    }

    public function test_trash_and_life_read_the_thresholds_and_the_feeds(): void
    {
        $payload = $this->payloads()[OnePieceTrashLifeKpi::ID];

        self::assertSame([
            ['comparator' => 'or_more', 'copies' => 3, 'effect' => 't1', 'filters' => [], 'number' => 'OP17-015',
                'owner' => 'your', 'reason' => null, 'section' => 'text', 'site' => 't1.i0', 'value' => 10,
                'zone' => 'trash'],
            ['comparator' => 'or_less', 'copies' => 4, 'effect' => 'g0', 'filters' => [], 'number' => 'OP17-016',
                'owner' => 'your', 'reason' => null, 'section' => 'trigger', 'site' => 'g0.i0', 'value' => 2,
                'zone' => 'life'],
        ], self::sorted($payload['conditions']));
        $kinds = array_filter($payload['feeds']['by_kind'], static fn (array $g): bool => $g['all'] > 0);
        self::assertSame([
            'leave_trash' => ['all' => 4, 'possible' => 4, 'unconditional' => 4],
            'life_add:your' => ['all' => 3, 'possible' => 3, 'unconditional' => 3],
            'trash_from_deck' => ['all' => 3, 'possible' => 3, 'unconditional' => 3],
            'trash_from_hand' => ['all' => 4, 'possible' => 4, 'unconditional' => 4],
        ], $kinds);
        $izo = array_column($payload['feeds']['cards'], null, 'number')['OP16-002'];
        self::assertSame([true, false], array_column($izo['entries'], 'cost'));
    }

    public function test_without_the_artifacts_the_five_are_not_measured(): void
    {
        $payloads = $this->compiled()
            ->payloads(OnePieceSecondLotFixture::population());

        foreach (self::SECOND_LOT as $id) {
            self::assertSame(['reason', 'status'], array_keys($payloads[$id]), $id);
            self::assertSame('not_measured', $payloads[$id]['status'], $id);
        }
    }

    public function test_the_payloads_are_identical_twice(): void
    {
        self::assertSame(json_encode($this->payloads()), json_encode($this->payloads()));
    }

    private function compiled(): OnePieceCompiledKpi
    {
        return OnePieceCompiledKpiTest::compiled(new Hypergeometric(), new OnePieceTurnModel(), $this->fixture->dir);
    }

    /** @return array<string, array<string, mixed>> */
    private function payloads(): array
    {
        if (!is_dir($this->fixture->dir . OnePieceCompiledKnowledge::ARTIFACTS)) {
            $this->fixture->write();
        }
        $payloads = $this->compiled()
            ->payloads(OnePieceSecondLotFixture::population());

        return array_intersect_key($payloads, array_flip(self::SECOND_LOT));
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return list<array<string, mixed>>
     */
    private static function sortedBy(array $rows): array
    {
        usort($rows, static fn (array $a, array $b): int => $a['number'] <=> $b['number']);

        return $rows;
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return list<array<string, mixed>>
     */
    private static function sorted(array $rows): array
    {
        $rows = self::sortedBy($rows);

        return array_map(static function (array $row): array {
            ksort($row, \SORT_STRING);

            return $row;
        }, $rows);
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
