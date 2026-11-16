<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Lexicon;

/**
 * **A named variable of the notation, as a language file defines it** (one-piece E4/1.4,
 * `document/ast/lexicon.md#variables`). Four kinds, closed by the schema:
 *
 * - `integer` — the digits a card prints (`{n}`, `{m}`);
 * - `delimited` — a span between one of `$open` and the matching `$close` (`{type}` between braces, `{name}` between
 *   square brackets…), resolved against the corpus by the parsers (⚖️ E4-6), never here;
 * - `words` — one of `$words` (`{color}`): the words are the LANGUAGE's, so they live in its file, not in a class;
 * - `gap` — what another part of the grammar reads (`{selector}` in `set {selector} as active`).
 */
final readonly class LexiconVariable
{
    public const KINDS = ['integer', 'delimited', 'words', 'gap'];

    /**
     * @param list<string> $open
     * @param list<string> $close
     * @param list<string> $words
     */
    public function __construct(
        public string $name,
        public string $kind,
        public array $open = [],
        public array $close = [],
        public array $words = [],
    ) {
    }
}
