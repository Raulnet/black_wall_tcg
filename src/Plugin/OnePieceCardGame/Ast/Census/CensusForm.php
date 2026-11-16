<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Census;

/**
 * **How a printed span becomes a FORM, and how a line is masked** (one-piece E4/0.2) — the two operations every family
 * of the census shares. Pure.
 *
 * **The normalisation of a form replaces a VALUE by its class and nothing else**, in this order:
 *
 * 1. the layout: a no-break space is a space, a curly apostrophe `'`, runs of spaces one space, both ends trimmed;
 * 2. a `[…]` span that is a CARD NAME (or an exclusion) → `[NAME]`; a keyword stays as printed (`[Trigger]`,
 *    `[DON!! x1]`, whose integer step 7 turns into `N`); a span that is neither stays as printed, to be seen — first,
 *    so that a quote inside a name (`[Capone "Gang" Bege]`) stays in the name;
 * 3. a type between braces `{Straw Hat Crew}` → `{T}`; a text between straight quotes `"Whitebeard Pirates"` → `"Q"`;
 *    an attribute between angle brackets `<Strike>` (or their full-width forms) → `<A>`;
 * 4. a circled digit (`①`, U+2460…, or the dingbat `➀`, U+2780…) → `DON(N)`;
 * 5. the four minus signs printed before a digit (U+2212, U+FF0D, U+2013, `-`) → `−`;
 * 6. a colour word (`red`, `green`, `blue`, `purple`, `black`, `yellow`) → `COLOR`;
 * 7. every integer → `N`.
 *
 * Nothing else is folded: not the case, not the plural, not the word order — two forms that differ there are two forms.
 *
 * **The mask** keeps the byte offsets of a line and blanks what must not be read as structure: the inside of every
 * `[…]`, `{…}`, `"…"`, `<…>`, and the two points of `K.O.` — so that a `.`, a `:` or a `,` found in the mask is the
 * punctuation of the sentence, never that of `[Activate: Main]`, `[Monkey.D.Luffy]` or `K.O.'d`.
 */
final class CensusForm
{
    public const BRACKET = '/\[[^\[\]\n]*\]/u';
    private const COLORS = '/(?<![\w-])(?:red|green|blue|purple|black|yellow)(?![\w-])/u';
    private const MASKED = '/\[[^\[\]\n]*\]|\{[^{}\n]*\}|"[^"\n]*"|<[^<>\n]*>/';

    public static function normalize(string $raw, ?CensusBrackets $brackets = null): string
    {
        $text = str_replace(["\u{A0}", "\u{2019}"], [' ', "'"], $raw);
        if ($brackets !== null) {
            $text = (string) preg_replace_callback(
                self::BRACKET,
                static fn (array $m): string => $brackets->classify($m[0])->isName() ? '[NAME]' : $m[0],
                $text,
            );
        }
        $text = (string) preg_replace('/\{[^{}\n]*\}/u', '{T}', $text);
        $text = (string) preg_replace('/"[^"\n]*"/u', '"Q"', $text);
        $text = (string) preg_replace('/<[^<>\n]*>|＜[^＜＞\n]*＞/u', '<A>', $text);
        $text = (string) preg_replace('/[\x{2460}-\x{2473}\x{2780}-\x{2789}]/u', 'DON(N)', $text);
        $text = (string) preg_replace('/[\x{2212}\x{FF0D}\x{2013}-](?=\d)/u', '−', $text);
        $text = (string) preg_replace(self::COLORS, 'COLOR', $text);
        $text = (string) preg_replace('/\d+/', 'N', $text);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /** The line with the inside of its delimited spans and the points of `K.O.` blanked, byte for byte. */
    public static function mask(string $line): string
    {
        // Every multi-byte character first (`•`, `−`, `①`, `＜`…): none is punctuation the census splits on, and the
        // mask that follows then works on ASCII bytes only, so its offsets are those of the line.
        $ascii = (string) preg_replace_callback(
            '/[^\x00-\x7F]/u',
            static fn (array $m): string => str_repeat('x', \strlen($m[0])),
            $line,
        );
        $masked = (string) preg_replace_callback(
            self::MASKED,
            static fn (array $m): string => $m[0][0] . str_repeat('x', \strlen($m[0]) - 2) . substr($m[0], -1),
            $ascii,
        );

        return str_replace('K.O.', 'KxOx', $masked);
    }

    /**
     * The words around a byte of a line, normalised: `$before` words ending before it and `$after` words from it —
     * the context of a span the census could not file. Cut on spaces, never inside a character.
     */
    public static function context(
        string $raw,
        int $offset,
        int $before,
        int $after,
        ?CensusBrackets $brackets = null,
    ): string {
        $left = preg_split('/\s+/u', substr($raw, 0, $offset), -1, \PREG_SPLIT_NO_EMPTY) ?: [];
        $right = preg_split('/\s+/u', substr($raw, $offset), -1, \PREG_SPLIT_NO_EMPTY) ?: [];
        $words = [...($before > 0 ? \array_slice($left, -$before) : []), ...\array_slice($right, 0, $after)];

        return self::normalize(implode(' ', $words), $brackets);
    }
}
