<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\Keyword;

use App\Plugin\OnePieceCardGame\Query\OnePieceKeywordDictionary;

/**
 * A card's printed text → the markup the game board poses as is (one-piece E6/4.12.2, ADR 0458 point 2): every
 * bracketed span the closed keyword dictionary knows becomes its pastille, `<span class="op-kw">On Play</span>`, and
 * everything else is escaped. It is the ONE escaping boundary of that text: the board's JS no longer escapes it, nor
 * reads its brackets.
 *
 * **What is a keyword is the extractor's answer**, never a list written here: each `[…]` span is handed to
 * {@see OnePieceKeywordExtractor::bracketedKeyword()}, the same patterns and the same normalisation that compile the
 * corpus. A span it does not know (`[Whitebeard Pirates]`, a Counter value) stays in letters, brackets included. The
 * keywords the dictionary files WITHOUT brackets (`K.O.`, `Trash`, `DON!! −X`) stay text, as the design says (§ 7.1:
 * « ils ne reçoivent pas `.op-kw` »).
 *
 * **The pastille is the design's** (`getdesign-onepiece.md` § 7.1, `theme-ink-panel.css`): the brackets are drawn by
 * `.op-kw::before`/`::after`, so the span carries the printed word without them; an effect keyword (10.1, the
 * dictionary's `effect_keyword` family) is `.op-kw--effect`, `[Trigger]` alone `.op-kw--trigger` (10.1.5, 2.11: the
 * design gives it its own pattern), a window or condition keyword (10.2) the plain `.op-kw`; the value of a
 * parameterised keyword (`[DON!! x1]`, 10.2.9) sits in `.op-kw__x`. The printed word is kept as printed — only the
 * brackets go, and the « x » of a DON!! threshold, written « × » with its value (E6/4.12.3, {@see self::threshold()}).
 *
 * Pure: no database, the same text always gives the same markup. The text is the card's ENGLISH one, the reference
 * language of the cards (ADR 0206), so it is read with the English forms.
 */
final readonly class OnePieceKeywordMarkup
{
    /** A bracketed span, as the extractor reads it: never across a line. */
    private const BRACKET = '/(\[[^\[\]\n]*\])/u';
    private const LANGUAGE = 'en';
    private const EFFECT_FAMILY = 'effect_keyword';
    private const TRIGGER = 'trigger';
    /** U+00D7, the multiplication sign of the design's `[DON!! ×X]`. */
    private const TIMES = "\u{00D7}";

    public function __construct(
        private OnePieceKeywordExtractor $extractor,
        private OnePieceKeywordDictionary $dictionary,
    ) {
    }

    /** The text, escaped, each bracketed keyword the dictionary knows drawn as its pastille. */
    public function markup(string $text): string
    {
        $pieces = preg_split(self::BRACKET, $text, -1, \PREG_SPLIT_DELIM_CAPTURE) ?: [$text];
        $html = '';
        foreach ($pieces as $index => $piece) {
            $keyword = $index % 2 === 1 ? $this->extractor->bracketedKeyword($piece, self::LANGUAGE) : null;
            $html .= $keyword === null ? self::escape($piece) : $this->pastille($piece, $keyword);
        }

        return $html;
    }

    private function pastille(string $span, PrintedKeyword $keyword): string
    {
        $word = substr($span, 1, -1);
        $label = self::escape($word);
        $at = $keyword->value === null ? false : strrpos($word, (string) $keyword->value);
        if ($at !== false) {
            $value = (string) $keyword->value;
            [$before, $shown] = self::threshold(substr($word, 0, $at), $value);
            $label = self::escape($before) . '<span class="op-kw__x">' . self::escape($shown) . '</span>'
                . self::escape(substr($word, $at + \strlen($value)));
        }

        return '<span class="' . $this->classOf($keyword->id) . '">' . $label . '</span>';
    }

    /**
     * The threshold of `[DON!! xN]` is written « ×N » (one-piece E6/4.12.3, ADR 0489 point 3): the « x » the card
     * prints right before the value is taken into `.op-kw__x` as a multiplication sign, as the design draws it
     * (`op-anim-kit.html`, « la valeur de [DON!! ×X] »). Only that letter, inside a pastille the extractor recognised,
     * is rewritten — an « x » anywhere else in a card's text stays as printed.
     *
     * @return array{0: string, 1: string} what stays before the value, and what `.op-kw__x` shows
     */
    private static function threshold(string $before, string $value): array
    {
        if (str_ends_with($before, 'x')) {
            return [substr($before, 0, -1), self::TIMES . $value];
        }

        return [$before, $value];
    }

    private function classOf(string $id): string
    {
        return match (true) {
            $id === self::TRIGGER => 'op-kw op-kw--trigger',
            $this->dictionary->family($id) === self::EFFECT_FAMILY => 'op-kw op-kw--effect',
            default => 'op-kw',
        };
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, \ENT_QUOTES | \ENT_SUBSTITUTE | \ENT_HTML5, 'UTF-8');
    }
}
