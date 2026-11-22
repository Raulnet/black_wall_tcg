<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Selector;

/**
 * **A filter compared to a COUNT** (one-piece E4/5.1.8, `document/ast/selector.md#compte`): « Characters **with a
 * cost equal to or less than the number of your opponent's Life cards** » — the filter's value is the `Count` of
 * `CardAst.schema.json` 1.2 (1.3.6), whose `counted` is a selector of its own, read where the comparator and the
 * marker of a count (`values:count`) end; `divisor` and `multiplier` 1, as the schema says of « equal to the number
 * of … ».
 *
 * The guard against a reading too broad: only a SELECTION is counted, one that names a category, carries no quantity
 * and is read whole (`resolved`) — « the total of **your and your opponent's** Life cards » (a sum over two players,
 * the `combined_total` family) opens no such group and is not read, nor is a comparator followed by anything but a
 * count. A `source` zone the inner group would take (`from your hand`) is left to the outer group, as for a
 * {@see CardValueReader}.
 */
final readonly class CountValueReader
{
    /** The `values` entry whose forms open a count (`the number of`). */
    private const COUNT = 'count';
    /** The comparator whose form prints two bounds: never before a count. */
    private const BETWEEN = 'between';
    /** The owners that are a player: whose cards a count printed after them counts. */
    private const PLAYERS = ['your', 'opponents'];
    /** The key of the definite, which opens every count form but the one a player is printed before. */
    private const DEFINITE = 'selector:definite';

    /**
     * The comparator at `$at`, the `Count` it compares to, and its last token; null when no count follows a
     * comparator there.
     *
     * @return array{comparator: string, value: array<string, mixed>, last: int}|null
     */
    public static function read(TokenStream $stream, ?int $at, SelectorGrammar $grammar, string $id): ?array
    {
        $comparator = $at === null ? null : $grammar->forms->longest($stream, $at, $grammar->keys('comparator'));
        if ($comparator === null || $comparator->entry->id === self::BETWEEN) {
            return null;
        }
        $from = $stream->nextWord($comparator->last + 1);
        $owner = $from === null ? null : self::owner($stream, $from, $grammar);
        $opens = $owner === null ? $from : $stream->nextWord($owner->last + 1);
        $marker = $opens === null ? null : $grammar->forms->value($stream, $opens, self::COUNT);
        $group = $marker === null ? null : $stream->nextWord($marker + 1);
        if ($from === null || $group === null
            || ($owner === null) !== ($grammar->forms->longest($stream, $from, [self::DEFINITE]) !== null)) {
            return null;
        }
        $both = self::bothOwners($stream, $group, $grammar);
        $group = $both === null ? $group : $both[1];
        $read = (new SelectorReader($stream, $grammar, new FilterReader(), new ZoneReader()))->read($group, $id, 'text');
        $node = $read->node;
        if ($read->reading !== SelectorReading::Selection || $node === null || $node['categories'] === []
            || $node['resolved'] !== true || $node['quantity'] !== null
            || ($owner !== null && $node['owner'] !== null)) {
            return null;
        }
        if ($owner !== null) {
            $node = ParsedSelector::ordered([...$node, 'owner' => $owner->entry->id]);
        }
        $last = $group;
        for ($index = $group; $index < $stream->count(); ++$index) {
            if ($stream->tokens[$index]->end === $node['source']['end']) {
                $last = $index;
            }
        }
        $count = ['counted' => $node, 'divisor' => 1, 'multiplier' => 1, 'source' => $stream->source($from, $last)];
        if ($both !== null) {
            $count = self::added($count, $both[0], $stream, $id);
        }

        return ['comparator' => $comparator->entry->id, 'value' => $count, 'last' => $last];
    }

    /**
     * **Two players' cards counted together** (one-piece E4/5.1.24, schema 1.9): « the total of **your and your
     * opponent's** Life cards » — two owners joined by the conjunction before the counted group. The first owner and
     * where the second opens (the group is read from there); `null` otherwise.
     *
     * @return array{FormMatch, int}|null
     */
    private static function bothOwners(TokenStream $stream, int $at, SelectorGrammar $grammar): ?array
    {
        $first = self::owner($stream, $at, $grammar);
        $and = $first === null ? null : $stream->nextWord($first->last + 1);
        $joined = $and !== null && $grammar->conjunction !== null
            && $stream->tokens[$and]->folded === $grammar->conjunction;
        $second = $joined ? $stream->nextWord($and + 1) : null;

        return $first === null || $second === null || self::owner($stream, $second, $grammar) === null
            ? null : [$first, $second];
    }

    /**
     * The count of the first owner's cards with the second's ADDED (`Count.plus`, schema 1.9): `counted` the group
     * under the first owner, its source the whole coordination; `plus` the group as printed, under the second.
     *
     * @param array<string, mixed> $count
     *
     * @return array<string, mixed>
     */
    private static function added(array $count, FormMatch $first, TokenStream $stream, string $id): array
    {
        $printed = $count['counted'];
        $plus = ParsedSelector::ordered([...$printed, 'id' => "{$id}.plus0"]);
        $counted = ParsedSelector::ordered([...$printed, 'owner' => $first->entry->id,
            'source' => $stream->between($stream->tokens[$first->first]->start, (int) $printed['source']['end'])]);

        return [...$count, 'counted' => $counted, 'plus' => [$plus]];
    }

    /**
     * A PLAYER printed before the marker of a count (E4/5.1.11): « equal to or less than **your** number of Life
     * cards » — whose cards are counted, the owner of the counted group. Only a player (`your`, `your opponent's`),
     * never the definite that opens « the number of ».
     */
    private static function owner(TokenStream $stream, int $at, SelectorGrammar $grammar): ?FormMatch
    {
        $owner = $grammar->forms->longest($stream, $at, $grammar->keys('owner'));

        return $owner !== null && \in_array($owner->entry->id, self::PLAYERS, true) ? $owner : null;
    }
}
