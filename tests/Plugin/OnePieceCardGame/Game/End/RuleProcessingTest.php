<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\End;

use App\Plugin\OnePieceCardGame\Game\End\RuleProcessing;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactApplier;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Fact\FactLog;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Procedure\Advance;
use App\Plugin\OnePieceCardGame\Game\Procedure\AdvancingRules;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\CardZone;
use App\Plugin\OnePieceCardGame\Game\State\EndCause;
use App\Plugin\OnePieceCardGame\Game\State\GameOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameResult;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateInvariants;
use App\Plugin\OnePieceCardGame\Game\State\PendingRequest;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Turn\TurnGames;
use PHPUnit\Framework\TestCase;

/**
 * 9.1, 9.2.1, 1.2 — the rule processing, its two defeats, and the game over: on states ARRANGED from a real game at
 * its first `main` request, so each condition is met exactly where the test puts it.
 */
final class RuleProcessingTest extends TestCase
{
    /** 9.2.1.1, 7.1.4.1.1.1 — the Leader damaged with no Life: the seat loses, the other (the attacker) wins. */
    public function test_a_leader_damaged_without_life_ends_the_game_the_attacker_winning(): void
    {
        $state = self::atMain();
        $hit = $state->withSeat($state->seat(1)->withLeaderDamagedWithoutLife());

        $over = SetupGames::referee()->start($hit)->state;
        self::assertEquals(GameOutcome::victory(0, EndCause::LeaderDamagedWithoutLife), $over->outcome);
        self::assertSame('9.2.1.1', $over->outcome?->cause->rule());
        self::assertNull($over->pending, 'the `main` request pending is gone: a game over asks nothing');
        self::assertSame([], GameStateInvariants::violations($over));
    }

    /**
     * 9.2.1.2, 9.1.2 — a deck emptied by a fact that ALSO poses a request ends the game before the request is served:
     * the rule processing runs before `Advance` stops on a request.
     */
    public function test_a_deck_emptied_by_a_fact_that_poses_a_request_ends_the_game_before_it(): void
    {
        $emptying = new class () implements FactApplier {
            public function kinds(): array
            {
                return [FactKind::EndMainPhase];
            }

            public function apply(GameState $state, Fact $fact): GameState
            {
                $seat = $state->seat($fact->seat);
                $trash = new CardZone(ZoneKind::Trash, $seat->zone(ZoneKind::Deck)->cards);

                return $state->withSeat($seat->withZone(new CardZone(ZoneKind::Deck))->withZone($trash))
                    ->withPending(new PendingRequest(1 - $fact->seat, RequestKind::Block));
            }
        };
        $rules = new AdvancingRules($emptying, new Advance(new RuleProcessing(), []));
        $state = self::atMain();
        $active = (int) $state->activeSeat;

        $over = $rules->apply($state, new Fact($active, FactKind::EndMainPhase));
        self::assertEquals(GameOutcome::victory(1 - $active, EndCause::EmptyDeck), $over->outcome);
        self::assertSame('9.2.1.2', $over->outcome?->cause->rule());
        self::assertNull($over->pending, 'the `block` request the fact posed is never served');
    }

    /** A state at rest on a request, its deck already empty: the request is not served either. */
    public function test_an_empty_deck_is_seen_even_while_a_request_is_pending(): void
    {
        $state = self::atMain();
        $side = $state->seat(0);
        $emptied = $state->withSeat($side->withZone(new CardZone(ZoneKind::Deck))->withZone(
            new CardZone(ZoneKind::Trash, $side->zone(ZoneKind::Deck)->cards),
        ));
        self::assertSame(RequestKind::Main, $emptied->pending?->kind);

        $over = SetupGames::referee()->start($emptied)->state;
        self::assertEquals(GameOutcome::victory(1, EndCause::EmptyDeck), $over->outcome);
        self::assertNull($over->pending);
        self::assertSame([], GameStateInvariants::violations($over));
    }

