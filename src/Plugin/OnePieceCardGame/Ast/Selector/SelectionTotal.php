<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Selector;

/**
 * **A SUM over the selection** (one-piece E4/5.1.5, schema 1.8, ADR 0227; `document/ast/selector.md#total`): « K.O. up
 * to 2 of your opponent's Characters with a total power of 4000 or less » — the characteristic of the form (`power`,
 * `cost`), added up over the cards CHOSEN, compared to the number; not a characteristic each card must have. No rule
 * defines a total; 8.4.4 (the choice during resolution) and 8.4.4.1 (the number to choose) say what is chosen, the
 * total bounds the set chosen. A form of the lexicon marked `total` (lexicon 1.11) reads it, as a filter the reader
 * marks; the group sets it apart as `Selector.total` — `{characteristic, comparator, value, source}`.
 *
 * **A quantity printed is kept** (« up to 2 of … »). With none — a bare plural, « K.O. your opponent's Characters
 * with a total cost of 4 or less » (`OP17-119`) — the player CHOOSES the cards (ADR 0229): the quantity `chosen`,
 * implicit, no number; whether he may choose none is not said (a question recorded in the task). Any other group
 * without a quantity, or two sums in one group, keeps the text unread (`_unparsed`), the group unresolved.
 */
final class SelectionTotal
{
    /** The transient key a filter read from a `total` form carries until the group takes it out. */
    public const MARK = '_total';

    /** `selector.json` 1.5 (ADR 0229): the cards the player chooses, with no number printed. */
    private const CHOSEN = 'chosen';

    /**
     * Takes the marked filter out of the draft: the `Selector.total` it is, or `null` (none, or kept unread).
     *
     * @return array{characteristic: mixed, comparator: mixed, value: mixed, source: mixed}|null
     */
    public static function take(SelectorDraft $draft): ?array
    {
        $marked = array_filter($draft->filters, static fn (array $filter): bool => isset($filter[self::MARK]));
        if ($marked === []) {
            return null;
        }
        $draft->filters = array_values(array_diff_key($draft->filters, $marked));
        if ($draft->quantity === null && $draft->plural && \count($marked) === 1) {
            // ADR 0229: a bare plural under a sum is a CHOICE of the player — no number printed, none written.
            $draft->quantity = ['quantity' => self::CHOSEN, 'value' => null, 'comparator' => null, 'implicit' => true,
                'source' => null];
        }
        if (\count($marked) !== 1 || $draft->quantity === null) {
            foreach ($marked as $filter) {
                $draft->skipped[] = $filter['source'];
            }
            $draft->resolved = false;

            return null;
        }
        $filter = array_values($marked)[0];
        $draft->resolved = $draft->resolved && $filter['resolved'] === true;

        return ['characteristic' => $filter['filter'], 'comparator' => $filter['comparator'],
            'value' => $filter['value'], 'source' => $filter['source']];
    }
}
