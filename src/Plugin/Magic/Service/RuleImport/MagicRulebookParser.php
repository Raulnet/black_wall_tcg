<?php

declare(strict_types=1);

namespace App\Plugin\Magic\Service\RuleImport;

use App\Core\Rule\Entity\RuleKind;
use App\Core\Rule\Import\ParsedRule;
use App\Core\Rule\Import\RulebookParseResult;
use App\Core\Rule\Import\RulebookParserInterface;

/**
 * Reads the *Magic: The Gathering* Comprehensive Rules — a 9 367-line plain-text document
 * with no markdown at all, and four peculiarities that each break the numbered-markdown
 * parser in a different way.
 *
 * **1. The document contains its own table of contents, and it looks exactly like the
 * body.** Lines 11 to 180 list every part and section — `1. Game Concepts`, `100. General`
 * — in the same form the body uses 170 lines later. Parsed naively, every section is
 * imported twice and the second import silently overwrites the first with the same title
 * and no rules. The body is therefore bounded explicitly: it starts after the first
 * `Credits` line and ends at the second `Glossary` line, and the parser refuses to guess if
 * those markers are not where it expects them.
 *
 * **2. Nothing marks a heading.** `1. Game Concepts` is a part, `100. General` is a section
 * and `100.1.` is a rule, distinguished only by the shape of the number: one digit, three
 * digits, three digits with a subrule. There is no `#`, no indentation, no blank-line
 * convention.
 *
 * **3. Subrules are glued to their parent — `704.5k`, not `704.5.k`.** The letter is part of
 * the same token, so the number has to be split on a pattern rather than on dots. (The
 * document's own introduction warns that the letters `l` and `o` are skipped, to avoid
 * confusion with `1` and `0` — which is why the sequence runs `704.5k`, `704.5m`, `704.5n`,
 * `704.5p`. Nothing here depends on the letters being contiguous, so nothing breaks.)
 *
 * **4. Examples and continuations are separate lines.** 276 lines begin with `Example:` and
 * 2 more are indented continuations of the paragraph above; both belong to the rule that
 * precedes them. Left unattached they would be reported as unrecognised on every run; given
 * rows of their own they would be rules with no number.
 *
 * The glossary (2 250 lines of unnumbered term definitions) is out of scope: its entries
 * have no rule number, and this table is keyed by number. Several of its definitions start
 * with `1.` and `2.` enumerations, which is the other reason the body is bounded rather
 * than filtered — those would parse as rules 1 and 2.
 */
final class MagicRulebookParser implements RulebookParserInterface
{
    /** `1. Game Concepts` — one of the nine parts. */
    private const PART = '/^([1-9])\.\s+(.+?)\s*$/u';

    /** `100. General` — a section. Three digits and no subrule. */
    private const SECTION = '/^(\d{3})\.\s+(.+?)\s*$/u';

    /** `100.1. text` and `100.1a text` — the trailing dot is there on one form only. */
    private const RULE = '/^(\d{3}\.\d+[a-z]?)\.?\s+(.+?)\s*$/u';

    /** A rule number split into its parts: `704.5k` → `704`, `5`, `k`. */
    private const NUMBER = '/^(\d{3})\.(\d+)([a-z])?$/u';

    /** Examples are their own line, and belong to the rule above. */
    private const EXAMPLE = '/^Example:\s*/u';

    /** An indented line continues the paragraph above it (2 occurrences). */
    private const CONTINUATION = '/^\s+\S/u';

    private const BODY_OPENS_AFTER = 'Credits';

    private const BODY_CLOSES_AT = 'Glossary';

    /**
     * `These rules are effective as of June 19, 2026.` — the revision, as a SENTENCE.
     *
     * The one place this parser reads something outside the body it bounds, and deliberately:
     * the line sits in the preamble, above the table of contents, so `bodyBounds()` excludes it
     * by construction. It is also printed a second time at the very end of the document — hence
     * "the first one wins" below.
     *
     * Nothing here turns `June 19, 2026` into a date. The filename already pins the revision in
     * its own format (`2020260619`) and the two other rulebooks write theirs differently again;
     * see `RulebookParseResult::$version` for why all three are stored as written.
     */
    private const VERSION = '/^These rules are effective as of\s+(.+?)\.?\s*$/u';

    public function parse(string $contents): RulebookParseResult
    {
        $lines = preg_split('/\R/u', $contents) ?: [];
        $version = $this->version($lines);
        [$from, $to] = $this->bodyBounds($lines);

        if ($from === null || $to === null) {
            // Loud rather than partial. A document whose landmarks moved is a document this
            // parser has not read, and importing the half it recognises would produce a
            // corpus that looks complete.
            return new RulebookParseResult([], [[
                'line' => 1,
                'content' => 'The document does not have the expected "Contents … Credits … body … '
                    . 'Glossary" layout — nothing was read.',
            ]], 0, $version);
        }

        return $this->parseBody($lines, $from, $to, $version);
    }

    /**
     * The revision the preamble declares, or null.
     *
     * @param list<string> $lines
     */
    private function version(array $lines): ?string
    {
        foreach ($lines as $line) {
            if (preg_match(self::VERSION, trim($line), $matches) === 1) {
                return $matches[1];
            }
        }

        return null;
    }

