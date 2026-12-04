<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\RuleImport;

use App\Core\Rule\Import\RuleReferenceExtractorInterface;

/**
 * Finds the rows a Cyberpunk TCG Comprehensive Rules entry cites (ADR 0181) — revision « NOV 17, 2026 ».
 *
 * This document cites by the NUMBER AND THE NAME of its target, a chapter without its printed zero, and twice by the
 * name alone:
 *
 * ```
 * See 11.8 Draw.                              37×  a numbered subtitle → the row `11.8`
 * See 10 EFFECTS.                             10×  a chapter → the Section row `10`
 * See 4 CARD TYPES > Gears.                   21×  a subtitle with no number of that chapter → no row
 * See Ending an Attack.                        2×  a subtitle with no number, by its name → no row
 * See 11.11 Pay and 11.20 X €$.                    split on an `and` followed by a number: two citations
 * ```
 *
 * The number designates and the name must be the title that number carries (`CyberpunkRuleTargets`), the reading of
 * the « Renvois » table of `document/RULES_INDEX.md`, so the extractor is built on the parser's reading of the
 * document it extracts from (`forDocument()`): the titles are the document's, never a list written here.
 *
 * **What `extract()` returns**: the row number of a resolved citation, exactly as `CyberpunkRulebookParser` writes a
 * `ruleIndex`; and, for a citation that designates no row, the citation AS PRINTED (`4 CARD TYPES > Gears`). No row
 * carries that string, so `RulebookImporter` reports it dangling with its text and never stores it as a link: nothing
 * is guessed and nothing is dropped in silence. The 23 citations of a subtitle with no number take that path
 * (reading A of cyberpunk E0/2.2, ADR 0530) — measured in
 * `docs/tasks/cyberpunk/E0-reglement/2.2-cyberpunkrulereferenceextractor.md#mesures`. `references()` gives the reason.
 */
final class CyberpunkRuleReferenceExtractor implements RuleReferenceExtractorInterface
{
    /**
     * `See`, then the target up to the first dot that is not INSIDE a number (`11.8`) — a title may carry commas
     * (`ATTACK, FIGHT, AND STEAL`) and a `&`, never a dot. Case-sensitive: the lower-case `see` of this document is
     * printed only in the five unnumbered sentences under `8.11` … `8.15`, which are no rule's text.
     */
    private const SEE = '/\bSee\s+((?:\d+(?:\.\d+)+|[^.])+?)\s*(?=\.(?!\d)|$)/u';

    /** Two numbered citations in one « See », cut on an `and` FOLLOWED BY A NUMBER, and only there. */
    private const SEE_AND = '/\s+and\s+(?=\d)/u';

    public function __construct(private readonly CyberpunkRuleTargets $targets)
    {
    }

    public static function forDocument(string $contents, CyberpunkRulebookParser $parser): self
    {
        return new self(CyberpunkRuleTargets::fromReading($parser->read($contents)));
    }

    /**
     * Cited rows in reading order, without duplicates; an unresolved citation as printed.
     *
     * @return list<string>
     */
    public function extract(string $text): array
    {
        return array_values(array_unique(array_map(
            static fn (CyberpunkRuleReference $reference): string => $reference->number ?? $reference->citation,
            $this->references($text),
        )));
    }

    /**
     * Every citation of a text, in reading order, each with what it designates or why it designates nothing.
     *
     * @return list<CyberpunkRuleReference>
     */
    public function references(string $text): array
    {
        if (preg_match_all(self::SEE, $text, $matches) === 0) {
            return [];
        }

        $references = [];
        foreach ($matches[1] as $target) {
            $collapsed = trim((string) preg_replace('/\s+/u', ' ', $target));
            foreach (preg_split(self::SEE_AND, $collapsed) ?: [$collapsed] as $part) {
                $references[] = $this->targets->resolve($part);
            }
        }

        return $references;
    }
}
