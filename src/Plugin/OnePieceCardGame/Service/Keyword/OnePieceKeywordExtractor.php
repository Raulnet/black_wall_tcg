<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\Keyword;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * A card text → the keywords of the closed dictionary it prints, and every bracketed span no entry declares
 * (one-piece E1/2.2). Pure: no database, no clock, the same text always gives the same answer.
 *
 * **No keyword is written here**: every form comes from `Resources/Dictionary/keywords.json` (task 1.3), its
 * `printed` form and its `variants`, read once at construction — the shape of Riftbound's
 * `JsonTagDictionaryLookup` (a path in, the file decoded in the constructor), nothing imported from it (ADR 0064).
 * A test reads this file's code and finds no printed form of the dictionary in it.
 *
 * **Input.** The source renders the `[Déclenchement]` text in a div of its own (`.trigger`, task 0.1), so the
 * caller passes the two texts apart: `extract($text, $trigger)`. They are read as one text, `$text` first — the
 * order of first appearance runs through the effect text, then the trigger — and no bracket spans the two.
 *
 * **Typographic normalisation, BEFORE comparison, of what is attested and of nothing else:**
 *
 * 1. whitespace before `!!` is removed — the heading of 10.2.9 prints `[DON !! xX]`, its body (10.2.9.1), 8.3.2,
 *    8.3.2.3 and the OP-16 cards print `[DON!! x1]`;
 * 2. the curly apostrophe U+2019 becomes `'` — the rulebook prints both in the same phrase (« mot-clé d'effet »
 *    10.1.1.1, « mot-clé d’effet » 10.1.2.1; 13 curly against 266 straight). No dictionary form carries an
 *    apostrophe, so this rule only makes two spellings of one cited name a single undeclared span;
 * 3. the no-break space U+00A0 becomes a space — the list prints it inside its keywords (`[Activation : Principale]`
 *    before the colon, `[DON!! x1]` before the `x`), the dictionary and the rulebook a plain space (found by the
 *    normalizer on OP-16, one-piece E1/2.1). It is applied first, so that rule 1 removes it before `!!` too.
 *
 * **Not normalised, because nothing attests a variant**: the spaces around `:` (all 7 bracketed colons of the
 * rulebook and the 27 of OP-16 print ` : `), the narrow no-break space U+202F (printed nowhere), the case (no
 * bracketed form varies in case), the minus sign of 10.2.10 (only the hyphen-minus is printed). A variant met on a card one day is a dictionary `variants` entry, or a rule added here with its source.
 *
 * **Bracketed entries** match a whole `[…]` span, after normalisation, exactly — so the Counter value
 * `[(Symbole) Contre]` of 2.10 is not the keyword `[Contre]`, it is undeclared. A parameter symbol stands for
 * an integer, read as the value: `[DON!! x2]` → `don_x`, 2.
 *
 * **Unbracketed entries** (`bracketed: false`) match their printed form outside every bracketed span (so
 * `[En cas de KO]` does not also give `ko`), case-sensitively, as a whole word — no letter or digit glued on either
 * side. Measured on the whole rulebook, that rule finds `KO` in 7 rules, each a use of the keyword (« mises KO »
 * 3.5.1, « mise KO » 7.1.4.1.2 and 10.2.17.1, « Mettre KO » 10.2.1.2, the 10.2.1 heading and its 10.2.1.1 and
 * 10.2.1.3), `Défausser` only in 10.2.14 and 10.2.14.1, and `DON!! -X` nowhere (X is not an integer): no false
 * positive. What it lets through: every conjugated `Défausser` (« défaussez », 10.2.14 is not read from the
 * sense of the sentence), and a `DON!! -X` printed with another minus sign.
 */
final class OnePieceKeywordExtractor
{
    /** A bracketed span; never across a line, so the effect text and the trigger text stay apart. */
    private const BRACKET = '/\[[^\[\]\n]*\]/u';
    private const SEPARATOR = "\n";

    /** @var list<array{id: string, pattern: string}> */
    private readonly array $bracketed;

    /** @var list<array{id: string, pattern: string}> */
    private readonly array $unbracketed;

