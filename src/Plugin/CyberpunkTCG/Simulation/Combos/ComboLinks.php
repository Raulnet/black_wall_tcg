<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\Combos;

/**
 * What links the cards of a chain (cyberpunk E17/2.8, `document/engine/combos.md#lien`): with its cards, what names it. A
 * combo of a former format has none, and is named by its cards alone.
 *
 * @phpstan-type Link array{from: int, to: int, form: string}
 */
final class ComboLinks
{
    /** The closed list of forms, in the order of a row. */
    public const array FORMS = ['equipped', 'played', 'targeted', 'triggered'];

    /**
     * The links as ONE text, in their order: `1>0:equipped 2>1:triggered`, each `from` and `to` being a rank of the cards.
     *
     * @param list<Link> $links
     */
    public static function of(array $links): string
    {
        return implode(' ', array_map(self::one(...), $links));
    }

    /** @param Link $link */
    public static function one(array $link): string
    {
        return \sprintf('%d>%d:%s', $link['from'], $link['to'], $link['form']);
    }

    /**
     * Where a link comes in its row: the later of its two cards, the other, its form, then the one that acts.
     *
     * @param Link $link
     *
     * @return list<int>
     */
    public static function order(array $link): array
    {
        return [
            max($link['from'], $link['to']),
            min($link['from'], $link['to']),
            (int) array_search($link['form'], self::FORMS, true),
            $link['from'],
        ];
    }

    /**
     * @param list<Link> $links in any order
     *
     * @return list<Link> in the order of a row
     */
    public static function sorted(array $links): array
    {
        usort($links, static fn (array $one, array $other): int => self::order($one) <=> self::order($other));

        return $links;
    }

    /**
     * What names a row: its cards, and its links when it has some.
     *
     * @param array<string, mixed> $row
     */
    public static function name(array $row): string
    {
        return ComboKey::of($row['cards']).(isset($row['links']) ? ' | '.self::of($row['links']) : '');
    }

    /**
     * The row a start becomes with one of its branches: its cards then the one that follows, its links then the ones that
     * touch it.
     *
     * @param array<string, mixed> $start  its cards and its links
     * @param array<string, mixed> $branch its card and its links
     *
     * @return array<string, mixed> its cards and its links
     */
    public static function longer(array $start, array $branch): array
    {
        return [
            'cards' => [...$start['cards'], $branch['card']],
            'links' => [...$start['links'], ...$branch['links']],
        ];
    }

    /**
     * The start of a row: its cards without the last one, and the links that do not touch it.
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed> its cards, and its links when the row has some
     */
    public static function start(array $row): array
    {
        $last = \count($row['cards']) - 1;
        $start = ['cards' => \array_slice($row['cards'], 0, $last)];
        if (isset($row['links'])) {
            $start['links'] = array_values(array_filter(
                $row['links'],
                static fn (array $link): bool => $last !== max($link['from'], $link['to']),
            ));
        }

        return $start;
    }

    /**
     * The links of a row that touch its last card: what {@see start()} leaves out.
     *
     * @param array<string, mixed> $row its cards and its links
     *
     * @return list<Link>
     */
    public static function ofLast(array $row): array
    {
        $last = \count($row['cards']) - 1;

        return array_values(array_filter(
            $row['links'],
            static fn (array $link): bool => $last === max($link['from'], $link['to']),
        ));
    }
}
