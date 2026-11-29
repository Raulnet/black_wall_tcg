<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Referee;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffect;
use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\GameOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Modification;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\Phase;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalEntry;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\EndSteps;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepFact;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\TurnSteps;
use App\Tests\Plugin\OnePieceCardGame\Game\Effect\EffectGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\FieldGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Turn\TurnGames;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/4.28 — the end of the game and the extra turn as a pure function of two states and the fact
 * (`EndSteps`, `DamageSteps::finalBlow()`, `TurnSteps::start()`), on a real game of the Draft played by the stepwise
 * referee to turn five: Robin's Leader (seat 0) attacks Kaido's (seat 1), whose Counter is declined; each rank is what
 * the session writes — a fact alone, or the imposed steps chained to the next request or to the end (ADR 0372).
 *
 * The final blow is the one end the real games play (the relevé of the fiche, `GameSessionOnePieceEndTest`); the
 * empty deck, the concession, the double defeat, the draw and the extra turn are set up here.
 */
final class EndStepsTest extends TestCase
{
    private const string ROBIN_2000 = 'EB05-033';
    private const string YAMATO = 'OP17-074';
    private const array NAMES = ['Player 1', 'Player 2'];

    /** 7.1.4.1.1.1 — the Leader hit with no Life left: `clash`, then `game_over`; the End never played. */
    public function test_the_final_blow_serves_the_clash_then_the_end(): void
    {
        [$before, $after] = self::rank(self::declined(ResolveGames::keep(self::game(), 1, 'life', 0)));
        $moves = self::moves($before, $after);

        self::assertFalse($moves->partial);
        self::assertSame(
            ['result' => 'victory', 'winner' => 0, 'causes' => [null, 'no_life']],
            $after->outcome?->toArray(),
        );
        $served = $moves->served(new StepNames(1));
        self::assertSame(['clash', 'game_over'], array_column($served, 'kind'));
        self::assertTrue($served[0]['won']);
        self::assertSame(
            ['kind' => 'game_over', 'result' => 'victory', 'winner' => 0, 'causes' => [null, 'no_life']],
            $served[1],
        );
        self::assertSame('end', $after->battle?->toArray()['step'], 'the battle kept at its End step');
        self::assertSame(
            [['battle.clash', 0, ['attack' => $served[0]['attack'], 'defense' => $served[0]['defense']]],
                ['battle.damage', 1, ['subject' => 'Player 2']], ['game.victory', 0, ['subject' => 'Player 1']]],
            self::lines($before, $moves, null),
            'the powers compared, the damage to a Leader without Life, then the result (ADR 0452)',
        );
    }

    /** [Double attaque] on one Life card: the card to the hand, the second damage with no Life, then the end. */
    public function test_the_final_blow_of_a_double_attack_takes_the_last_life_card_first(): void
    {
        $game = self::doubled(ResolveGames::keep(self::lifeTop(self::game(), self::YAMATO), 1, 'life', 1));
        $last = $game->state->seat(1)->zone(ZoneKind::Life)->ids()[0];
        [$before, $after] = self::rank(self::declined($game));
        $moves = self::moves($before, $after);

        self::assertFalse($moves->partial);
        $served = $moves->served(new StepNames(1));
        self::assertSame(['clash', 'move', 'game_over'], array_column($served, 'kind'));
        self::assertSame([$last, 'life', 'hand'], [$served[1]['card'], $served[1]['from']['zone'],
            $served[1]['to']['zone']]);
        self::assertSame(
            [['battle.clash', 0, ['attack' => $served[0]['attack'], 'defense' => $served[0]['defense']]],
                ['battle.damage', 1, ['subject' => 'Player 2']], ['battle.damage', 1, ['subject' => 'Player 2']],
                ['game.victory', 0, ['subject' => 'Player 1']]],
            self::lines($before, $moves, null),
            'the last Life card, then the second damage on a Leader without Life (ADR 0452)',
        );
    }

    /** 9.2.1.2 — the draw that empties the deck: the start of the turn to the DON!! phase, then the end. */
    public function test_the_empty_deck_serves_the_start_of_the_turn_then_the_end(): void
    {
        $game = ResolveGames::keep(self::game(), 1, 'deck', 1);
        $drawn = $game->state->seat(1)->zone(ZoneKind::Deck)->ids()[0];
        [$before, $after] = self::rank(ResolveGames::answer($game, 'end_main_phase', self::referee()));
        $moves = self::moves($before, $after);

        self::assertFalse($moves->partial);
        self::assertSame(
            ['result' => 'victory', 'winner' => 0, 'causes' => [null, 'deck_out']],
            $after->outcome?->toArray(),
        );
        self::assertSame(Phase::Don, $after->phase);
        $served = $moves->served(new StepNames(1));
        $kinds = array_column($served, 'kind');
        self::assertSame('game_over', end($kinds));
        self::assertSame(['phase', 'move', 'phase', 'game_over'], array_slice($kinds, -4));
        self::assertSame([$drawn, 'deck', 'hand'], [$served[count($served) - 3]['card'],
            $served[count($served) - 3]['from']['zone'], $served[count($served) - 3]['to']['zone']]);
        $keys = array_column(self::lines($before, $moves, null), 0);
        self::assertSame(['turn.draw', 'game.victory'], array_slice($keys, -2));
        self::assertNotContains('turn.extra', $keys);
    }

