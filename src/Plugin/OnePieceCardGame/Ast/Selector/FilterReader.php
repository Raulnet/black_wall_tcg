<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Selector;

use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconEntry;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\LexiconForm;
use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;

/**
 * **The filters of a selector** (one-piece E4/2.3, `document/ast/selector.md#filtres`), read in two places:
 *
 * - **epithets**, before the category — a form that opens on a value (`{type} type`, `{name}`, a colour,
 *   `{attribute} attribute`), a state (`rested`), `other` ({@see SelectorGrammar::isEpithet()});
 * - **complements**, after it — a form that opens on a printed word (`with a cost of {n}`, `other than`, `Counter`),
 *   and a keyword between brackets (`with [Blocker]`) ({@see SelectorGrammar::isComplement()}).
 *
 * Each filter carries its characteristic, its comparator, its value and its `source`. A number filter without a
 * printed comparator is `equal` (the lexicon's `unprinted` reason); `with a cost of {n} to {m}` is the compound form
 * the lexicon declares, `between`. Two card names or two types joined by the coordinator are one `{any: […]}` value;
 * two complements joined by the conjunction are two filters, both required (E4/2.3.1).
 *
 * **What is skipped is never guessed**: up to two words may stand before a filter (`with both the {T} type`), the
 * first opening no form at all but a connector (`or with a cost of 8 or more`: a connector is the caller's when it
 * ends a group, never a reason to end it here), the second at most an owner (`a`); one word opening no form may stand
 * before the category, when no epithet has been read (`the number of DON!! cards`, `up to 1 additional DON!! card`).
 * A filter printed after the `negation` fold's marker (`without a Counter`) is that filter, negated. What is skipped is kept as `_unparsed` and the node is
 * `resolved: false`; a filter after a skip is `resolved: false` too, since the word skipped may be its negation.
 */
final class FilterReader
{
    private const MAX_SKIPPED = 2;

    /** The quantity under which `and` between two epithets is a union (every card of either description). */
    private const ALL = 'all';
    private const EQUAL = 'equal';

    /** The epithets before the category; returns where the category is expected. */
    public function epithets(TokenStream $stream, ?int $at, SelectorGrammar $grammar, SelectorDraft $draft): ?int
    {
        $accept = static fn (LexiconForm $form, LexiconEntry $entry): bool => $grammar->isEpithet($form, $entry);
        $isCategory = static fn (int $index): bool
            => $grammar->forms->longest($stream, $index, $grammar->keys('category')) !== null;

        $before = static fn (?int $index): bool => $index !== null && $isCategory($index);
        $at = $this->loop($stream, $at, $grammar, $draft, $accept, $isCategory, false, $before);
        $draft->namedAlternative = !$draft->conjoined && FilterAlternative::names($draft->filters);

        return $at;
    }

    /**
     * The complements after the category; returns where the group may go on (a zone). `$first`, a filter already
     * found at `$at` that is not a complement form (`7000 power` opening a `Filter` reading), is taken first.
     */
    public function complements(
        TokenStream $stream,
        ?int $at,
        SelectorGrammar $grammar,
        SelectorDraft $draft,
        ?FormMatch $first = null,
        bool $alternatives = true,
    ): ?int {
        if ($first !== null && $at === $first->first) {
            $at = $this->take($first, $stream, $grammar, $draft, null);
        }
        $accept = static fn (LexiconForm $form, LexiconEntry $entry): bool => $grammar->isComplement($form, $entry);
        $never = static fn (int $index): bool => false;
        $any = static fn (?int $index): bool => true;

        return $this->loop($stream, $at, $grammar, $draft, $accept, $never, true, $alternatives ? $any : null);
    }

    /**
     * A card name printed right after the category (`your Leader [Shirahoshi]`, `the Character [Captain John]`): the
     * `name` filter of that group, as if printed before it (E4/2.3.1). A keyword between brackets is not a name.
     */
    public function apposition(TokenStream $stream, int $at, SelectorGrammar $grammar, SelectorDraft $draft): ?int
    {
        if ($stream->tokens[$at]->kind !== TokenKind::CardName) {
            return $at;
        }
        $match = $grammar->forms->longest(
            $stream,
            $at,
            $grammar->keys('filter'),
            static fn (LexiconForm $form, LexiconEntry $entry): bool => $entry->id === 'name',
        );

        return $match === null ? $at : $this->take($match, $stream, $grammar, $draft, null);
    }

