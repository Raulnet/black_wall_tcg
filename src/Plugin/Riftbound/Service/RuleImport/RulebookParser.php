<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\RuleImport;

use App\Core\Rule\Entity\RuleKind;

/**
 * Reads a Riftbound rulebook document (`document/RiftboundCoreRules_*.md`) into flat
 * `ParsedRule` entries.
 *
 * The document has exactly four line forms, and every one of its 2 484 lines is one of
 * them — verified, not assumed:
 *
 * ```
 * # Riftbound Core Rules                 the document title, and the `Last Updated` line
 * ## 000. Golden and Silver Rules        a part
 * #### 101. Deck Construction            a section — and `### 193. Winning` is one too
 * 103.2.b. Your **Main Deck** can…       a rule, at any depth from 1 to 5
 * ```
 *
 * **Sections come at two heading levels, `###` and `####`, with no difference in meaning.**
 * `301. The Turn` is `####`, `193. Winning` is `###`, and both are sections holding rules.
 * Keying the structure on the number of hashes would split the table of contents in two for
 * a typographic accident, so the parser keys it on the heading being numbered at all: `##`
 * is a part, anything deeper that carries a number is a section.
 *
 * What it deliberately does not do: interpret the text. Emphasis, examples and
 * cross-references are left exactly as written — see `GameRuleText`.
 */
final class RulebookParser
{
    /**
     * `## 000. Title` / `### 193. Title` / `#### 101. Title` — a numbered heading.
     *
     * The number is required, which is what keeps `#### Last Updated: 2026-07-16` out: it is
     * a heading in markdown, but it is not part of the numbering space and giving it a row
     * would put a date in the table of contents.
     */
    private const HEADING = '/^(#{2,6})\s+(\d+)\.\s+(.+?)\s*$/';

    /** `103.2.b. body` — a rule line, the number being one or more dot-separated segments. */
    private const RULE = '/^(\d+(?:\.[0-9a-z]+)*)\.\s+(.+?)\s*$/';

    /** The document title and any unnumbered heading: structure we already have, or noise. */
    private const IGNORED_HEADING = '/^#+\s/';

    public function parse(string $contents): RulebookParseResult
    {
        $rules = [];
        $unrecognised = [];
        $partIndex = null;
        $sectionIndex = null;

        foreach (preg_split('/\R/', $contents) ?: [] as $offset => $line) {
            $sourceLine = $offset + 1;

            if (trim($line) === '') {
                continue;
            }

            $entry = $this->parseLine($line, count($rules), $sourceLine, $partIndex, $sectionIndex);

            if ($entry === null) {
                if (preg_match(self::IGNORED_HEADING, $line) === 1) {
                    continue;
                }

                $unrecognised[] = ['line' => $sourceLine, 'content' => trim($line)];

                continue;
            }

            // A heading opens a scope for everything printed after it, until the next one of
            // the same rank. A part also closes the current section, otherwise the first
            // rules of a new part would still be filed under the last section of the old one.
            if ($entry->kind === RuleKind::Part) {
                $partIndex = $entry->ruleIndex;
                $sectionIndex = null;
            } elseif ($entry->kind === RuleKind::Section) {
                $sectionIndex = $entry->ruleIndex;
            }

            $rules[] = $entry;
        }

        return new RulebookParseResult($rules, $unrecognised);
    }

    private function parseLine(
        string $line,
        int $position,
        int $sourceLine,
        ?string $partIndex,
        ?string $sectionIndex,
    ): ?ParsedRule {
        if (preg_match(self::HEADING, $line, $matches) === 1) {
            $kind = strlen($matches[1]) === 2 ? RuleKind::Part : RuleKind::Section;

            return new ParsedRule(
                ruleIndex: $matches[2],
                kind: $kind,
                text: $matches[3],
                title: $matches[3],
                depth: 1,
                parentIndex: null,
                // A heading is not filed under itself: a section belongs to its part, a part
                // to nothing. Without this the table of contents would list section 101 as
                // its own parent.
                sectionIndex: null,
                partIndex: $kind === RuleKind::Part ? null : $partIndex,
                position: $position,
                sourceLine: $sourceLine,
            );
        }

        if (preg_match(self::RULE, $line, $matches) !== 1) {
            return null;
        }

        $segments = explode('.', $matches[1]);

        return new ParsedRule(
            ruleIndex: $matches[1],
            kind: RuleKind::Rule,
            text: $this->body($matches[2]),
            title: null,
            depth: count($segments),
            parentIndex: count($segments) > 1
                ? implode('.', array_slice($segments, 0, -1))
                : null,
            sectionIndex: $sectionIndex,
            partIndex: $partIndex,
            position: $position,
            sourceLine: $sourceLine,
        );
    }

    /**
     * The rule body, minus a leading markdown bullet.
     *
     * Four rules are written `053.1. * Units and legends say "I," "me," etc.` — a list
     * marker left over from the PDF conversion, on lines that are already numbered. Kept, it
     * renders as a literal asterisk opening the sentence; the emphasis marks around it are
     * content and stay.
     */
    private function body(string $text): string
    {
        return preg_replace('/^\*\s+/', '', $text) ?? $text;
    }
}
