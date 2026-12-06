<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;

/**
 * A deck's rows by section, read from the deck itself — cyberpunk E5/3.1.
 *
 * The shape of `DeckCardRepository::findByDeckGroupedBySection()` (sections in name order, the lines of a section by
 * card name), without a query: the analysis reads the deck it is handed, persisted or not, and a deck built in memory
 * is analysed like an imported one. The order is total — a card's origin id, then its database id, break a tie on the
 * name — so two analyses of one deck read its lines in the same order, whatever order the collection was loaded in.
 */
final class CyberpunkDeckSections
{
    /** @return array<string, list<DeckCard>> section => lines */
    public static function of(Deck $deck): array
    {
        $sections = [];
        foreach ($deck->getDeckCards() as $line) {
            $sections[(string) $line->getSection()][] = $line;
        }
        ksort($sections, \SORT_STRING);
        foreach ($sections as $section => $lines) {
            usort($lines, self::compare(...));
            $sections[$section] = $lines;
        }

        return $sections;
    }

    private static function compare(DeckCard $left, DeckCard $right): int
    {
        $a = $left->getCard();
        $b = $right->getCard();

        return [(string) $a?->getName(), (string) $a?->getOriginId(), (int) $a?->getId()]
            <=> [(string) $b?->getName(), (string) $b?->getOriginId(), (int) $b?->getId()];
    }
}