    public function __construct(
        #[Autowire('%kernel.project_dir%/src/Plugin/OnePieceCardGame/Resources/Dictionary/keywords.json')]
        string $dictionaryPath,
    ) {
        $raw = @file_get_contents($dictionaryPath);
        if ($raw === false) {
            throw new \RuntimeException("Could not read the keyword dictionary at {$dictionaryPath}");
        }
        $decoded = json_decode($raw, true, 512, \JSON_THROW_ON_ERROR);
        if (!\is_array($decoded) || !\is_array($decoded['keywords'] ?? null)) {
            throw new \RuntimeException("No keyword list in {$dictionaryPath}");
        }

        $bracketed = [];
        $unbracketed = [];
        foreach ($decoded['keywords'] as $entry) {
            foreach (self::patterns($entry) as $pattern) {
                if ($entry['bracketed'] === true) {
                    $bracketed[] = ['id' => (string) $entry['id'], 'pattern' => '/^' . $pattern . '$/u'];
                } else {
                    $word = '/(?<![\p{L}\p{N}])' . $pattern . '(?![\p{L}\p{N}])/u';
                    $unbracketed[] = ['id' => (string) $entry['id'], 'pattern' => $word];
                }
            }
        }
        $this->bracketed = $bracketed;
        $this->unbracketed = $unbracketed;
    }

    public function extract(string $text, string $trigger = ''): KeywordExtraction
    {
        $source = $trigger === '' ? $text : $text . self::SEPARATOR . $trigger;
        $normalized = self::normalize($source);
        preg_match_all(self::BRACKET, $source, $printed);
        preg_match_all(self::BRACKET, $normalized, $spans, \PREG_OFFSET_CAPTURE);

        $hits = [];
        $undeclared = [];
        foreach ($spans[0] as $index => [$span, $offset]) {
            $keyword = $this->matchBracketed($span);
            if ($keyword === null) {
                $undeclared[$span] ??= $printed[0][$index];
            } else {
                $hits[] = [$offset, $keyword];
            }
        }
        $masked = (string) preg_replace_callback(
            self::BRACKET,
            static fn (array $m): string => str_repeat(' ', \strlen($m[0])),
            $normalized,
        );
        array_push($hits, ...$this->matchUnbracketed($masked));

        return new KeywordExtraction(self::firstAppearances($hits), array_values($undeclared));
    }

    private function matchBracketed(string $span): ?PrintedKeyword
    {
        foreach ($this->bracketed as $entry) {
            if (preg_match($entry['pattern'], $span, $match) === 1) {
                return new PrintedKeyword($entry['id'], isset($match[1]) ? (int) $match[1] : null);
            }
        }

        return null;
    }

    /**
     * @return list<array{0: int, 1: PrintedKeyword}>
     */
    private function matchUnbracketed(string $masked): array
    {
        $hits = [];
        foreach ($this->unbracketed as $entry) {
            preg_match_all($entry['pattern'], $masked, $matches, \PREG_SET_ORDER | \PREG_OFFSET_CAPTURE);
            foreach ($matches as $match) {
                $value = isset($match[1]) ? (int) $match[1][0] : null;
                $hits[] = [$match[0][1], new PrintedKeyword($entry['id'], $value)];
            }
        }

        return $hits;
    }

    /**
     * @param list<array{0: int, 1: PrintedKeyword}> $hits
     *
     * @return list<PrintedKeyword>
     */
    private static function firstAppearances(array $hits): array
    {
        usort($hits, static fn (array $a, array $b): int => $a[0] <=> $b[0]);
        $seen = [];
        foreach ($hits as [, $keyword]) {
            $seen[$keyword->id . '|' . ($keyword->value ?? '')] ??= $keyword;
        }

        return array_values($seen);
    }

    /**
     * The regex body of each form of an entry — its printed form and its variants — normalised, quoted, and its
     * parameter symbol (if any) turned into an integer group.
     *
     * @param array<string, mixed> $entry
     *
     * @return list<string>
     */
    private static function patterns(array $entry): array
    {
        $forms = [(string) $entry['printed']];
        foreach ($entry['variants'] ?? [] as $variant) {
            $forms[] = (string) $variant['form'];
        }
        $symbol = isset($entry['parameter']) ? (string) $entry['parameter']['symbol'] : null;

        $patterns = [];
        foreach (array_unique(array_map(self::normalize(...), $forms)) as $form) {
            $quoted = preg_quote($form, '/');
            if ($symbol !== null) {
                if (substr_count($quoted, $symbol) !== 1) {
                    throw new \RuntimeException("The form {$form} does not print its parameter {$symbol} once");
                }
                $quoted = str_replace($symbol, '([0-9]+)', $quoted);
            }
            $patterns[] = $quoted;
        }

        return $patterns;
    }

    /**
     * The three attested rules of the class docblock, the third applied first.
     *
     * Public since one-piece E1/4.3: the discovery command compares an undeclared span with a card name and with an
     * exclusion « à la normalisation de l'extracteur près », and a second copy of these rules would drift.
     */
    public static function normalize(string $text): string
    {
        $text = (string) preg_replace('/\s+!!/u', '!!', str_replace("\u{A0}", ' ', $text));

        return str_replace("\u{2019}", "'", $text);
    }
}
