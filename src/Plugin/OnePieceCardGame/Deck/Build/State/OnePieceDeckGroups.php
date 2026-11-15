<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build\State;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;

/**
 * The deck's lines grouped by category, in the order of {@see OnePieceCardCategory} — one-piece E2/3.5, design spec
 * §4. Pure.
 *
 * The three categories a deck is made of (5.1.2.1) always have their group, empty or not; a Leader or a DON!! card
 * placed in the deck gets its own group only when there is one, in the enum's order — the checklist says it fails.
 * Inside a group: by cost (none last), then by card number.
 */
final class OnePieceDeckGroups
{
    private const ALWAYS = [OnePieceCardCategory::Character, OnePieceCardCategory::Event, OnePieceCardCategory::Stage];

    private const LABELS = [
        'leader' => 'Leaders',
        'personnage' => 'Characters',
        'evenement' => 'Events',
        'lieu' => 'Stages',
        'don' => 'DON!!',
    ];

    /**
     * @param list<OnePieceDeckLine> $lines
     *
     * @return list<array{category: OnePieceCardCategory, label: string, lines: list<OnePieceDeckLine>}>
     */
    public static function of(array $lines): array
    {
        $groups = [];
        foreach (OnePieceCardCategory::cases() as $category) {
            $held = array_values(array_filter(
                $lines,
                static fn (OnePieceDeckLine $line): bool => $line->entry->category === $category,
            ));
            if ($held === [] && !\in_array($category, self::ALWAYS, true)) {
                continue;
            }
            usort($held, self::order(...));
            $groups[] = ['category' => $category, 'label' => self::LABELS[$category->value], 'lines' => $held];
        }

        return $groups;
    }

    /**
     * The lines of every group, in the panel's order.
     *
     * @param list<array{category: OnePieceCardCategory, label: string, lines: list<OnePieceDeckLine>}> $groups
     *
     * @return list<OnePieceDeckLine>
     */
    public static function flatten(array $groups): array
    {
        return array_merge([], ...array_column($groups, 'lines'));
    }

    private static function order(OnePieceDeckLine $a, OnePieceDeckLine $b): int
    {
        return [$a->entry->cost ?? \PHP_INT_MAX, $a->entry->number]
            <=> [$b->entry->cost ?? \PHP_INT_MAX, $b->entry->number];
    }
}
