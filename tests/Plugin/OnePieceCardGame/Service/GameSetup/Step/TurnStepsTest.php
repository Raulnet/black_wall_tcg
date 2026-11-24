<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\State\DonCard;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/4.8 — the start of a turn as a pure function of two states (`TurnSteps`, `StepTally`), on a real game
 * of the Draft played by the stepwise referee: both seats keep their hand and end their Main phase at once, so that
 * every imposed run is one start of turn.
 *
 * A run is cut where the referee steps — the Refresh procedure, then the Draw, then the DON!! —: the moves of the cut
 * ranks, laid end to end, are the moves of the whole run (fiche point 4).
 */
final class TurnStepsTest extends TestCase
{
    private const int SEED = 7;

    public function test_the_first_turn_of_the_first_player_draws_nothing_and_places_one_don(): void
    {
        [$refresh, $main] = self::firstTurn();
        $first = (int) $refresh->firstPlayer;
        $moves = StepMoves::of($refresh, $main, null);

        self::assertFalse($moves->partial);
        self::assertSame([
            ['kind' => 'phase', 'phase' => 'draw'],
            ['kind' => 'no_draw', 'seat' => $first],
            ['kind' => 'phase', 'phase' => 'don'],
            ['kind' => 'don', 'seat' => $first, 'count' => 1, 'from' => 'don_deck', 'to' => 'active', 'card' => null],
            ['kind' => 'phase', 'phase' => 'main'],
        ], $moves->served(new StepNames(null)));
    }

    public function test_a_step_that_chains_the_end_of_a_turn_into_the_next_is_not_partial(): void
    {
        [$end, $main] = self::secondTurn();
        $second = 1 - (int) $end->firstPlayer;
        $top = $end->seat($second)->zone(ZoneKind::Deck)->ids()[0];
        $moves = StepMoves::of($end, $main, null);

        self::assertFalse($moves->partial);
        self::assertSame([
            ['kind' => 'phase', 'phase' => 'end'],
            ['kind' => 'turn_start', 'turn' => 2, 'seat' => $second],
            ['kind' => 'phase', 'phase' => 'refresh'],
            ['kind' => 'phase', 'phase' => 'draw'],
            ['kind' => 'move', 'card' => $top, 'from' => ['seat' => $second, 'zone' => 'deck'],
                'to' => ['seat' => $second, 'zone' => 'hand'], 'faceDown' => false],
            ['kind' => 'phase', 'phase' => 'don'],
            ['kind' => 'don', 'seat' => $second, 'count' => 2, 'from' => 'don_deck', 'to' => 'active', 'card' => null],
            ['kind' => 'phase', 'phase' => 'main'],
        ], $moves->served(new StepNames(null)));

        $other = $moves->served(new StepNames(1 - $second));
        self::assertSame(['card' => sprintf('s%d-hand-05', $second), 'hidden' => true], [
            'card' => $other[4]['card'],
            'hidden' => $other[4]['hidden'] ?? false,
        ]);
        self::assertSame($top, $moves->served(new StepNames($second))[4]['card']);
    }

    /** The third turn: the DON!! the first player left rested stand up, and its two DON!! join them. */
    public function test_the_rested_don_stand_up_in_the_refresh_phase(): void
    {
        [$end, $main] = self::thirdTurn(true);
        $first = (int) $end->firstPlayer;
        $served = StepMoves::of($end, $main, null)->served(new StepNames(null));

        self::assertSame(
            ['kind' => 'don', 'seat' => $first, 'count' => 1, 'from' => 'rested', 'to' => 'active', 'card' => null],
            $served[3],
        );
        self::assertSame(['kind' => 'phase', 'phase' => 'draw'], $served[4]);
    }

    public function test_an_empty_don_deck_places_none(): void
    {
        [$end, $main] = self::thirdTurn(false);
        $first = (int) $end->firstPlayer;
        $seat = $end->seat($first);
        $empty = static fn (GameState $state): GameState => $state->withSeat($state->seat($first)->withDons(array_map(
            static fn (DonCard $don): DonCard => DonState::Deck === $don->state ? $don->withState(DonState::Active) : $don,
            $state->seat($first)->dons,
        )));
        self::assertCount(9, $seat->donsIn(DonState::Deck));
        $moves = StepMoves::of($empty($end), $empty($main), null);

        self::assertFalse($moves->partial);
        $kinds = array_column($moves->served(new StepNames(null)), 'kind');
        self::assertNotContains('don', $kinds);
        self::assertSame(['phase', 'phase'], array_slice($kinds, -2));
    }

