<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build\Analysis;

/**
 * The fifteen families of the One Piece deck analysis, in the order of `document/deck-analyse/README.md#kpi`, each
 * with the KPI identifiers `OnePieceDeckAnalyse` writes into `payloads` — one-piece E2/5.4.
 *
 * A heading for the screen and nothing else: it measures nothing, orders nothing by value, and a payload this table
 * does not name is not dropped but shown under {@see self::OTHER}, so a KPI added to the analysis is never hidden by
 * a table that forgot it.
 */
final class OnePieceKpiFamilies
{
    public const OTHER = 'Other';

    private const FAMILIES = [
        'Draw' => ['opening_hand', 'mulligan_gain', 'seen_by_turn', 'redundancy', 'deck_exhaustion'],
        'DON!! and cost' => ['don_by_turn', 'cost_curve', 'playability', 'dead_hand'],
        'Defense' => ['counter_density', 'blocker_density'],
        'Life' => ['life_triggers'],
        'Composition' => ['composition', 'legality'],
        'Draw and search by effect' => ['effect_draw_search'],
        'Removal by effect' => ['effect_removal'],
        'DON!! acceleration' => ['effect_don_acceleration'],
        'Leader conditions' => ['leader_conditions'],
        'Coverage by the engine' => ['engine_coverage'],
        'Search targets' => ['effect_search_targets'],
        'Protection and defense by effect' => ['effect_defense'],
        'Useful triggers' => ['effect_triggers'],
        'Chains' => ['effect_chains'],
        'Trash and Life' => ['effect_trash_life'],
    ];

    /**
     * The identifiers present in `$identifiers`, grouped by family in the documented order; a family without one of
     * them is left out, the unknown ones close the list under {@see self::OTHER}.
     *
     * @param list<string> $identifiers
     *
     * @return list<array{label: string, kpis: list<string>}>
     */
    public static function group(array $identifiers): array
    {
        $groups = [];
        $known = [];
        foreach (self::FAMILIES as $label => $members) {
            $present = array_values(array_intersect($members, $identifiers));
            $known = [...$known, ...$members];
            if ($present !== []) {
                $groups[] = ['label' => $label, 'kpis' => $present];
            }
        }
        $other = array_values(array_diff($identifiers, $known));
        if ($other !== []) {
            sort($other);
            $groups[] = ['label' => self::OTHER, 'kpis' => $other];
        }

        return $groups;
    }
}
