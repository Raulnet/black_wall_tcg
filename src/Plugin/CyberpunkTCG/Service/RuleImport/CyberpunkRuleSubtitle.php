<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\RuleImport;

/**
 * One subtitle of the Cyberpunk TCG Comprehensive Rules as a table-of-contents entry: the rules it encompasses
 * (ADR 0530) — numbered (`##### 3.9 NAME`) or not (`##### WIN CONDITIONS`).
 *
 * A subtitle is keyed by its LINE, the only identity a subtitle with no number has; nothing here fabricates a number.
 */
final readonly class CyberpunkRuleSubtitle
{
    /**
     * @param int $line 1-based line of the subtitle in the document
     * @param string|null $number the printed number, null for a subtitle with no number
     * @param string|null $chapter the chapter's row number (`3`), null before the first chapter
     * @param int|null $parentLine the subtitle with no number this numbered one is nested in, by line
     * @param list<string> $rules the rule numbers printed under it before the next subtitle or chapter
     * @param list<int> $children the numbered subtitles nested in it, by line — only a subtitle with no number has any
     */
    public function __construct(
        public int $line,
        public ?string $number,
        public string $title,
        public ?string $chapter,
        public ?int $parentLine,
        public array $rules,
        public array $children,
    ) {
    }
}
