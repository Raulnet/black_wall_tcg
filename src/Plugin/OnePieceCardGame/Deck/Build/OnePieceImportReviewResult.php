<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build;

use App\Plugin\OnePieceCardGame\Deck\OnePieceDeckSection;
use App\Plugin\OnePieceCardGame\Service\DeckImport\DeckListForm;

/**
 * What {@see OnePieceImportReview} says of a pasted deck list, before anything is written — one-piece E2/3.6.
 *
 * Its diagnostics in the order of the text, and the preview of what applying it would write: the Leader (or its
 * absence, which is applicable — the builder reopens its step zero), the copies and the card numbers, the resolved
 * lines. A list is APPLICABLE when no diagnostic blocks ({@see OnePieceImportDiagnosticKind::blocks()}).
 *
 * `name` is the name the list carries, if any — read, never applied: in the builder the deck already has one.
 * `toArray()` is the shape the builder's API (E2/4.2) serves, and its keys are stable.
 */
final readonly class OnePieceImportReviewResult
{
    /**
     * @param list<OnePieceImportDiagnostic> $diagnostics in the order of the text, whole-list ones first
     * @param list<OnePieceImportReviewLine> $lines       the resolved lines, in the order of the text
     */
    public function __construct(
        public ?DeckListForm $form,
        public ?string $name,
        public array $diagnostics,
        public array $lines,
    ) {
    }

    public function isApplicable(): bool
    {
        foreach ($this->diagnostics as $diagnostic) {
            if ($diagnostic->kind->blocks()) {
                return false;
            }
        }

        return true;
    }

    /** The first resolved Leader line; null when the list names none. */
    public function leader(): ?OnePieceImportReviewLine
    {
        return $this->of(OnePieceDeckSection::Leader)[0] ?? null;
    }

    /**
     * @return list<OnePieceImportReviewLine>
     */
    public function of(OnePieceDeckSection $section): array
    {
        return array_values(array_filter(
            $this->lines,
            static fn (OnePieceImportReviewLine $line): bool => $line->section === $section,
        ));
    }

    /**
     * @return array{
     *     ok: bool,
     *     form: string|null,
     *     name: string|null,
     *     diagnostics: list<array{position: int|null, locus: string|null, kind: string, blocking: bool,
     *         text: string, message: string}>,
     *     preview: array{
     *         leader: array{card_number: string, name: string}|null,
     *         copies: int,
     *         main_copies: int,
     *         numbers: int,
     *         lines: list<array{card_number: string, name: string, quantity: int, section: string, position: int}>
     *     }
     * }
     */
    public function toArray(): array
    {
        $leader = $this->leader();

        return [
            'ok' => $this->isApplicable(),
            'form' => $this->form?->value,
            'name' => $this->name,
            'diagnostics' => array_map(
                static fn (OnePieceImportDiagnostic $diagnostic): array => $diagnostic->toArray(),
                $this->diagnostics,
            ),
            'preview' => [
                'leader' => null === $leader ? null : ['card_number' => $leader->cardNumber, 'name' => $leader->name],
                'copies' => $this->copies($this->lines),
                'main_copies' => $this->copies($this->of(OnePieceDeckSection::Main)),
                'numbers' => \count($this->lines),
                'lines' => array_map(
                    static fn (OnePieceImportReviewLine $line): array => $line->toArray(),
                    $this->lines,
                ),
            ],
        ];
    }

    /**
     * @param list<OnePieceImportReviewLine> $lines
     */
    private function copies(array $lines): int
    {
        return array_sum(array_map(static fn (OnePieceImportReviewLine $line): int => $line->quantity, $lines));
    }
}
