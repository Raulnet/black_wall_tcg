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
 *
 * **`version` is the fourth field and it is not a trace — it is the answer to "which revision
 * of the rules is this?"** (task-46). A rulebook is replaced wholesale at each revision and the
 * import overwrites in place, so without it a database says what the rules *are* and never
 * which document said so. The parser reads it because only the parser knows the format: the
 * numbered-markdown documents write it as a heading, Magic writes it as a sentence in its
 * preamble, and the tournament rules do not write it at all.
 *
 * It is stored **as written** and never parsed into a date. Two of the three documents here
 * already disagree on the format (`2026-07-16`, `30/03/2026`), and a `DateTimeImmutable` would
 * force this layer to guess a locale to be able to reject one of them — for a value nothing
 * computes with. `null` is therefore an admission and not a defect: that document does not say.
 */
final readonly class RulebookParseResult
{
    /**
     * @param list<ParsedRule> $rules in document order
     * @param list<array{line: int, content: string}> $unrecognised lines matching no known
     *                                                form where a rule was expected
     * @param int $prose lines skipped as document prose — preamble, appendix, glossary
     * @param string|null $version the revision date the document declares about itself, as
     *                             written — see `$version`
     */
    public function __construct(
        public array $rules,
        public array $unrecognised,
        public int $prose = 0,
        public ?string $version = null,
    ) {
    }
}