    /**
     * @param \Closure(LexiconForm, LexiconEntry): bool $accept
     * @param \Closure(int): bool                        $stop
     * @param bool                                      $joins whether the conjunction joins two filters here
     * @param (\Closure(?int): bool)|null                $after where an alternative may end, or null: none here
     */
    private function loop(
        TokenStream $stream,
        ?int $at,
        SelectorGrammar $grammar,
        SelectorDraft $draft,
        \Closure $accept,
        \Closure $stop,
        bool $joins,
        ?\Closure $after,
    ): ?int {
        $skipFrom = null;
        while ($at !== null && !$stop($at)) {
            $match = $this->filterAt($stream, $at, $grammar, $accept);
            if ($match !== null) {
                $at = $this->take($match, $stream, $grammar, $draft, $skipFrom);
                $skipFrom = null;
                continue;
            }
            if ($skipFrom !== null) {
                return $skipFrom;
            }
            $alternative = $after === null ? false
                : $this->alternative($stream, $at, $grammar, $draft, $accept, $after, !$joins);
            if ($alternative !== false) {
                $at = $alternative;
                continue;
            }
            $joined = $joins ? $this->joined($stream, $at, $grammar, $draft, $accept) : null;
            if ($joined !== null) {
                $at = $joined;
                continue;
            }
            $resume = $this->skip($stream, $at, $grammar, $draft, $accept, $stop);
            if ($resume === null) {
                return $at;
            }
            $draft->skipped[] = $stream->source($at, $this->previousWord($stream, $resume));
            $draft->resolved = false;
            $skipFrom = $at;
            $at = $resume;
        }

        return $at;
    }

    /** @param \Closure(LexiconForm, LexiconEntry): bool $accept */
    private function filterAt(TokenStream $stream, int $at, SelectorGrammar $grammar, \Closure $accept): ?FormMatch
    {
        $keys = [...$grammar->keys('filter'), ...$grammar->keys('state'), ...$grammar->keys('distinct')];
        $filter = static fn (LexiconForm $form, LexiconEntry $entry): bool => $accept($form, $entry)
            || $entry->id === 'name';
        $match = $grammar->forms->longest($stream, $at, $keys, $filter);
        if ($match !== null && !$accept($match->form, $match->entry)
            && $stream->ofKind($match->first, $match->last, TokenKind::Keyword) === []) {
            $match = $grammar->forms->longest($stream, $at, $keys, $accept);
        }

        return $match === null || (new FilterValues($stream, $grammar))->admits($match) ? $match : null;
    }

    /**
     * Where the group resumes after one or two skippable words, when a filter (or what `$stop` waits for) follows
     * them; null when nothing may be skipped here. Nothing is skipped before the first part of a group.
     *
     * @param \Closure(LexiconForm, LexiconEntry): bool $accept
     * @param \Closure(int): bool                        $stop
     */
    private function skip(
        TokenStream $stream,
        int $at,
        SelectorGrammar $grammar,
        SelectorDraft $draft,
        \Closure $accept,
        \Closure $stop,
    ): ?int {
        if ($draft->isEmpty() && $draft->categories === []) {
            return null;
        }
        $owners = $grammar->keys('owner');
        $except = [...$owners, ...$grammar->forms->keysOf('connectors')];
        $word = $at;
        for ($skipped = 1; $skipped <= self::MAX_SKIPPED && $word !== null; ++$skipped) {
            if ($stream->tokens[$word]->kind !== TokenKind::Word
                || $grammar->forms->opensAnotherForm($stream, $word, $except)) {
                return null;
            }
            $owner = $grammar->forms->longest($stream, $word, $owners) !== null;
            if ($owner && $skipped === 1) {
                return null;
            }
            $next = $stream->nextWord($word + 1);
            if ($next !== null && $this->filterAt($stream, $next, $grammar, $accept) !== null) {
                return $next;
            }
            if ($next !== null && !$owner && $draft->filters === [] && $stop($next)) {
                return $next;
            }
            $word = $next;
        }

        return null;
    }

