<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Plugin\OnePieceCardGame\Deck\Legality\OnePieceDeckPiles;
use App\Plugin\OnePieceCardGame\Deck\OnePieceDeckSection;
use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;

/**
 * A One Piece deck → its {@see OnePiecePopulation}: the Leader, its Life, the deck by card number, the snapshot —
 * one-piece E3/2.1, the input of every KPI of `Kpi/` (`document/deck-analyse/game-model.md#deck`).
 *
 * **Pure**: it knows neither Doctrine nor the database, and reads only the entities it is handed. It splits the deck
 * with {@see OnePieceDeckPiles}, the split the legality checklist already makes (the two sections of
 * {@see OnePieceDeckSection}, One Piece cards only, positive quantities), so analysis and legality never read two
 * different decks.
 *
 * It refuses, by {@see OnePiecePopulationRefused}, what leaves no Life draw to size: no Leader, several Leaders, a
 * Leader without Life (⚖️ E3-7). It does NOT refuse an illegal deck — 49 cards, a fifth copy, a card of another colour
 * are measured as they are: the population is what the deck contains.
 */
final readonly class OnePieceDeckPopulation
{
    /**
     * @throws OnePiecePopulationRefused
     */
    public function of(Deck $deck): OnePiecePopulation
    {
        $piles = OnePieceDeckPiles::of($this->sections($deck));
        $leader = $this->leader($deck, $piles);
        $life = $leader->getLife();
        if ($life === null) {
            throw new OnePiecePopulationRefused(
                OnePiecePopulationRefusal::LeaderWithoutLife,
                \sprintf('Le Leader %s du deck « %s » n\'a pas de Vie en base (2.9) : '
                    . 'aucune valeur par défaut ne la remplace.', $leader->getCardNumber(), $deck->getName()),
            );
        }

        return new OnePiecePopulation($leader, $life, $this->cards($piles->main), [
            OnePieceDeckSection::Leader->value => $this->snapshot($piles->leader),
            OnePieceDeckSection::Main->value => $this->snapshot($piles->main),
        ]);
    }

    /**
     * @return array<string, DeckCard[]>
     */
    private function sections(Deck $deck): array
    {
        $sections = [];
        foreach ($deck->getDeckCards() as $line) {
            $sections[(string) $line->getSection()][] = $line;
        }

        return $sections;
    }

    private function leader(Deck $deck, OnePieceDeckPiles $piles): CardOnePiece
    {
        $size = OnePieceDeckPiles::size($piles->leader);
        if ($size > 1) {
            throw new OnePiecePopulationRefused(
                OnePiecePopulationRefusal::SeveralLeaders,
                \sprintf(
                    'Le deck « %s » a %d cartes en section Leader, 5.1.2 en demande exactement 1.',
                    $deck->getName(),
                    $size,
                ),
            );
        }
        $leader = $piles->leaderCard();
        if ($leader === null || $leader->getCategory() !== OnePieceCardCategory::Leader) {
            throw new OnePiecePopulationRefused(
                OnePiecePopulationRefusal::NoLeader,
                \sprintf('Le deck « %s » n\'a pas de Leader (5.1.2, 2.2.3).', $deck->getName()),
            );
        }

        return $leader;
    }

    /**
     * One entry per card number, its copies summed over its printings, its characteristics from the first one met.
     *
     * @param list<array{card: CardOnePiece, quantity: int}> $pile
     *
     * @return list<OnePiecePopulationCard>
     */
    private function cards(array $pile): array
    {
        $first = [];
        foreach ($pile as $line) {
            $first[(string) $line['card']->getCardNumber()] ??= $line['card'];
        }
        $cards = [];
        foreach (OnePieceDeckPiles::countsByNumber($pile) as $number => $copies) {
            $cards[] = OnePiecePopulationCard::of($first[(string) $number], $copies);
        }

        return $cards;
    }

    /**
     * `originId → copies` of a pile, printings kept apart: the rows the analysis was computed on.
     *
     * @param list<array{card: CardOnePiece, quantity: int}> $pile
     *
     * @return array<string, int>
     */
    private function snapshot(array $pile): array
    {
        $snapshot = [];
        foreach ($pile as $line) {
            $origin = (string) $line['card']->getOriginId();
            $snapshot[$origin] = ($snapshot[$origin] ?? 0) + $line['quantity'];
        }

        return $snapshot;
    }
}
