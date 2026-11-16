<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Lexing;

use App\Plugin\OnePieceCardGame\Ast\Lexicon\OnePieceLexicon;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\UnknownLexiconLanguage;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordExtractor;

/**
 * **The first stage of the One Piece text compiler: a section of a card → its tokens** (one-piece E4/2.1,
 * `document/ast/lexer.md`). Pure: no database, no clock; the same text in the same language gives the same tokens.
 *
 * **It decides only what DELIMITATION makes certain**: a span between two delimiters (`[…]`, `{…}`, `"…"`, `<…>`),
 * a run of digits and its glued sign, a circled digit, the printed `DON!! −X` cost, one punctuation mark, a run of
 * white space, a word. It does not read a multi-word form of the lexicon (`up to`, `set … as active`), does not settle
 * an ambiguous form (`give`, `trash`), does not say whether a `.` ends a sentence or an abbreviation (`K.O.` is the
 * word `K.O` and a period, glued): that is the parsers' work (E4/2.2 to 2.5), which read the token positions.
 *
 * **No word of a language is written here.** The language is a parameter: its delimiters, its minus signs, its
 * equivalent characters, its circled digits and their values, the dash it prints for a bullet at the head of a line,
 * and its `DON!! −X` forms come from its lexicon ({@see LexerAlphabet}); whether a `[…]` span is
 * a keyword comes from `keywords.json`, read by {@see OnePieceKeywordExtractor} at its two attested normalisations
 * (a span it does not recognise is a card name — `bracket-exclusions.json` lists names too, never keywords). What is
 * written here is typography: the punctuation marks and the joiners inside a word.
 *
 * **Nothing is dropped nor normalised**: each token keeps its exact text and its position in code points, and
 * {@see LexedText::text()} gives the section back. An opening delimiter that does not close on its line, or a closing
 * one nothing opened, is an `Unbalanced` token — reported, never guessed; a character it cannot file is `Unknown`.
 * Inside a delimited span nothing is read: `[Mr.3(Galdino)]` and `[Eustass"Captain"Kid]` are one card name each.
 */
final class OnePieceTextLexer
{
    /** A word: letters and digits, joined inside by `.`, `'`, `’`, `-`, ended by `!` or an apostrophe (`DON!!`). */
    private const WORD = "/\\G[\\p{L}\\p{N}]+(?:[.'\u{2019}-]+[\\p{L}\\p{N}]+)*[!'\u{2019}]*/u";
    private const DIGITS = '/^\d+$/';
    private const PLUS = '+';

    private const PUNCTUATION = [
        ':' => TokenKind::Colon,
        '.' => TokenKind::Period,
        ',' => TokenKind::Comma,
        ';' => TokenKind::Semicolon,
        '/' => TokenKind::Slash,
        "\u{2022}" => TokenKind::Bullet,
        '(' => TokenKind::ParenOpen,
        ')' => TokenKind::ParenClose,
    ];

    /** @var array<string, LexerAlphabet> */
    private array $alphabets = [];

    public function __construct(
        private readonly OnePieceLexicon $lexicon,
        private readonly OnePieceKeywordExtractor $keywords,
    ) {
    }

    /**
     * @throws UnknownLexiconLanguage when the language has no lexicon
     */
    public function lex(string $text, string $language): LexedText
    {
        $alphabet = $this->alphabet($language);
        $tokens = [];
        $byte = 0;
        $point = 0;
        $lineStart = true;
        $length = \strlen($text);
        while ($byte < $length) {
            $token = $this->next($text, $byte, $point, $alphabet, $language, $lineStart);
            $tokens[] = $token;
            $byte += \strlen($token->text);
            $point = $token->end;
            $lineStart = $token->kind === TokenKind::Newline || ($lineStart && $token->kind === TokenKind::Space);
        }

        return new LexedText($language, $tokens);
    }

    private function alphabet(string $language): LexerAlphabet
    {
        return $this->alphabets[$language] ??= LexerAlphabet::of($this->lexicon->table($language));
    }

