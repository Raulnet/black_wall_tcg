<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\CardZone;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * The order of the moves of each step of the setup, written once per kind of step and following the rule
 * (one-piece E5/4.6). Each answers null when the two states are not that step.
 *
 * - **`shuffle_and_designate`** (5.2.1.2, 5.2.1.4): seat 0's deck shuffled, then seat 1's, then the seat drawn.
 * - **`choose_turn_order`** (5.2.1.5): the first player announced.
 * - **`opening_hands`** (5.2.1.6): five draws each, the FIRST player first, each card from the top of the deck.
 * - **`mulligan`** (5.2.1.6.1): `keep` moves nothing; `redraw` returns the hand to the deck card by card, THEN
 *   shuffles, THEN draws five — a card returned then drawn again carries its two moves: the difference of the two
 *   states does not see it, the fact says it.
 * - **`life_and_first_turn`** (5.2.1.7, 5.2.1.8): the Life placed one card at a time from the top of the deck, the
 *   first player's first — the rule orders no seat, the hands' order is kept —, then the first turn and its phase.
 */
final class SetupSteps
{
    /** @return list<StepMove>|null */
    public static function imposed(GameState $before, GameState $after): ?array
    {
        if (0 !== $before->turn || null !== $before->pending) {
            return null;
        }
        if (null === $before->firstPlayer && RequestKind::FirstOrSecond === $after->pending?->kind) {
            return [
                StepMove::plain(StepMoveKind::Shuffle, ['seat' => 0, 'zone' => ZoneKind::Deck->value]),
                StepMove::plain(StepMoveKind::Shuffle, ['seat' => 1, 'zone' => ZoneKind::Deck->value]),
                StepMove::plain(StepMoveKind::Designate, ['seat' => $after->pending->seat]),
            ];
        }
        $first = $before->firstPlayer;
        if (null === $first) {
            return null;
        }
        if (0 === $after->turn && self::emptyHands($before)) {
            return [...self::draws($before, $after, $first), ...self::draws($before, $after, 1 - $first)];
        }

        return 1 === $after->turn ? self::lifeAndFirstTurn($before, $after, $first) : null;
    }

    /** @return list<StepMove>|null */
    public static function fact(GameState $before, GameState $after, StepFact $fact): ?array
    {
        if ('choose_turn_order' === $fact->kind && null !== $after->firstPlayer) {
            return [StepMove::plain(StepMoveKind::TurnOrder, ['first' => $after->firstPlayer])];
        }
        if ('mulligan' !== $fact->kind) {
            return null;
        }

        return 'redraw' === $fact->option ? self::redraw($before, $after, $fact->seat) : [];
    }

    /** @return list<StepMove> */
    private static function redraw(GameState $before, GameState $after, int $index): array
    {
        $seat = $before->seat($index);
        $hand = $seat->zone(ZoneKind::Hand)->cards;
        $returned = $before->withSeat($seat
            ->withZone(new CardZone(ZoneKind::Hand))
            ->withZone(new CardZone(ZoneKind::Deck, [...$seat->zone(ZoneKind::Deck)->cards, ...$hand])));
        $where = ['seat' => $index, 'zone' => ZoneKind::Hand->value];
        $whence = ['seat' => $index, 'zone' => ZoneKind::Deck->value];
        $moves = [];
        foreach ($hand as $card) {
            $moves[] = StepMove::card($card->id, $where, $whence, true, $before, $returned);
        }
        $moves[] = StepMove::plain(StepMoveKind::Shuffle, $whence);

        return [...$moves, ...self::draws($returned, $after, $index)];
    }

    /** @return list<StepMove> the cards of `$index`'s hand in `$after`, drawn from its deck in their order */
    private static function draws(GameState $before, GameState $after, int $index): array
    {
        $where = ['seat' => $index, 'zone' => ZoneKind::Deck->value];
        $whence = ['seat' => $index, 'zone' => ZoneKind::Hand->value];

        return array_map(
            static fn (string $id): StepMove => StepMove::card($id, $where, $whence, false, $before, $after),
            $after->seat($index)->zone(ZoneKind::Hand)->ids(),
        );
    }

    /** @return list<StepMove>|null */
    private static function lifeAndFirstTurn(GameState $before, GameState $after, int $first): ?array
    {
        $moves = [];
        foreach ([$first, 1 - $first] as $index) {
            $count = $after->seat($index)->zone(ZoneKind::Life)->count();
            $where = ['seat' => $index, 'zone' => ZoneKind::Deck->value];
            $whence = ['seat' => $index, 'zone' => ZoneKind::Life->value];
            foreach (array_slice($before->seat($index)->zone(ZoneKind::Deck)->ids(), 0, $count) as $id) {
                $moves[] = StepMove::card($id, $where, $whence, StepPlaces::faceDown($after, $id), $before, $after);
            }
        }
        if (null === $after->activeSeat || null === $after->phase) {
            return null;
        }

        return [
            ...$moves,
            StepMove::plain(StepMoveKind::TurnStart, ['turn' => $after->turn, 'seat' => $after->activeSeat]),
            StepMove::plain(StepMoveKind::Phase, ['phase' => $after->phase->value]),
        ];
    }

    private static function emptyHands(GameState $state): bool
    {
        return 0 === $state->seat(0)->zone(ZoneKind::Hand)->count() && 0 === $state->seat(1)->zone(ZoneKind::Hand)
            ->count();
    }
}
