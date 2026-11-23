<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Selector;

use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;

/**
 * **A zone, read as a part of a selector or as a group of its own** (one-piece E4/2.3, `document/ast/selector.md#zone`):
 * an optional direction (`from`, `to`, `at`, `in`, `on`…), an optional position (`the top of`), an optional owner
 * (`your`, `the owner's`), the ZONE — required —, then an optional order (`in any order`). Everything is a form of the
 * lexicon (`zones.json`, `selector.json` owners).
 *
 * A preposition is a zone's only when a zone follows: `to your Leader` is not read, so that the caller gets it back.
 * This is the criterion of the lexicon's ambiguities `Life cards` and `trash` on the zone side — after a direction, a
 * position or an owner, the form is the zone. The definite article (`from the field`) says nothing about who owns the
 * zone: its owner stays null.
 */
final class ZoneReader
{
    /** The owner of the cards (`selector:owners`): the only one who may choose an order (`ZoneRef.orderBy`, 1.9). */
    private const OWNERS = 'owners';

    /** The punctuation after which a second zone of an alternative ends its clause. */
    private const CLOSING = [TokenKind::Period, TokenKind::Comma, TokenKind::Colon, TokenKind::Semicolon];

    /**
     * @return array{zone: array<string, mixed>, direction: ?string, last: int}|null
     */
    public function read(TokenStream $stream, int $index, SelectorGrammar $grammar, bool $needsDirection): ?array
    {
        $forms = $grammar->forms;
        $at = $index;
        $direction = $forms->longest($stream, $at, $grammar->keys('direction'));
        if ($direction === null && $needsDirection) {
            return null;
        }
        $parts = [];
        $either = false;
        foreach (['direction' => $direction, 'position' => null, 'owner' => null] as $part => $known) {
            $match = $known ?? ($at === null ? null : $forms->longest($stream, $at, $grammar->keys($part)));
            if ($match !== null) {
                $parts[$part] = $match;
                $at = $stream->nextWord($match->last + 1);
            }
            if ($match !== null && $part === 'owner' && $at !== null) {
                $resume = $this->either($stream, $at, $grammar);
                $either = $resume !== null;
                $at = $resume ?? $at;
            }
        }
        $zone = $at === null ? null : $forms->longest($stream, $at, $grammar->keys('zone'));
        if ($zone === null) {
            return null;
        }
        $last = $zone->last;
        $next = $stream->nextWord($last + 1);
        $order = $next === null ? null : $forms->longest($stream, $next, $grammar->keys('order'));
        $last = $order === null ? $last : $order->last;
        $chooser = $order === null ? null : $this->chooser($stream, $last, $grammar);
        $last = $chooser === null ? $last : $chooser->last;
        $owner = isset($parts['owner']) && !$either
            ? SelectorGrammar::id($parts['owner']) : null;
        $ref = [
            'zone' => SelectorGrammar::id($zone),
            'owner' => $owner === 'definite' ? null : $owner,
            'position' => isset($parts['position']) ? SelectorGrammar::id($parts['position']) : null,
            'order' => $order === null ? null : SelectorGrammar::id($order),
            'orderBy' => $chooser === null ? null : SelectorGrammar::id($chooser),
            'source' => $stream->source($index, $last),
        ];
        if ($chooser === null) {
            unset($ref['orderBy']);
        }
        $directionId = $direction === null ? null : SelectorGrammar::id($direction);
        $alternative = $this->alternative($stream, $last, $grammar, $ref, $directionId);
        if ($alternative !== null) {
            [$ref, $last] = $alternative;
            $ref['source'] = $stream->source($index, $last);
        }

        return ['zone' => $ref, 'direction' => $directionId, 'last' => $last];
    }

    /**
     * **A zone ALTERNATIVE** (one-piece E4/5.1.31, schema 1.10, ADR 0352; `document/ast/selector.md#zone-alternative`):
     * « from your hand **or trash** », « to the owner's hand **or the bottom of their deck** » — the coordinator after a
     * zone, then a second zone with no direction of its own (or the same one), which ends the span or is followed by
     * punctuation or a direction. The two become the branches of `ZoneRef.any`, the first's owner given to a second
     * that prints none; the parent carries neither zone, owner, position nor order. Anything else after the
     * coordinator (« or trash it », « or 1 [X] ») is not a zone alternative and stays the caller's.
     *
     * @param array<string, mixed> $first
     *
     * @return array{array<string, mixed>, int}|null the parent `ZoneRef` and its last token
     */
    private function alternative(
        TokenStream $stream,
        int $last,
        SelectorGrammar $grammar,
        array $first,
        ?string $direction,
    ): ?array {
        $or = $stream->nextWord($last + 1);
        $at = $or === null ? null : $stream->nextWord($or + 1);
        if ($or === null || $at === null || $grammar->coordinator === null
            || $stream->tokens[$or]->folded !== $grammar->coordinator) {
            return null;
        }
        $second = $this->read($stream, $at, $grammar, false);
        if ($second === null || ($second['direction'] !== null && $second['direction'] !== $direction)
            || !$this->closes($stream, $second['last'], $grammar)) {
            return null;
        }
        $branch = $second['zone'];
        $branches = isset($branch['any']) ? $branch['any'] : [$branch];
        foreach ($branches as $i => $other) {
            $branches[$i]['owner'] = $other['owner'] ?? $first['owner'];
        }
        $parent = ['zone' => null, 'owner' => null, 'position' => null, 'order' => null,
            'any' => [$first, ...$branches], 'source' => $first['source']];

        return [$parent, $second['last']];
    }

    /** Whether a second zone ends here: the end of the span, punctuation, or a direction (`to the top of …`). */
    private function closes(TokenStream $stream, int $last, SelectorGrammar $grammar): bool
    {
        $next = $stream->nextWord($last + 1);
        if ($next === null || \in_array($stream->tokens[$next]->kind, self::CLOSING, true)) {
            return true;
        }

        return $grammar->forms->longest($stream, $next, $grammar->keys('direction')) !== null;
    }

    /**
     * **Who decides the order** (one-piece E4/5.1.24, schema 1.9): « in any order **of the owner's choosing** » — a
     * form of the owner `owners` printed right after the order, the owner of the cards, as 3.1.7 has it unless stated
     * otherwise, here printed (`ZoneRef.orderBy`). Any other owner after an order is not read here.
     */
    private function chooser(TokenStream $stream, int $last, SelectorGrammar $grammar): ?FormMatch
    {
        $next = $stream->nextWord($last + 1);
        $match = $next === null ? null : $grammar->forms->longest($stream, $next, $grammar->keys('owner'));

        return $match !== null && SelectorGrammar::id($match) === self::OWNERS ? $match : null;
    }

    /**
     * Two owners joined by the coordinator (`your or your opponent's Life cards`): the zone of either player, which a
     * Duel's two players exhaust — no owner, as the definite article (E4/2.3.1). Where the zone resumes, or null.
     */
    private function either(TokenStream $stream, int $at, SelectorGrammar $grammar): ?int
    {
        $owner = $stream->nextWord($at + 1);
        $coordinator = $grammar->coordinator;
        if ($coordinator === null || $owner === null || $stream->tokens[$at]->folded !== $coordinator) {
            return null;
        }
        $second = $grammar->forms->longest($stream, $owner, $grammar->keys('owner'));

        return $second === null ? null : $stream->nextWord($second->last + 1);
    }
}
