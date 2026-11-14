<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\RuleImport;

use App\Core\Rule\Import\RuleReferenceExtractorInterface;

/**
 * Finds the entries a *One Piece Card Game* « Règles complètes » entry cites (ADR 0181).
 *
 * Measured on the 1.2.1 document (task one-piece/E0/2.2), 48 citations in two forms:
 *
 * ```
 * (Voir 6-5-6.)  (voir 7-1-1.)  « 6-5-3. Jouer une carte »   43×  a dashed number, final dot
 * si 4-10-1 n'est pas   consulter 10-2-13-5 pour               2×  a dashed number, no dot
 * (Voir 9. Traitement des règles)  « 7. Attaques de carte… »    3×  a chapter: number + title
 * ```
 *
 * **A dashed number is ALWAYS a citation in this document's entry texts**: no range (« 1-2
 * cartes »), no signed value (`+1000` has no dash between digits), no date written with dashes.
 * So that form is read anywhere, with nothing around it — exactly the choice the default
 * extractor made for `rule NNN`, and for the same reason: inline citations are the precise ones.
 *
 * **A lone number followed by a dot is NOT a citation by itself**: « Si X est égal à 0. Si X est
 * égal à 1 ou plus » prints `0. S` three times. It is read as a chapter only after `voir` or an
 * opening `«`, and only when the dot is followed by a capital — the title. The three chapter
 * citations of the document have that shape; the three `0.` do not, and nothing else does.
 *
 * **A number printed with dots** (`8.4.`, the off-form heading of ⚖️ E0-7) is read in that same
 * `voir` / `«` context and returned dashed. The 1.2.1 cites none; `Version 1.2.1` has the shape
 * but not the context, and would otherwise cite entry `1-2-1`.
 *
 * Returned exactly as `OnePieceRulebookParser` writes a `ruleIndex`: dashes, no final dot.
 */
final class OnePieceRuleReferenceExtractor implements RuleReferenceExtractorInterface
{
    /**
     * Three alternatives, one pass, so the reading order is kept:
     * 1. a dashed number not glued to a letter, digit, sign or dot on its left;
     * 2. after `voir` / `«`, a dotted number followed by its final dot;
     * 3. after `voir` / `«`, a chapter number, its dot, then a capitalised title.
     *
     * No `/i` flag: under caseless matching PCRE reads `\p{Lu}` as any cased letter, which would
     * let `0. si` through. `Voir` and `voir` are both spelled out instead.
     */
    private const REFERENCE = '/(?<![\p{L}\p{N}+\-−.])(\d+(?:-\d+)+)(?!\d)'
        . '|(?:(?<!\p{L})[Vv]oir|«)\s+(?:(\d+(?:\.\d+)+)\.|(\d+)\.\s+(?=\p{Lu}))/u';

    /**
     * Cited indexes, in reading order, without duplicates.
     *
     * @return list<string>
     */
    public function extract(string $text): array
    {
        if (preg_match_all(self::REFERENCE, $text, $matches, PREG_SET_ORDER) === 0) {
            return [];
        }

        $cited = [];
        foreach ($matches as $match) {
            $number = ($match[1] ?? '') . ($match[2] ?? '') . ($match[3] ?? '');
            $cited[] = str_replace('.', '-', $number);
        }

        return array_values(array_unique($cited));
    }
}
