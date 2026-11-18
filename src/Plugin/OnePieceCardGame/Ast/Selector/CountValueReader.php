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
        $marker = $from === null ? null : $grammar->forms->value($stream, $from, self::COUNT);
        $group = $marker === null ? null : $stream->nextWord($marker + 1);
        if ($from === null || $group === null) {
            return null;
        }
        $read = (new SelectorReader($stream, $grammar, new FilterReader(), new ZoneReader()))->read($group, $id, 'text');
        $node = $read->node;
        if ($read->reading !== SelectorReading::Selection || $node === null || $node['categories'] === []
            || $node['resolved'] !== true || $node['quantity'] !== null) {
            return null;
        }
        $last = $group;
        for ($index = $group; $index < $stream->count(); ++$index) {
            if ($stream->tokens[$index]->end === $node['source']['end']) {
                $last = $index;
            }
        }
        $count = ['counted' => $node, 'divisor' => 1, 'multiplier' => 1, 'source' => $stream->source($from, $last)];

        return ['comparator' => $comparator->entry->id, 'value' => $count, 'last' => $last];
    }
}
