<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

/**
 * Draw and search by effect — one-piece E3/2.8, `effect_draw_search`, documented in
 * `document/deck-analyse/kpi-effect.md#effect-draw-search`.
 *
 * The cards of the deck that carry a row of the index families `card_draw` (an effect makes its player draw, 4.5.1)
 * or `deck_search` (an effect looks at or reveals cards of the deck, 11.3.1), their copies in the three groups of
 * {@see OnePieceEffectRows}, by family, and P(at least one seen) by turn and seat. Each entry carries the quantity
 * the node prints (`draw 2`, `look at 5`). The Leader's rows are listed apart, out of the draw.
 */
final class OnePieceEffectDrawKpi
{
    public const ID = 'effect_draw_search';
    public const FAMILIES = ['card_draw', 'deck_search'];

    public function __construct(private readonly OnePieceEffectRows $rows)
    {
    }

    /** @return array<string, mixed> */
    public function payload(
        OnePieceCompiledDeck $deck,
        OnePiecePopulation $population,
        OnePieceLeaderConditions $leader,
    ): array {
        if (!$deck->isMeasured()) {
            return $deck->notMeasuredPayload();
        }
        $rows = $this->rows->rows($deck, $population, $leader, self::FAMILIES);
        $byFamily = [];
        foreach (self::FAMILIES as $family) {
            $byFamily[$family] = $this->rows->copies(array_values(array_filter(
                $rows,
                static fn (OnePieceEffectRow $row): bool => $row->family === $family,
            )));
        }
        $describe = static fn (OnePieceEffectRow $row): array => ['quantity' => $row->quantity()];

        return [
            'by_family' => $byFamily,
            'cards' => $this->rows->byCard($rows, false, $describe),
            'copies' => $this->rows->copies($rows),
            'leader' => $this->rows->byCard($rows, true, $describe),
            'population' => $population->size(),
            'seen_by_turn' => $this->rows->seenByTurn($population, $rows),
            'status' => 'measured',
            'unread' => $deck->unreadList(),
        ];
    }
}
