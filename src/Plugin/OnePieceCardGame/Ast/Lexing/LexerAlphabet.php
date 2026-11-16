<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Lexing;

use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconEntry;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconFold;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconTable;

/**
 * **What the lexer of ONE language reads from that language's lexicon** (one-piece E4/2.1): the delimiters of the
 * `delimited` variables (`{type}`, `{quote}`, `{name}`, `{attribute}`), the minus signs of the `minus_sign` fold, the
 * characters each `equivalents` fold reads as another (the folded view of a token), the characters a fold reads as
 * another at the head of a line only (the dash printed for a bullet), the circled digits of `don-symbols` and the
 * value each one carries, and the compiled forms of the `DON!! −X` cost. Nothing here is a word of a language, and no
 * character is: every printed character comes from the table.
 *
 * The `DON!! −X` forms are compiled here and not by `LexiconFormPattern::compile()` on purpose: that reading adds the
 * `optional` fold's marker in front of a `keywords` form, so `may DON!! −1` would become ONE token, swallowing a word
 * the segmenter (E4/2.2) must see. The notation is read the same way — a literal with its equivalents, a space as any
 * run of horizontal white space, `{n}` as digits —, the marker is simply not added.
 */
final readonly class LexerAlphabet
{
    /** The variable of the notation each delimited token kind stands for. */
    public const DELIMITED = [
        'name' => TokenKind::CardName,
        'type' => TokenKind::Type,
        'quote' => TokenKind::Quote,
        'attribute' => TokenKind::Attribute,
    ];

    private const DON_MINUS = 'keywords:don_minus_x';
    private const DON_SYMBOLS = 'don-symbols';

    /**
     * @param array<string, array{kind: TokenKind, close: string}> $openers   opening delimiter => kind and closing one
     * @param array<string, string>                                 $closers   closing delimiter => its opening one
     * @param list<string>                                          $minus     the minus signs, canonical first
     * @param array<string, string>                                 $fold      character => the character it reads as
     * @param list<string>                                          $donMinus  anchored PCRE, the value in group 1
     * @param array<string, string>                                 $lineStart character => the one it reads as, at
     *                                                                         the head of a line only
     * @param array<string, int>                                    $symbols   circled digit => its value
     */
    public function __construct(
        public array $openers,
        public array $closers,
        public array $minus,
        public array $fold,
        public array $donMinus,
        public string $donMinusKeyword,
        public array $lineStart = [],
        public array $symbols = [],
    ) {
    }

    public static function of(LexiconTable $table): self
    {
        $openers = [];
        $closers = [];
        foreach (self::DELIMITED as $name => $kind) {
            $variable = $table->variables[$name] ?? null;
            foreach ($variable === null ? [] : $variable->open as $index => $open) {
                $close = $variable->close[$index] ?? $open;
                $openers[$open] = ['kind' => $kind, 'close' => $close];
                if ($close !== $open) {
                    $closers[$close] = $open;
                }
            }
        }
        $fold = [];
        $minus = [];
        $lineStart = [];
        foreach ($table->folds as $lexiconFold) {
            foreach ($lexiconFold->equivalents as $group) {
                foreach ($group as $character) {
                    if ($lexiconFold->everywhere()) {
                        $fold[$character] = $group[0];
                    } elseif ($lexiconFold->position === LexiconFold::LINE_START && $character !== $group[0]) {
                        $lineStart[$character] = $group[0];
                    }
                }
                if ($lexiconFold->id === 'minus_sign') {
                    array_push($minus, ...$group);
                }
            }
        }
        [$keyword, $donMinus] = self::donMinus($table, $fold);

        return new self($openers, $closers, $minus, $fold, $donMinus, $keyword, $lineStart, self::symbols($table));
    }

    /** @return array<string, int> each one-character form of a `don-symbols` entry that carries a value => that value */
    private static function symbols(LexiconTable $table): array
    {
        $symbols = [];
        foreach ($table->entries() as $entry) {
            foreach ($entry->dictionary === self::DON_SYMBOLS ? $table->forms($entry) : [] as $form) {
                if ($form->value !== null && mb_strlen($form->text) === 1) {
                    $symbols[$form->text] = $form->value;
                }
            }
        }

        return $symbols;
    }

    /** The text with each character of an `equivalents` fold read as the first of its group. */
    public function folded(string $text): string
    {
        return strtr($text, $this->fold);
    }

    /**
     * @param array<string, string> $fold
     *
     * @return array{string, list<string>}
     */
    private static function donMinus(LexiconTable $table, array $fold): array
    {
        [$dictionary, $id] = explode(':', self::DON_MINUS);
        $patterns = [];
        foreach ($table->forms(new LexiconEntry($dictionary, $id)) as $form) {
            $body = '';
            foreach ($form->segments($table->variableNames()) as $segment) {
                $body .= match (true) {
                    $segment->space => '\h+',
                    $segment->variable !== null => '(\d+)',
                    default => self::literal($segment->text, $fold),
                };
            }
            $patterns[] = '/\G' . $body . '(?![\p{L}\p{N}])/u';
        }

        return [$id, $patterns];
    }

    /** @param array<string, string> $fold */
    private static function literal(string $text, array $fold): string
    {
        $pattern = '';
        foreach (mb_str_split($text) as $character) {
            $canonical = $fold[$character] ?? null;
            $group = array_map('strval', array_keys(array_filter($fold, static fn (string $to): bool => $to === $canonical)));
            $pattern .= $group === []
                ? preg_quote($character, '/')
                : '(?:' . implode('|', array_map(static fn (string $c): string => preg_quote($c, '/'), $group)) . ')';
        }

        return $pattern;
    }
}
