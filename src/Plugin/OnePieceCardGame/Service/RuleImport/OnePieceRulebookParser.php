<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\RuleImport;

use App\Core\Rule\Entity\RuleKind;
use App\Core\Rule\Import\ParsedRule;
use App\Core\Rule\Import\RulebookParseResult;
use App\Core\Rule\Import\RulebookParserInterface;

/**
 * Reads the *One Piece Card Game* « Règles complètes » — the third rulebook format of this
 * repository, and the first one numbered with DASHES.
 *
 * ```
 * # ONE PIECE CARD GAME - Règles complètes     ┐
 * Version 1.2.1                                │ the four header lines: counted as prose,
 * Dernière mise à jour : 28/08/2026            │ the third one is the revision
 * Contenu des Règles complètes                 ┘
 * ## 1. Présentation du jeu                    a chapter → a Section row, depth 1
 * 1-1. Nombre de joueurs                       a rule, depth 2, parent `1`
 * 1-2-1-1. Les deux conditions de défaite…     a rule, depth 4, parent `1-2-1`
 * ```
 *
 * **No part above the chapters**: `partIndex` is null everywhere, because the document has
 * none — not because it was lost.
 *
 * **Depth follows the two other parsers**: a heading is depth 1, a rule's depth is the number
 * of segments of its number, and the parent of a two-segment rule is its chapter — exactly how
 * `103.2` hangs under heading `103` in the Riftbound document. Six levels are printed.
 *
 * **An entry that is only a label (`1-1. Nombre de joueurs`) stays a Rule with `title: null`**,
 * the treatment both other parsers give a bare numbered label (Riftbound's `363. Passive
 * Abilities`): `title` is reserved to headings, which here are the chapters. Nothing in the
 * document marks a label — `7-1.` is a full paragraph at the same depth, `3-3. Le deck DON!!`
 * ends on punctuation — and guessing would be the only heuristic of this parser.
 *
 * **Five numbers are printed off-form** (⚖️ E0-7): `2-13`, `3-1-3`, `8-1-3-4` without their
 * final dot, `8.4.` and `8.6.3.` with dots. Their `ruleIndex` is the canonical dashed form —
 * otherwise `8-4-1` would have no parent and `/rules` could not address `8-4` — and the text
 * stays the document's. `RulebookParseResult` has no channel for a line that was read
 * correctly but printed wrong (`unrecognised` means the opposite), so they are returned by
 * `formAnomalies()`, on this plugin's side, never by a Core field.
 *
 * **The contract is to account for every line.** A non-empty line before the first chapter is
 * header prose (counted); after it, a line that is neither a chapter nor an entry is
 * `unrecognised`. An entry whose parent was never printed, or whose number was already
 * printed, is still returned — its text is not lost — and is ALSO listed in `unrecognised`
 * with its number, since its place in the hierarchy is the thing that could not be read.
 */
final class OnePieceRulebookParser implements RulebookParserInterface
{
    /** `## 1. Présentation du jeu` — a chapter. */
    private const CHAPTER = '/^##\s+(\d+)\.\s+(.+?)$/u';

    /**
     * The three forms an entry number is printed in, canonical first. A number must be
     * followed by `. ` — or, without its dot, by a letter: continuation-like lines such as
     * « 1 carte du dessus » have one segment and match none.
     */
    private const ENTRIES = [
        '/^(\d+(?:-\d+)+)\.\s+(.+?)$/u',
        '/^(\d+(?:-\d+)+)\s+(\p{L}.*?)$/u',
        '/^(\d+(?:\.\d+)+)\.\s+(.+?)$/u',
    ];

    /** `Dernière mise à jour : 28/08/2026` — captured as written (⚖️ E0-6). */
    private const VERSION = '/^Derni[eè]re mise [aà] jour\s*:\s*(.+?)$/iu';

    public function parse(string $contents): RulebookParseResult
    {
        return $this->read($contents)['result'];
    }

    /**
     * The entries whose number the document prints off the canonical `N-N.` form.
     *
     * @return list<array{line: int, printed: string, canonical: string}>
     */
    public function formAnomalies(string $contents): array
    {
        return $this->read($contents)['anomalies'];
    }

    /**
     * @return array{
     *     result: RulebookParseResult,
     *     anomalies: list<array{line: int, printed: string, canonical: string}>
     * }
     */
    private function read(string $contents): array
    {
        $rules = [];
        $unrecognised = [];
        $anomalies = [];
        $prose = 0;
        $known = [];

        foreach (preg_split('/\R/u', $contents) ?: [] as $offset => $line) {
            $sourceLine = $offset + 1;
            $trimmed = trim($line);
            if ($trimmed === '') {
                continue;
            }

            $read = $this->entry($trimmed, count($rules), $sourceLine);

            if ($read === null) {
                // Before the first chapter, a line is the header; after it, an anomaly.
                if ($rules === []) {
                    ++$prose;
                } else {
                    $unrecognised[] = ['line' => $sourceLine, 'content' => $trimmed];
                }

                continue;
            }

            [$entry, $printed] = $read;
            if ($printed !== null) {
                $anomalies[] = ['line' => $sourceLine, 'printed' => $printed, 'canonical' => $entry->ruleIndex];
            }

            $problem = $this->placement($entry, $known);
            if ($problem !== null) {
                $unrecognised[] = ['line' => $sourceLine, 'content' => $problem . ' — ' . $trimmed];
            }

            $known[$entry->ruleIndex] = true;
            $rules[] = $entry;
        }

        return [
            'result' => new RulebookParseResult($rules, $unrecognised, $prose, $this->version($contents)),
            'anomalies' => $anomalies,
        ];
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
     * One line read as a chapter or an entry, with its printed number when it is off-form.
     *
     * @return array{0: ParsedRule, 1: string|null}|null
     */
    private function entry(string $line, int $position, int $sourceLine): ?array
    {
        if (preg_match(self::CHAPTER, $line, $matches) === 1) {
            return [new ParsedRule(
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
            ), null];
        }

        foreach (self::ENTRIES as $form => $pattern) {
            if (preg_match($pattern, $line, $matches) === 1) {
                $rule = $this->rule($matches[1], $matches[2], $position, $sourceLine);

                return [$rule, $this->printed($form, $line)];
            }
        }

        return null;
    }

    private function rule(string $number, string $text, int $position, int $sourceLine): ParsedRule
    {
        $segments = preg_split('/[-.]/', $number) ?: [$number];

        return new ParsedRule(
            ruleIndex: implode('-', $segments),
            kind: RuleKind::Rule,
            text: $text,
            title: null,
            depth: count($segments),
            parentIndex: implode('-', array_slice($segments, 0, -1)),
            sectionIndex: $segments[0],
            partIndex: null,
            position: $position,
            sourceLine: $sourceLine,
        );
    }

    /**
     * The number as the document prints it, or null when it is the canonical `N-N.` form.
     */
    private function printed(int $form, string $line): ?string
    {
        if ($form === 0) {
            return null;
        }

        return explode(' ', $line, 2)[0];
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