    /**
     * @param list<string> $lines
     * @return array{0: int|null, 1: int|null} first and last body offset, both inclusive
     */
    private function bodyBounds(array $lines): array
    {
        $credits = null;
        $glossaries = [];

        foreach ($lines as $offset => $line) {
            $trimmed = trim($line);
            if ($credits === null && $trimmed === self::BODY_OPENS_AFTER) {
                $credits = $offset;
            }
            if ($trimmed === self::BODY_CLOSES_AT) {
                $glossaries[] = $offset;
            }
        }

        // Two `Glossary` lines: the table-of-contents entry, then the glossary itself. The
        // body is what lies between the first `Credits` and the second `Glossary`.
        if ($credits === null || count($glossaries) < 2) {
            return [null, null];
        }

        return [$credits + 1, $glossaries[1] - 1];
    }

    /**
     * @param list<string> $lines
     */
    private function parseBody(array $lines, int $from, int $to, ?string $version): RulebookParseResult
    {
        $rules = [];
        $unrecognised = [];
        $partIndex = null;
        $sectionIndex = null;

        for ($offset = $from; $offset <= $to; ++$offset) {
            $line = $lines[$offset];
            if (trim($line) === '') {
                continue;
            }

            if ($this->appendToPrevious($line, $rules)) {
                continue;
            }

            $entry = $this->parseLine($line, count($rules), $offset + 1, $partIndex, $sectionIndex);

            if ($entry === null) {
                $unrecognised[] = ['line' => $offset + 1, 'content' => trim($line)];

                continue;
            }

            if ($entry->kind === RuleKind::Part) {
                $partIndex = $entry->ruleIndex;
                $sectionIndex = null;
            } elseif ($entry->kind === RuleKind::Section) {
                $sectionIndex = $entry->ruleIndex;
            }

            $rules[] = $entry;
        }

        return new RulebookParseResult($rules, $unrecognised, 0, $version);
    }

    /**
     * Attaches an example or a continuation line to the rule above it.
     *
     * The example keeps its `Example:` prefix, deliberately: this parser stores what the
     * document says, and the marker is how the renderer will find the block later — the same
     * arrangement as the `_Example:_` of the markdown rulebooks.
     *
     * @param list<ParsedRule> $rules
     */
    private function appendToPrevious(string $line, array &$rules): bool
    {
        if ($rules === []) {
            return false;
        }

        $isExample = preg_match(self::EXAMPLE, $line) === 1;
        if (!$isExample && preg_match(self::CONTINUATION, $line) !== 1) {
            return false;
        }

        $previous = array_pop($rules);
        $rules[] = new ParsedRule(
            ruleIndex: $previous->ruleIndex,
            kind: $previous->kind,
            text: $previous->text . ' ' . trim($line),
            title: $previous->title,
            depth: $previous->depth,
            parentIndex: $previous->parentIndex,
            sectionIndex: $previous->sectionIndex,
            partIndex: $previous->partIndex,
            position: $previous->position,
            sourceLine: $previous->sourceLine,
        );

        return true;
    }

    private function parseLine(
        string $line,
        int $position,
        int $sourceLine,
        ?string $partIndex,
        ?string $sectionIndex,
    ): ?ParsedRule {
        // Rules first: `100.1.` also matches the section pattern's prefix, and testing the
        // shorter form first would file every rule of section 100 as a section.
        if (preg_match(self::RULE, $line, $matches) === 1) {
            return $this->rule($matches[1], $matches[2], $position, $sourceLine, $partIndex, $sectionIndex);
        }

        foreach ([[self::SECTION, RuleKind::Section], [self::PART, RuleKind::Part]] as [$pattern, $kind]) {
            if (preg_match($pattern, $line, $matches) === 1) {
                return new ParsedRule(
                    ruleIndex: $matches[1],
                    kind: $kind,
                    text: $matches[2],
                    title: $matches[2],
                    depth: 1,
                    parentIndex: null,
                    sectionIndex: null,
                    partIndex: $kind === RuleKind::Part ? null : $partIndex,
                    position: $position,
                    sourceLine: $sourceLine,
                );
            }
        }

        return null;
    }

    /**
     * A rule, with its number split into the hierarchy it encodes.
     *
     * `704.5k` is depth 3 under `704.5`, itself depth 2 under section `704`. The parent of a
     * depth-2 rule is left null — `704` is a section heading, and the section is already
     * recorded separately, exactly as in the markdown rulebooks.
     */
    private function rule(
        string $number,
        string $text,
        int $position,
        int $sourceLine,
        ?string $partIndex,
        ?string $sectionIndex,
    ): ?ParsedRule {
        if (preg_match(self::NUMBER, $number, $parts) !== 1) {
            return null;
        }

        $hasLetter = ($parts[3] ?? '') !== '';

        return new ParsedRule(
            ruleIndex: $number,
            kind: RuleKind::Rule,
            text: $text,
            title: null,
            depth: $hasLetter ? 3 : 2,
            parentIndex: $hasLetter ? $parts[1] . '.' . $parts[2] : null,
            sectionIndex: $sectionIndex,
            partIndex: $partIndex,
            position: $position,
            sourceLine: $sourceLine,
        );
    }
}
