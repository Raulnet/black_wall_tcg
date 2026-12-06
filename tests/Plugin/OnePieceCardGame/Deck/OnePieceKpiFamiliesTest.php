<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Deck;

use App\Plugin\OnePieceCardGame\Deck\Build\Analysis\OnePieceKpiFamilies;
use PHPUnit\Framework\TestCase;

/**
 * The headings of the analysis drawer of the One Piece deck builder (one-piece E2/5.4): the documented order of the
 * families, and no payload ever dropped by a table that does not name it.
 */
final class OnePieceKpiFamiliesTest extends TestCase
{
    public function testTheFamiliesFollowTheDocumentedOrderAndSkipTheEmptyOnes(): void
    {
        $groups = OnePieceKpiFamilies::group(['legality', 'seen_by_turn', 'opening_hand', 'effect_removal']);

        self::assertSame([
            ['label' => 'Draw', 'kpis' => ['opening_hand', 'seen_by_turn']],
            ['label' => 'Composition', 'kpis' => ['legality']],
            ['label' => 'Removal by effect', 'kpis' => ['effect_removal']],
        ], $groups);
    }

    public function testAPayloadNoFamilyNamesIsShownUnderOtherAndNeverDropped(): void
    {
        $groups = OnePieceKpiFamilies::group(['zeta_kpi', 'life_triggers', 'alpha_kpi']);

        self::assertSame(['label' => OnePieceKpiFamilies::OTHER, 'kpis' => ['alpha_kpi', 'zeta_kpi']], $groups[1]);
    }

    public function testTheTwentyFourPayloadsOfTheAnalysisHaveAFamily(): void
    {
        $all = ['opening_hand', 'mulligan_gain', 'seen_by_turn', 'redundancy', 'deck_exhaustion', 'don_by_turn',
            'cost_curve', 'playability', 'dead_hand', 'counter_density', 'blocker_density', 'life_triggers',
            'composition', 'legality', 'effect_draw_search', 'effect_removal', 'effect_don_acceleration',
            'leader_conditions', 'engine_coverage', 'effect_search_targets', 'effect_defense', 'effect_triggers',
            'effect_chains', 'effect_trash_life'];

        $labels = array_column(OnePieceKpiFamilies::group($all), 'label');

        self::assertCount(15, $labels);
        self::assertNotContains(OnePieceKpiFamilies::OTHER, $labels);
    }
}
