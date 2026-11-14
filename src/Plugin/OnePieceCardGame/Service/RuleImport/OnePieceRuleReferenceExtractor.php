<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\RuleImport;

use App\Core\Rule\Import\RuleReferenceExtractorInterface;

/**
 * Finds the entries a *One Piece Card Game* « Règles complètes » entry cites (ADR 0181).
 *
 * Measured on the 1.2.1 document (tasks one-piece/E0/2.2, and 1.1.3 once its numbers are written
 * with dots — ADR 0183), 48 citations in two forms:
 *
 * ```
 * (Voir 6.5.6.)  (voir 7.1.1.)  « 6.5.3. Jouer une carte »   43×  a dotted number, final dot
 * si 4.10.1 n'est pas   consulter 10.2.13.5 pour               2×  a dotted number, no dot
 * (Voir 9. Traitement des règles)  « 7. Attaques de carte… »    3×  a chapter: number + title
 * ```
 *
 * **A dotted number of two segments or more is a citation in this document's entry texts**: the
 * census of every digit-bearing token of the regenerated document finds 46 such tokens — the 45
 * citations, and `Version 1.2.1` in the header. No decimal (French writes `0,5`), no dotted date,
 * no other version. So that form is read anywhere, with nothing around it, except glued to a
 * letter, digit, sign or dot on its left, or after `Version ` — which has the form, and would
 * otherwise cite entry `1.2.1`, which exists. The final dot is never captured.
 *
 * **A lone number followed by a dot is NOT a citation by itself**: « Si X est égal à 0. Si X est
 * égal à 1 ou plus » prints `0. S` three times. It is read as a chapter only after `voir` or an
 * opening `«`, and only when the dot is followed by a capital — the title. The three chapter
 * citations of the document have that shape; the three `0.` do not, and nothing else does.
 *
 * Returned exactly as `OnePieceRulebookParser` writes a `ruleIndex`: dots, no final dot.
 */
final class OnePieceRuleReferenceExtractor implements RuleReferenceExtractorInterface
{
    /**
     * Two alternatives, one pass, so the reading order is kept:
     * 1. a dotted number of two segments or more, not glued to a letter, digit, sign or dot on
     *    its left, nor preceded by `Version `;
     * 2. after `voir` / `«`, a chapter number, its dot, then a capitalised title.
     *
     * No `/i` flag: under caseless matching PCRE reads `\p{Lu}` as any cased letter, which would
     * let `0. si` through. `Voir` and `voir` are both spelled out instead.
     */
    private const REFERENCE = '/(?<![\p{L}\p{N}+\-−.])(?<![Vv]ersion\s)(\d+(?:\.\d+)+)(?!\d)'
        . '|(?:(?<!\p{L})[Vv]oir|«)\s+(\d+)\.\s+(?=\p{Lu})/u';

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
            $cited[] = ($match[1] ?? '') . ($match[2] ?? '');
        }

        return array_values(array_unique($cited));
    }
}