    /**
     * The conjunction between two complements (`with 4000 base power and the {X} type`): both filters are required,
     * which is what `Selector.filters` says — nothing skipped. Only after a filter, and only when one follows.
     *
     * @param \Closure(LexiconForm, LexiconEntry): bool $accept
     */
    private function joined(
        TokenStream $stream,
        int $at,
        SelectorGrammar $grammar,
        SelectorDraft $draft,
        \Closure $accept,
    ): ?int {
        if ($draft->filters === [] || $grammar->conjunction === null
            || $stream->tokens[$at]->folded !== $grammar->conjunction) {
            return null;
        }
        $next = $stream->nextWord($at + 1);

        return $next !== null && $this->filterAt($stream, $next, $grammar, $accept) !== null ? $next : null;
    }

    /**
     * The coordinator between two filters (`with a cost of 0 or with a cost of 8 or more`, `with the {Cross Guild}
     * type or a type including "Baroque Works"`, `[Megalo] or {Neptunian} type cards`): an ALTERNATIVE between two
     * characteristics, the `FilterAny` of the schema 1.2 (⚖️ E4-16) — the card meets one of them at least. Only
     * after a filter, only when ONE filter follows, and only where `$after` says the alternative may end (before the
     * category, for epithets: an alternative that no category follows is not read). A third filter extends the same
     * alternative.
     *
     * **The conjunction under `all` is the same union** (ADR 0268, one-piece E4/5.1.23): « all of your [San-Gorou]
     * **and** [Sanji] Characters », « all of your [Donquixote Rosinante] and {Heart Pirates} type Characters » — every
     * card of either description; the quantity, the possessive and the category printed once hold for both. Only among
     * the epithets (`$epithets`) and only under the quantity `all`: under any other quantity (« if you have [A] and [B]
     * Characters ») `and` asks for two cards, which one group does not say.
     *
     * @param \Closure(LexiconForm, LexiconEntry): bool $accept
     * @param \Closure(?int): bool                      $after
     *
     * @return int|false|null where the group resumes (null: at the end of the span), or false: no alternative here
     */
    private function alternative(
        TokenStream $stream,
        int $at,
        SelectorGrammar $grammar,
        SelectorDraft $draft,
        \Closure $accept,
        \Closure $after,
        bool $epithets,
    ): int|false|null {
        $next = $stream->nextWord($at + 1);
        $conjoined = $epithets && ($draft->quantity['quantity'] ?? null) === self::ALL
            && $grammar->conjunction !== null && $stream->tokens[$at]->folded === $grammar->conjunction;
        if ($draft->filters === [] || $grammar->coordinator === null || $next === null
            || ($stream->tokens[$at]->folded !== $grammar->coordinator && !$conjoined)) {
            return false;
        }
        $bare = $conjoined ? null : self::bareValue($stream, $next, $grammar, $draft, $after);
        if ($bare !== null) {
            return $stream->nextWord($bare + 1);
        }
        $match = $this->filterAt($stream, $next, $grammar, self::namedBranch($stream, $next, $draft, $accept));
        $read = $match === null ? null : (new FilterValues($stream, $grammar, $draft))->read($match);
        if ($match === null || $read === null || \count($read[0]) !== 1 || !$after($stream->nextWord($read[1] + 1))) {
            return false;
        }
        $kept = array_pop($draft->filters);
        $resume = $this->take($match, $stream, $grammar, $draft, null);
        $added = (array) array_pop($draft->filters);
        $draft->filters[] = $conjoined ? self::union((array) $kept, $added, $stream)
            : FilterAlternative::of((array) $kept, $added, $stream);
        $draft->conjoined = $draft->conjoined || $conjoined;

        return $resume;
    }

