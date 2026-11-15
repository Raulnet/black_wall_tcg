<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\DeckImport;

/**
 * Reads a One Piece deck list into a name and `(card number, quantity)` lines, in the order of the file —
 * one-piece E2/2.1.
 *
 * The format is the tracked one of `Resources/Decks/CLAUDE.md` (E2/1.2, ⚖️ E2-3 of ADR 0193), read word for word:
 *
 * - the first line that is neither blank nor a `//` comment is `# Nom du deck`, otherwise {@see DeckListWithoutName};
 * - a card line is `4xOP16-001` or `4 OP16-001`, and a name after the number is tolerated and ignored;
 * - blank lines and lines starting with `//` are ignored, anywhere.
 *
 * Everything else is REPORTED with its line number, never guessed ({@see DeckListIssueKind}): an unreadable line, a
 * zero or negative quantity, a printing id (`OP16-001_p1`, ADR 0191). Two lines of the same number add up, and the
 * report says so. A pure service: it knows neither the database (E2/3.2) nor legality (E2/3.1).
 *
 * The card number has the three forms the corpus prints (`Cards/cards.normalized.json`, measured 2026-11-15 over its
 * 1 647 cards): two letters and two digits (`OP16-001`, `ST21-014`, `EB02-001` — 1 597), three letters and two digits
 * (`PRB02-001` — 19), and the promotional `P-001` (31). A printing id is that number followed by `_p1` or `_r1`.
 */
final class OnePieceDeckListParser
{
    private const CARD_NUMBER = '(?:[A-Z]{2,3}[0-9]{2}|P)-[0-9]{3}';
    private const CARD_LINE = '/^(-?[0-9]+)(?:x|[ \t]+)(\S+)(?:[ \t]+.*)?$/';
    private const NAME_LINE = '/^#[ \t]*(.*?)[ \t]*$/';

    public function parse(string $text): ParsedDeckList
    {
        $rows = preg_split('/\r\n|\n|\r/', $this->withoutBom($text)) ?: [];
        $name = null;
        /** @var array<string, DeckListLine> $cards */
        $cards = [];
        $issues = [];
        foreach ($rows as $index => $row) {
            $number = $index + 1;
            $line = trim($row);
            if ('' === $line || str_starts_with($line, '//')) {
                continue;
            }
            if (null === $name) {
                $name = $this->readName($line, $number);
                continue;
            }
            $issue = $this->readCard($line, $number, $cards);
            if (null !== $issue) {
                $issues[] = $issue;
            }
        }
        if (null === $name) {
            throw DeckListWithoutName::atLine(null);
        }

        return new ParsedDeckList($name, array_values($cards), new DeckListReport($issues));
    }

    private function withoutBom(string $text): string
    {
        return str_starts_with($text, "\u{FEFF}") ? substr($text, 3) : $text;
    }

    private function readName(string $line, int $number): string
    {
        if (1 !== preg_match(self::NAME_LINE, $line, $match) || '' === $match[1]) {
            throw DeckListWithoutName::atLine($number);
        }

        return $match[1];
    }

    /**
     * Adds the card a line names to `$cards`, or returns what the report says about the line.
     *
     * @param array<string, DeckListLine> $cards card number => line, in the order of the file
     */
    private function readCard(string $line, int $number, array &$cards): ?DeckListIssue
    {
        if (1 !== preg_match(self::CARD_LINE, $line, $match)) {
            return new DeckListIssue($number, DeckListIssueKind::Unreadable, $line);
        }
        $refusal = $this->refusalOf($match[2], (int) $match[1]);
        if (null !== $refusal) {
            return new DeckListIssue($number, $refusal, $line);
        }
        $cardNumber = $match[2];
        if (isset($cards[$cardNumber])) {
            $cards[$cardNumber] = $cards[$cardNumber]->plus((int) $match[1]);

            return new DeckListIssue($number, DeckListIssueKind::Merged, $line);
        }
        $cards[$cardNumber] = new DeckListLine($cardNumber, (int) $match[1], $number);

        return null;
    }

    private function refusalOf(string $token, int $quantity): ?DeckListIssueKind
    {
        if (1 === preg_match('/^' . self::CARD_NUMBER . '_[a-z][0-9]+$/', $token)) {
            return DeckListIssueKind::PrintingId;
        }
        if (1 !== preg_match('/^' . self::CARD_NUMBER . '$/', $token)) {
            return DeckListIssueKind::Unreadable;
        }

        return $quantity <= 0 ? DeckListIssueKind::NonPositiveQuantity : null;
    }
}
