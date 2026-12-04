<?php

declare(strict_types=1);

namespace App\Core\Rule\Import;

/**
 * A citation of an unnumbered table-of-contents title (ADR 0535): the section it is printed in and the title as
 * the document prints it — the pair `GameRule::$sectionIndex` + `GameRule::$heading` of the rows under it (ADR 0531).
 *
 * Always a PAIR: one title may open two sections, so a title alone designates nothing. No number is fabricated, and
 * no rule is chosen in the title's place: the target is the title itself.
 */
final readonly class RuleHeadingReference
{
    /**
     * @param string $sectionIndex the section the title is printed in, as the parser writes a `ruleIndex`
     * @param string $heading the title exactly as `ParsedRule::$heading` carries it
     * @param string $citation the citation as it stands in the citing rule's text — what a link wraps
     */
    public function __construct(
        public string $sectionIndex,
        public string $heading,
        public string $citation,
    ) {
    }
}