    /**
     * **A second VALUE of the same filter, its form not reprinted** (one-piece E4/5.1.27): « all Characters with a cost
     * of 3 **or 4** » — after a comparable filter read with the comparator `equal` and a number, the coordinator and a
     * bare number that no comparator follows: the alternative of the two values, a `FilterAny` of two filters `equal`
     * (« with a cost of 0 or with a cost of 8 or more » is the same alternative, its form reprinted). Only where `$after`
     * says the alternative may end. The index of the number, the filters rewritten; `null` when that is not printed.
     *
     * @param \Closure(?int): bool $after
     */
    private static function bareValue(
        TokenStream $stream,
        int $at,
        SelectorGrammar $grammar,
        SelectorDraft $draft,
        \Closure $after,
    ): ?int {
        $kept = $draft->filters[\count($draft->filters) - 1];
        $token = $stream->tokens[$at];
        $following = $stream->nextWord($at + 1);
        $compared = $following !== null
            && $grammar->forms->longest($stream, $following, $grammar->keys('comparator')) !== null;
        if ($token->kind !== TokenKind::Number || $token->value === null || $compared
            || ($kept['comparator'] ?? null) !== self::EQUAL || !\is_int($kept['value'] ?? null)
            || !$after($following)) {
            return null;
        }
        $added = [...$kept, 'value' => $token->value, 'source' => $stream->source($at, $at)];
        $draft->filters[\count($draft->filters) - 1] = FilterAlternative::of($kept, $added, $stream);
        $draft->reach($at);

        return $at;
    }

    /**
     * A CARD NAME as the second branch of an alternative printed after the category (E4/5.1.11): « up to 1 card with a
     * type including "Whitebeard Pirates" or [Monkey.D.Luffy] » — a card with that type, or the card of that name.
     * Accepted only when the category is any card at all (`card`): over another category, the category would describe
     * the name's branch too, which the text does not say (`FilterAlternative::names()`, `alternative_in_group`).
     *
     * @param \Closure(LexiconForm, LexiconEntry): bool $accept
     *
     * @return \Closure(LexiconForm, LexiconEntry): bool
     */
    private static function namedBranch(TokenStream $stream, int $at, SelectorDraft $draft, \Closure $accept): \Closure
    {
        if ($draft->categories !== [FilterAlternative::ANY_CARD]
            || $stream->tokens[$at]->kind !== TokenKind::CardName) {
            return $accept;
        }

        return static fn (LexiconForm $form, LexiconEntry $entry): bool => $accept($form, $entry)
            || $entry->id === 'name';
    }

    /**
     * The union of two epithets joined by the conjunction: two values of ONE characteristic are one filter whose value
     * is their alternative (`[A] and [B]` as `[A] or [B]` is read), two characteristics a `FilterAny`.
     *
     * @param array<string, mixed> $kept
     * @param array<string, mixed> $added
     *
     * @return array<string, mixed>
     */
    private static function union(array $kept, array $added, TokenStream $stream): array
    {
        $same = ($kept['filter'] ?? null) !== null && $kept['filter'] === ($added['filter'] ?? null)
            && $kept['comparator'] === null && $added['comparator'] === null
            && $kept['negated'] === false && $added['negated'] === false
            && isset($kept['value']['reference'], $added['value']['reference']);
        if (!$same) {
            return FilterAlternative::of($kept, $added, $stream);
        }

        return [...$kept, 'value' => ['any' => [$kept['value'], $added['value']]],
            'resolved' => $kept['resolved'] === true && $added['resolved'] === true,
            'source' => $stream->between((int) $kept['source']['start'], (int) $added['source']['end'])];
    }

    private function previousWord(TokenStream $stream, int $index): int
    {
        $previous = $index - 1;
        while ($previous > 0 && $stream->tokens[$previous]->kind === TokenKind::Space) {
            --$previous;
        }

        return $previous;
    }

    /** Builds the filter(s) a match reads, adds them to the draft, and returns the next word. */
    private function take(
        FormMatch $match,
        TokenStream $stream,
        SelectorGrammar $grammar,
        SelectorDraft $draft,
        ?int $skipFrom,
    ): ?int {
        $values = new FilterValues($stream, $grammar, $draft);
        [$filters, $last] = $values->read($match);
        foreach ($filters as $filter) {
            $from = $skipFrom ?? $match->first;
            $filter['source'] = $stream->source($from, $last);
            if ($skipFrom !== null) {
                $filter['resolved'] = false;
            }
            if ($match->entry->dictionary === 'values') {
                // What the cards chosen have different (schema 1.9): the group sets it apart (`Selector.distinct`).
                $filter[SelectionDistinct::MARK] = $match->entry->id;
            }
            if ($match->form->total) {
                // A SUM over the selection (schema 1.8): the group sets it apart (`SelectorReader`, `Selector.total`).
                $filter[SelectionTotal::MARK] = true;
            }
            $draft->filters[] = $filter;
        }
        $draft->reach($last);

        return $stream->nextWord($last + 1);
    }
}
