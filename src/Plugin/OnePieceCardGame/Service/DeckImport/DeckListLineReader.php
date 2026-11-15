<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\DeckImport;

/**
 * Reads the LINE form of a One Piece deck list — one-piece E2/2.1, behind {@see OnePieceDeckListParser} since
 * E2/2.1.1.
 *
 * The form of `Resources/Decks/CLAUDE.md`, read word for word:
 *
 * - the first line that is neither blank nor a `//` comment is `# Nom du deck`, otherwise {@see DeckListWithoutName};
 * - a card line is `4xOP16-001` or `4 OP16-001`, and a name after the number is tolerated and ignored;
 * - blank lines and lines starting with `//` are ignored, anywhere.
 *
 * Everything else is REPORTED with its line number, never guessed ({@see DeckListIssueKind}): an unreadable line, a
 * zero or negative quantity, a printing id. Two lines of the same number add up, and the report says so.
 */
final class DeckListLineReader
{
    private const CARD_LINE = '/^(-?[0-9]+)(?:x|[ \t]+)(\S+)(?:[ \t]+.*)?$/';
    private const NAME_LINE = '/^#[ \t]*(.*?)[ \t]*$/';

    public function read(string $text): ParsedDeckList
    {
        $rows = preg_split('/\r\n|\n|\r/', $text) ?: [];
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

        return new ParsedDeckList($name, array_values($cards), new DeckListReport($issues), DeckListForm::Lines);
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
        $quantity = (int) $match[1];
        $refusal = DeckListCardNumber::refusalOf($match[2])
            ?? ($quantity <= 0 ? DeckListIssueKind::NonPositiveQuantity : null);
        if (null !== $refusal) {
            return new DeckListIssue($number, $refusal, $line);
        }
        $cardNumber = $match[2];
        if (isset($cards[$cardNumber])) {
            $cards[$cardNumber] = $cards[$cardNumber]->plus($quantity);

            return new DeckListIssue($number, DeckListIssueKind::Merged, $line);
        }
        $cards[$cardNumber] = new DeckListLine($cardNumber, $quantity, $number);

        return null;
    }
}
