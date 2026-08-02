<?php

declare(strict_types=1);

namespace App\Core\Rule\Entity;

/**
 * What a `GameRule` row is, structurally.
 *
 * A rulebook is not a flat list of rules: its numbering space also contains the headings
 * that group them, and those headings carry numbers from the *same* space (Riftbound's
 * `101. Deck Construction` is a heading, `103.2.b` a rule, and no rule is numbered 101).
 * Storing headings as rows rather than as a separate table is what makes the table of
 * contents a query on the same corpus, and what keeps `§ 101` resolvable — a reader who
 * types a section number must land somewhere, not on a 404.
 */
enum RuleKind: string
{
    /** Top-level division — `## 000. Golden and Silver Rules`. */
    case Part = 'part';

    /** Named group of rules — `#### 101. Deck Construction`. */
    case Section = 'section';

    /** A numbered rule line, at any depth. */
    case Rule = 'rule';

    /**
     * Headings structure the document; only `Rule` rows carry normative text. The views use
     * this to decide what gets a gutter number and what gets a heading treatment.
     */
    public function isHeading(): bool
    {
        return $this !== self::Rule;
    }
}
