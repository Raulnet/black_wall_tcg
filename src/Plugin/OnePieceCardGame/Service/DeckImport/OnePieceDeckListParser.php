<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\DeckImport;

/**
 * Reads a One Piece deck list into a name and `(card number, quantity)` lines, in the order of the list — one-piece
 * E2/2.1, two forms since E2/2.1.1.
 *
 * The two forms of `Resources/Decks/CLAUDE.md` (ADR 0198, which amends ⚖️ E2-3 of ADR 0193), told apart by the first
 * character of the text once a UTF-8 BOM and leading whitespace are skipped:
 *
 * - `[` — the JSON array of onepiecetopdecks, the reference form ({@see DeckListJsonReader}); the number of a reported
 *   issue is then the POSITION of the element in the array, never a line ({@see DeckListForm});
 * - anything else — the line form `# Nom` / `4xOP16-001` of the Texte view and the demonstration lists
 *   ({@see DeckListLineReader}).
 *
 * Both render the same {@see ParsedDeckList}, its form included so a report can say « ligne » or « élément ». A pure
 * service: it knows neither the database (E2/3.2) nor legality (E2/3.1).
 */
final class OnePieceDeckListParser
{
    public function __construct(
        private readonly DeckListLineReader $lines = new DeckListLineReader(),
        private readonly DeckListJsonReader $json = new DeckListJsonReader(),
    ) {
    }

    public function parse(string $text): ParsedDeckList
    {
        $text = str_starts_with($text, "\u{FEFF}") ? substr($text, 3) : $text;

        return str_starts_with(ltrim($text), '[') ? $this->json->read($text) : $this->lines->read($text);
    }
}
