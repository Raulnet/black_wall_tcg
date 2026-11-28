<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffect;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Modification;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\StateEffects;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalKey;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepFact;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\FieldGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/4.9 — the end of the Main phase and the end of a turn as a pure function of two states (`TurnEndSteps`),
 * on a real game of the Draft played by the stepwise referee from the first turn's Main phase: the fact
 * `end_main_phase`, then the step that chains the end of the turn into the next, with effects in progress set by hand
 * — as the DON!! a payment rests are in `TurnStepsTest`.
 */
final class TurnEndStepsTest extends TestCase
{
    private const int SEED = 7;

    public function test_the_fact_serves_the_end_phase_and_writes_its_line(): void
    {
        $main = self::main();
        $seat = (int) $main->activeSeat;
        $end = self::end($main);
        $fact = new StepFact('end_main_phase', $seat);
        $moves = StepMoves::of($main, $end, $fact);

        self::assertFalse($moves->partial);
        self::assertSame([['kind' => 'phase', 'phase' => 'end']], $moves->served(new StepNames(null)));
        $lines = RankLines::of(9, $main, $moves, $fact, ['Player 1', 'Player 2']);
        self::assertCount(1, $lines);
        self::assertSame(
            [JournalKey::TurnEnd->value, $seat, ['subject' => sprintf('Player %d', $seat + 1)]],
            [$lines[0]->key, $lines[0]->seat, $lines[0]->params],
        );
    }

    public function test_a_bonus_of_this_turn_falls_and_its_card_is_named(): void
    {
        $main = self::main();
        $active = (int) $main->activeSeat;
        $leader = sprintf('s%d-c00', $active);
        $end = self::end(self::with($main, self::bonus($active, $leader, EffectDuration::ThisTurn)));
        $next = self::playOn($end);
        $served = StepMoves::of($end, $next, null);

        self::assertFalse($served->partial);
        $moves = $served->served(new StepNames(null));
        self::assertSame([
            ['kind' => 'phase', 'phase' => 'end'],
            ['kind' => 'expire', 'seat' => $active, 'cards' => [$leader], 'modifies' => 'power'],
            ['kind' => 'turn_start', 'turn' => 2, 'seat' => 1 - $active],
        ], array_slice($moves, 0, 3));
        self::assertNotSame(self::power($end, $active, $leader), self::power($next, $active, $leader));
        self::assertSame(1000, (int) self::power($end, $active, $leader) - (int) self::power($next, $active, $leader));
        $lines = RankLines::of(10, $end, $served, null, ['Player 1', 'Player 2']);
        self::assertNotContains('expire', array_map(static fn ($line): string => $line->key, $lines));
    }

    /** 6.6.1.2 then 6.6.1.3: the active seat's effects end first, then the other's — two moves, in that order. */
    public function test_the_other_seats_effect_ends_after_the_active_seats(): void
    {
        $main = self::main();
        $active = (int) $main->activeSeat;
        $mine = sprintf('s%d-c00', $active);
        $theirs = sprintf('s%d-c00', 1 - $active);
        $main = self::with($main, self::bonus(1 - $active, $theirs, EffectDuration::ThisTurn));
        $main = self::with($main, self::bonus($active, $theirs, EffectDuration::ThisTurn));
        $main = self::with($main, self::bonus($active, $mine, EffectDuration::ThisTurn));
        $end = self::end($main);

        self::assertSame([
            ['kind' => 'expire', 'seat' => $active, 'cards' => [$theirs, $mine], 'modifies' => 'power'],
            ['kind' => 'expire', 'seat' => 1 - $active, 'cards' => [$theirs], 'modifies' => 'power'],
        ], array_slice(StepMoves::of($end, self::playOn($end), null)->served(new StepNames(1 - $active)), 1, 2));
    }

    public function test_an_end_of_turn_without_effect_serves_no_expire(): void
    {
        $end = self::end(self::main());
        $moves = StepMoves::of($end, self::playOn($end), null);

        self::assertFalse($moves->partial);
        self::assertNotContains('expire', array_column($moves->served(new StepNames(null)), 'kind'));
    }

    /**
     * « Until the end of your opponent's next turn » (ADR 0300) is not served where it is set: it ends at the End phase
     * of the next turn, served there as the non-active seat's.
     */
    public function test_an_effect_that_lasts_beyond_the_turn_is_served_where_it_ends(): void
    {
        $main = self::main();
        $active = (int) $main->activeSeat;
        $leader = sprintf('s%d-c00', $active);
        $end = self::end(self::with($main, self::bonus($active, $leader, EffectDuration::UntilEndOfOpponentsNextTurn)));
        $next = self::playOn($end);

        self::assertNotContains('expire', self::kinds($end, $next));
        $later = self::end($next);
        $moves = StepMoves::of($later, self::playOn($later), null);
        self::assertFalse($moves->partial);
        self::assertSame(
            ['kind' => 'expire', 'seat' => $active, 'cards' => [$leader], 'modifies' => 'power'],
            $moves->served(new StepNames(null))[1],
        );
    }

