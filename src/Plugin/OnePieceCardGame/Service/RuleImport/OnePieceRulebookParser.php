<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\RuleImport;

use App\Core\Rule\Entity\RuleKind;
use App\Core\Rule\Import\ParsedRule;
use App\Core\Rule\Import\RulebookParseResult;
use App\Core\Rule\Import\RulebookParserInterface;

/**
 * Reads the *One Piece Card Game* « Règles complètes » — the third rulebook format of this
 * repository.
 *
 * ```
 * # ONE PIECE CARD GAME - Règles complètes     ┐
 * Version 1.2.1                                │ the four header lines: counted as prose,
 * Dernière mise à jour : 28/08/2026            │ the third one is the revision
 * Contenu des Règles complètes                 ┘
 * ## 1. Présentation du jeu                    a chapter → a Section row, depth 1
 * 1.1. Nombre de joueurs                       a rule, depth 2, parent `1`
 * 1.2.1.1. Les deux conditions de défaite…     a rule, depth 4, parent `1.2.1`
 * ```
 *
 * **Numbers are written with DOTS** (ADR 0183): the official PDF prints `1-2-1-1.`, the tracked
 * markdown — our working form — writes `1.2.1.1.`, so a `ruleIndex` is the number as written
 * without its final dot, and everything shared that serves a rulebook (ancestors by
 * `explode('.')`, the `/rules` routes, lookup by number) reads it unchanged. The five numbers the
 * PDF prints off-form are written in the common form by the converter, which publishes them
 * (`convert-rulebook.py --anomalies`): this document is regular, and nothing here reports them.
 *
 * **No part above the chapters**: `partIndex` is null everywhere, because the document has
 * none — not because it was lost.
 *
 * **Depth follows the two other parsers**: a heading is depth 1, a rule's depth is the number
 * of segments of its number, and the parent of a two-segment rule is its chapter — exactly how
 * `103.2` hangs under heading `103` in the Riftbound document. Six levels are printed.
 *
 * **An entry that is only a label (`1.1. Nombre de joueurs`) stays a Rule with `title: null`**,
 * the treatment both other parsers give a bare numbered label (Riftbound's `363. Passive
 * Abilities`): `title` is reserved to headings, which here are the chapters. Nothing in the
 * document marks a label — `7.1.` is a full paragraph at the same depth, `3.3. Le deck DON!!`
 * ends on punctuation — and guessing would be the only heuristic of this parser.
 *
 * **The contract is to account for every line.** A non-empty line before the first chapter is
 * header prose (counted); after it, a line that is neither a chapter nor an entry is
 * `unrecognised` — a number in the PDF's dashed form included. An entry whose parent was never
 * printed, or whose number was already printed, is still returned — its text is not lost — and
 * is ALSO listed in `unrecognised` with its number, since its place in the hierarchy is the
 * thing that could not be read.
 */
final class OnePieceRulebookParser implements RulebookParserInterface
{
    /** `## 1. Présentation du jeu` — a chapter. */
    private const CHAPTER = '/^##\s+(\d+)\.\s+(.+?)$/u';

    /**
     * `1.2.1.1. texte` — at least two segments, a final dot, a space: continuation-like lines such
     * as « 1 carte du dessus » have one segment and no dot, and match nothing.
     */
    private const ENTRY = '/^(\d+(?:\.\d+)+)\.\s+(.+?)$/u';

    /** `Dernière mise à jour : 28/08/2026` — captured as written (⚖️ E0-6). */
    private const VERSION = '/^Derni[eè]re mise [aà] jour\s*:\s*(.+?)$/iu';

    public function parse(string $contents): RulebookParseResult
    {
        $rules = [];
        $unrecognised = [];
        $prose = 0;
        $known = [];

        foreach (preg_split('/\R/u', $contents) ?: [] as $offset => $line) {
            $sourceLine = $offset + 1;
            $trimmed = trim($line);
            if ($trimmed === '') {
                continue;
            }

            $entry = $this->entry($trimmed, count($rules), $sourceLine);

            if ($entry === null) {
                // Before the first chapter, a line is the header; after it, an anomaly.
                if ($rules === []) {
                    ++$prose;
                } else {
                    $unrecognised[] = ['line' => $sourceLine, 'content' => $trimmed];
                }

                continue;
            }

            $problem = $this->placement($entry, $known);
            if ($problem !== null) {
                $unrecognised[] = ['line' => $sourceLine, 'content' => $problem . ' — ' . $trimmed];
            }

            $known[$entry->ruleIndex] = true;
            $rules[] = $entry;
        }

        return new RulebookParseResult($rules, $unrecognised, $prose, $this->version($contents));
    }

    /**
     * The revision the header declares, as written, or null — the first one wins.
     */
    private function version(string $contents): ?string
    {
        foreach (preg_split('/\R/u', $contents) ?: [] as $line) {
            if (preg_match(self::VERSION, trim($line), $stamp) === 1) {
                return $stamp[1];
            }
        }

        return null;
    }

    /**
     * One line read as a chapter or an entry, or null.
     */
    private function entry(string $line, int $position, int $sourceLine): ?ParsedRule
    {
        if (preg_match(self::CHAPTER, $line, $matches) === 1) {
            return new ParsedRule(
                ruleIndex: $matches[1],
                kind: RuleKind::Section,
                text: $matches[2],
                title: $matches[2],
                depth: 1,
                parentIndex: null,
                // A heading is not filed under itself — the convention of the two other parsers.
                sectionIndex: null,
                partIndex: null,
                position: $position,
                sourceLine: $sourceLine,
            );
        }

        if (preg_match(self::ENTRY, $line, $matches) === 1) {
            return $this->rule($matches[1], $matches[2], $position, $sourceLine);
        }

        return null;
    }

    private function rule(string $number, string $text, int $position, int $sourceLine): ParsedRule
    {
        $segments = explode('.', $number);

        return new ParsedRule(
            ruleIndex: $number,
            kind: RuleKind::Rule,
            text: $text,
            title: null,
            depth: count($segments),
            parentIndex: implode('.', array_slice($segments, 0, -1)),
            sectionIndex: $segments[0],
            partIndex: null,
            position: $position,
            sourceLine: $sourceLine,
        );
    }

    /**
     * Why this entry cannot take its place in the hierarchy, or null when it can.
     *
     * @param array<string, true> $known the numbers printed above it
     */
    private function placement(ParsedRule $entry, array $known): ?string
    {
        if (isset($known[$entry->ruleIndex])) {
            return sprintf('duplicate %s: already printed above', $entry->ruleIndex);
        }

        if ($entry->parentIndex !== null && !isset($known[$entry->parentIndex])) {
            return sprintf(
                'orphan %s: parent %s is not printed above it',
                $entry->ruleIndex,
                $entry->parentIndex,
            );
        }

        return null;
    }
}