    /** 1.2.3 — the fact `concede`: nothing before the end; `game.concede` then `game.victory`. */
    public function test_a_concession_serves_the_end_alone(): void
    {
        $game = self::game();
        $over = SetupGames::referee()->concede($game, 1);
        $fact = new StepFact(EndSteps::CONCEDE, 1);
        $moves = StepMoves::of($game->state, $over->state, $fact, self::reader());

        self::assertFalse($moves->partial);
        foreach ([null, 0, 1] as $viewer) {
            self::assertSame(
                [['kind' => 'game_over', 'result' => 'victory', 'winner' => 0, 'causes' => [null, 'concession']]],
                $moves->served(new StepNames($viewer)),
            );
        }
        self::assertSame(
            [['game.concede', 1, ['subject' => 'Player 2']], ['game.victory', 0, ['subject' => 'Player 1']]],
            self::lines($game->state, $moves, $fact),
        );
        $forged = StepMoves::of($game->state, $over->state, new StepFact(EndSteps::CONCEDE, 0), self::reader());
        self::assertTrue($forged->partial, 'the seat that concedes is the loser');
    }

    /** 9.2.1, ADR 0295 — both seats lose at the same processing: `double_defeat`, no seat; the line has no hole. */
    public function test_a_double_defeat_and_a_draw_serve_their_result(): void
    {
        $state = self::game()->state;
        $both = $state->withSeat($state->seat(0)->withLeaderDamagedWithoutLife())
            ->withSeat($state->seat(1)->withLeaderDamagedWithoutLife());
        $after = self::referee()->step($both)?->state;
        self::assertNotNull($after);
        $moves = self::moves($both, $after);
        self::assertFalse($moves->partial);
        self::assertSame([['kind' => 'game_over', 'result' => 'double_defeat', 'winner' => null,
            'causes' => ['no_life', 'no_life']]], $moves->served(new StepNames(0)));
        self::assertSame([['game.double_defeat', null, []]], self::lines($both, $moves, null));

        $draw = $state->withPending(null)->withOutcome(GameOutcome::draw());
        $drawn = self::moves($state, $draw);
        self::assertSame(
            [['kind' => 'game_over', 'result' => 'draw', 'winner' => null, 'causes' => ['loop', 'loop']]],
            $drawn->served(new StepNames(null)),
        );
        self::assertSame([['game.draw', null, []]], self::lines($state, $drawn, null));
    }

    /**
     * ADR 0462 — the sixth turn passed in a row: the rank of its End phase is the end alone, `game_over` a draw by
     * `idle_turns` for every reader, and its line `game.draw_idle_turns`.
     */
    public function test_six_turns_passed_serve_the_draw_alone(): void
    {
        $game = TurnGames::turns(TurnGames::setUp(5, TurnGames::ROBIN, TurnGames::KOALA), 5);
        [$before, $after] = self::rank(ResolveGames::answer($game, 'end_main_phase', self::referee()));
        $moves = self::moves($before, $after);

        self::assertFalse($moves->partial);
        foreach ([null, 0, 1] as $viewer) {
            self::assertSame(
                [['kind' => 'game_over', 'result' => 'draw', 'winner' => null, 'causes' => ['idle_turns', 'idle_turns']]],
                $moves->served(new StepNames($viewer)),
            );
        }
        self::assertSame([['game.draw_idle_turns', null, []]], self::lines($before, $moves, null));
    }

    /**
     * A turn begun by the seat that played the last one (« take an extra turn after this one », `OP05-119`, which no
     * list plays): `turn_start` carries `extra: true`, `turn.extra` follows `turn.start`. Set up: the End phase of the
     * turn that ends is re-read as the next seat's.
     */
    public function test_an_extra_turn_is_said_on_its_turn_start(): void
    {
        [$before, $after] = self::rank(ResolveGames::answer(self::game(), 'end_main_phase', self::referee()));
        $plain = self::moves($before, $after);
        $start = array_values(array_filter($plain->served(new StepNames(0)), static fn (array $move): bool =>
            'turn_start' === $move['kind']));
        self::assertSame([['kind' => 'turn_start', 'turn' => $after->turn, 'seat' => 1]], $start, 'no extra key');

        $data = $before->toArray();
        $data['activeSeat'] = $after->activeSeat;
        $forged = GameState::fromArray($data);
        $extra = TurnSteps::start($forged, $after, (int) $after->activeSeat);
        self::assertSame(['turn' => $after->turn, 'seat' => 1, 'extra' => true], $extra->fields);
        $moves = self::moves($forged, $after);
        $keys = array_column(self::lines($forged, $moves, null), 0);
        self::assertSame(['turn.start', 'turn.extra'], array_slice($keys, 0, 2));
        self::assertContains(
            ['kind' => 'turn_start', 'turn' => $after->turn, 'seat' => 1, 'extra' => true],
            $moves->served(new StepNames(null)),
        );
    }

