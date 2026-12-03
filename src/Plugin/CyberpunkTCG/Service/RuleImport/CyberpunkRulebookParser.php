<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\RuleImport;

use App\Core\Rule\Import\RulebookParseResult;
use App\Core\Rule\Import\RulebookParserInterface;

/**
 * **The parser for the Cyberpunk TCG Comprehensive Rules is NOT WRITTEN, and this class is
 * that statement made executable**: it returns no rule and reports every line of the document
 * as unclassified.
 *
 * It exists because the contract this repository gives a rulebook parser is not "parse the
 * rules" but "**account for every line**" (`RulebookParserInterface`). Until 2026-09-13 the
 * command injected Riftbound's parser — a class from another game's plugin, the dependency
 * ADR 0064 rules out — which read this document as 0 rules and "642 lines skipped as prose",
 * a sentence that describes a parser having looked and found nothing to import. Nobody looked.
 * The difference between those two answers is the whole reason this file is thirty lines
 * rather than an absent service.
 *
 * **The grammar that would have to be written, measured on the document itself (revision "NOV 17, 2026"):**
 *
 * ```
 * ## 01 GAME OVERVIEW      a chapter — the number carries a leading zero and NO dot,
 *                          and its digits are the first segment of its rules
 * ##### WIN CONDITIONS     a subtitle, `#####` ×102 — 61 numbered (`##### 3.9 NAME`), 41 bare
 * 1.4.1 The Official…      a rule, depth 2 to 6, the number followed by a SPACE
 * ## NOV 17, 2026          the revision, at chapter rank and with no `Last Updated:` label
 * ```
 *
 * Every one of those forms differs from the numbered-markdown one by the **dot** that follows a
 * number there and not here, which is why Riftbound's parser reads zero: 11 chapters, 102
 * subtitles and 619 rules all fall outside its two patterns. The cross-references are the other
 * half of the work — 70 of them, the target's number FOLLOWED BY ITS NAME (`See 11.8 Draw`,
 * `See 10 EFFECTS > Activated Effects`), two by name alone: a form of this document's own.
 *
 * **Why it is not written now**: the plugin's status is « Règlement seul » (`.agent/plugin.md`,
 * decision Raulnet 2026-09-04) — documentation, not a rule implemented, no card entity, none of
 * the four plugin interfaces. `cyberpunk:rules:import` stays out of `make db` accordingly, and
 * the document is searchable meanwhile through `document/RULES_INDEX.md` and
 * `document/sections/`, derived by `tools/rules/cyberpunk/`. What would make this class real is
 * a first caller — code written against a Cyberpunk rule, citing it by number.
 *
 * **The revision is left `null` on purpose**, though the document does declare one: reading
 * `## NOV 17, 2026` means deciding that a `##` heading whose number is not a chapter number is a
 * date, which is a piece of exactly the grammar that is not written. An import that answered
 * "revision: NOV 17, 2026" while accounting for no line would be the half-truth this class was
 * written to remove.
 */
final class CyberpunkRulebookParser implements RulebookParserInterface
{
    /**
     * Every line, reported unclassified — blank ones included.
     *
     * Skipping the blanks would take one decision about the document's shape, and a parser that
     * has read nothing has no standing to take even that one. The count printed by
     * `--dry-run` is therefore the count an editor shows (1 042 today), so that "how much of
     * this document does the project read?" has an answer nobody has to derive.
     *
     * @return list<string>
     */
    private function lines(string $contents): array
    {
        $lines = preg_split('/\R/u', $contents) ?: [];

        // A document ending in a line break yields a trailing empty entry that is not a line of
        // the file; dropping it is what keeps the count equal to `wc -l`.
        if ($lines !== [] && end($lines) === '') {
            array_pop($lines);
        }

        return $lines;
    }

    public function parse(string $contents): RulebookParseResult
    {
        $unrecognised = [];

        foreach ($this->lines($contents) as $offset => $line) {
            $unrecognised[] = ['line' => $offset + 1, 'content' => trim($line)];
        }

        return new RulebookParseResult([], $unrecognised);
    }
}
