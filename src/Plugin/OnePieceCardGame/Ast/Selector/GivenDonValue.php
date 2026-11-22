<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Selector;

/**
 * **A filter compared to the DON!! cards GIVEN to a card** (one-piece E4/5.1.28, schema 1.9 `CardValue.characteristic`
 * of `given_don`, ADR 0274; 6.5.5.1, `document/ast/selector.md#don-donnees-a`): « If the chosen Character has **a cost
 * equal to the number of DON!! cards given to it** » (`OP15-031`) — after the comparator and the marker of a count
 * (`values:count`), a group of DON!! cards and nothing else, the card state `given`, the destination and a group read
 * as a selection: the filter's value is the `given_don` of the cards that group designates, all the DON!! cards they
 * carry (ADR 0274), never a count of DON!! cards on a field. Its group is named `{holder}.of`, as a
 * {@see CardValueReader} names its own; an anaphora in it (« it ») is the caller's to resolve.
 *
 * `null` when that is not what follows the comparator, and the {@see CountValueReader} reads it if it can.
 */
final readonly class GivenDonValue
{
    private const COUNT = 'count';
    private const BETWEEN = 'between';
    private const DON = 'don_card';
    private const GIVEN = 'given';
    private const DESTINATION = 'destination';
    private const GIVEN_DON = 'given_don';

    /**
     * The comparator at `$at`, the `CardValue` it compares to, and its last token.
     *
     * @return array{comparator: string, value: array<string, mixed>, last: int}|null
     */
    public static function read(TokenStream $stream, ?int $at, SelectorGrammar $grammar, string $id): ?array
    {
        $comparator = $at === null ? null : $grammar->forms->longest($stream, $at, $grammar->keys('comparator'));
        $from = $comparator === null || $comparator->entry->id === self::BETWEEN ? null
            : $stream->nextWord($comparator->last + 1);
        $marker = $from === null ? null : $grammar->forms->value($stream, $from, self::COUNT);
        $don = $marker === null ? null : self::don($stream, $stream->nextWord($marker + 1), $grammar);
        $state = $don === null ? null : self::form($stream, $don + 1, $grammar, 'state', self::GIVEN);
        $to = $state === null ? null : self::form($stream, $state + 1, $grammar, 'direction', self::DESTINATION);
        $group = $to === null ? null : $stream->nextWord($to + 1);
        if ($comparator === null || $group === null) {
            return null;
        }
        $read = (new SelectorReader($stream, $grammar, new FilterReader(), new ZoneReader()))->read($group, $id, 'text');
        $node = $read->node;
        if ($read->reading !== SelectorReading::Selection || $node === null || $read->zone !== null) {
            return null;
        }

        return ['comparator' => $comparator->entry->id, 'value' => ['of' => $node, 'characteristic' => self::GIVEN_DON],
            'last' => self::lastOf($stream, $group, (int) $node['source']['end'])];
    }

    /** The last token of a group of DON!! cards and nothing else at `$at`; `null` otherwise. */
    private static function don(TokenStream $stream, ?int $at, SelectorGrammar $grammar): ?int
    {
        if ($at === null) {
            return null;
        }
        $node = (new SelectorReader($stream, $grammar, new FilterReader(), new ZoneReader()))->read($at, 'don', 'text')
            ->node;

        return $node === null || $node['categories'] !== [self::DON] || $node['filters'] !== []
            || $node['owner'] !== null || $node['quantity'] !== null || $node['resolved'] !== true
            ? null : self::lastOf($stream, $at, (int) $node['source']['end']);
    }

    /** The last token of a form of the entry `$id` of a part, at the word after `$index`; `null` otherwise. */
    private static function form(TokenStream $stream, int $index, SelectorGrammar $grammar, string $part, string $id): ?int
    {
        $at = $stream->nextWord($index);
        $match = $at === null ? null : $grammar->forms->longest($stream, $at, $grammar->keys($part));

        return $match !== null && $match->entry->id === $id ? $match->last : null;
    }

    private static function lastOf(TokenStream $stream, int $from, int $end): int
    {
        $last = $from;
        for ($index = $from; $index < $stream->count(); ++$index) {
            if ($stream->tokens[$index]->end === $end) {
                $last = $index;
            }
        }

        return $last;
    }
}
