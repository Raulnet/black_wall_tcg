<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\RuleImport;

use App\Core\Rule\Import\RulebookParseResult;
use App\Core\Rule\Import\RulebookParserInterface;

/**
 * Reads the Cyberpunk TCG Comprehensive Rules (`document/RULE_Cyberpunk_TCG_EN_2026.md`, revision « NOV 17, 2026 »)
 * into one `ParsedRule` per numbered entry, and accounts for every other line.
 *
 * ```
 * # COMPREHENSIVE RULES     the document title — prose
 * ## NOV 17, 2026           the revision, as written (ADR 0085)
 * ## 01 GAME OVERVIEW       a chapter → a Section row numbered `1`, depth 1
 * ##### WIN CONDITIONS      a subtitle with no number → no row (prose for the Core), the `heading` of the rows after it
 * ##### 3.9 NAME            a numbered subtitle → a Rule row `3.9`, title `NAME`, empty text
 * 1.4.1 The Official…       a rule → a Rule row, depth = segments, parent `1.4`
 * EXAMPLE: A card effect…   joined to the text of the rule just above (so is `TIP:`)
 * ```
 *
 * **Every number is followed by a SPACE, never a dot** — the form of this document, and the reason the
 * numbered-markdown parsers of the other plugins read zero lines of it. Nothing is imported from them (ADR 0064).
 *
 * **The four choices of cyberpunk E0/2.1 live in one place each** (ADR 0530): the chapter number without its zero
 * (`CyberpunkRulebookGrammar::chapterIndex()`), the numbered subtitle as a Rule row with an empty text
 * (`CyberpunkRuleEntries::numberedSubtitle()`), the revision as written (`CyberpunkRulebookGrammar::REVISION`), and
 * every subtitle — numbered or not — as a table-of-contents title encompassing the rules after it
 * (`CyberpunkSubtitleOutline`). That outline is returned whole by `read()`; `parse()` carries what the Core's contract
 * holds of it (ADR 0531): every row filed under a subtitle with no number has its title as `heading`. A subtitle with
 * no rule of its own, and the nesting of a numbered subtitle in an unnumbered one, stay in `read()` alone.
 *
 * **The contract is to account for every line**: `read()` counts each line in exactly one `CyberpunkLineForm`, and
 * what is neither a row, nor prose, nor joined to a rule, nor blank is listed in `unrecognised` with its line. The
 * parser does not correct the document, which is the conversion of the PDF: the five unnumbered sentences printed
 * under `8.11` … `8.15` — the five anomalies of `document/RULES_INDEX.md` — are listed there, not attached to their
 * subtitle. Measured on the document: `docs/tasks/cyberpunk/E0-reglement/2.1-cyberpunkrulebookparser.md#mesures`.
 */
final class CyberpunkRulebookParser implements RulebookParserInterface
{
    public function __construct(
        private readonly CyberpunkRulebookGrammar $grammar = new CyberpunkRulebookGrammar(),
        private readonly CyberpunkRuleEntries $entries = new CyberpunkRuleEntries(),
    ) {
    }

    public function parse(string $contents): RulebookParseResult
    {
        return $this->read($contents)->result;
    }

    /**
     * The same pass, with the count of every form and the list of the subtitles set aside.
     */
    public function read(string $contents): CyberpunkRulebookReading
    {
        $state = new CyberpunkRulebookAccumulator();

        foreach ($this->lines($contents) as $offset => $line) {
            $trimmed = trim($line);
            [$form, $captured] = $this->grammar->classify($trimmed);
            $state->count($form);
            $this->accept($state, $form, $captured, $trimmed, $offset + 1);
        }

        return $state->reading();
    }

    /**
     * @param list<string> $captured
     */
    private function accept(
        CyberpunkRulebookAccumulator $state,
        CyberpunkLineForm $form,
        array $captured,
        string $line,
        int $number,
    ): void {
        $position = $state->position();

        match ($form) {
            CyberpunkLineForm::Blank => null,
            CyberpunkLineForm::DocumentTitle => $state->prose(),
            CyberpunkLineForm::Revision => $state->revision($captured[0], $number, $line),
            CyberpunkLineForm::Chapter => $state->add($this->entries->chapter(
                $this->grammar->chapterIndex($captured[0]),
                $captured[1],
                $position,
                $number,
            ), $line),
            CyberpunkLineForm::NumberedSubtitle => $state->add(
                $this->entries->numberedSubtitle($captured[0], $captured[1], $position, $number, $state->heading()),
                $line,
            ),
            CyberpunkLineForm::BareSubtitle => $state->bareSubtitle($number, $captured[0]),
            CyberpunkLineForm::Rule => $state->add(
                $this->entries->rule($captured[0], $captured[1], $position, $number, $state->heading()),
                $line,
            ),
            CyberpunkLineForm::Annotation => $state->annotate($this->entries, $line, $number),
            CyberpunkLineForm::Unclassified => $state->unclassified($number, $line),
        };
    }

    /**
     * The document's lines; a final line break does not make one more line, so the count equals `wc -l`.
     *
     * @return list<string>
     */
    private function lines(string $contents): array
    {
        $lines = preg_split('/\R/u', $contents) ?: [];

        if ($lines !== [] && end($lines) === '') {
            array_pop($lines);
        }

        return $lines;
    }
}
