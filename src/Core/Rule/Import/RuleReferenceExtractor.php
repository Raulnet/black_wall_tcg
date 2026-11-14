<?php

declare(strict_types=1);

namespace App\Core\Rule\Import;

/**
 * Finds the rules a rule cites — the Core's DEFAULT `RuleReferenceExtractorInterface`.
 *
 * It is the grammar of English numbered rulebooks (`rule 197`, `rules 356.2`) and the one every
 * import command uses unless it declares its own (`AbstractImportRulesCommand::referenceExtractor()`,
 * ADR 0181). A document that cites otherwise ships its extractor in its plugin.
 *
 * The document cites 201 times, in three forms that look like one only after you count
 * them:
 *
 * ```
 * _See_ **_rule 197. Locations_** _for more information._      191×  the canonical form
 * _See rule 179. Tokens for more information._                   6×  same sentence, unbolded
 * …applies that additional cost in **rule 356.2** , and…         4×  an inline citation
 * ```
 *
 * Matching only the canonical form would have looked right — it covers 95 % — and would
 * have dropped every inline citation, which are the ones pointing at a *sub*-rule and
 * therefore the most precise links in the document. So the pattern keys on `rule NNN` and
 * nothing around it.
 *
 * The number is captured without a trailing dot: `rule 197. Locations` cites **197**, not
 * `197.`, because a segment must be a dot followed by something to be part of the number.
 * That single subtlety is why `rule 357.2.` and `rule 197. Locations` both come out right.
 */
final class RuleReferenceExtractor implements RuleReferenceExtractorInterface
{
    /**
     * The word boundary is spelled as a lookbehind rather than `\b`, and that is not
     * cosmetic: the canonical form writes `**_rule 197._**`, so the character before the
     * word is an underscore — which `\b` counts as a word character, and therefore refuses
     * to see a boundary at. With `\b` this pattern matches 9 citations out of 201, all of
     * them the inline ones, and the miss is silent.
     */
    private const REFERENCE = '/(?<![A-Za-z0-9])rules?\s+(\d+(?:\.[0-9a-z]+)*)/iu';

    /**
     * Cited indexes, in reading order, without duplicates.
     *
     * **English only.** The pattern is a word of the source language, and the French
     * document says « règle » — which is exactly why the extracted links live on `GameRule`
     * and are written once, by the reference locale, instead of being re-derived per
     * translation and coming out different.
     *
     * @return list<string>
     */
    public function extract(string $text): array
    {
        if (preg_match_all(self::REFERENCE, $text, $matches) === 0) {
            return [];
        }

        return array_values(array_unique($matches[1]));
    }
}
