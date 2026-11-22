<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Selector;

/**
 * **What a span of tokens turned out to open** (one-piece E4/2.3, `document/ast/selector.md#lectures`). The parser
 * says which; the caller (the instruction parser, E4/2.4) decides what to do with it.
 */
enum SelectorReading: string
{
    /** A noun group that designates cards or a player: a `Selector` node. */
    case Selection = 'selection';
    /**
     * A COUNT, not a selection: the quantity carries a comparator (`2 or less Life cards`, `9 or less DON!! cards on
     * your field`). The node is a `Selector` whose `quantity.comparator` is set — the form the schema gives the object
     * of a condition — and the caller must not take it for cards to choose.
     */
    case Count = 'count';
    /** A zone and nothing else (`your hand`, `from the top of your deck`): a `ZoneRef`, no node. */
    case Zone = 'zone';
    /**
     * A determiner or a player's possessive that opens no group of cards (`your opponent's` before `turn`, `this`
     * before `turn`): the owner it reads, no node; the caller reads what follows.
     */
    case Determiner = 'determiner';
    /**
     * A filter and no group: a form of filter opens the span, longer than any quantity or owner form there (`the
     * {Navy} type` after `has`). The `Filter` nodes, no `Selector`; the caller places them (a condition reads one).
     */
    case Filter = 'filter';
    /**
     * The span does not open a noun group: nothing is consumed. Its value is no printed word (`grammar-literals.py`):
     * « none of » is a form of the lexicon since E4/5.1.26.1.
     */
    case None = 'no_group';
}
