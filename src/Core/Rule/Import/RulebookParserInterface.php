<?php

declare(strict_types=1);

namespace App\Core\Rule\Import;

/**
 * Turns one game's rulebook document into flat `ParsedRule` entries.
 *
 * **The contract that matters is not "parse the rules" but "account for every line."** A
 * rulebook is written outside this project and replaced wholesale at each revision, so the
 * failure mode of an implementation is never a crash — it is reading 2 300 lines out of
 * 2 484 and reporting success, leaving a browser that looks complete and has holes in it.
 * An implementation therefore reports what it could not classify (`RulebookParseResult`)
 * rather than skipping it.
 *
 * One implementation per **document format**, not per game — the three rulebooks in this
 * repository are two formats:
 *
 * | Document | Format | Implementation |
 * |---|---|---|
 * | Riftbound Core Rules | `## NNN.` headings, `NNN.x.y.` rules | `NumberedMarkdownRulebookParser` |
 * | Cyberpunk TCG Core Rules | the same — it says so in its own preamble | idem |
 * | Magic Comprehensive Rules | plain text, `NNN.Ma` subrules, glossary | `MagicRulebookParser` |
 *
 * Everything downstream — `RulebookImporter`, the entities, the browser — consumes
 * `ParsedRule` and knows nothing of any of this.
 */
interface RulebookParserInterface
{
    public function parse(string $contents): RulebookParseResult;
}
