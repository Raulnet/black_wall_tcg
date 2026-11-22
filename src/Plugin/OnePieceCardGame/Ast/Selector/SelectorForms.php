<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Selector;

use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconEntry;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconForm;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconFormPattern;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconTable;

/**
 * **Every form of one language's lexicon, compiled once and matched on a span of tokens** (one-piece E4/2.3). A form
 * is compiled by the reference reading of the notation ({@see LexiconFormPattern}), anchored where the match must
 * start; it counts only when it ends on a token boundary. Among the forms of the entries asked for, the LONGEST match
 * wins; at equal length, the form that prints the most characters (the lexicon's own rule: `[Blocker]` beats
 * `{name}`), then the file order.
 *
 * No word is written here: the forms, the folds and the possessive suffix are the language file's.
 */
final class SelectorForms
{
    /** @var array<string, list<array{LexiconEntry, LexiconForm, string, int}>> entry key => [entry, form, PCRE, printed length] */
    private array $patterns = [];

    /** @var array<string, list<string>> a `values` entry key => its PCREs, read around a group, never as one of its parts */
    private array $values = [];

    /** @var list<string> the `read` suffixes the lexicon lets follow a form of the selector (the possessive) */
    private array $suffixes = [];

    /** @var array<string, string> a character of an `equivalents` fold => the first of its group */
    private array $equivalents = [];

    /** @var list<string> the markers of the `negation` fold (`without a`), longest first */
    private array $negations = [];

    private const NEGATION = 'negation';
    /** The values a clause reads around a group (`values.json`): never a form of the group itself (E4/5.1.3). */
    private const VALUES = 'values';

    /**
     * @param list<string> $negatable the entry keys a marker of the `negation` fold may precede (the filters): the
     *                                fold names a dictionary, the grammar narrows it to one part
     * @param list<string> $grouped   the entry keys of `values.json` a group reads as one of its parts (`distinct`,
     *                                schema 1.9: « with different card names »)
     */
    public function __construct(
        public readonly LexiconTable $table,
        private readonly array $negatable = [],
        array $grouped = [],
    ) {
        foreach ($table->entries() as $entry) {
            foreach ($table->forms($entry) as $form) {
                if ($form->characteristic) {
                    continue;
                }
                $compiled = LexiconFormPattern::compile($form, $table, $entry);
                $anchored = '/\G' . substr($compiled, 1, -2) . '/u';
                if ($entry->dictionary === self::VALUES) {
                    $this->values[$entry->key()][] = $anchored;
                    if (!\in_array($entry->key(), $grouped, true)) {
                        continue;
                    }
                }
                $printed = \strlen((string) preg_replace('/\{[a-z]+\}/', '', $form->text));
                $this->patterns[$entry->key()][] = [$entry, $form, $anchored, $printed];
            }
        }
        foreach ($table->folds as $fold) {
            if ($fold->kind === 'read' && \in_array('selector', $fold->dictionaries, true)) {
                array_push($this->suffixes, ...$fold->suffixes);
            }
            if ($fold->id === self::NEGATION) {
                array_push($this->negations, ...$fold->markers);
            }
            foreach ($fold->everywhere() ? $fold->equivalents : [] as $group) {
                foreach ($group as $character) {
                    $this->equivalents[$character] = $group[0];
                }
            }
        }
    }

    /**
     * The longest form of the given entries that starts at token `$index`, or null.
     *
     * @param list<string>                     $keys   entry keys (`selector:up_to_n`…)
     * @param (\Closure(LexiconForm, LexiconEntry): bool)|null $accept which of their forms may be read here
     */
    public function longest(TokenStream $stream, int $index, array $keys, ?\Closure $accept = null): ?FormMatch
    {
        $best = null;
        $bestLength = -1;
        $bestPrinted = -1;
        $offset = $stream->byteStart($index);
        foreach ($keys as $key) {
            foreach ($this->patterns[$key] ?? [] as [$entry, $form, $pattern, $printed]) {
                if ($accept !== null && !$accept($form, $entry)) {
                    continue;
                }
                if (preg_match($pattern, $stream->text, $match, 0, $offset) !== 1 || $match[0] === '') {
                    continue;
                }
                $negated = $form->negated || $this->negated($match[0], $form);
                if ($negated && !\in_array($key, $this->negatable, true)) {
                    continue;
                }
                $length = \strlen($match[0]);
                $last = $stream->tokenEndingAt($offset + $length);
                if ($last === null || $length < $bestLength || ($length === $bestLength && $printed <= $bestPrinted)) {
                    continue;
                }
                $best = new FormMatch(
                    $entry,
                    $form,
                    $index,
                    $last,
                    $this->suffixed($match[0], $form),
                    $negated,
                );
                $bestLength = $length;
                $bestPrinted = $printed;
            }
        }

        return $best;
    }

