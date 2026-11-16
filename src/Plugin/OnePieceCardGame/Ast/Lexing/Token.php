<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Lexing;

/**
 * **One token of a card section** (one-piece E4/2.1): its kind, its text EXACTLY as printed, and where it lies in the
 * section, in CODE POINTS (`$start` inclusive, `$end` exclusive) — the positions an artifact `source` carries
 * (`document/ast/schema.md`). Gluing the tokens of a section back in order gives the section back, character for
 * character.
 *
 * Nothing is normalised in `$text`. What a normalisation would give is a VIEW, set beside it:
 *
 * - `$folded` — the text with each character of an `equivalents` fold of the lexicon read as the first of its group
 *   (the curly apostrophe as the straight one, the four minus signs as U+2212);
 * - `$value` — the signed integer of a number, the digit of a DON!! symbol, the value of `[DON!! x2]` or `DON!! −1`;
 * - `$keyword` — the keyword dictionary id of a `Keyword` or `DonMinus` token;
 * - `$inner` — what lies between the two delimiters of a delimited span (`Straw Hat Crew` for `{Straw Hat Crew}`).
 */
final readonly class Token
{
    public function __construct(
        public TokenKind $kind,
        public string $text,
        public int $start,
        public int $end,
        public string $folded,
        public ?int $value = null,
        public ?string $keyword = null,
        public ?string $inner = null,
    ) {
    }

    /** The number of code points the token spans. */
    public function length(): int
    {
        return $this->end - $this->start;
    }

    /**
     * @return array{kind: string, text: string, start: int, end: int, value?: int, keyword?: string, inner?: string}
     */
    public function toArray(): array
    {
        $array = ['kind' => $this->kind->value, 'text' => $this->text, 'start' => $this->start, 'end' => $this->end];
        if ($this->value !== null) {
            $array['value'] = $this->value;
        }
        if ($this->keyword !== null) {
            $array['keyword'] = $this->keyword;
        }
        if ($this->inner !== null) {
            $array['inner'] = $this->inner;
        }

        return $array;
    }
}
