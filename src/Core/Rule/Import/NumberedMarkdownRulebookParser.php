<?php

declare(strict_types=1);

namespace App\Core\Rule\Import;

use App\Core\Rule\Entity\RuleKind;

/**
 * Reads a rulebook written as **numbered markdown**: numbered headings for the structure,
 * one numbered line per rule.
 *
 * ```
 * # Riftbound Core Rules                 the document title, and the `Last Updated` line
 * ## 000. Golden and Silver Rules        a part
 * #### 101. Deck Construction            a section — and `### 193. Winning` is one too
 * 103.2.b. Your **Main Deck** can…       a rule, at any depth from 1 to 5
 * ```
 *
 * Named after the **format** and not after a game, because two of this repository's three
 * rulebooks are written in it: the Riftbound Core Rules, and the Cyberpunk TCG Core Rules,
 * whose own preamble states it is "structured in the format used by the *Riftbound* Core
 * Rules". Leaving it in the Riftbound plugin would have forced the Cyberpunk plugin to
 * import a class from another game's plugin — the one dependency `.agent/plugin.md` rules
 * out. Magic's comprehensive rules are a different format and have their own parser.
 *
 * **Sections come at two heading levels, `###` and `####`, with no difference in meaning.**
 * `301. The Turn` is `####`, `193. Winning` is `###`, and both hold rules. Keying the
 * structure on the number of hashes would split the table of contents in two for a
 * typographic accident, so the parser keys it on the heading being numbered at all: `##` is
 * a part, anything deeper that carries a number is a section.
 *
 * **Every pattern here carries the `u` modifier, including the line split, and that is not
 * housekeeping.** Without it, PCRE's `\R` matches the single byte `0x85` (NEL) — which is
 * the *third byte* of `★` U+2605, `e2 98 85`. The Cyberpunk rules print `★` for Street Cred,
 * so a byte-mode split cut those lines in half mid-character: the parser reported no error,
 * the rules looked merely truncated, and Postgres rejected the insert with
 * "invalid byte sequence for encoding UTF8" from three layers away. Riftbound's document has
 * no `★`, which is why the bug stayed invisible until a second game was imported.
 *
 * What it deliberately does not do: interpret the text. Emphasis, examples and
 * cross-references are left exactly as written — see `GameRuleText`.
 */
final class NumberedMarkdownRulebookParser implements RulebookParserInterface
{
    /**
     * `## 000. Title` / `### 193. Title` / `#### 101. Title` — a numbered heading.
     *
     * The number is required, which is what keeps `#### Last Updated: 2026-07-16` out: it is
     * a heading in markdown, but it is not part of the numbering space and giving it a row
     * would put a date in the table of contents.
     */
    private const HEADING = '/^(#{2,6})\s+(\d+)\.\s+(.+?)\s*$/u';

    /** `103.2.b. body` — a rule line, the number being one or more dot-separated segments. */
    private const RULE = '/^(\d+(?:\.[0-9a-z]+)*)\.\s+(.+?)\s*$/u';

    /** Any heading — numbered or not. Each one reopens a prose window, see `parse()`. */
    private const ANY_HEADING = '/^#+\s/u';

    /** A markdown thematic break: punctuation between blocks, never content. */
    private const SEPARATOR = '/^\s*-{3,}\s*$/u';

    /**
     * `#### Last Updated: 2026-07-16` — the revision the document claims to be.
     *
     * Neither the heading rank nor the wording is assumed, and both cost a measurement: the
     * Riftbound document writes `####`, its French translation writes `###`, and Cyberpunk's
     * French edition writes `Dernière mise à jour :` with a space before the colon. Pinning the
     * rank or the English label would have read the version of one document out of four and
     * returned `null` for the others — silently, since `null` is a legal answer here.
     *
     * The date itself is captured as written; see `RulebookParseResult::$version`.
     */
    private const VERSION = '/^#{1,6}\s+(?:Last Updated|Derni[eè]re mise [aà] jour)\s*:\s*(.+?)\s*$/iu';

    /**
     * **A heading opens a prose window that the first numbered line under it closes.**
     *
     * That single rule covers everything a rulebook legitimately writes outside its
     * numbering, without hard-coding a word: the preamble before the first heading, the
     * `## Appendix A` commentary of the Cyberpunk rules (87 lines), and its `## 900. Glossary`
     * — a *numbered* heading holding 35 unnumbered term definitions, which no rule about
     * unnumbered headings would have caught.
     *
     * What it deliberately still reports is prose appearing **between** two rules, because
     * that is not how documents are written and is the signature of a layout that changed.
     * Tolerating it everywhere would have bought silence at the price of the only alarm
     * worth having.
     */
    public function parse(string $contents): RulebookParseResult
    {
        $rules = [];
        $unrecognised = [];
        $prose = 0;
        $partIndex = null;
        $sectionIndex = null;
        $inProse = true;
        $version = null;

        foreach (preg_split('/\R/u', $contents) ?: [] as $offset => $line) {
            $sourceLine = $offset + 1;

            if (trim($line) === '' || preg_match(self::SEPARATOR, $line) === 1) {
                continue;
            }

            // The first one wins: the Magic document prints its revision sentence twice (head
            // and foot), and nothing says a numbered-markdown one never will.
            if ($version === null && preg_match(self::VERSION, trim($line), $stamp) === 1) {
                $version = $stamp[1];
            }

            $entry = $this->parseLine($line, count($rules), $sourceLine, $partIndex, $sectionIndex);

            if ($entry === null) {
                if (preg_match(self::ANY_HEADING, $line) === 1) {
                    $inProse = true;
                } elseif ($inProse) {
                    ++$prose;
                } else {
                    $unrecognised[] = ['line' => $sourceLine, 'content' => trim($line)];
                }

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

            // A numbered heading reopens the window (a section may introduce itself in
            // prose); a rule closes it, and from then on prose is an anomaly.
            $inProse = $entry->kind !== RuleKind::Rule;

            $rules[] = $entry;
        }

        return new RulebookParseResult($rules, $unrecognised, $prose, $version);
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
     * Four Riftbound rules are written `053.1. * Units and legends say "I," "me," etc.` — a
     * list marker left over from the PDF conversion, on lines that are already numbered.
     * Kept, it renders as a literal asterisk opening the sentence; the emphasis marks around
     * it are content and stay.
     */
    private function body(string $text): string
    {
        return preg_replace('/^\*\s+/u', '', $text) ?? $text;
    }
}
