<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Census\Reader;

use App\Plugin\OnePieceCardGame\Ast\Census\CensusBrackets;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusCoverage;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusFamily;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusForm;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusLine;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusTallies;

/**
 * **The verb that opens each clause** (one-piece E4/0.2, ⚖️ E4-7: no verb enters a dictionary without a card that
 * prints it — this is where the census reads them).
 *
 * **Where a clause opens**, found on the mask of the prose ({@see CensusForm::mask()}, notes blanked): at the start of
 * the body, after the cost colon or any `: `, after `. ` and `; `, after `, then `, after a bullet `•`, after a closing
 * parenthesis followed by text, and after ` and ` / `, and ` WHEN the next word is a verb the census has already read
 * opening a clause elsewhere (a first pass collects them: `reveal up to 1 card and add it to your hand` opens a clause
 * at `add`, `K.O. up to 1 Character and up to 1 Stage` does not). Before reading the verb it sets aside `Then, `, a
 * condition `If…, ` / `When…, ` (up to its first comma) and `you may `.
 *
 * **What it reads there**: when a SELECTOR starts the clause ({@see SelectorReader::lengthAt()}: `This Character`,
 * `Your opponent`, `Up to 1 of your Characters…`) or `you`, the clause is DECLARATIVE and its verb is the word after
 * that subject (a modal and its verb: `cannot attack`, `can attack`), filed `… gains`. Otherwise the clause is
 * IMPERATIVE and its verb is its first word, lower-cased (`draw`, `K.O.`), with two discontinuous groups read whole:
 * `look at`, `set … as active`. A first word that is a grammar word (`the`, `under`, `also`… — {@see self::GRAMMAR},
 * not verbs) is REJECTED with its context, as is a subject followed by no word or by a grammar word.
 *
 * **A condition set aside is read too**: the verb after `If ` / `When ` (`your Leader has`, `you have`, `this Character
 * is K.O.'d`), filed under the same forms and read `condition`. **And every ` and ` / ` or ` of the prose** that no
 * selector already holds is filed as a connector: `and (clause)` when a clause opens after it, `and (liste)` /
 * `or (liste)` otherwise.
 */
