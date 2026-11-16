<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Lexicon;

/**
 * **One piece of a form, as the notation cuts it** (one-piece E4/1.4, `document/ast/lexicon.md#notation`): printed
 * text (`$variable === null`), a single space (`$space`, any run of white space in a card), or a named variable
 * (`{n}`, `{type}`…), whose name is one the lexicon declares.
 */
final readonly class LexiconSegment
{
    public function __construct(
        public string $text,
        public ?string $variable = null,
        public bool $space = false,
    ) {
    }
}