    /**
     * An ended effect on a card that is no longer on the field serves no move; one on a player serves `cards: []` and
     * `player` (E5/4.21: `expire` says what falls, every effect).
     */
    public function test_an_effect_on_no_card_of_the_field_serves_no_move(): void
    {
        $main = self::main();
        $active = (int) $main->activeSeat;
        $hand = $main->seat($active)->zone(ZoneKind::Hand)->ids()[0];
        $main = self::with($main, new ActiveEffect(
            $active,
            new Modification(ModifiedValue::Power, sprintf('s%d-c00', $active), 't0', 1000),
            [],
            EffectDuration::ThisTurn,
            1 - $active,
        ));
        $main = self::with($main, self::bonus($active, $hand, EffectDuration::ThisTurn));
        $end = self::end($main);
        $next = self::playOn($end);

        self::assertCount(2, $end->effects->effects);
        self::assertTrue($next->effects->isEmpty());
        $expired = array_values(array_filter(
            StepMoves::of($end, $next, null)->served(new StepNames(null)),
            static fn (array $move): bool => 'expire' === $move['kind'],
        ));
        self::assertSame([['kind' => 'expire', 'seat' => $active, 'cards' => [], 'modifies' => 'power',
            'player' => 1 - $active]], $expired);
    }

    /**
     * An End phase cut by a request (two `[End of Your Turn]` to order, fiche point 4): the ranks of those effects are
     * not written here, and the step that ends the turn serves `expire` then the start of the next.
     */
    public function test_an_end_phase_cut_by_a_request_serves_expire_in_the_step_that_ends_the_turn(): void
    {
        $board = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $card] = FieldGames::place($board, 0, 'OP14-023', Orientation::Rested->value);
        [$game, $other] = FieldGames::place($game, 0, 'OP02-029');
        $game = new LiveGame(self::with($game->state, self::bonus(0, $other, EffectDuration::ThisTurn)));
        $stepwise = SetupGames::referee()->stepwise();
        $game = ResolveGames::answer($game, 'end_main_phase', $stepwise);
        $states = [$game->state];
        for ($i = 0; $i < 50 && 0 === $game->state->activeSeat; ++$i) {
            $step = $stepwise->step($game->state);
            if (null === $step) {
                $ids = ResolveGames::ids($game, $stepwise);
                $first = 'resolve_first:' . $card . '=0';
                $game = ResolveGames::answer($game, in_array($first, $ids, true) ? $first : $ids[0], $stepwise);
            } else {
                $game = new LiveGame($step->state, $game->buffer, $game->log);
            }
            $states[] = $game->state;
        }
        self::assertSame(1, $game->state->activeSeat);

        $expired = [];
        foreach (array_slice($states, 1) as $index => $after) {
            $served = StepMoves::of($states[$index], $after, null)->served(new StepNames(null));
            foreach ($served as $move) {
                if ('expire' === $move['kind']) {
                    $expired[] = [$after->turn, $move];
                }
            }
        }
        $expire = ['kind' => 'expire', 'seat' => 0, 'cards' => [$other], 'modifies' => 'power'];
        self::assertSame([[6, $expire]], $expired);
    }

    /** The same end of turn with the active seat's deck reversed: what the other seat reads does not move. */
    public function test_what_a_seat_does_not_see_does_not_move_its_moves(): void
    {
        $main = self::main();
        $active = (int) $main->activeSeat;
        $main = self::with($main, self::bonus($active, sprintf('s%d-c00', $active), EffectDuration::ThisTurn));
        $end = self::end($main);
        $data = $end->toArray();
        $data['seats'][1 - $active]['zones']['deck'] = array_reverse($data['seats'][1 - $active]['zones']['deck']);
        $other = GameState::fromArray($data);

        self::assertSame(
            json_encode(StepMoves::of($end, self::playOn($end), null)->served(new StepNames($active))),
            json_encode(StepMoves::of($other, self::playOn($other), null)->served(new StepNames($active))),
        );
    }

    /** @return list<string> the kinds of the moves from `$before` to `$after` */
    private static function kinds(GameState $before, GameState $after): array
    {
        return array_column(StepMoves::of($before, $after, null)->served(new StepNames(null)), 'kind');
    }

    private static function bonus(int $seat, string $card, EffectDuration $duration): ActiveEffect
    {
        return new ActiveEffect($seat, new Modification(ModifiedValue::Power, $card, 't0', 1000), [$card], $duration);
    }

    private static function with(GameState $state, ActiveEffect $effect): GameState
    {
        return StateEffects::replaced($state, $state->effects->with($effect));
    }

    private static function power(GameState $state, int $seat, string $card): ?int
    {
        return (new CurrentPower(SetupGames::corpus()))->of($state, $seat, $state->seat($seat)->cardsById()[$card]);
    }

    /** The first turn's Main phase. */
    private static function main(): GameState
    {
        $origin = SetupGames::origin(self::SEED, 'demonstration-ace-rouge', 'demonstration-luffy-vert-bleu');
        $refresh = self::playOn($origin);

        return self::playOn($refresh);
    }

    private static function end(GameState $main): GameState
    {
        $seat = $main->pending->seat ?? self::fail('Nothing is asked.');
        $ruling = self::referee()->answer(new LiveGame($main), $seat, 'end_main_phase');
        self::assertNotNull($ruling->verdict->action, (string) $ruling->verdict->reason);

        return $ruling->game->state;
    }

    /** Every imposed step and every answer of the setup up to the next Main request (`TurnStepsTest::playOn()`). */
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
            if (null === $state->pending || 0 < $state->turn) {
                return $state;
            }
            $offer = $referee->offer(new LiveGame($state));
            $ids = null === $offer ? [] : array_map(static fn ($action): string => $action->id, $offer->actions);
            $answer = in_array('play_first', $ids, true) ? 'play_first' : 'keep_hand';
            $ruling = $referee->answer(new LiveGame($state), $state->pending->seat, $answer);
            $state = $ruling->game->state;
        }
    }

    private static function referee(): Referee
    {
        return SetupGames::referee()->stepwise();
    }
}
