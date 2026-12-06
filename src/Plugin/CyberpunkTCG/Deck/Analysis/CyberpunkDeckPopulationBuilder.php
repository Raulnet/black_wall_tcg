<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis;

use App\Core\Deck\Entity\DeckCard;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkColor;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Plugin\CyberpunkTCG\Deck\Legality\CyberpunkConstructionChecks;
use App\Plugin\CyberpunkTCG\Deck\Legality\CyberpunkDeckPiles;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;

/**
 * A deck → its analysis population — cyberpunk E5/2.1 (`document/deck-analyse/game-model.md#population`).
 *
 * It reads the deck's lines as the checklist does ({@see CyberpunkDeckPiles}, built from the `DeckCard` rows the
 * caller already loaded): the Legends and the main deck, never the sideboard (ADR 0592). The lines of one CARD are
 * merged, whatever their printings — the card is its source id (`CardCyberpunk::$sourceCardId`), the copies are
 * summed, the characteristics are read from its first line; its CardAst is compiled in memory
 * ({@see CyberpunkPopulationAsts}, ADR 0584).
 *
 * **Every readable deck has a population, legal or not** (ADR 0585): three copies of one Legend, a Legend in the main
 * deck or a main deck of 12 cards are read as they are, the checklist says what is wrong. A deck whose Legends section
 * does not hold 3 cards, or whose main deck is empty, is refused by {@see CyberpunkUnreadableDeck} with its reason.
 */
final readonly class CyberpunkDeckPopulationBuilder
{
    public function __construct(private CyberpunkPopulationAsts $asts)
    {
    }

    /**
     * @param array<string, DeckCard[]> $sections the deck's rows by section (`findByDeckGroupedBySection()`)
     *
     * @throws CyberpunkUnreadableDeck
     */
    public function of(array $sections): CyberpunkDeckPopulation
    {
        return $this->ofPiles(CyberpunkDeckPiles::of($sections));
    }

    /** @throws CyberpunkUnreadableDeck */
    public function ofPiles(CyberpunkDeckPiles $piles): CyberpunkDeckPopulation
    {
        $legends = $piles->size(CyberpunkDeckSection::Legends);
        if (CyberpunkConstructionChecks::LEGENDS !== $legends) {
            throw new CyberpunkUnreadableDeck(CyberpunkUnreadableDeckReason::Legends, $legends);
        }
        $main = $piles->size(CyberpunkDeckSection::Main);
        if (0 === $main) {
            throw new CyberpunkUnreadableDeck(CyberpunkUnreadableDeckReason::NoMainDeck, $main);
        }
        $legendLines = self::byCard($piles->section(CyberpunkDeckSection::Legends));
        $mainLines = self::byCard($piles->section(CyberpunkDeckSection::Main));
        $asts = $this->asts->compile([...array_keys($legendLines), ...array_keys($mainLines)]);

        return new CyberpunkDeckPopulation(self::cards($legendLines, $asts), self::cards($mainLines, $asts));
    }

    /**
     * @param list<array{card: CardCyberpunk, quantity: int}> $lines
     *
     * @return array<string, array{card: CardCyberpunk, quantity: int}> source card id => the merged line, in order
     */
    private static function byCard(array $lines): array
    {
        $cards = [];
        foreach ($lines as $line) {
            $cardId = self::cardId($line['card']);
            if (isset($cards[$cardId])) {
                $cards[$cardId]['quantity'] += $line['quantity'];
                continue;
            }
            $cards[$cardId] = $line;
        }

        return $cards;
    }

    /**
     * @param array<string, array{card: CardCyberpunk, quantity: int}> $lines
     * @param array<string, array<string, mixed>>                      $asts
     *
     * @return list<CyberpunkPopulationCard>
     */
    private static function cards(array $lines, array $asts): array
    {
        $cards = [];
        foreach ($lines as $cardId => $line) {
            $card = $line['card'];
            $cards[] = new CyberpunkPopulationCard(
                (string) $cardId,
                (string) $card->getName(),
                $line['quantity'],
                (string) $card->getCardType(),
                CyberpunkColor::tryFrom((string) $card->getColor()),
                $card->getCost(),
                $card->getPower(),
                $card->getRam(),
                $card->isEddiable(),
                $asts[$cardId],
                self::tags($card),
            );
        }

        return $cards;
    }

    /** @return list<string> the printed classifications of the card, as the corpus spells them */
    private static function tags(CardCyberpunk $card): array
    {
        $tags = $card->characteristics()['printedClassifications'] ?? [];

        return \is_array($tags) ? array_values(array_filter($tags, \is_string(...))) : [];
    }

    /** The card's source id, the same on all its printings; never null on an imported card (`CyberpunkCardRow`). */
    private static function cardId(CardCyberpunk $card): string
    {
        $cardId = $card->getSourceCardId();
        if (null === $cardId) {
            throw new \RuntimeException(\sprintf('La carte #%d n\'a pas d\'identifiant de source.', (int) $card->getId()));
        }

        return $cardId;
    }
}
