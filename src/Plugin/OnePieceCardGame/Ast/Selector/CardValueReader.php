<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Selector;

/**
 * **A value read on OTHER cards** (one-piece E4/2.3.2, ⚖️ E4-18): the `CardValue` of `CardAst.schema.json` 1.2, whose
 * `of` is a selector of its own, read where the filter's form ends — « other than your [Kurozumi Semimaru] » (the
 * cards excluded, when the exclusion has an owner), « a different color than the returned Character » (the colour of
 * the cards `of` designates).
 *
 * The group is read by a reader of its own on the same tokens, and named after the group that holds it
 * (`t0.i0.target.of`, then `.of2`…). Only a SELECTION is a value: a zone, a determiner, a count or nothing is not, and
 * the filter stays as it was read without it. A `source` or `destination` zone the inner group would take (`from your
 * hand`) is left to the outer group, which reads it after the filter.
 */
final readonly class CardValueReader
{
    /**
     * The `CardValue` of the group at `$at`, and its last token; null when no selection opens there, or when the
     * holder has no identifier to name it after (a filter read alone).
     *
     * @return array{value: array{of: array<string, mixed>}, last: int}|null
     */
    public static function read(
        TokenStream $stream,
        ?int $at,
        SelectorGrammar $grammar,
        ?SelectorDraft $holder,
    ): ?array {
        if ($at === null || $holder === null || $holder->id === null) {
            return null;
        }
        $id = $holder->id . '.of' . ($holder->values === 0 ? '' : (string) ($holder->values + 1));
        $reader = new SelectorReader($stream, $grammar, new FilterReader(), new ZoneReader());
        $read = $reader->read($at, $id, 'text');
        if ($read->reading !== SelectorReading::Selection || $read->node === null) {
            return null;
        }
        ++$holder->values;
        $end = $read->node['source']['end'];
        $last = $at;
        for ($index = $at; $index < $stream->count(); ++$index) {
            if ($stream->tokens[$index]->end === $end) {
                $last = $index;
            }
        }

        return ['value' => ['of' => $read->node], 'last' => $last];
    }
}
