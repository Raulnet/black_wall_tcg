<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\DeckImport;

/**
 * Reads the JSON-ARRAY form of a One Piece deck list, the one `onepiecetopdecks.com/deck-list/` exports — one-piece
 * E2/2.1.1 (ADR 0198), behind {@see OnePieceDeckListParser}.
 *
 * `["koala_hand_cream_11_10_2026","OP12-081","OP17-084","OP17-084",…]`: the first element is the deck name, every
 * other one a card number, ONE PER COPY. The Leader has no reserved place: it is the card of category Leader.
 *
 * - Repeated copies add up WITHOUT a `merged` notice: repetition is how this form writes a quantity.
 * - An element that is not a card number (a printing id, an empty string, a number, `null`, an array…) is refused
 *   with its POSITION in the array as the number of the {@see DeckListIssue} — 1-based, the name being element 1 —
 *   and its JSON encoding as its text; it is never guessed.
 * - Invalid JSON, anything but a non-empty list, or a first element that is not a name (not a string, blank, or a
 *   card number) throws {@see DeckListWithoutName}, as a line list without `# name` does.
 */
final class DeckListJsonReader
{
    public function read(string $text): ParsedDeckList
    {
        $elements = $this->elements($text);
        $name = $elements[0];
        if (!\is_string($name) || '' === trim($name) || DeckListCardNumber::namesACard(trim($name))) {
            throw DeckListWithoutName::inJsonArray('son premier élément n\'est pas un nom de deck');
        }
        /** @var array<string, DeckListLine> $cards */
        $cards = [];
        $issues = [];
        foreach (\array_slice($elements, 1) as $index => $element) {
            $position = $index + 2;
            if (!\is_string($element)) {
                $issues[] = new DeckListIssue($position, DeckListIssueKind::Unreadable, $this->text($element));
                continue;
            }
            $refusal = DeckListCardNumber::refusalOf($element);
            if (null !== $refusal) {
                $issues[] = new DeckListIssue($position, $refusal, $this->text($element));
                continue;
            }
            $cards[$element] = isset($cards[$element])
                ? $cards[$element]->plus(1)
                : new DeckListLine($element, 1, $position);
        }
        $report = new DeckListReport($issues);

        return new ParsedDeckList(trim($name), array_values($cards), $report, DeckListForm::JsonArray);
    }

    /**
     * @return non-empty-list<mixed>
     */
    private function elements(string $text): array
    {
        try {
            $elements = json_decode($text, true, 8, \JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw DeckListWithoutName::inJsonArray(
                'le texte n\'est pas un JSON valide (' . $exception->getMessage() . ')',
            );
        }
        if (!\is_array($elements) || [] === $elements || !array_is_list($elements)) {
            throw DeckListWithoutName::inJsonArray('le texte n\'est pas un tableau non vide');
        }

        return $elements;
    }

    private function text(mixed $element): string
    {
        return json_encode($element, \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES) ?: '?';
    }
}