    /** The token at this byte; `$lineStart` says that only white space precedes it on its line. */
    private function next(
        string $text,
        int $byte,
        int $point,
        LexerAlphabet $alphabet,
        string $language,
        bool $lineStart,
    ): Token {
        $at = static fn (string $pattern): ?array => preg_match($pattern, $text, $m, 0, $byte) === 1 ? $m : null;
        $make = fn (TokenKind $kind, string $printed, ?int $value = null, ?string $keyword = null): Token
            => $this->token($kind, $printed, $point, $alphabet, $value, $keyword);

        if (($m = $at('/\G\r?\n/')) !== null) {
            return $make(TokenKind::Newline, $m[0]);
        }
        if (($m = $at('/\G\h+/u')) !== null) {
            return $make(TokenKind::Space, $m[0]);
        }
        foreach ($alphabet->donMinus as $pattern) {
            if (($m = $at($pattern)) !== null) {
                return $make(TokenKind::DonMinus, $m[0], (int) $m[1], $alphabet->donMinusKeyword);
            }
        }
        $delimited = $this->delimited($text, $byte, $point, $alphabet, $language);
        if ($delimited !== null) {
            return $delimited;
        }
        if (($m = $at(self::signed($alphabet))) !== null) {
            $sign = $m[1] === self::PLUS ? 1 : -1;

            return $make(TokenKind::Number, $m[0], $sign * (int) $m[2]);
        }
        $character = mb_substr(substr($text, $byte, 4), 0, 1);
        $symbol = $alphabet->symbols[$character] ?? null;
        if ($symbol !== null) {
            return $make(TokenKind::DonSymbol, $character, $symbol);
        }
        if (($m = $at(self::WORD)) !== null) {
            return preg_match(self::DIGITS, $m[0]) === 1
                ? $make(TokenKind::Number, $m[0], (int) $m[0])
                : $make(TokenKind::Word, $m[0]);
        }

        $standsFor = $lineStart ? $alphabet->lineStart[$character] ?? null : null;
        if ($standsFor !== null && isset(self::PUNCTUATION[$standsFor])) {
            $end = $point + mb_strlen($character);

            return new Token(self::PUNCTUATION[$standsFor], $character, $point, $end, $standsFor);
        }

        return $make(self::PUNCTUATION[$character] ?? TokenKind::Unknown, $character);
    }

    /**
     * A span between two delimiters of the alphabet, starting at this byte; an `Unbalanced` token for an opening
     * delimiter that does not close on its line, or a closing one nothing opened; `null` when no delimiter is here.
     */
    private function delimited(string $text, int $byte, int $point, LexerAlphabet $alphabet, string $language): ?Token
    {
        foreach ($alphabet->openers as $open => ['kind' => $kind, 'close' => $close]) {
            if (substr_compare($text, $open, $byte, \strlen($open)) !== 0) {
                continue;
            }
            $end = self::closing($text, $byte + \strlen($open), $open, $close);
            if ($end === null) {
                return $this->token(TokenKind::Unbalanced, $open, $point, $alphabet);
            }
            $span = substr($text, $byte, $end + \strlen($close) - $byte);
            $inner = substr($text, $byte + \strlen($open), $end - $byte - \strlen($open));

            return $kind === TokenKind::CardName
                ? $this->bracket($span, $inner, $point, $alphabet, $language)
                : $this->token($kind, $span, $point, $alphabet, null, null, $inner);
        }
        foreach (array_keys($alphabet->closers) as $close) {
            if (substr_compare($text, $close, $byte, \strlen($close)) === 0) {
                return $this->token(TokenKind::Unbalanced, $close, $point, $alphabet);
            }
        }

        return null;
    }

    /** The byte of the closing delimiter, on the same line and before the same delimiter opens again; or `null`. */
    private static function closing(string $text, int $from, string $open, string $close): ?int
    {
        $end = strpos($text, $close, $from);
        if ($end === false) {
            return null;
        }
        $newline = strpos($text, "\n", $from);
        $reopen = $open === $close ? false : strpos($text, $open, $from);
        if (($newline !== false && $newline < $end) || ($reopen !== false && $reopen < $end)) {
            return null;
        }

        return $end;
    }

    /** A `[…]` span: a keyword when the dictionary recognises it whole, a card name otherwise. */
    private function bracket(string $span, string $inner, int $point, LexerAlphabet $alphabet, string $language): Token
    {
        $extraction = $this->keywords->extract($span, '', $language);
        if ($extraction->undeclared === [] && \count($extraction->keywords) === 1) {
            $keyword = $extraction->keywords[0];

            return $this->token(TokenKind::Keyword, $span, $point, $alphabet, $keyword->value, $keyword->id, $inner);
        }

        return $this->token(TokenKind::CardName, $span, $point, $alphabet, null, null, $inner);
    }

    private function token(
        TokenKind $kind,
        string $text,
        int $point,
        LexerAlphabet $alphabet,
        ?int $value = null,
        ?string $keyword = null,
        ?string $inner = null,
    ): Token {
        $end = $point + mb_strlen($text);

        return new Token($kind, $text, $point, $end, $alphabet->folded($text), $value, $keyword, $inner);
    }

    /** A sign glued to a run of digits that no letter or digit follows; the sign in group 1, the digits in group 2. */
    private static function signed(LexerAlphabet $alphabet): string
    {
        $quote = static fn (string $sign): string => preg_quote($sign, '/');
        $signs = array_map($quote, [self::PLUS, ...$alphabet->minus]);

        return '/\G(' . implode('|', $signs) . ')(\d+)(?![\p{L}\p{N}])/u';
    }
}
