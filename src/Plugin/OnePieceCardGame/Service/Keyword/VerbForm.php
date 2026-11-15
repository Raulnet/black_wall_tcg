<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\Keyword;

/**
 * One printed form of an unbracketed keyword, measured on the corpus (one-piece E1/4.3, ⚖️ E1-12): a MEASURE for
 * Raulnet to decide on, never a dictionary entry.
 *
 * `$reading` is what the census rule makes of it (see {@see OnePieceVerbFormCensus}): `verb`, `noun`, `ambiguous`,
 * or `printed` for a keyword that is not an infinitive (the form is then the word before it and the keyword).
 * `$examples` are the first three cards in corpus order, each with the sentence that prints the form.
 */
final readonly class VerbForm
{
    public const VERB = 'verb';
    public const NOUN = 'noun';
    public const AMBIGUOUS = 'ambiguous';
    public const PRINTED = 'printed';

    /**
     * @param list<array{number: string, sentence: string}> $examples
     */
    public function __construct(
        public string $keyword,
        public string $form,
        public string $reading,
        public int $cards,
        public array $examples,
    ) {
    }

    /**
     * @return array{keyword: string, form: string, reading: string, cards: int,
     *               examples: list<array{number: string, sentence: string}>}
     */
    public function toArray(): array
    {
        return [
            'keyword' => $this->keyword,
            'form' => $this->form,
            'reading' => $this->reading,
            'cards' => $this->cards,
            'examples' => $this->examples,
        ];
    }
}
