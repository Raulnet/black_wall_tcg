<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Lexicon;

/**
 * **A named fold: what the lexicon treats as the same form** (one-piece E4/1.4, `document/ast/lexicon.md#replis`).
 * The census folds nothing but values (0.2); the folds are decided here, and each one is data of the language file.
 *
 * Two kinds, closed by the schema:
 *
 * - `read` — applied when a form is compiled, never listed: `sentence_case` (a form written lowercase may open a
 *   sentence capitalised), `equivalents` (each group of `$equivalents` reads as its first character — the four minus
 *   signs, the curly apostrophe, the no-break space), `marker` (one of `$markers` may precede a form of the
 *   `$dictionaries` named — the optional `may`);
 * - `listed` — a relation between two LISTED forms of one entry, held by a test: the form is its `of` plus one of
 *   `$suffixes` (`plural`, `third_person`, `past_participle`). Nothing is generated from it: a plural no card prints
 *   is not a form (⚖️ E4-7).
 *
 * `$position` restricts where the `$equivalents` hold: `null` everywhere, `line_start` at the head of a line only —
 * the dash printed in place of a bullet (E4/1.4.1); such a fold is never part of the global character folding.
 */
final readonly class LexiconFold
{
    public const KINDS = ['read', 'listed'];
    public const LINE_START = 'line_start';

    /**
     * @param list<list<string>> $equivalents
     * @param list<string>       $markers
     * @param list<string>       $dictionaries
     * @param list<string>       $suffixes
     */
    public function __construct(
        public string $id,
        public string $kind,
        public string $description,
        public array $equivalents = [],
        public array $markers = [],
        public array $dictionaries = [],
        public array $suffixes = [],
        public ?string $position = null,
    ) {
    }

    /** Whether the equivalents hold everywhere — the global folding of characters. */
    public function everywhere(): bool
    {
        return $this->position === null;
    }
}
