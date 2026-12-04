<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\RuleImport;

use App\Core\Rule\Import\RuleHeadingReference;
use App\Core\Rule\Import\RuleHeadingReferenceExtractorInterface;

/**
 * Finds the rows a Cyberpunk TCG Comprehensive Rules entry cites (ADR 0181) — revision « NOV 17, 2026 ».
 *
 * This document cites by the NUMBER AND THE NAME of its target, a chapter without its printed zero, and twice by the
 * name alone:
 *
 * ```
 * See 11.8 Draw.                              37×  a numbered subtitle → the row `11.8`
 * See 10 EFFECTS.                             10×  a chapter → the Section row `10`
 * See 4 CARD TYPES > Gears.                   21×  a subtitle with no number of that chapter → its title
 * See Ending an Attack.                        2×  a subtitle with no number, by its name → its title
 * See 11.11 Pay and 11.20 X €$.                    split on an `and` followed by a number: two citations
 * ```
 *
 * The number designates and the name must be the title that number carries (`CyberpunkRuleTargets`), the reading of
 * the « Renvois » table of `document/RULES_INDEX.md`, so the extractor is built on the parser's reading of the
 * document it extracts from (`forDocument()`): the titles are the document's, never a list written here.
 *
 * **What `extract()` returns**: the row number of a resolved citation, exactly as `CyberpunkRulebookParser` writes a
 * `ruleIndex`; and, for a citation that designates nothing, the citation AS PRINTED. No row carries that string, so
 * `RulebookImporter` reports it dangling with its text and never stores it as a link: nothing is guessed and nothing
 * is dropped in silence. **What `extractHeadings()` returns**: the 23 citations of a subtitle with no number, each as
 * its chapter and its printed title — the table-of-contents title the citation leads to (ADR 0535), which the
 * importer resolves against the `heading` of the rows (ADR 0531). Measured in
 * `docs/tasks/cyberpunk/E0-reglement/4.1-cyberpunk-rules-import-rebranche-dans-make-db.md#mesures`;
 * `references()` gives the reason.
 */
final class CyberpunkRuleReferenceExtractor implements RuleHeadingReferenceExtractorInterface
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
     * Cited rows in reading order, without duplicates; a citation that designates nothing as printed. A citation of
     * a subtitle with no number is not here: `extractHeadings()` returns it.
     *
     * @return list<string>
     */
    public function extract(string $text): array
    {
        $references = array_filter(
            $this->references($text),
            static fn (CyberpunkRuleReference $reference): bool => $reference->heading === null,
        );

        return array_values(array_unique(array_map(
            static fn (CyberpunkRuleReference $reference): string => $reference->number ?? $reference->citation,
            $references,
        )));
    }

    /**
     * The citations of a subtitle with no number, in reading order: the chapter and the printed title they lead to.
     *
     * @return list<RuleHeadingReference>
     */
    public function extractHeadings(string $text): array
    {
        $headings = [];
        foreach ($this->references($text) as $reference) {
            if ($reference->chapter !== null && $reference->heading !== null) {
                $headings[] = new RuleHeadingReference($reference->chapter, $reference->heading, $reference->citation);
            }
        }

        return $headings;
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
