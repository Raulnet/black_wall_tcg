<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck;

use App\Core\Deck\Entity\DeckCard;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;

/**
 * The main deck by card type, in the order of the official list (`Units`, `Gears`, `Programs`,
 * {@see CyberpunkDeckSection::headings()}) — cyberpunk E4/5.1, moved unchanged out of `Twig/CyberpunkDeckExtension`
 * by E4/3.5 so that the deck page and the builder's state group the main deck the same way. A type the list does not
 * print is never hidden, it goes last under its own name.
 */
final class CyberpunkMainGroups
{
    /**
     * @param DeckCard[] $lines the `main` rows
     *
     * @return list<array{heading: string, lines: list<DeckCard>}> the non-empty groups, official order first
     */
    public static function of(array $lines): array
    {
        $groups = [];
        foreach (CyberpunkDeckSection::Main->headings() as $heading) {
            $groups[$heading] = [];
        }
        foreach ($lines as $line) {
            $card = $line->getCard();
            $type = $card instanceof CardCyberpunk ? (string) $card->getCardType() : '';
            $heading = self::heading($type);
            $groups[$heading] ??= [];
            $groups[$heading][] = $line;
        }

        $shown = [];
        foreach ($groups as $heading => $groupLines) {
            if ([] !== $groupLines) {
                $shown[] = ['heading' => $heading, 'lines' => $groupLines];
            }
        }

        return $shown;
    }

    /** `Unit` → `Units`, as the list prints it; a type it does not print keeps its name, `Other` when it has none. */
    private static function heading(string $type): string
    {
        if ('' === $type) {
            return 'Other';
        }
        $plural = $type.'s';

        return \in_array($plural, CyberpunkDeckSection::Main->headings(), true) ? $plural : $type;
    }
}
