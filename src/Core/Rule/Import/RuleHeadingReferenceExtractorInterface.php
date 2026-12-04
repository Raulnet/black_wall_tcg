<?php

declare(strict_types=1);

namespace App\Core\Rule\Import;

/**
 * An extractor whose document also cites unnumbered table-of-contents titles (ADR 0535) — optional: the importer
 * asks for it with `instanceof`, so an extractor that does not implement it changes nothing.
 *
 * `extract()` keeps returning rule numbers; a citation of a title comes back here instead, as the pair (section,
 * title) the rows under that title carry (ADR 0531). The importer resolves it against the parsed rulebook and
 * reports it dangling when no row of that section carries that title.
 */
interface RuleHeadingReferenceExtractorInterface extends RuleReferenceExtractorInterface
{
    /**
     * Cited titles, in reading order.
     *
     * @return list<RuleHeadingReference>
     */
    public function extractHeadings(string $text): array;
}