    /** A reading is pure: the same bytes from the states re-read, for each reader. */
    public function test_the_moves_are_pure(): void
    {
        [$before, $after] = self::rank(self::declined(ResolveGames::keep(self::game(), 1, 'life', 0)));
        foreach ([null, 0, 1] as $viewer) {
            $again = self::moves(GameState::fromArray($before->toArray()), GameState::fromArray($after->toArray()));
            self::assertSame(
                json_encode(self::moves($before, $after)->served(new StepNames($viewer))),
                json_encode($again->served(new StepNames($viewer))),
            );
        }
        $blind = StepMoves::of($before, $after, null);
        self::assertTrue($blind->partial, 'no power reader: partial');
        self::assertSame('game_over', $blind->served(new StepNames(null))[0]['kind'], 'the end, even partial');
    }

    /** @return list<array{string, int|null, array<string, int|string>}> */
    private static function lines(GameState $before, StepMoves $moves, ?StepFact $fact): array
    {
        return array_map(
            static fn (JournalEntry $line): array => [$line->key, $line->seat, $line->params],
            RankLines::of(40, $before, $moves, $fact, self::NAMES),
        );
    }

    private static function game(int $dons = 3): LiveGame
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        for ($given = 0; $given < $dons; ++$given) {
            [$game] = FieldGames::give($game, 0, 's0-c00');
        }

        return PlayGames::arranged($game, 1, static function (array $data): array {
            $hand = $data['zones']['hand'];
            $kept = [array_shift($hand)];
            $kept[0]['card'] = self::ROBIN_2000;
            $data['zones']['deck'] = [...$data['zones']['deck'], ...$hand];
            $data['zones']['hand'] = $kept;

            return $data;
        });
    }

    private static function doubled(LiveGame $game): LiveGame
    {
        $granted = new Modification(ModifiedValue::Keyword, 's0-c00', 't0.i0', keyword: 'double_attack');

        return EffectGames::with($game, new ActiveEffect(0, $granted, ['s0-c00'], EffectDuration::ThisTurn));
    }

    private static function lifeTop(LiveGame $game, string $number): LiveGame
    {
        return PlayGames::arranged($game, 1, static function (array $data) use ($number): array {
            $data['zones']['life'][0]['card'] = $number;

            return $data;
        });
    }

    private static function declined(LiveGame $game): LiveGame
    {
        $referee = self::referee();
        $declared = ResolveGames::answer($game, 'declare_attack:s0-c00', $referee);
        $aimed = self::until(ResolveGames::answer($declared, 'attack_target:s1-c00', $referee), $referee);

        return ResolveGames::answer($aimed, 'no_counter', $referee);
    }

    /** @return array{GameState, GameState} the state of the rank before, and the one its imposed steps reach */
    private static function rank(LiveGame $game): array
    {
        $referee = self::referee();
        $state = $game->state;
        for ($steps = 0; null !== ($next = $referee->step($state)); ++$steps) {
            self::assertLessThan(200, $steps);
            $state = $next->state;
        }

        return [$game->state, $state];
    }

    private static function until(LiveGame $game, Referee $referee): LiveGame
    {
        for ($steps = 0; RequestKind::Counter !== $game->state->pending?->kind; ++$steps) {
            self::assertLessThan(40, $steps, 'counter is asked');
            $pending = $game->state->pending?->kind;
            if (RequestKind::Choice === $pending || RequestKind::Block === $pending) {
                $answer = RequestKind::Choice === $pending ? 'decline_effect' : 'no_block';
                $game = ResolveGames::answer($game, $answer, $referee);
                continue;
            }
            $next = $referee->step($game->state);
            self::assertNotNull($next, 'a step towards counter');
            $game = new LiveGame($next->state);
        }

        return $game;
    }

    private static function moves(GameState $before, GameState $after): StepMoves
    {
        return StepMoves::of($before, $after, null, self::reader());
    }

    private static function reader(): CurrentPower
    {
        return FieldGames::readers()->power;
    }

    private static function referee(): Referee
    {
        return SetupGames::referee()->stepwise();
    }
}
