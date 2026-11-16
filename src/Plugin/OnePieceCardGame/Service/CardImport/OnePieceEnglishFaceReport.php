<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * What the normalizer reports of the English faces (one-piece E4/1.1, ADR 0208): the cards of the corpus that have
 * none, the English printings whose face differs from their number's reference, and the faces that could not be read
 * ({@see OnePieceEnglishFaces}). Published, never corrected.
 */
final readonly class OnePieceEnglishFaceReport
{
    /**
     * @param list<string>            $faceless  the numbers of the corpus's cards with no English face, sorted
     * @param list<DivergentPrinting> $divergent the English printings whose face differs, by number
     * @param list<CardRefusal>       $refusals  the numbers whose face does not read, by number
     */
    public function __construct(
        public array $faceless = [],
        public array $divergent = [],
        public array $refusals = [],
    ) {
    }

    /**
     * One row per field that differs on a divergent English printing — what `onepiece:cards:fetch` writes under
     * `var/`.
     *
     * @return list<array{number: string, printing: string, field: string, reference: string|null,
     *                    printed: string|null}>
     */
    public function divergenceRows(): array
    {
        $rows = [];
        foreach ($this->divergent as $divergent) {
            foreach ($divergent->differences as $field => $values) {
                $rows[] = [
                    'number' => $divergent->number,
                    'printing' => $divergent->printingId,
                    'field' => $field,
                    'reference' => $values['base'],
                    'printed' => $values['printing'],
                ];
            }
        }

        return $rows;
    }
}
