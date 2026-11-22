<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Selector;

/**
 * **What the cards CHOSEN have different from one another** (one-piece E4/5.1.24, schema 1.9, ADR 0281;
 * `document/ast/selector.md#distinct`): « Play up to 4 {GERMA 66} type Character cards **with different card names** »
 * — no two cards chosen carry the same card name (2.1). A form of an entry of `values.json` of `kind` `distinct`
 * (`values:card_name`) read among the complements of a group, as a filter the reader marks; the group sets it apart as
 * `Selector.distinct`, a constraint on the set chosen (8.4.4) like `Selector.total`, not a characteristic of each card.
 *
 * In a COUNT (« for each of your Characters with a different card name », schema 1.7) the same form says what the
 * count makes distinct: the value reader moves it to `Count.distinct` (`ValueReader`). Two marks in one group keep the
 * text unread (`_unparsed`), the group unresolved.
 */
final class SelectionDistinct
{
    /** The transient key a form of a `distinct` value carries until the group takes it out. */
    public const MARK = '_distinct';

    /** Takes the marked form out of the draft: the `DistinctId` it names, or `null` (none, or kept unread). */
    public static function take(SelectorDraft $draft): ?string
    {
        $marked = array_filter($draft->filters, static fn (array $filter): bool => isset($filter[self::MARK]));
        if ($marked === []) {
            return null;
        }
        $draft->filters = array_values(array_diff_key($draft->filters, $marked));
        if (\count($marked) !== 1) {
            foreach ($marked as $filter) {
                $draft->skipped[] = $filter['source'];
            }
            $draft->resolved = false;

            return null;
        }

        return (string) array_values($marked)[0][self::MARK];
    }
}
