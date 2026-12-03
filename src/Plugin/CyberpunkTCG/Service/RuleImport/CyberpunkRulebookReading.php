<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\RuleImport;

use App\Core\Rule\Import\RulebookParseResult;

/**
 * One pass over the Cyberpunk TCG Comprehensive Rules, with what the Core's result cannot carry.
 *
 * `RulebookParseResult` holds the rows, the unclassified lines, a prose COUNT and the revision. This plugin's
 * document has two things more to say, and they are said here rather than lost in that count: how many lines took
 * each form (the counts add up to the document's line count — no line disappears), and the OUTLINE — every
 * subtitle, numbered or not, with the rules it encompasses (ADR 0530), which no field of `ParsedRule` can hold for a
 * subtitle with no number.
 */
final readonly class CyberpunkRulebookReading
{
    /**
     * @param array<string, int> $forms `CyberpunkLineForm` value → number of lines, every form present
     * @param list<CyberpunkRuleSubtitle> $subtitles every subtitle, in document order
     * @param array<string, int|null> $subtitleOf every Rule row's number → the line of the subtitle it lives under
     */
    public function __construct(
        public RulebookParseResult $result,
        public array $forms,
        public array $subtitles,
        public array $subtitleOf,
    ) {
    }
}
