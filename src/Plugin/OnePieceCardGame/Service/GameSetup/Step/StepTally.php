<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * What a list of moves says of the DON!! and of the orientation of the cards, checked against the state it must end in
 * (one-piece E5/4.8) — the half of `StepMoves::covers()` that the card places do not see.
 *
 * <a id="don"></a>
 * **A DON!! has no identity served**: they are interchangeable (3.9.2), a `don` move carries a count. Its places are
 * `don_deck`, `active`, `rested` and `given` — the last with the card that holds it. The check counts, per seat, the
 * DON!! of each place in the state before, applies every `don` move, and compares with the state after.
 *
 * <a id="orientation"></a>
 * **The orientation** of every card of a Leader, Character or Stage area in both states is the one before, set active
 * by a `ready` move; it must be the one after. A card that entered or left those areas is the card places' business.
 */
final class StepTally
{
    private const array FIELD = [ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage];

    /** The place a DON!! in `$state` is served at — the DON!! deck under its zone's name. */
    public static function place(DonState $state): string
    {
        return DonState::Deck === $state ? ZoneKind::DonDeck->value : $state->value;
    }

    /** @param list<StepMove> $moves */
    public static function covers(GameState $before, GameState $after, array $moves): bool
    {
        [$dons, $orientations] = [self::dons($before), self::orientations($before)];
        foreach ($moves as $move) {
            $fields = $move->fields;
            if (StepMoveKind::Don === $move->kind) {
                $seat = (int) $fields['seat'];
                $count = (int) $fields['count'];
                $from = self::key((string) $fields['from'], $fields['card']);
                $to = self::key((string) $fields['to'], $fields['card']);
                $dons[$seat][$from] = ($dons[$seat][$from] ?? 0) - $count;
                $dons[$seat][$to] = ($dons[$seat][$to] ?? 0) + $count;
            }
            if (StepMoveKind::Ready === $move->kind && is_array($fields['cards'])) {
                foreach ($fields['cards'] as $id) {
                    $orientations[(string) $id] = 'active';
                }
            }
        }
        $now = self::orientations($after);

        return self::same($dons, self::dons($after))
            && [] === array_diff_assoc(array_intersect_key($orientations, $now), $now);
    }

    /**
     * @param array<int, array<string, int>> $one
     * @param array<int, array<string, int>> $other
     */
    private static function same(array $one, array $other): bool
    {
        foreach ([0, 1] as $seat) {
            $a = array_filter($one[$seat] ?? []);
            $b = array_filter($other[$seat] ?? []);
            ksort($a);
            ksort($b);
            if ($a !== $b) {
                return false;
            }
        }

        return true;
    }

    /** @return array<int, array<string, int>> per seat, the count of DON!! of each place */
    private static function dons(GameState $state): array
    {
        $counts = [];
        foreach ($state->seats as $seat) {
            $counts[$seat->seat] = [];
            foreach ($seat->dons as $don) {
                $key = self::key(self::place($don->state), $don->holder);
                $counts[$seat->seat][$key] = ($counts[$seat->seat][$key] ?? 0) + 1;
            }
        }

        return $counts;
    }

    private static function key(string $place, mixed $card): string
    {
        return DonState::Given->value === $place ? $place . ':' . (is_string($card) ? $card : '') : $place;
    }

    /** @return array<string, string> the orientation of every card of a Leader, Character or Stage area */
    private static function orientations(GameState $state): array
    {
        $orientations = [];
        foreach ($state->seats as $seat) {
            foreach (self::FIELD as $kind) {
                foreach ($seat->zone($kind)->cards as $card) {
                    $orientations[$card->id] = (string) $card->orientation?->value;
                }
            }
        }

        return $orientations;
    }
}
