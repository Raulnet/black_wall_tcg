<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * Where each card of a state is, and what the difference of two states says (one-piece E5/4.6).
 *
 * <a id="places"></a>
 * **A place is `{seat, zone}`**: the seat whose zone holds the card and the zone's own name (`ZoneKind`), or `outside`
 * for a card that belongs to no zone while its `[Déclenchement]` is activated (10.1.5.3, `resolution.outside`) — its
 * seat is its owner's, read in its identity (`s1-c07`).
 *
 * <a id="face-cachee"></a>
 * **`faceDown`** says the card lands face down to BOTH players: in a deck (3.2.2), or in a Life area unless placed face
 * up (3.10.2, 3.10.2.1). A card of a hand is not face down — its owner sees it —; the other seat receives it
 * `hidden` (`StepNames`).
 */
final class StepPlaces
{
    public const string OUTSIDE = 'outside';

    /** @var \WeakMap<GameState, array<string, array{seat: int, zone: string}>>|null */
    private static ?\WeakMap $places = null;

    /** @return array<string, array{seat: int, zone: string}> identity => its place, by seat, zone, then place */
    public static function of(GameState $state): array
    {
        self::$places ??= new \WeakMap();
        if (!isset(self::$places[$state])) {
            $places = [];
            foreach ($state->seats as $seat) {
                foreach (ZoneKind::cardZones() as $kind) {
                    foreach ($seat->zone($kind)->cards as $card) {
                        $places[$card->id] = ['seat' => $seat->seat, 'zone' => $kind->value];
                    }
                }
            }
            foreach ($state->resolution->outside as $card) {
                $places[$card->id] = ['seat' => self::owner($card->id), 'zone' => self::OUTSIDE];
            }
            self::$places[$state] = $places;
        }

        return self::$places[$state];
    }

    /** [Above](#face-cachee) — whether `$id` lies face down to both players in `$state`. */
    public static function faceDown(GameState $state, string $id): bool
    {
        $place = self::of($state)[$id] ?? null;
        if (null === $place) {
            return false;
        }
        if (ZoneKind::Deck->value === $place['zone']) {
            return true;
        }
        if (ZoneKind::Life->value !== $place['zone']) {
            return false;
        }
        $life = $state->seat($place['seat'])->zone(ZoneKind::Life)->cards;
        $card = current(array_filter($life, static fn (CardInstance $one): bool => $one->id === $id));

        return false === $card || !$card->faceUp;
    }

    /**
     * The card moves the difference of two states gives: every card whose place is not the same, in the order of
     * `$after`. A card that left a zone and came back to it within the step is not seen — the fact says it, never
     * the difference.
     *
     * @return list<StepMove>
     */
    public static function difference(GameState $before, GameState $after): array
    {
        $was = self::of($before);
        $moves = [];
        foreach (self::of($after) as $id => $place) {
            $old = $was[$id] ?? null;
            if (null !== $old && $old !== $place) {
                $moves[] = StepMove::card($id, $old, $place, self::faceDown($after, $id), $before, $after);
            }
        }

        return $moves;
    }

    private static function owner(string $id): int
    {
        return str_starts_with($id, 's1-') ? 1 : 0;
    }
}