final readonly class ClauseReader implements CensusReader
{
    /** Words that open a sentence and are never its verb — English grammar, not One Piece vocabulary. */
    public const GRAMMAR = ['the', 'this', 'that', 'these', 'those', 'your', 'their', 'its', 'it', 'they', 'all',
        'each', 'both', 'any', 'there', 'under', 'also', 'when', 'if', 'then', 'up', 'a', 'an', 'other', 'another',
        'no', 'none', 'every', 'at', 'in', 'on', 'for', 'with', 'by', 'after', 'before', 'during', 'until', 'as', 'of',
        'from', 'to', 'and', 'or', 'but', 'so', 'only', 'instead', 'otherwise', 'whenever', 'while', 'except', 'you',
        'he', 'she', 'we', 'one', 'once'];
    private const MODALS = ['cannot', 'can', 'may', 'will', 'would', 'must', "can't", 'does', 'do'];
    private const BOUNDARY = '/(?:[.;:]\s+|,\s+then\s+|\)\s+(?=[A-Za-z]))/';
    private const AND = '/(?:,\s+|\s+)and\s+(?=(K\.O\.|[a-z][\w\'-]*))/';
    /** The noun a possessive subject is followed by, before its verb. */
    private const POSSESSED = '(?:(?:base )?(?:type|name|power|cost|effects?|counter|card name)\\s+)?';
    private const COORDINATION = '/(?:,\s+|\s+)(and|or)\s+/';
    private const WORD = '/\G(K\.O\.|[A-Za-z][A-Za-z\'-]*)/';

    /**
     * @param array<string, true> $verbs the imperative verbs a first pass read — what makes ` and ` a boundary
     */
    public function __construct(
        private SelectorReader $selectors,
        private CensusBrackets $brackets,
        private array $verbs = [],
    ) {
    }

    /**
     * @param array<string, true> $verbs
     */
    public function withVerbs(array $verbs): self
    {
        return new self($this->selectors, $this->brackets, $verbs);
    }

    public function read(CensusLine $line, CensusTallies $tallies, CensusCoverage $coverage): void
    {
        $clauses = [];
        foreach ($this->openers($line) as [$offset, $joined]) {
            if ($joined) {
                $clauses[$offset] = true;
            }
            [, $conditions] = $this->skipPreamble($line, $offset);
            foreach ($conditions as $condition) {
                $this->file($line, $this->verb($line, $condition), $tallies, $coverage, 'condition');
            }
            $this->file($line, $this->verb($line, $offset), $tallies, $coverage, null);
        }
        $flags = \PREG_SET_ORDER | \PREG_OFFSET_CAPTURE;
        preg_match_all(self::COORDINATION, $line->prose, $found, $flags, $line->bodyStart);
        foreach ($found as $match) {
            if ($line->inSpan($match[1][1]) || $coverage->isCovered($match[1][1])) {
                continue;
            }
            $opens = isset($clauses[$match[0][1] + \strlen($match[0][0])]);
            $form = $match[1][0] . ($opens ? ' (clause)' : ' (liste)');
            $tallies->file(CensusFamily::Connectors, $form, $line->card, $opens ? 'clause' : 'coordination');
            $coverage->mark($match[1][1], \strlen($match[1][0]));
        }
    }

    /**
     * @param array{form: ?string, mood: string, word: string, subject: int, at: int, length: int,
     *     context: string}|null $verb
     */
    private function file(
        CensusLine $line,
        ?array $verb,
        CensusTallies $tallies,
        CensusCoverage $coverage,
        ?string $mood,
    ): void {
        if ($verb === null) {
            return;
        }
        if ($verb['form'] === null) {
            $tallies->reject(CensusFamily::Verbs, $verb['context'], $line->card, $mood ?? '');

            return;
        }
        $tallies->file(CensusFamily::Verbs, $verb['form'], $line->card, $mood ?? $verb['mood']);
        $coverage->mark($verb['subject'], $verb['at'] + $verb['length'] - $verb['subject']);
        if ($verb['form'] === 'set … as active') {
            $found = strpos($line->prose, ' as active', $verb['at']);
            $coverage->mark($found === false ? 0 : $found + 1, $found === false ? 0 : 9);
        }
    }

    /**
     * The imperative verbs of a line — the first pass.
     *
     * @return list<string>
     */
    public function imperatives(CensusLine $line): array
    {
        $verbs = [];
        foreach ($this->openers($line) as [$offset]) {
            $verb = $this->verb($line, $offset);
            if ($verb !== null && $verb['mood'] === 'impératif' && $verb['form'] !== null) {
                $verbs[] = $verb['word'];
            }
        }

        return $verbs;
    }

    /**
     * @return list<array{0: int, 1: bool}> the byte where each clause opens, and whether ` and ` opened it
     */
    private function openers(CensusLine $line): array
    {
        $openers = [$line->bodyStart => false];
        $body = substr($line->masked, $line->bodyStart);
        preg_match_all(self::BOUNDARY, $body, $found, \PREG_OFFSET_CAPTURE);
        foreach ($found[0] as [$text, $at]) {
            $openers[$line->bodyStart + $at + \strlen($text)] = false;
        }
        preg_match_all('/•\s*/u', $line->prose, $bullets, \PREG_OFFSET_CAPTURE, $line->bodyStart);
        foreach ($bullets[0] as [$text, $at]) {
            $openers[$at + \strlen($text)] = false;
        }
        preg_match_all(self::AND, $line->prose, $joined, \PREG_SET_ORDER | \PREG_OFFSET_CAPTURE, $line->bodyStart);
        foreach ($joined as $match) {
            if (isset($this->verbs[$match[1][0]]) && !$line->inSpan($match[1][1])) {
                $openers[$match[1][1]] = true;
            }
        }
        ksort($openers);
        $kept = [];
        foreach ($openers as $offset => $and) {
            if ($offset < \strlen($line->prose) && !$line->inSpan($offset)) {
                $kept[] = [$offset, $and];
            }
        }

        return $kept;
    }

    /**
     * @return array{form: ?string, mood: string, word: string, subject: int, at: int, length: int,
     *     context: string}|null
     */
    private function verb(CensusLine $line, int $offset): ?array
    {
        [$at] = $this->skipPreamble($line, $offset);
        if ($at === null || $at >= \strlen($line->prose)
            || preg_match('/\G(?:DON!!|[^\x00-\x7F])/u', $line->prose, $m, 0, $at) === 1) {
            return null;
        }
        $subject = $this->selectors->lengthAt($line->prose, $at)
            ?? (preg_match('/\G[Yy]ou(?= )/', $line->prose, $m, 0, $at) === 1 ? 3 : null);
        $context = CensusForm::context($line->prose, $at, 0, 4, $this->brackets);
        if ($subject !== null) {
            return $this->declarative($line->prose, $at, $at + $subject, $context);
        }
        $rejected = ['form' => null, 'mood' => '', 'word' => '', 'subject' => $at, 'at' => $at, 'length' => 0,
            'context' => $context];
        if (preg_match(self::WORD, $line->prose, $word, 0, $at) !== 1) {
            return $rejected;
        }
        $lower = $word[1] === 'K.O.' ? 'K.O.' : strtolower($word[1]);
        if (\in_array($lower, self::GRAMMAR, true)) {
            return $rejected;
        }
        $clause = substr($line->masked, $at, (int) strcspn($line->masked, '.;', $at));
        $lookAt = str_starts_with(substr($line->prose, $at + \strlen($word[1])), ' at ');
        $form = match (true) {
            $lookAt => $lower . ' at',
            $lower === 'set' && str_contains($clause, ' as active') => 'set … as active',
            default => $lower,
        };

        return ['form' => $form, 'mood' => 'impératif', 'word' => $lower, 'subject' => $at, 'at' => $at,
            'length' => \strlen($word[1]) + ($lookAt ? 3 : 0), 'context' => $context];
    }

    /**
     * The verb after a subject: a modal and its verb, or the next word — after a possessive subject, the noun it
     * possesses first (`your Leader's type includes`, `this Character's base power becomes`). A next word that is a
     * grammar word (`your Leader or…`, `you have … on`) is rejected: the subject is not where the pattern ends it.
     *
     * @return array{form: ?string, mood: string, word: string, subject: int, at: int, length: int, context: string}
     */
    private function declarative(string $raw, int $subject, int $after, string $context): array
    {
        $modals = implode('|', array_map(static fn (string $m): string => preg_quote($m, '/'), self::MODALS));
        $possessed = str_ends_with(substr($raw, 0, $after), "'s") ? self::POSSESSED : '';
        $pattern = '/\G(\s+' . $possessed . ')((?:' . $modals . ')\s+[A-Za-z][\w\'.-]*|[a-z][\w\'-]*)/';
        if (preg_match($pattern, $raw, $m, 0, $after) !== 1 || \in_array(strtolower($m[2]), self::GRAMMAR, true)) {
            return ['form' => null, 'mood' => '', 'word' => '', 'subject' => $subject, 'at' => $after, 'length' => 0,
                'context' => $context];
        }
        // The point of `K.O.` belongs to the verb; a point after any other word ends the sentence.
        $printed = str_ends_with($m[2], 'K.O.') ? $m[2] : rtrim($m[2], '.');
        $verb = (string) preg_replace('/\s+/', ' ', $printed);

        return ['form' => '… ' . $verb, 'mood' => 'déclaratif', 'word' => $verb, 'subject' => $subject,
            'at' => $after + \strlen($m[1]), 'length' => \strlen($printed), 'context' => $context];
    }

    /**
     * The byte after `Then, `, a condition up to its comma and `you may ` — `null` for a condition with
     * no clause after it —, and the byte where each condition set aside starts (after its `If ` / `When `).
     *
     * @return array{0: ?int, 1: list<int>}
     */
    private function skipPreamble(CensusLine $line, int $offset): array
    {
        $at = $offset + (int) strspn($line->prose, ' ', $offset);
        $conditions = [];
        while (true) {
            if (preg_match('/\G(?:Then, |then |[Yy]ou may |and )/', $line->prose, $m, 0, $at) === 1) {
                $at += \strlen($m[0]);
                continue;
            }
            if (preg_match('/\G(?:If|When|if|when) /', $line->prose, $m, 0, $at) === 1) {
                $conditions[] = $at + \strlen($m[0]);
                $comma = strpos($line->masked, ', ', $at);
                if ($comma === false) {
                    return [null, $conditions];
                }
                $at = $comma + 2;
                continue;
            }

            return [$at, $conditions];
        }
    }

}
