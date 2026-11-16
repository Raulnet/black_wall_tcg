<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Selector;

/**
 * **An alternative between two characteristics of one group** (one-piece E4/2.3.2, ⚖️ E4-16): the `FilterAny` of
 * `CardAst.schema.json` 1.2 — `any`, the filters (at least two), `resolved` when each of them is, and the `source`
 * that spans them, the coordinator included. Two values of ONE characteristic stay a `ReferenceAlternatives`
 * (`{A} or {B} type`, `[A] or [B]`), read by the filter's own form.
 */
final class FilterAlternative
{
    /** The category a card name may share an alternative with (`[Megalo] or {Neptunian} type cards`). */
    public const ANY_CARD = 'card';

    /**
     * The alternative of a filter (or of an alternative already read, extended) and the next one.
     *
     * @param array<string, mixed> $kept
     * @param array<string, mixed> $added
     *
     * @return array{any: list<array<string, mixed>>, resolved: bool, source: array{text: string, start: int,
     *     end: int}}
     */
    public static function of(array $kept, array $added, TokenStream $stream): array
    {
        $any = self::isAny($kept) ? [...$kept['any'], $added] : [$kept, $added];
        $resolved = array_reduce(
            $any,
            static fn (bool $all, array $filter): bool => $all && $filter['resolved'] === true,
            true,
        );

        return [
            'any' => array_values($any),
            'resolved' => $resolved,
            'source' => $stream->between((int) $any[0]['source']['start'], (int) $added['source']['end']),
        ];
    }

    /** @param array<string, mixed> $filter */
    public static function isAny(array $filter): bool
    {
        return \is_array($filter['any'] ?? null) && !\array_key_exists('filter', $filter);
    }

    /**
     * Whether an alternative among the filters holds a card name: the category printed after it describes the other
     * branch only (`[Portgas.D.Ace] or red Event` — Ace is no Event), unless it is any card at all.
     *
     * @param list<array<string, mixed>> $filters
     */
    public static function names(array $filters): bool
    {
        foreach ($filters as $filter) {
            if (self::isAny($filter) && \in_array('name', array_column($filter['any'], 'filter'), true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The alternative made unresolved (and its group with it), when the category does not describe every branch.
     *
     * @param list<array<string, mixed>> $filters
     *
     * @return list<array<string, mixed>>
     */
    public static function unresolved(array $filters): array
    {
        return array_map(
            static fn (array $filter): array => self::isAny($filter) ? ['resolved' => false] + $filter : $filter,
            $filters,
        );
    }
}
