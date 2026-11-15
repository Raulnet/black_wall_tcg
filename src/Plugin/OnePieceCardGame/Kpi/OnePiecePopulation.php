<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;

/**
 * What a One Piece deck is made of, as every KPI reads it — one-piece E3/2.1, built by {@see OnePieceDeckPopulation}.
 *
 * - `$leader` and `$life`: the one Leader (5.1.2) and its printed Life value (2.9), never a default (⚖️ E3-7);
 * - `$cards`: the deck, one entry per card NUMBER, in the order of first appearance (ADR 0191);
 * - `$snapshot`: the composition the KPI are computed on, `section → originId → copies`, PRINTINGS kept — the
 *   `cards` field of `DeckAnalyseResult`, so the stored analysis names the rows it was computed from.
 *
 * The population is what the deck contains, legal or not: a deck of 49 cards is a population of 49
 * ({@see self::size()}). Legality is the analysis' `legality` KPI (E3/2.7), never a refusal here.
 */
final readonly class OnePiecePopulation
{
    /**
     * @param list<OnePiecePopulationCard>       $cards
     * @param array<string, array<string, int>>  $snapshot
     */
    public function __construct(
        public CardOnePiece $leader,
        public int $life,
        public array $cards,
        public array $snapshot,
    ) {
    }

    /**
     * The number of cards of the deck, copies included — 50 for a legal deck (5.1.2), the population of every draw.
     */
    public function size(): int
    {
        return array_sum(array_map(static fn (OnePiecePopulationCard $card): int => $card->copies, $this->cards));
    }

    /**
     * The entry of a card number, or null when the deck holds none.
     */
    public function card(string $number): ?OnePiecePopulationCard
    {
        foreach ($this->cards as $card) {
            if ($card->number === $number) {
                return $card;
            }
        }

        return null;
    }
}
