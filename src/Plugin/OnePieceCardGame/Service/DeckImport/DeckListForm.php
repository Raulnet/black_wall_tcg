<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\DeckImport;

/**
 * The two forms {@see OnePieceDeckListParser} reads (`Resources/Decks/CLAUDE.md`, ADR 0198), and what the number of a
 * {@see DeckListIssue} or a {@see DeckListLine} designates in each — one-piece E2/2.1.1.
 */
enum DeckListForm: string
{
    /** `# Nom` then `4xOP16-001` lines: a number is a line of the file, 1-based. */
    case Lines = 'lines';

    /**
     * The JSON array of onepiecetopdecks (`["Nom","OP16-001",…]`): a number is the POSITION of the element in the
     * array, 1-based — the name is element 1, the first card element 2.
     */
    case JsonArray = 'json_array';

    /**
     * How a report names the place `$number` designates: « ligne 4 » or « élément 4 ».
     */
    public function locus(int $number): string
    {
        return \sprintf(self::Lines === $this ? 'ligne %d' : 'élément %d', $number);
    }
}
