<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Kpi;

use App\Plugin\OnePieceCardGame\Kpi\OnePieceCardDescription;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceCompiledDeck;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceLeaderConditions;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulation;
use App\Plugin\OnePieceCardGame\Kpi\OnePiecePopulationCard;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceSearchTargetKpi;
use App\Plugin\OnePieceCardGame\Kpi\OnePieceSelfModifiers;
use PHPUnit\Framework\TestCase;

/**
 * The cost and power a card has on the field by its own permanent effect (one-piece E3/2.10, ADR 0333), on the
 * demonstration deck and synthetic artifacts: what is read and applied, what is read and never applied (a Leader
 * condition that fails), what is unread and why, and the description that reads it — a `character` on the field
 * (2.2.4.1), never a « Character card » (2.2.4.2) nor a `base_cost` (4.9.2).
 */
final class OnePieceSelfModifiersTest extends TestCase
{
    private const COST_12 = ['categories' => ['character'], 'filters' => [
        ['filter' => 'cost', 'comparator' => 'or_more', 'value' => 12, 'resolved' => true]]];

    public function test_the_permanent_of_the_card_itself_is_read_or_named(): void
    {
        $modifiers = $this->modifiers();
        $population = OnePieceSecondLotFixture::population();

        self::assertSame(13, $modifiers->cost($this->card($population, 'OP16-002')), '1 printed, +12 unconditional');
        self::assertSame(6, $modifiers->cost($this->card($population, 'OP16-010')), '1 printed, +5 Leader met');
        self::assertSame(2, $modifiers->cost($this->card($population, 'OP17-012')), 'Leader condition never met');
        self::assertSame(8000, $modifiers->power($this->card($population, 'OP17-009')), '5000 printed, +3000');
        self::assertSame(2000, $modifiers->power($this->card($population, 'OP17-016')), 'unread: printed');
        self::assertSame([
            ['applied' => true, 'characteristic' => 'cost', 'number' => 'OP16-002', 'value' => 12],
            ['applied' => true, 'characteristic' => 'cost', 'number' => 'OP16-010', 'value' => 5],
            ['applied' => false, 'characteristic' => 'cost', 'number' => 'OP17-012', 'value' => 12],
            ['applied' => true, 'characteristic' => 'power', 'number' => 'OP17-009', 'value' => 3000],
        ], array_map(
            static fn (array $r): array => array_diff_key($r, ['effect' => 0, 'node' => 0]),
            $modifiers->payload()['read'],
        ));
        self::assertSame([
            'OP17-016' => 'condition:game',
            'OP18-014' => 'restriction:don_x',
            'OP16-009' => 'value:counted',
            'OP16-118' => 'target:card',
        ], array_column($modifiers->payload()['unread'], 'reason', 'number'));
    }

    public function test_only_a_character_on_the_field_reads_the_modified_cost(): void
    {
        $modifiers = $this->modifiers();
        $population = OnePieceSecondLotFixture::population();
        $card = $this->card($population, 'OP16-002');
        $printed = self::COST_12['filters'];
        $base = [['filter' => 'base_cost', 'comparator' => 'or_more', 'value' => 12, 'resolved' => true]];

        self::assertTrue(OnePieceCardDescription::matches(self::COST_12, $card, 'X', $modifiers));
        self::assertFalse(OnePieceCardDescription::matches(self::COST_12, $card, 'X'), 'without modifiers: printed');
        self::assertFalse(OnePieceCardDescription::matches(
            ['categories' => ['character_card'], 'filters' => $printed],
            $card,
            'X',
            $modifiers,
        ), 'a Character card is out of the Character area');
        self::assertFalse(OnePieceCardDescription::matches(
            ['categories' => ['character'], 'filters' => $base],
            $card,
            'X',
            $modifiers,
        ), 'base cost is the printed one');
        self::assertSame(
            [['copies' => 4, 'number' => 'OP16-002']],
            OnePieceSearchTargetKpi::answering([self::COST_12], $population, 'X', $modifiers),
        );
    }

    private function modifiers(): OnePieceSelfModifiers
    {
        $population = OnePieceSecondLotFixture::population();
        $leader = OnePieceLeaderConditions::of($population->leader, null);
        $leaderHas = static fn (string $filter, string $text): array => ['resolved' => true, 'predicate' => 'has',
            'subject' => ['owner' => 'your', 'categories' => ['leader']],
            'object' => ['filter' => $filter, 'value' => ['text' => $text]]];
        $game = ['resolved' => true, 'predicate' => 'is', 'subject' => ['owner' => 'indefinite',
            'categories' => ['character']], 'object' => null];
        $artifacts = [
            'OP16-002' => self::artifact('cost_increase', 12),
            'OP16-010' => self::artifact('cost_increase', 5, $leaderHas('type', OnePieceSecondLotFixture::WB)),
            'OP17-012' => self::artifact('cost_increase', 12, $leaderHas('name', 'Edward.Newgate')),
            'OP17-009' => self::artifact('power_increase', 3000),
            'OP17-016' => self::artifact('power_increase', 3000, $game),
            'OP18-014' => self::artifact('power_increase', 1000, null, [['keyword' => 'don_x', 'value' => 1]]),
            'OP16-009' => self::artifact('power_increase', ['per' => 4]),
            'OP16-118' => self::artifact('cost_decrease', 2, null, [], ['card']),
        ];

        return OnePieceSelfModifiers::of(OnePieceCompiledDeck::measured($artifacts, [], []), $population, $leader);
    }

    private function card(OnePiecePopulation $population, string $number): OnePiecePopulationCard
    {
        $card = $population->card($number);
        self::assertNotNull($card);

        return $card;
    }

    /**
     * One permanent effect « this Character gains … ».
     *
     * @param int|array<string, int>     $value
     * @param array<string, mixed>|null  $condition
     * @param list<array<string, mixed>> $restrictions
     * @param list<string>               $categories
     *
     * @return array<string, mixed>
     */
    private static function artifact(
        string $modifier,
        int|array $value,
        ?array $condition = null,
        array $restrictions = [],
        array $categories = ['character'],
    ): array {
        return ['text' => [['id' => 't0', 'category' => 'permanent', 'windows' => [], 'restrictions' => $restrictions,
            'condition' => $condition, 'instructions' => [['id' => 't0.i0', 'condition' => null, 'predicate' => 'gains',
                'target' => ['owner' => 'this', 'categories' => $categories],
                'modifier' => ['modifier' => $modifier, 'value' => $value]]]]], 'trigger' => []];
    }
}
