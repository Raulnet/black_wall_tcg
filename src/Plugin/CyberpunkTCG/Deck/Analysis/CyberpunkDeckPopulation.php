<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis;

/**
 * The analysis population of a Cyberpunk deck — cyberpunk E5/2.1, `document/deck-analyse/game-model.md#population`.
 *
 * The **main deck** is what a draw reads (7.3, 7.3.2: 40 to 50 non-Legend cards, a variable size); the **3 Legends**
 * are kept apart, never drawn — they start face down in their own zone (7.7.1 to 7.7.3). The sideboard is in
 * neither: it enters no calculation (ADR 0592). One {@see CyberpunkPopulationCard} per CARD, whatever its printings,
 * in the order of the deck's lines.
 */
final readonly class CyberpunkDeckPopulation
{
    /**
     * @param list<CyberpunkPopulationCard> $legends
     * @param list<CyberpunkPopulationCard> $main
     */
    public function __construct(public array $legends, public array $main)
    {
    }

    /** The size of the population a draw reads: the main deck's copies. */
    public function mainSize(): int
    {
        return array_sum(array_map(static fn (CyberpunkPopulationCard $card): int => $card->copies, $this->main));
    }

    /** The card of the Legends or of the main deck with this source card id, or null. */
    public function card(string $cardId): ?CyberpunkPopulationCard
    {
        foreach ([...$this->legends, ...$this->main] as $card) {
            if ($card->cardId === $cardId) {
                return $card;
            }
        }

        return null;
    }
}
