<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis\Kpi;

use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstFacets;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkDeckPopulation;
use App\Plugin\CyberpunkTCG\Deck\Analysis\CyberpunkPopulationCard;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;

/**
 * `legend_profile` — cyberpunk E5/2.6, `document/deck-analyse/game-model.md#appel` and `#de-ramp`.
 *
 * Each Legend of the deck as printed: its name, color, cost (`null` for a null cost, 3.11.2), its Sell Tag (3.12.1,
 * 3.12.2), its RAM (3.20.1), the keywords its CardAst carries (compiled in memory, ADR 0584), and whether it **can join
 * the field**: a Legend with a numeric cost may be played from the Legends area to the field (4.5), one with a null
 * cost cannot (4.5.3) — the cost decides, not the keyword `{Go Solo}` (ADR 0581, FAQ Q24: « as long as the Legend has a
 * numeric cost value »).
 *
 * And the probability that a GIVEN Legend is face up after k calls, k from 0 to 3: the 3 Legends are shuffled and put
 * face down in an order no one knows (7.7.1 to 7.7.3), a face-down Legend is hidden to its owner too (5.7.4.1), and a
 * call flips the face-down Legend the player chooses (11.14.1, 11.14.1.1) — chosen without being known, so after k
 * calls each Legend is face up with probability k / 3. Exact, without drawing: no `Hypergeometric` here.
 */
final readonly class CyberpunkLegendKpi
{
    public const string LEGEND_PROFILE = 'legend_profile';

    /** The Legends area holds 3 Legends (7.3, 7.7.3): at most 3 calls flip them all. */
    public const int LEGENDS = 3;

    private const array RULES = [
        '3.11.2', '3.12.1', '3.12.2', '3.20.1', '4.5', '4.5.3',
        '5.7.4.1', '7.7.1', '7.7.2', '7.7.3', '11.14.1', '11.14.1.1',
    ];

    private const int PRECISION = 6;

    /** @return array<string, array<mixed>> */
    public function payloads(CyberpunkDeckPopulation $population): array
    {
        return [self::LEGEND_PROFILE => $this->legendProfile($population)];
    }

    /** @return array<string, mixed> */
    public function legendProfile(CyberpunkDeckPopulation $population): array
    {
        $legends = array_values(array_filter(
            $population->legends,
            static fn (CyberpunkPopulationCard $card): bool => CyberpunkDeckSection::LEGEND_TYPE === $card->type,
        ));

        return [
            'rules' => self::RULES,
            'assumptions' => ['adr-0581'],
            'legends' => array_map(self::legend(...), $legends),
            'can_join_field' => \count(array_filter(
                $legends,
                static fn (CyberpunkPopulationCard $card): bool => null !== $card->cost,
            )),
            'face_up_after_calls' => self::faceUpAfterCalls(),
        ];
    }

    /** @return array<string, mixed> */
    private static function legend(CyberpunkPopulationCard $card): array
    {
        return [
            'card_id' => $card->cardId,
            'name' => $card->name,
            'copies' => $card->copies,
            'color' => $card->color?->value,
            'cost' => $card->cost,
            'can_join_field' => null !== $card->cost,
            'keywords' => CyberpunkAstFacets::of($card->ast)[CyberpunkAstFacets::KEYWORDS],
            'sell_tag' => $card->sellTag,
            'ram' => $card->ram,
        ];
    }

    /** @return list<array{calls: int, probability: float}> */
    private static function faceUpAfterCalls(): array
    {
        $rows = [];
        for ($calls = 0; $calls <= self::LEGENDS; ++$calls) {
            $rows[] = ['calls' => $calls, 'probability' => self::probability($calls / self::LEGENDS)];
        }

        return $rows;
    }

    /** The one rounding of a probability of this KPI: 6 decimals. */
    private static function probability(float $value): float
    {
        return round($value, self::PRECISION);
    }
}
