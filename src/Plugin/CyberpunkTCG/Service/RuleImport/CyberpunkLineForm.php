<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\RuleImport;

/**
 * The forms a line of the Cyberpunk TCG Comprehensive Rules takes — the relevé of cyberpunk E0/2.1, one case per row.
 *
 * Every line of the document is exactly one of these, `Unclassified` included: that is what lets the parser count
 * every line, and the counts of a reading add up to the document's line count.
 */
enum CyberpunkLineForm: string
{
    /** An empty line. */
    case Blank = 'blank';

    /** `# COMPREHENSIVE RULES` — counted as prose. */
    case DocumentTitle = 'document_title';

    /** `## NOV 17, 2026` — the revision, read for `game.rules_version`. */
    case Revision = 'revision';

    /** `## 01 GAME OVERVIEW` — a chapter, a Section row. */
    case Chapter = 'chapter';

    /** `##### 3.9 NAME` — a numbered subtitle, a Rule row with its title and no text. */
    case NumberedSubtitle = 'numbered_subtitle';

    /** `##### WIN CONDITIONS` — a subtitle with no number, counted as prose and reported. */
    case BareSubtitle = 'bare_subtitle';

    /** `1.4.1 The Official…` — a rule, the number followed by a space. */
    case Rule = 'rule';

    /** `EXAMPLE: …` or `TIP: …` on one line — attached to the rule just above it. */
    case Annotation = 'annotation';

    /** Anything else — reported with its line number. */
    case Unclassified = 'unclassified';
}
