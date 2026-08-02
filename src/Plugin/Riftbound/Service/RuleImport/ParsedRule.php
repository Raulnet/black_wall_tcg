<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\RuleImport;

use App\Core\Rule\Entity\RuleKind;

/**
 * One line of the rulebook, read but not yet stored.
 *
 * The parser produces these and nothing else, so that reading the document and writing to
 * the database stay testable apart: the interesting failures of this import are all in the
 * reading (a number the regex mis-segments, a heading level that changes mid-document), and
 * none of them need a database to be caught.
 */
final readonly class ParsedRule
{
    /**
     * @param string $ruleIndex printed number, leading zeros kept — `051`, `103.2.b.1`
     * @param string $text body without its number, markdown emphasis kept
     * @param string|null $title heading label, null for a plain rule
     * @param int $sourceLine 1-based line in the source document, for error reporting
     */
    public function __construct(
        public string $ruleIndex,
        public RuleKind $kind,
        public string $text,
        public ?string $title,
        public int $depth,
        public ?string $parentIndex,
        public ?string $sectionIndex,
        public ?string $partIndex,
        public int $position,
        public int $sourceLine,
    ) {
    }
}