    /**
     * 9.2.1 « ces joueurs perdent la partie », ADR 0295 — both seats lose at the same processing: a DOUBLE DEFEAT, no
     * winner, not a draw; each seat carries its cause, the same or different (no throw any more).
     */
    public function test_both_seats_losing_at_the_same_processing_is_a_double_defeat(): void
    {
        $state = self::atMain();
        $both = $state->withSeat($state->seat(0)->withLeaderDamagedWithoutLife())
            ->withSeat($state->seat(1)->withLeaderDamagedWithoutLife());
        $over = (new RuleProcessing())->next($both);
        self::assertNotNull($over);
        $lifeless = EndCause::LeaderDamagedWithoutLife;
        self::assertEquals(GameOutcome::doubleDefeat($lifeless, $lifeless), $over->outcome);
        self::assertSame([GameResult::DoubleDefeat, null, '9.2.1'], [$over->outcome?->result, $over->outcome?->winner,
            $over->outcome?->rule()]);
        self::assertSame([], GameStateInvariants::violations($over));

        $decks = $state;
        foreach ([0, 1] as $seat) {
            $decks = $decks->withSeat($decks->seat($seat)->withZone(new CardZone(ZoneKind::Deck)));
        }
        self::assertEquals(
            GameOutcome::doubleDefeat(EndCause::EmptyDeck, EndCause::EmptyDeck),
            (new RuleProcessing())->next($decks)?->outcome,
        );

        $mixed = $state->withSeat($state->seat(0)->withLeaderDamagedWithoutLife())
            ->withSeat($state->seat(1)->withZone(new CardZone(ZoneKind::Deck)));
        $outcome = (new RuleProcessing())->next($mixed)?->outcome;
        self::assertNotNull($outcome);
        self::assertEquals(GameOutcome::doubleDefeat($lifeless, EndCause::EmptyDeck), $outcome);
        self::assertSame(
            ['result' => 'double_defeat', 'winner' => null, 'causes' => ['no_life', 'deck_out']],
            $outcome->toArray(),
        );
        self::assertSame('double_defeat:no_life,deck_out', $outcome->label());
        self::assertEquals($outcome, GameOutcome::fromArray($outcome->toArray()), 're-read to the same outcome');
    }

    /** 11.1.1.1 — the draw has its own form, never a double defeat; a re-read refuses an outcome that disagrees. */
    public function test_a_draw_is_not_a_double_defeat_and_a_re_read_refuses_what_disagrees(): void
    {
        $draw = GameOutcome::draw();
        self::assertSame([GameResult::Draw, null, '11.1.1.1', 'draw:loop,loop'], [$draw->result, $draw->winner,
            $draw->rule(), $draw->label()]);
        self::assertEquals($draw, GameOutcome::fromArray($draw->toArray()));
        self::assertNotEquals($draw, GameOutcome::doubleDefeat(EndCause::UnstoppableLoop, EndCause::UnstoppableLoop));
        self::assertSame(
            ['result' => 'victory', 'winner' => 1, 'causes' => ['concession', null]],
            GameOutcome::victory(1, EndCause::Concession)->toArray(),
        );

        $this->expectException(\UnexpectedValueException::class);
        GameOutcome::fromArray(['result' => 'victory', 'winner' => 1, 'causes' => [null, 'no_life']]);
    }

    /** 1.2.1 — a game over: no request, no offer, every answer and every fact refused by the rule of its end. */
    public function test_a_game_over_asks_nothing_and_refuses_everything_by_the_rule_of_its_end(): void
    {
        $referee = SetupGames::referee();
        $state = self::atMain();
        $game = $referee->start($state->withSeat($state->seat(1)->withLeaderDamagedWithoutLife()));
        self::assertNull($referee->offer($game));
        foreach ([0, 1] as $seat) {
            $ruling = $referee->answer($game, $seat, 'end_main_phase');
            self::assertFalse($ruling->verdict->isAccepted());
            self::assertSame('9.2.1.1', $ruling->verdict->rule);
            self::assertSame($game, $ruling->game);
        }
        try {
            $referee->rules()->apply($game->state, new Fact(0, FactKind::EndMainPhase));
            self::fail('a fact applied to a game over');
        } catch (\DomainException $refused) {
            self::assertStringContainsString('9.2.1.1', $refused->getMessage());
        }
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('9.2.1.1');
        $referee->concede($game, 1);
    }

