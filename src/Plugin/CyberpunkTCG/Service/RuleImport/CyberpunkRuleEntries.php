<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\RuleImport;

use App\Core\Rule\Entity\RuleKind;
use App\Core\Rule\Import\ParsedRule;

/**
 * The `ParsedRule` each numbered form of the Cyberpunk TCG Comprehensive Rules becomes.
 *
 * - a chapter is a **Section** of depth 1, no parent, no part — the document has none above its chapters;
 * - a rule is a **Rule** whose depth is the number of segments of its number and whose parent is that number
 *   without its last segment (`1.7.2.1` → `1.7.2`, `1.10` → `1`);
 * - a numbered subtitle is a **Rule** too (see `numberedSubtitle()`), which is what gives `3.9.1` a parent.
 */
final class CyberpunkRuleEntries
{
    public function chapter(string $index, string $title, int $position, int $sourceLine): ParsedRule
    {
        return new ParsedRule(
            ruleIndex: $index,
            kind: RuleKind::Section,
            text: $title,
            title: $title,
            depth: 1,
            parentIndex: null,
            // A heading is not filed under itself — the convention of the three other parsers.
            sectionIndex: null,
            partIndex: null,
            position: $position,
            sourceLine: $sourceLine,
        );
    }

    /**
     * `##### 3.9 NAME` — no rule `3.9` is printed, the subtitle carries the number and its rules start at `3.9.1`.
     *
     * ⚖️ 3 of cyberpunk E0/2.1, reading A: a **Rule** row numbered `3.9`, its title kept and its text empty, parent
     * of `3.9.1`. Its `heading` is the subtitle with no number it is nested in (`CARD DATA`), as for its rules.
     */
    public function numberedSubtitle(
        string $number,
        string $title,
        int $position,
        int $sourceLine,
        ?string $heading = null,
    ): ParsedRule {
        return $this->entry($number, $title, '', $position, $sourceLine, $heading);
    }

    /**
     * @param string|null $heading the subtitle with no number the rule is printed under (ADR 0531)
     */
    public function rule(
        string $number,
        string $text,
        int $position,
        int $sourceLine,
        ?string $heading = null,
    ): ParsedRule {
        return $this->entry($number, null, $text, $position, $sourceLine, $heading);
    }

    /**
     * The rule with an `EXAMPLE:` or `TIP:` line appended to its text, label included, after one space — the form
     * the two other numbered rulebooks of this repository store an example in.
     */
    public function annotated(ParsedRule $rule, string $annotation): ParsedRule
    {
        return new ParsedRule(
            ruleIndex: $rule->ruleIndex,
            kind: $rule->kind,
            text: $rule->text . ' ' . $annotation,
            title: $rule->title,
            depth: $rule->depth,
            parentIndex: $rule->parentIndex,
            sectionIndex: $rule->sectionIndex,
            partIndex: $rule->partIndex,
            position: $rule->position,
            sourceLine: $rule->sourceLine,
            heading: $rule->heading,
        );
    }

    private function entry(
        string $number,
        ?string $title,
        string $text,
        int $position,
        int $sourceLine,
        ?string $heading,
    ): ParsedRule {
        $segments = explode('.', $number);

        return new ParsedRule(
            ruleIndex: $number,
            kind: RuleKind::Rule,
            text: $text,
            title: $title,
            depth: count($segments),
            parentIndex: implode('.', array_slice($segments, 0, -1)),
            sectionIndex: $segments[0],
            partIndex: null,
            position: $position,
            sourceLine: $sourceLine,
            heading: $heading,
        );
    }
}
