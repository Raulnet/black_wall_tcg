<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Run;

use App\Plugin\OnePieceCardGame\Game\Coverage\DeckCopies;
use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * The pairs of the measurement protocol of the Draft (fiches 4.2, 5.1): every pair of the real lists of
 * `Resources/Decks/`, in the order of their names, and the two demonstration lists together.
 */
#[Draft]
final readonly class ProtocolPairs
{
    /** @return list<array{0: string, 1: string}> */
    public static function of(DeckLists $lists): array
    {
        $real = array_values(array_filter($lists->names(), static fn (string $name): bool
            => DeckCopies::REAL === DeckCopies::group($name)));
        $demo = array_values(array_diff($lists->names(), $real));
        $pairs = [];
        foreach ($real as $index => $first) {
            foreach (array_slice($real, $index + 1) as $second) {
                $pairs[] = [$first, $second];
            }
        }

        return 2 === count($demo) ? [...$pairs, [$demo[0], $demo[1]]] : $pairs;
    }
}