    /** 1.2.3 — the seat ASKED concedes: it loses, the game is over, and the log replays it to the byte. */
    public function test_the_seat_asked_concedes(): void
    {
        $referee = SetupGames::referee();
        $game = TurnGames::setUp(5, TurnGames::ROBIN, TurnGames::KOALA);
        $asked = (int) $game->state->pending?->seat;

        $over = $referee->concede($game, $asked);
        self::assertEquals(GameOutcome::victory(1 - $asked, EndCause::Concession), $over->state->outcome);
        self::assertSame('1.2.3', $over->state->outcome?->cause->rule());
        self::assertNull($over->state->pending);
        self::assertNull($referee->offer($over));
        self::assertSame(['seat' => $asked, 'kind' => 'concede', 'cards' => []], $over->log->facts[3]->toArray());
        self::assertSame(SetupGames::bytes($over->state), SetupGames::bytes($referee->replay($over->log)));
        self::assertSame(
            SetupGames::bytes($over->state),
            SetupGames::bytes($referee->replay(FactLog::fromArray($over->log->toArray()))),
        );
        self::assertSame([], GameStateInvariants::violations($over->state));
    }

    /**
     * 1.2.3 « à tout moment » — the seat NOT asked concedes, in the middle of the opponent's payment: the buffer is
     * lost with no fact (ADR 0224), the game over, the replay identical.
     */
    public function test_the_seat_not_asked_concedes_during_a_payment(): void
    {
        $referee = SetupGames::referee();
        $game = self::paying(TurnGames::turns(TurnGames::setUp(5, TurnGames::ROBIN, TurnGames::KOALA), 6));
        $payer = (int) $game->buffer->request()?->seat;

        $over = $referee->concede($game, 1 - $payer);
        self::assertEquals(GameOutcome::victory($payer, EndCause::Concession), $over->state->outcome);
        self::assertNull($over->buffer->request(), 'the payment in progress is lost');
        self::assertSame($game->log->count() + 1, $over->log->count(), 'one fact: the concession, no payment');
        self::assertSame(SetupGames::bytes($over->state), SetupGames::bytes($referee->replay($over->log)));
    }

    /** `replay()` lets a fact without `answers` through only when it is a concession — no other door. */
    public function test_the_replay_takes_no_fact_from_outside_the_offer_but_a_concession(): void
    {
        $game = TurnGames::setUp(5, TurnGames::ROBIN, TurnGames::KOALA);
        $seat = (int) $game->state->pending?->seat;
        $forged = $game->log->append(new Fact($seat, FactKind::EndMainPhase));

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('only conceding comes from outside the offer (1.2.3)');
        SetupGames::referee()->replay($forged);
    }

    public function test_a_concession_after_the_end_is_refused_in_a_replay_too(): void
    {
        $referee = SetupGames::referee();
        $over = $referee->concede(TurnGames::setUp(5, TurnGames::ROBIN, TurnGames::KOALA), 0);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('The game is over (1.2.3)');
        $referee->replay($over->log->append(new Fact(1, FactKind::Concede)));
    }

    public function test_the_invariants_refuse_a_game_over_that_still_asks(): void
    {
        $state = self::atMain()->withOutcome(GameOutcome::victory(0, EndCause::Concession));
        self::assertSame(
            ['A game over asks nothing and is won by a seat or by nobody (1.2.1).'],
            GameStateInvariants::violations($state),
        );
    }

    private static function atMain(): GameState
    {
        $state = TurnGames::setUp(5, TurnGames::ROBIN, TurnGames::KOALA)->state;
        self::assertSame(RequestKind::Main, $state->pending?->kind);

        return $state;
    }

    /** The first `play_card` of the offer that opens the payment buffer (a cost above zero). */
    private static function paying(LiveGame $game): LiveGame
    {
        $referee = SetupGames::referee();
        $offer = $referee->offer($game);
        self::assertNotNull($offer);
        foreach ($offer->actions as $action) {
            if (str_starts_with($action->id, 'play_card:')) {
                $opened = $referee->answer($game, (int) $game->state->pending?->seat, $action->id)->game;
                if (RequestKind::Pay === $opened->buffer->request()?->kind) {
                    return $opened;
                }
            }
        }
        self::fail('no card of the hand opens a payment');
    }
}
