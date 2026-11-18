<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Selector;

use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconEntry;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconForm;
use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;

/**
 * **The relative clause of a group** (one-piece E4/2.3.2, `document/ast/selector.md#relative`): « a [Blocker]
 * Character that has 2000 or less power », « up to 1 Character … from your hand that is a different color than the
 * returned Character ». It opens on a form of a predicate whose first word is a form of the demonstrative (`that has`,
 * `that is` — the lexicon's `overlaps`: `that` before a predicate is the relative pronoun, never the demonstrative),
 * and what it says is a FILTER of the group, its `source` the whole clause.
 *
 * What the clause holds that no filter reads (« that has 2 or more DON!! cards given », a count the schema has no
 * filter for) is not left to the caller, who would read its predicate as the clause's own: it stays the group's, in
 * `_unparsed`, up to the first word that opens a predicate, a duration, a connector or a verb — a comparator (`or
 * more`) is no connector there —, or a punctuation mark; and the group is unresolved.
 */
final readonly class RelativeClause
{
    /** The parts whose form ends a relative clause no filter reads. */
    private const ENDS = ['predicates', 'durations', 'connectors', 'instructions'];

    /** The punctuation that ends it too. */
    private const STOPS = [TokenKind::Period, TokenKind::Comma, TokenKind::Semicolon, TokenKind::Colon,
        TokenKind::Newline, TokenKind::ParenOpen];

    /** Reads the clause at `$at`, if one opens there; returns where the group may go on. */
    public static function read(
        TokenStream $stream,
        ?int $at,
        SelectorGrammar $grammar,
        FilterReader $filters,
        SelectorDraft $draft,
    ): ?int {
        $opening = $at === null ? null : self::opening($stream, $at, $grammar);
        $first = $opening === null ? null : $stream->nextWord($opening->last + 1);
        if ($opening === null || $first === null) {
            return $at;
        }
        $comparable = $grammar->vocabulary->comparable;
        $accept = static fn (LexiconForm $form, LexiconEntry $entry): bool => $grammar->isComplement($form, $entry)
            || \in_array($entry->id, $comparable, true);
        $filter = $grammar->forms->longest($stream, $first, $grammar->keys('filter'), $accept);
        if ($filter === null) {
            $bound = self::bound($stream, $at, $first, $grammar, $draft);

            return $bound === false ? self::unread($stream, $at, $opening->last, $grammar, $draft) : $bound;
        }
        [$last, $count, $detached] = [$draft->last, \count($draft->filters), $draft->detachedZone !== null];
        $next = $filters->complements($stream, $first, $grammar, $draft, $filter);
        $read = $draft->filters[$count] ?? null;
        $lastFilter = end($draft->filters);
        if ($read !== null && \is_array($lastFilter)) {
            $end = (int) $lastFilter['source']['end'];
            $draft->filters[$count]['source'] = $stream->between($stream->tokens[$at]->start, $end);
        }
        if ($detached) {
            $draft->last = $last;
        }

        return $next;
    }

    /**
     * A clause that BOUNDS the value of the filter before it (E4/5.1.11): « with a cost of 3 or more **that is equal to
     * or less than the number of DON!! cards on your opponent's field** » — a card is never equal to a number, its
     * cost is: a second filter of the same characteristic, compared to the count ({@see CountValueReader}). Only
     * after a filter compared to a number, and only when a comparator and a count are read whole; the word after the
     * clause when it is read (null at the end of the span), `false` otherwise.
     */
    private static function bound(
        TokenStream $stream,
        int $at,
        int $first,
        SelectorGrammar $grammar,
        SelectorDraft $draft,
    ): int|false|null {
        $previous = end($draft->filters);
        if (!\is_array($previous) || !\in_array($previous['filter'] ?? null, $grammar->vocabulary->comparable, true)
            || !\is_int($previous['value'] ?? null)) {
            return false;
        }
        $read = CountValueReader::read($stream, $first, $grammar, ($draft->id ?? $previous['filter']) . '.count');
        if ($read === null) {
            return false;
        }
        $draft->filters[] = ['filter' => $previous['filter'], 'comparator' => $read['comparator'],
            'value' => $read['value'], 'valueMax' => null, 'negated' => false, 'resolved' => true,
            'source' => $stream->source($at, $read['last'])];
        [$last, $detached] = [$draft->last, $draft->detachedZone !== null];
        $draft->reach($read['last']);
        if ($detached) {
            $draft->last = $last;
        }

        return $stream->nextWord($read['last'] + 1);
    }

    /** A form of a predicate that opens on a form of the demonstrative, at `$at`. */
    private static function opening(TokenStream $stream, int $at, SelectorGrammar $grammar): ?FormMatch
    {
        $table = $grammar->forms->table;
        $pronouns = array_map(
            static fn (LexiconForm $form): string => $form->text . ' ',
            $table->forms(new LexiconEntry('selector', 'demonstrative')),
        );
        $opens = static function (LexiconForm $form) use ($pronouns): bool {
            foreach ($pronouns as $pronoun) {
                if (str_starts_with($form->text, $pronoun)) {
                    return true;
                }
            }

            return false;
        };

        return $grammar->forms->longest(
            $stream,
            $at,
            $grammar->forms->keysOf('predicates'),
            static fn (LexiconForm $form, LexiconEntry $entry): bool => $opens($form),
        );
    }

    /** The clause no filter reads: kept in `_unparsed`, the group unresolved. */
    private static function unread(
        TokenStream $stream,
        int $at,
        int $opened,
        SelectorGrammar $grammar,
        SelectorDraft $draft,
    ): ?int {
        $ends = [];
        foreach (self::ENDS as $dictionary) {
            array_push($ends, ...$grammar->forms->keysOf($dictionary));
        }
        $last = $opened;
        $word = $stream->nextWord($opened + 1);
        while ($word !== null && !\in_array($stream->tokens[$word]->kind, self::STOPS, true)) {
            $comparator = $grammar->forms->longest($stream, $word, $grammar->keys('comparator'));
            if ($comparator === null && $grammar->forms->longest($stream, $word, $ends) !== null) {
                break;
            }
            $last = $comparator === null ? $word : $comparator->last;
            $word = $stream->nextWord($last + 1);
        }
        $draft->skipped[] = $stream->source($at, $last);
        $draft->resolved = false;
        $draft->consumedTo = max($draft->consumedTo, $last);
        if ($draft->detachedZone === null) {
            $draft->last = max($draft->last, $last);
        }

        return $word;
    }
}
