<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\RuleImport;

/**
 * What one pass over a rulebook document produced — the entries, and everything the parser
 * did **not** recognise.
 *
 * The second list is the point. A rulebook is a document written outside this project and
 * updated without warning: the failure mode of an importer like this one is not crashing,
 * it is quietly reading 2 300 lines out of 2 484 and reporting success. So unrecognised
 * lines are carried out and printed, on the same principle the CardAst pipeline learned the
 * hard way — a branch that consumes and stores nothing has to leave a trace.
 */
final readonly class RulebookParseResult
{
    /**
     * @param list<ParsedRule> $rules in document order
     * @param list<array{line: int, content: string}> $unrecognised lines matching no known form
     */
    public function __construct(
        public array $rules,
        public array $unrecognised,
    ) {
    }
}
