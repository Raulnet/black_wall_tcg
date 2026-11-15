<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\DeckImport;

/**
 * One reported line of a deck list, with its number in the file (1-based) and its text as written — one-piece E2/2.1.
 *
 * In the JSON-array form (E2/2.1.1) `line` is the POSITION of the element in the array (1-based, the name being
 * element 1) and `text` the element's JSON encoding: {@see DeckListForm::locus()} says which a report prints.
 */
final readonly class DeckListIssue
{
    public function __construct(
        public int $line,
        public DeckListIssueKind $kind,
        public string $text,
    ) {
    }

    /**
     * @return array{line: int, kind: string, text: string}
     */
    public function toArray(): array
    {
        return ['line' => $this->line, 'kind' => $this->kind->value, 'text' => $this->text];
    }
}
