<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

use App\Core\Math\Hypergeometric;

/**
 * The Life KPI of the deck analysis — one-piece E3/2.6, documented in `document/deck-analyse/kpi-life.md`.
 *
 * A pure service: a population in, one payload out, no database. The Life cards are drawn face down from the top of
 * the deck after the opening hand, as many as the Leader's Life (5.2.1.7, 2.9.2, 2.9.3): hand and Life come from the
 * same shuffle, so the Life is a draw without replacement of `life` cards among `size()`. A card « with a
 * `[Déclenchement]` » is {@see OnePiecePopulationCard::$hasTrigger} (2.11.1, 10.1.5.1); what the trigger does is not
 * read, and a Life changed by an effect (2.9.4) is not modelled.
 *
 * Published once: no turn, no seat. Keys sorted, numbers unrounded.
 */
final class OnePieceLifeKpi
{
    public function __construct(private readonly Hypergeometric $hypergeometric)
    {
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function payloads(OnePiecePopulation $population): array
    {
        return ['life_triggers' => $this->lifeTriggers($population)];
    }

    /**
     * P(at least one), P(exactly k) for k = 0 to the Life, and the expected number of `[Déclenchement]` cards among
     * the Life cards (7.1.4.1.1.2, 10.1.5.1); the draw is capped by the deck.
     *
     * @return array<string, mixed>
     */
    public function lifeTriggers(OnePiecePopulation $population): array
    {
        $size = $population->size();
        $drawn = max(0, min($population->life, $size));
        $copies = 0;
        $byCategory = [];
        foreach ($population->cards as $card) {
            if (!$card->hasTrigger) {
                continue;
            }
            $copies += $card->copies;
            if (null !== $card->category) {
                $category = $card->category->value;
                $byCategory[$category] = ($byCategory[$category] ?? 0) + $card->copies;
            }
        }
        ksort($byCategory, \SORT_STRING);
        $exactly = [];
        for ($k = 0; $k <= $population->life; ++$k) {
            $exactly[$k] = $this->hypergeometric->exactly($size, $copies, $drawn, $k);
        }

        return [
            'at_least_one' => $this->hypergeometric->atLeastOne($size, $copies, $drawn),
            'by_category' => $byCategory,
            'drawn' => $drawn,
            'exactly' => $exactly,
            'expected' => $size > 0 ? (float) ($drawn * $copies) / $size : 0.0,
            'life' => $population->life,
            'population' => $size,
            'trigger_copies' => $copies,
        ];
    }
}
