<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build;

use App\Plugin\OnePieceCardGame\Service\DeckImport\DeckListForm;
use App\Plugin\OnePieceCardGame\Service\DeckImport\DeckListIssue;
use App\Plugin\OnePieceCardGame\Service\DeckImport\DeckListIssueKind;
use App\Plugin\OnePieceCardGame\Service\DeckImport\DeckListLine;

/**
 * One thing {@see OnePieceImportReview} says about a pasted deck list, at its place — one-piece E2/3.6.
 *
 * `position` is a line of the text in the line form and the position of the element in the JSON-array form, 1-based,
 * as the parser numbers them ({@see DeckListForm}); null when the diagnostic is about the whole list. `text` is the
 * text as written (the line, or the element's JSON encoding), `message` the sentence the builder shows, in English:
 * « line 14 — OP16-001_p1 names a printing, not a card » (design specification §7).
 */
final readonly class OnePieceImportDiagnostic
{
    private const PRINTING = '/(?:[A-Z]{2,3}[0-9]{2}|P)-[0-9]{3}_[a-z][0-9]+/';
    private const NUMBER = '/(?:[A-Z]{2,3}[0-9]{2}|P)-[0-9]{3}/';

    private function __construct(
        public ?int $position,
        public ?DeckListForm $form,
        public OnePieceImportDiagnosticKind $kind,
        public string $text,
        private string $sentence,
    ) {
    }

    /**
     * What the parser reported, shifted back by `$offset` lines when the review prefixed a name.
     *
     * @param array<string, DeckListLine> $lines the parsed lines, by card number
     */
    public static function ofIssue(DeckListIssue $issue, DeckListForm $form, array $lines, int $offset): self
    {
        $kind = OnePieceImportDiagnosticKind::fromIssue($issue->kind);
        $sentence = match ($issue->kind) {
            DeckListIssueKind::PrintingId => \sprintf(
                '%s names a printing, not a card',
                self::token(self::PRINTING, $issue->text),
            ),
            DeckListIssueKind::NonPositiveQuantity => \sprintf(
                '%s has a quantity below 1: a card line needs at least one copy',
                $issue->text,
            ),
            DeckListIssueKind::Merged => self::merged($issue, $lines, $offset),
            DeckListIssueKind::Unreadable => DeckListForm::Lines === $form
                ? \sprintf('%s is not a card line: write 4xOP16-001 or 4 OP16-001', $issue->text)
                : \sprintf('%s is not a card number', $issue->text),
        };

        return new self($issue->line - $offset, $form, $kind, $issue->text, $sentence);
    }

    public static function unknownCard(DeckListLine $line, DeckListForm $form, int $offset): self
    {
        return new self(
            $line->line - $offset,
            $form,
            OnePieceImportDiagnosticKind::UnknownCard,
            $line->cardNumber,
            \sprintf('%s is not in the card list', $line->cardNumber),
        );
    }

    public static function severalLeaders(OnePieceImportReviewLine $line, DeckListForm $form, int $copies): self
    {
        return new self(
            $line->position,
            $form,
            OnePieceImportDiagnosticKind::SeveralLeaders,
            $line->cardNumber,
            \sprintf(
                '%s is one of %d Leader cards in the list: a deck has exactly one Leader (5.1.2)',
                $line->cardNumber,
                $copies,
            ),
        );
    }

    public static function ofList(OnePieceImportDiagnosticKind $kind, ?DeckListForm $form, string $sentence): self
    {
        return new self(null, $form, $kind, '', $sentence);
    }

    /** « line 14 » or « element 42 », null for a diagnostic about the whole list. */
    public function locus(): ?string
    {
        if (null === $this->position || null === $this->form) {
            return null;
        }

        return \sprintf(DeckListForm::Lines === $this->form ? 'line %d' : 'element %d', $this->position);
    }

    public function message(): string
    {
        $locus = $this->locus();

        return null === $locus ? $this->sentence : $locus . ' — ' . $this->sentence;
    }

    /**
     * @return array{position: int|null, locus: string|null, kind: string, blocking: bool, text: string,
     *     message: string}
     */
    public function toArray(): array
    {
        return [
            'position' => $this->position,
            'locus' => $this->locus(),
            'kind' => $this->kind->value,
            'blocking' => $this->kind->blocks(),
            'text' => $this->text,
            'message' => $this->message(),
        ];
    }

    /**
     * @param array<string, DeckListLine> $lines
     */
    private static function merged(DeckListIssue $issue, array $lines, int $offset): string
    {
        $number = self::token(self::NUMBER, $issue->text);

        return \sprintf(
            '%s is listed again: its quantity is added to line %d',
            $number,
            ($lines[$number]->line ?? $issue->line) - $offset,
        );
    }

    private static function token(string $pattern, string $text): string
    {
        return 1 === preg_match($pattern, $text, $match) ? $match[0] : $text;
    }
}
