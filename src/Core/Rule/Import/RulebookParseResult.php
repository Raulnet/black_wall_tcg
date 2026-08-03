<?php

declare(strict_types=1);

namespace App\Core\Rule\Import;

/**
 * What one pass over a rulebook document produced — the entries, and everything the parser
 * did **not** turn into one.
 *
 * The two other fields are the point. A rulebook is a document written outside this project
 * and updated without warning: the failure mode of an importer like this one is not
 * crashing, it is quietly reading 2 300 lines out of 2 484 and reporting success. So no line
 * disappears without leaving a trace, on the same principle the CardAst pipeline learned the
 * hard way — a branch that consumes and stores nothing has to say so.
 *
 * The trace comes in two grades, because two different things get skipped:
 *
 * - **`prose`** — text a rulebook legitimately contains and a table keyed by rule number
 *   cannot hold: a preamble, an appendix, a glossary of terms that carry no number.
 *   Counted, not listed. Cyberpunk's document alone has 42 such lines, and printing them on
 *   every run is how a warning stops being read.
 * - **`unrecognised`** — a line that appeared *where a rule was expected* and matched no
 *   known form. That is the shape of a document whose layout changed under us, and it is
 *   listed in full.
 */
final readonly class RulebookParseResult
{
    /**
     * @param list<ParsedRule> $rules in document order
     * @param list<array{line: int, content: string}> $unrecognised lines matching no known
     *                                                form where a rule was expected
     * @param int $prose lines skipped as document prose — preamble, appendix, glossary
     */
    public function __construct(
        public array $rules,
        public array $unrecognised,
        public int $prose = 0,
    ) {
    }
}
