<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Selector;

/**
 * **The card of a BATTLE a group designates** (one-piece E4/5.1.31, schema 1.10 `Selector.battle`, ADR 0352, ADR 0353;
 * `document/ast/selector.md#carte-du-combat`): a form of an entry of `values.json` of `kind` `battle`, printed before
 * the category (« your opponent's **attacking** Leader or Character », `attacking_card`, 7.1.1.1) or right after the
 * group (« the opponent's Character **you battled with** », `battled_card`, 7.1.5.2). The group keeps the categories
 * and the owner it prints; the event of the window it reprises is the assembler's to name
 * (`Assembly\BattleEvent`), `null` here.
 */
final class BattleCard
{
    /** A form at `$at`, before the category: the index after it, or `$at` when none is printed there. */
    public static function before(TokenStream $stream, int $at, SelectorGrammar $grammar, SelectorDraft $draft): int
    {
        $match = $draft->battle === null ? self::match($stream, $at, $grammar) : null;
        if ($match === null) {
            return $at;
        }
        $draft->battle = self::node($stream, $at, $match);

        return $stream->nextWord($match->last + 1) ?? $at;
    }

    /** A form right after what the group has read: the draft reaches its end. */
    public static function after(TokenStream $stream, SelectorGrammar $grammar, SelectorDraft $draft): void
    {
        $at = $stream->nextWord($draft->consumedTo + 1);
        $match = $at === null || $draft->battle !== null ? null : self::match($stream, $at, $grammar);
        if ($at === null || $match === null) {
            return;
        }
        $draft->battle = self::node($stream, $at, $match);
        $draft->reach($match->last);
    }

    private static function match(TokenStream $stream, int $at, SelectorGrammar $grammar): ?FormMatch
    {
        return $grammar->forms->longest($stream, $at, $grammar->keys('battle'));
    }

    /** @return array{card: string, event: null, source: array{text: string, start: int, end: int}} */
    private static function node(TokenStream $stream, int $at, FormMatch $match): array
    {
        return ['card' => SelectorGrammar::id($match), 'event' => null, 'source' => $stream->source($at, $match->last)];
    }
}
