<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Core\Deck\Legality\LegalityCheck;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationCard;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkColor;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkRam;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkRamLimits;

/**
 * `ram_profile`, `composition` and `legality` — cyberpunk E5/2.6, `document/deck-analyse/game-model.md#ram`.
 *
 * - `ram_profile`: by color, the RAM Limit (the sum of the Legends' RAM, 3.20.3 to 3.20.5.1, by E4's
 *   {@see CyberpunkRamLimits}), the highest RAM a main-deck card of that color prints, and the margin between the two
 *   (3.20.5.2, 7.3.4). A construction constraint only: RAM does not dictate the ability to play a card (3.20.6.1).
 * - `composition`: the main deck's copies by type (3.21.1), color (3.20.1.2), printed cost (3.11.1), Sell Tag (3.12.1)
 *   and printed power (3.17.1), and its size (7.3.2). A composition, never a probability.
 * - `legality`: the checklist of `CyberpunkDeckLegality` copied line by line, each with its rule (ADR 0585). The
 *   population does not carry the `Deck` the checklist reads, so this one is NOT in {@see self::payloads()}: the
 *   caller passes the lines it computed to {@see self::legality()} (task 3.1 assembles both).
 *
 * The main deck only: the Legends are counted by `legend_profile`, the sideboard by nothing (ADR 0592).
 */
final readonly class CyberpunkCompositionKpi
{
    public const string RAM_PROFILE = 'ram_profile';
    public const string COMPOSITION = 'composition';
    public const string LEGALITY = 'legality';

    /** Rule 3.21.1 lists the four types in this order. */
    private const array TYPES = ['Legend', 'Unit', 'Gear', 'Program'];

    public function __construct(private CyberpunkRamLimits $ramLimits)
    {
    }

    /** @return array<string, array<mixed>> */
    public function payloads(CyberpunkDeckPopulation $population): array
    {
        return [
            self::RAM_PROFILE => $this->ramProfile($population),
            self::COMPOSITION => $this->composition($population),
        ];
    }

    /** @return array<string, mixed> */
    public function ramProfile(CyberpunkDeckPopulation $population): array
    {
        $limits = $this->ramLimits->limits(self::legendRams($population));
        $colors = [];
        foreach (CyberpunkColor::cases() as $color) {
            $used = self::highestRam($population, $color);
            $colors[$color->value] = [
                'limit' => $limits->of($color),
                'max_used' => $used,
                'margin' => null === $used ? null : $limits->of($color) - $used,
            ];
        }

        return [
            'rules' => ['3.20.3', '3.20.4', '3.20.5', '3.20.5.1', '3.20.5.2', '3.20.6', '3.20.6.1', '7.3.4'],
            'colors' => $colors,
            'no_ram' => self::copies(array_filter(
                $population->main,
                static fn (CyberpunkPopulationCard $card): bool => null === $card->ram,
            )),
        ];
    }

    /** @return array<string, mixed> */
    public function composition(CyberpunkDeckPopulation $population): array
    {
        $main = $population->main;
        $types = array_fill_keys(self::TYPES, 0);
        $colors = array_fill_keys(array_column(CyberpunkColor::cases(), 'value'), 0);
        $sellTag = ['with' => 0, 'without' => 0];
        foreach ($main as $card) {
            $types[$card->type] = ($types[$card->type] ?? 0) + $card->copies;
            if (null !== $card->color) {
                $colors[$card->color->value] += $card->copies;
            }
            $sellTag[$card->sellTag ? 'with' : 'without'] += $card->copies;
        }

        return [
            'rules' => ['3.11.1', '3.12.1', '3.17.1', '3.20.1.2', '3.21.1', '7.3', '7.3.2'],
            'assumptions' => ['adr-0592'],
            'main_size' => $population->mainSize(),
            'by_type' => $types,
            'by_color' => $colors,
            'by_cost' => self::byValue($main, 'cost'),
            'by_sell_tag' => $sellTag,
            'by_power' => self::byValue($main, 'power'),
        ];
    }

    /**
     * The `legality` payload: the checklist the caller computed (`CyberpunkDeckLegality::checks()`), line by line.
     *
     * @param array<LegalityCheck> $checks the lines, in the order of display
     *
     * @return array<string, array<mixed>> `legality` => its payload
     */
    public function legality(array $checks): array
    {
        $statuses = [LegalityCheck::PASS => 0, LegalityCheck::FAIL => 0, LegalityCheck::OPEN => 0];
        $rules = [];
        $lines = [];
        foreach ($checks as $check) {
            $statuses[$check->status] = ($statuses[$check->status] ?? 0) + 1;
            if (null !== $check->rule) {
                $rules[] = $check->rule;
            }
            $lines[] = [
                'subject' => $check->subject,
                'status' => $check->status,
                'rule' => $check->rule,
                'label' => $check->label,
                'actual' => $check->actual,
                'expected' => $check->expected,
                'card_ids' => $check->cardIds,
            ];
        }

        return [self::LEGALITY => [
            'rules' => array_values(array_unique($rules)),
            'assumptions' => ['adr-0585'],
            'statuses' => $statuses,
            'checks' => $lines,
        ]];
    }

    /** @return list<?CyberpunkRam> the RAM of each Legend, once per copy — as E4's `CyberpunkRamCheck` reads them */
    private static function legendRams(CyberpunkDeckPopulation $population): array
    {
        $rams = [];
        foreach ($population->legends as $card) {
            if (CyberpunkDeckSection::LEGEND_TYPE !== $card->type) {
                continue;
            }
            $ram = null === $card->color || null === $card->ram ? null : new CyberpunkRam($card->color, $card->ram);
            array_push($rams, ...array_fill(0, $card->copies, $ram));
        }

        return $rams;
    }

    private static function highestRam(CyberpunkDeckPopulation $population, CyberpunkColor $color): ?int
    {
        $rams = [];
        foreach ($population->main as $card) {
            if ($color === $card->color && null !== $card->ram) {
                $rams[] = $card->ram;
            }
        }

        return [] === $rams ? null : max($rams);
    }

    /**
     * The copies by a printed number, ascending, the cards that print none last (`null`) — a list of rows and not a
     * map, so that a JSON reader never takes the numbers for a list's indexes.
     *
     * @param list<CyberpunkPopulationCard> $cards
     * @param 'cost'|'power'                $field
     *
     * @return list<array<string, int|null>>
     */
    private static function byValue(array $cards, string $field): array
    {
        $copies = [];
        $none = 0;
        foreach ($cards as $card) {
            $value = $card->{$field};
            if (null === $value) {
                $none += $card->copies;
                continue;
            }
            $copies[$value] = ($copies[$value] ?? 0) + $card->copies;
        }
        ksort($copies);
        $rows = [];
        foreach ($copies as $value => $count) {
            $rows[] = [$field => $value, 'copies' => $count];
        }
        if ($none > 0) {
            $rows[] = [$field => null, 'copies' => $none];
        }

        return $rows;
    }

    /** @param array<CyberpunkPopulationCard> $cards */
    private static function copies(array $cards): int
    {
        return array_sum(array_map(static fn (CyberpunkPopulationCard $card): int => $card->copies, $cards));
    }
}
