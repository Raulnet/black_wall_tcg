<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Lexing;

/**
 * **The closed list of what a token of a One Piece card text can be** (one-piece E4/2.1, `document/ast/lexer.md`).
 * Every kind is decided by DELIMITATION alone — a pair of delimiters, a run of digits, a single punctuation mark —,
 * never by the meaning of a word: what a word is, and which multi-word form of the lexicon it opens, is the parsers'
 * work (E4/2.2 to 2.5).
 */
enum TokenKind: string
{
    /** A `[…]` span the keyword dictionary recognises: `[On Play]`, `[DON!! x2]` (its id and its value). */
    case Keyword = 'keyword';
    /** A `[…]` span the keyword dictionary does not recognise: a card name, resolved later against the corpus. */
    case CardName = 'card_name';
    /** A type between braces, `{Straw Hat Crew}`. */
    case Type = 'type';
    /** A text between quotation marks, `"Baroque Works"`. */
    case Quote = 'quote';
    /** An attribute between angle brackets, `<Slash>` or `＜Slash＞`. */
    case Attribute = 'attribute';
    /** A run of digits, with its sign when one is glued to it: `5`, `+2000`, `−1000` (its signed value). */
    case Number = 'number';
    /** A circled digit, a DON!! symbol of cost: `①`, `➁` (its value). */
    case DonSymbol = 'don_symbol';
    /** The cost `DON!! −X` as a form of the lexicon prints it (its value and the keyword it is). */
    case DonMinus = 'don_minus';
    case Colon = 'colon';
    case Period = 'period';
    case Comma = 'comma';
    case Semicolon = 'semicolon';
    /** `/`, which the corpus prints between two headers (`[Main]/[Counter]`). */
    case Slash = 'slash';
    /** `•`, which opens an option of a choice. */
    case Bullet = 'bullet';
    case ParenOpen = 'paren_open';
    case ParenClose = 'paren_close';
    case Newline = 'newline';
    /** A run of letters and digits, joined inside by `.`, `'`, `’` or `-`, ended by `!` or an apostrophe. */
    case Word = 'word';
    /** A run of horizontal white space. */
    case Space = 'space';
    /** An opening delimiter that does not close on its line, or a closing one that nothing opened: reported. */
    case Unbalanced = 'unbalanced';
    /** One character the lexer cannot file: kept, and counted. */
    case Unknown = 'unknown';

    /** Whether a token of this kind is a delimited span (its `inner` is set). */
    public function isDelimited(): bool
    {
        return \in_array($this, [self::Keyword, self::CardName, self::Type, self::Quote, self::Attribute], true);
    }
}
