<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepFact;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/4.6 — the moves of a step as a pure function of two states and a fact (`StepMoves`), on the setup of a
 * real game of the Draft, played by the stepwise referee as the routes play it.
 *
 * Masking and invariance, as the E5/4.5 mask: a seat never reads the identity of a card it does not see in either state
 * of a move, and two games that differ only by what a seat does not see give it the same moves to the byte.
 */
final class StepMovesTest extends TestCase
{
    private const int SEED = 7;

    public function test_a_redraw_returns_five_shuffles_then_draws_five(): void
    {
        [$hands, $first] = self::openingHands(self::SEED);
        $after = self::answer($hands, $first, 'redraw_hand');
        $moves = self::served($hands, $after, new StepFact('mulligan', $first, 'redraw'), null);

        self::assertCount(11, $moves);
        $returned = array_slice($moves, 0, 5);
        self::assertSame($hands->seat($first)->zone(ZoneKind::Hand)->ids(), array_column($returned, 'card'));
        foreach ($returned as $move) {
            self::assertSame([['seat' => $first, 'zone' => 'hand'], ['seat' => $first, 'zone' => 'deck'], true], [
                $move['from'], $move['to'], $move['faceDown'],
            ]);
        }
        self::assertSame(['kind' => 'shuffle', 'seat' => $first, 'zone' => 'deck'], $moves[5]);
        $drawn = array_slice($moves, 6);
        self::assertSame($after->seat($first)->zone(ZoneKind::Hand)->ids(), array_column($drawn, 'card'));
        self::assertSame(['deck'], array_values(array_unique(array_column(array_column($drawn, 'from'), 'zone'))));
    }

    public function test_the_other_seat_sees_the_cards_move_and_never_their_identity(): void
    {
        [$hands, $first] = self::openingHands(self::SEED);
        $after = self::answer($hands, $first, 'redraw_hand');
        $fact = new StepFact('mulligan', $first, 'redraw');

        $own = self::served($hands, $after, $fact, $first);
        self::assertSame(array_column(self::served($hands, $after, $fact, null), 'card'), array_column($own, 'card'));
        self::assertArrayNotHasKey('hidden', $own[0]);

        $other = self::served($hands, $after, $fact, 1 - $first);
        self::assertCount(11, $other);
        self::assertDoesNotMatchRegularExpression('/s[01]-c\d\d/', (string) json_encode($other));
        $deck = $hands->seat($first)->zone(ZoneKind::Deck)->count();
        self::assertSame(sprintf('s%d-deck-%02d', $first, $deck), $other[0]['card']);
        self::assertSame(sprintf('s%d-hand-00', $first), $other[6]['card']);
        self::assertTrue($other[6]['hidden']);
    }

    /**
     * The same game with the seed changed and the redrawing seat's deck reversed: its hands differ, the other seat's
     * reading of the mulligan does not — nor of the opening hands with the opponent's deck reversed.
     */
    public function test_what_a_seat_does_not_see_does_not_move_its_moves(): void
    {
        [$hands, $first] = self::openingHands(self::SEED);
        $data = $hands->toArray();
        $data['seats'][$first]['zones']['deck'] = array_reverse($data['seats'][$first]['zones']['deck']);
        $other = GameState::fromArray(['seed' => $hands->seed + 1] + $data);
        $fact = new StepFact('mulligan', $first, 'redraw');
        $after = self::answer($hands, $first, 'redraw_hand');
        $otherAfter = self::answer($other, $first, 'redraw_hand');
        self::assertNotSame(
            $after->seat($first)->zone(ZoneKind::Hand)->ids(),
            $otherAfter->seat($first)->zone(ZoneKind::Hand)->ids(),
        );

        self::assertSame(
            json_encode(self::served($hands, $after, $fact, 1 - $first)),
            json_encode(self::served($other, $otherAfter, $fact, 1 - $first)),
        );
        self::assertNotSame(
            json_encode(self::served($hands, $after, $fact, $first)),
            json_encode(self::served($other, $otherAfter, $fact, $first)),
        );
    }

    public function test_the_same_states_give_the_same_moves_to_the_byte(): void
    {
        [$hands, $first] = self::openingHands(self::SEED);
        $after = self::answer($hands, $first, 'redraw_hand');
        $fact = new StepFact('mulligan', $first, 'redraw');
        $again = GameState::fromArray($after->toArray());

        foreach ([null, 0, 1] as $viewer) {
            self::assertSame(
                json_encode(self::served($hands, $after, $fact, $viewer)),
                json_encode(self::served(GameState::fromArray($hands->toArray()), $again, $fact, $viewer)),
            );
        }
        self::assertFalse(StepMoves::of($hands, $after, $fact)->partial);
    }

    /** A fact the vocabulary cannot say yet gives the difference of the two states, and admits it. */
    public function test_a_step_the_vocabulary_cannot_say_is_partial(): void
    {
        [$hands, $first] = self::openingHands(self::SEED);
        $after = self::answer($hands, $first, 'redraw_hand');
        $moves = StepMoves::of($hands, $after, new StepFact('play_card', $first));

        self::assertTrue($moves->partial);
        $served = $moves->served(new StepNames(null));
        $kept = array_intersect(
            $hands->seat($first)->zone(ZoneKind::Hand)->ids(),
            $after->seat($first)->zone(ZoneKind::Hand)->ids(),
        );
        self::assertCount(2 * (5 - count($kept)), $served, 'The cards that changed zone: no shuffle, no card kept.');
        foreach ($served as $move) {
            self::assertSame('move', $move['kind']);
            self::assertNotSame($move['from']['zone'], $move['to']['zone']);
        }
    }

    /** @return array{0: GameState, 1: int} the state the opening hands made, and the first player */
    private static function openingHands(int $seed): array
    {
        $referee = self::referee();
        $state = $referee->step(SetupGames::origin($seed, ...self::lists()))?->state;
        self::assertNotNull($state?->pending);
        $state = self::answer($state, $state->pending->seat, 'play_first');
        $state = $referee->step($state)?->state;
        self::assertNotNull($state?->firstPlayer);

        return [$state, $state->firstPlayer];
    }

    private static function answer(GameState $state, int $seat, string $actionId): GameState
    {
        $ruling = self::referee()->answer(new LiveGame($state), $seat, $actionId);
        self::assertNotNull($ruling->verdict->action, (string) $ruling->verdict->reason);

        return $ruling->game->state;
    }

    /** @return list<array<string, mixed>> */
    private static function served(GameState $before, GameState $after, ?StepFact $fact, ?int $viewer): array
    {
        return StepMoves::of($before, $after, $fact)->served(new StepNames($viewer));
    }

    /** @return array{0: string, 1: string} */
    private static function lists(): array
    {
        return ['demonstration-ace-rouge', 'demonstration-luffy-vert-bleu'];
    }

    private static function referee(): Referee
    {
        return SetupGames::referee()->stepwise();
    }
}