    /** The run cut where the referee steps: each part serves what it did, and the parts laid end to end are the run. */
    public function test_a_start_of_turn_cut_in_parts_serves_each_part_in_the_same_order(): void
    {
        [$end, $main] = self::secondTurn();
        $states = [$end];
        $state = $end;
        while (null !== ($step = self::referee()->step($state))) {
            $states[] = $state = $step->state;
        }
        self::assertGreaterThan(2, count($states));
        $parts = [];
        foreach (array_slice($states, 1) as $index => $after) {
            $part = StepMoves::of($states[$index], $after, null);
            if ($states[$index]->phase === $after->phase && $states[$index]->turn === $after->turn) {
                continue; // a procedure inside a phase that moves nothing of the turn
            }
            self::assertFalse($part->partial, sprintf('part %d', $index));
            $parts = [...$parts, ...$part->served(new StepNames(null))];
        }

        self::assertSame(StepMoves::of($end, $main, null)->served(new StepNames(null)), $parts);
    }

    /** The same start of turn with the active seat's deck reversed: the other seat reads the same moves. */
    public function test_what_a_seat_does_not_see_does_not_move_its_moves(): void
    {
        [$end, $main] = self::secondTurn();
        $second = 1 - (int) $end->firstPlayer;
        $data = $end->toArray();
        $data['seats'][$second]['zones']['deck'] = array_reverse($data['seats'][$second]['zones']['deck']);
        $other = GameState::fromArray($data);
        $otherMain = self::playOn($other);

        self::assertSame(
            json_encode(StepMoves::of($end, $main, null)->served(new StepNames(1 - $second))),
            json_encode(StepMoves::of($other, $otherMain, null)->served(new StepNames(1 - $second))),
        );
        self::assertNotSame(
            json_encode(StepMoves::of($end, $main, null)->served(new StepNames($second))),
            json_encode(StepMoves::of($other, $otherMain, null)->served(new StepNames($second))),
        );
    }

    /** @return array{GameState, GameState} the first turn's Refresh phase, and its Main phase */
    private static function firstTurn(): array
    {
        $refresh = self::playOn(SetupGames::origin(self::SEED, 'demonstration-ace-rouge', 'demonstration-luffy-vert-bleu'));
        self::assertSame([1, 'refresh'], [$refresh->turn, $refresh->phase?->value]);

        return [$refresh, self::playOn($refresh)];
    }

    /** @return array{GameState, GameState} the first turn's End phase, and the second turn's Main phase */
    private static function secondTurn(): array
    {
        $end = self::answer(self::firstTurn()[1], 'end_main_phase');

        return [$end, self::playOn($end)];
    }

    /**
     * @param bool $pay whether the first player rests its DON!! during its first turn — set by hand, as a payment would
     *
     * @return array{GameState, GameState} the second turn's End phase, and the third turn's Main phase
     */
    private static function thirdTurn(bool $pay): array
    {
        [, $main] = self::secondTurn();
        $first = (int) $main->firstPlayer;
        if ($pay) {
            $main = $main->withSeat($main->seat($first)->withDons(array_map(
                static fn (DonCard $don): DonCard => DonState::Active === $don->state
                    ? $don->withState(DonState::Rested)
                    : $don,
                $main->seat($first)->dons,
            )));
        }
        $end = self::answer($main, 'end_main_phase');

        return [$end, self::playOn($end)];
    }

    /**
     * Every imposed step and every answer of the setup (`play_first`, `keep_hand`) up to the next Main request — or, from
     * the setup, up to its last step, which reaches the first turn's Refresh phase.
     */
    private static function playOn(GameState $state): GameState
    {
        $referee = self::referee();
        $setup = 0 === $state->turn;
        while (true) {
            $step = $referee->step($state);
            if (null !== $step) {
                $state = $step->state;
                if ($setup && 0 < $state->turn) {
                    return $state;
                }
                continue;
            }
            $pending = $state->pending;
            if (null === $pending || 0 < $state->turn) {
                return $state;
            }
            $offer = $referee->offer(new LiveGame($state));
            $ids = null === $offer ? [] : array_map(static fn ($action): string => $action->id, $offer->actions);
            $state = self::answer($state, in_array('play_first', $ids, true) ? 'play_first' : 'keep_hand');
        }
    }

    private static function answer(GameState $state, string $actionId): GameState
    {
        $seat = $state->pending->seat ?? self::fail('Nothing is asked.');
        $ruling = self::referee()->answer(new LiveGame($state), $seat, $actionId);
        self::assertNotNull($ruling->verdict->action, (string) $ruling->verdict->reason);

        return $ruling->game->state;
    }

    private static function referee(): Referee
    {
        return SetupGames::referee()->stepwise();
    }
}
