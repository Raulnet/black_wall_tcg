<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * What the ORDER of a deck or a Life says between two states (one-piece E5/4.20) — index 0 is the top (`CardZone`).
 *
 * <a id="bloc"></a>
 * **The cards placed in it form a block on top or at the bottom** (« place … at the top or bottom of your deck », 3.2.2,
 * 3.10.2): the order after is a top block, then the cards that stayed in their order, then a bottom block. The
 * smallest such reading is kept, the bottom first when two are as small — a single card placed in an empty zone is said
 * placed at the bottom, the form the cards print most. Each card of a block is placed `top` or `bottom`: one that
 * arrived from another zone, or — in a deck only — one that stayed in the deck but was set back on top or at the
 * bottom (« place the rest at the bottom of your deck in any order », 5.1.7 of the design). A Life whose cards that
 * stayed change order is not read (the 5.4.6 of the design).
 *
 * <a id="melange"></a>
 * **A shuffled deck** (3.2.4, `Resolve/Shuffles`) is read by the change of the relative order of the cards that stayed
 * in it, when the game's draw counter moved (`GameState::$draws`): the cards placed in it before then have no position.
 */
final class ZoneOrder
{
    /**
     * [Above](#bloc) — the position of each card placed in the zone, by identity, in the order after; null when the
     * order after is no such reading.
     *
     * <a id="set-back"></a>
     * `$setBack`, when given, says which card that stayed in the zone may be one set back (one-piece E5/5.5): a reading
     * that sets back another is skipped — in a deck of six, four cards looked at set at the bottom are also two others
     * set on top, the smaller reading, which the effect did not do.
     *
     * @param (callable(string): bool)|null $setBack
     *
     * @return array<string, string>|null
     */
    public static function placed(
        GameState $before,
        GameState $after,
        int $seat,
        ZoneKind $zone,
        ?callable $setBack = null,
    ): ?array {
        [$was, $is] = [self::ids($before, $seat, $zone), self::ids($after, $seat, $zone)];
        $stayed = array_values(array_intersect($was, $is));
        $count = count($is);
        for ($size = 0; $size <= $count; ++$size) {
            for ($top = 0; $top <= $size; ++$top) {
                $middle = array_slice($is, $top, $count - $size);
                $kept = array_values(array_intersect($stayed, $middle));
                if ($kept !== $middle || (ZoneKind::Life === $zone && count($kept) !== count($stayed))) {
                    continue;
                }
                $positions = self::positions($is, $top, $size - $top);
                if (null === $setBack || self::allowed($positions, $stayed, $setBack)) {
                    return $positions;
                }
            }
        }

        return null;
    }

    /** [Above](#melange) — whether the cards that stayed in `$seat`'s deck changed their relative order. */
    public static function reordered(GameState $before, GameState $after, int $seat): bool
    {
        [$was, $is] = [self::ids($before, $seat, ZoneKind::Deck), self::ids($after, $seat, ZoneKind::Deck)];

        return array_values(array_intersect($was, $is)) !== array_values(array_intersect($is, $was));
    }

    /**
     * @param list<string> $is
     *
     * @return array<string, string> the `$top` first cards of `$is` placed `top`, the `$bottom` last `bottom`
     */
    private static function positions(array $is, int $top, int $bottom): array
    {
        $positions = [];
        foreach (array_slice($is, 0, $top) as $id) {
            $positions[$id] = 'top';
        }
        foreach (array_slice($is, count($is) - $bottom) as $id) {
            $positions[$id] = 'bottom';
        }

        return $positions;
    }

    /**
     * @param array<string, string>   $positions
     * @param list<string>            $stayed
     * @param callable(string): bool $setBack
     */
    private static function allowed(array $positions, array $stayed, callable $setBack): bool
    {
        foreach (array_keys($positions) as $id) {
            if (in_array($id, $stayed, true) && !$setBack($id)) {
                return false;
            }
        }

        return true;
    }

    /** @return list<string> */
    private static function ids(GameState $state, int $seat, ZoneKind $zone): array
    {
        return array_map(static fn (CardInstance $card): string => $card->id, $state->seat($seat)->zone($zone)->cards);
    }
}