    /**
     * The last token of the longest form of the `values` entry `$id` that starts at token `$index`, or null: a value
     * a reader reads AROUND a group (`the number of`, which opens a `Count`, one-piece E4/5.1.8) — never one of the
     * group's parts, which {@see self::longest()} only reads.
     */
    public function value(TokenStream $stream, int $index, string $id): ?int
    {
        $offset = $stream->byteStart($index);
        $last = null;
        foreach ($this->values[self::VALUES . ':' . $id] ?? [] as $pattern) {
            if (preg_match($pattern, $stream->text, $match, 0, $offset) !== 1 || $match[0] === '') {
                continue;
            }
            $end = $stream->tokenEndingAt($offset + \strlen($match[0]));
            $last = $end !== null && ($last === null || $end > $last) ? $end : $last;
        }

        return $last;
    }

    /**
     * Whether a whole text is exactly one form of the given entries; the entry it is, or null.
     *
     * @param list<string> $keys
     */
    public function whole(string $text, array $keys): ?LexiconEntry
    {
        foreach ($keys as $key) {
            foreach ($this->patterns[$key] ?? [] as [$entry, , $pattern]) {
                if (preg_match($pattern, $text, $match) === 1 && $match[0] === $text) {
                    return $entry;
                }
            }
        }

        return null;
    }

    /**
     * Whether ANY form of the lexicon, outside the given entries, starts at token `$index`: such a word is a part of
     * another grammar (a verb, a predicate, a duration…) and is never skipped as the text of a group.
     *
     * @param list<string> $except entry keys not to consider
     */
    public function opensAnotherForm(TokenStream $stream, int $index, array $except): bool
    {
        $keys = array_values(array_diff(array_keys($this->patterns), $except));

        return $this->longest($stream, $index, $keys) !== null;
    }

    /** @return list<string> every entry key of one dictionary */
    public function keysOf(string $dictionary): array
    {
        return array_values(array_filter(
            array_keys($this->patterns),
            static fn (string $key): bool => str_starts_with($key, $dictionary . ':'),
        ));
    }

    /**
     * Whether a form is the INFLECTION a `listed` fold of the lexicon names, of another form of the same entry: it
     * ends with one of the fold's suffixes, and the form without it is listed too (`Characters` and `Character` for
     * `plural`, `revealed` and `reveal` for `past_participle` — E4/2.3.2). An irregular form is one only when the
     * lexicon declares its fold and the form it folds, listed too (`chosen` of `choose`, lexicon 1.31, E4/5.1.28).
     */
    public function isInflection(LexiconForm $form, LexiconEntry $entry, string $fold): bool
    {
        $others = array_map(static fn (LexiconForm $other): string => $other->text, $this->table->forms($entry));
        if ($form->fold === $fold && $form->of !== null && \in_array($form->of, $others, true)) {
            return true;
        }
        $suffixes = [];
        foreach ($this->table->folds as $candidate) {
            if ($candidate->id === $fold) {
                $suffixes = $candidate->suffixes;
            }
        }
        foreach ($suffixes as $suffix) {
            $stem = substr($form->text, 0, -\strlen($suffix));
            if (str_ends_with($form->text, $suffix) && $stem !== '' && \in_array($stem, $others, true)) {
                return true;
            }
        }

        return false;
    }

    /** Whether a marker of the `negation` fold, which the form itself does not print, opens the match. */
    private function negated(string $matched, LexiconForm $form): bool
    {
        $folded = lcfirst(strtr($matched, $this->equivalents));
        foreach ($this->negations as $marker) {
            if (str_starts_with($folded, $marker . ' ') && !str_starts_with($form->text, $marker)) {
                return true;
            }
        }

        return false;
    }

    /**
     * How many code points of a `read` suffix (the possessive) end a printed text, `0` when none does: what a caller
     * takes off a possessor's source (`this card's` → `this card`, E4/2.4.2).
     */
    public function suffixLength(string $text): int
    {
        $folded = strtr($text, $this->equivalents);
        foreach ($this->suffixes as $suffix) {
            if (str_ends_with($folded, $suffix)) {
                return mb_strlen($suffix);
            }
        }

        return 0;
    }

    private function suffixed(string $matched, LexiconForm $form): bool
    {
        $folded = strtr($matched, $this->equivalents);
        foreach ($this->suffixes as $suffix) {
            if (str_ends_with($folded, $suffix) && !str_ends_with($form->text, $suffix)) {
                return true;
            }
        }

        return false;
    }
}
