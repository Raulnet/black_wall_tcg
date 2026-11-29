<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Turn;

use App\Plugin\OnePieceCardGame\Game\End\IdleTurns;
use App\Plugin\OnePieceCardGame\Game\Fact\FactLog;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\EndCause;
use App\Plugin\OnePieceCardGame\Game\State\GameResult;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateInvariants;
use App\Plugin\OnePieceCardGame\Game\State\Phase;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * 6.2 → 6.6 from end to end, through THE loop: after the setup, two seats that only end their Main phase move the
 * game on turn after turn — the DON!! and the hands counted by the rule at every turn, the invariants of fiche 1.1 on
 * every state, the log replayed to the same bytes.
 *
 * Since one-piece E5/4.36, six turns passed in a row end the game in a draw (ADR 0462): played as such, two seats
 * that only end their Main phase draw at the end of turn 6. The longer games of this class hold the count at zero
 * (`TurnGames::held()`), which arranges the state — those are not replayed.
 */
final class TurnTest extends TestCase
{
    /** Twenty turns, ten per seat: the deck of the second player holds at least thirty cards after its Life. */
    private const int TURNS = 20;

    /** @return iterable<string, array{string, string, int}> */
    public static function pairs(): iterable
    {
        $lists = SetupGames::LISTS;
        foreach ($lists as $position => $list) {
            $other = $lists[($position + 1) % count($lists)];
            yield $list . ' against ' . $other => [$list, $other, 100 + $position];
        }
    }

    #[DataProvider('pairs')]
    public function test_ending_every_main_phase_moves_on_by_the_rule(string $list0, string $list1, int $seed): void
    {
        $game = TurnGames::setUp($seed, $list0, $list1);
        $first = $game->state->firstPlayer;
        self::assertNotNull($first);

        for ($turn = 1; $turn <= self::TURNS; ++$turn) {
            $game = TurnGames::held($game);
            $state = $game->state;
            self::assertSame([$turn, Phase::Main], [$state->turn, $state->phase]);
            self::assertSame(0 === $turn % 2 ? 1 - $first : $first, $state->activeSeat, '6.6.1.4: the seats alternate');
            self::assertNotNull($state->pending);
            self::assertSame([RequestKind::Main, $state->activeSeat], [$state->pending->kind, $state->pending->seat]);
            foreach ([0, 1] as $seat) {
                $this->assertCounted($state, $seat, $first);
            }
            $game = TurnGames::endMainPhase($game);
            self::assertSame([], GameStateInvariants::violations($game->state));
        }

        self::assertSame(3 + self::TURNS, $game->log->count(), 'three answers of the setup, one per turn');
        self::assertNull($game->state->outcome, 'the count held at zero, no draw');
    }

    /**
     * ADR 0462, ADR 0463 — the same seats, played as they are: six turns passed in a row, three by each, and the game
     * is a draw at the end of the sixth (`idle_turns`), the turn not moved, nothing pending; the log replays to it.
     */
    #[DataProvider('pairs')]
    public function test_six_turns_passed_in_a_row_are_a_draw(string $list0, string $list1, int $seed): void
    {
        $game = TurnGames::setUp($seed, $list0, $list1);
        for ($turn = 1; $turn <= IdleTurns::LIMIT; ++$turn) {
            self::assertNull($game->state->outcome, sprintf('turn %d', $turn));
            self::assertSame($turn - 1, IdleTurns::passed($game->state));
            $game = TurnGames::endMainPhase($game);
        }

        $state = $game->state;
        self::assertNotNull($state->outcome);
        self::assertSame(GameResult::Draw, $state->outcome->result);
        self::assertSame([EndCause::IdleTurns, EndCause::IdleTurns], $state->outcome->causes);
        self::assertNull($state->outcome->winner);
        self::assertSame('ADR 0462', $state->outcome->rule());
        self::assertSame([6, Phase::End, null], [$state->turn, $state->phase, $state->pending]);
        self::assertSame(['turns' => 6, 'limit' => 6, 'seats' => [3, 3], 'seatLimit' => 3], IdleTurns::served($state));
        self::assertSame(3 + IdleTurns::LIMIT, $game->log->count());
        $referee = SetupGames::referee();
        self::assertSame(SetupGames::bytes($game->state), SetupGames::bytes($referee->replay($game->log)));
        $reread = FactLog::fromArray(json_decode(json_encode($game->log->toArray(), JSON_THROW_ON_ERROR), true));
        self::assertSame(SetupGames::bytes($game->state), SetupGames::bytes($referee->replay($reread)));
    }

    public function test_the_same_seed_plays_the_same_turns(): void
    {
        $one = TurnGames::turns(TurnGames::setUp(8, TurnGames::ROBIN, TurnGames::KOALA), 6);
        $two = TurnGames::turns(TurnGames::setUp(8, TurnGames::ROBIN, TurnGames::KOALA), 6);

        self::assertSame(SetupGames::bytes($one->state), SetupGames::bytes($two->state));
        self::assertSame(
            json_encode($one->log->toArray(), JSON_THROW_ON_ERROR),
            json_encode($two->log->toArray(), JSON_THROW_ON_ERROR),
        );
    }

    public function test_the_end_of_the_main_phase_is_offered_and_only_the_active_seat_gives_it(): void
    {
        $game = TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA);
        $referee = SetupGames::referee();
        $active = $game->state->activeSeat;
        self::assertNotNull($active);

        $offer = $referee->offer($game);
        self::assertNotNull($offer);
        self::assertSame(
            ['end_main_phase', sprintf('give_don:s%d-c00=1', $active), 'play_card:s1-c01'],
            array_map(static fn ($action): string => $action->id, $offer->actions),
            'its end, the one DON!! of the first turn to give (fiche 2.4), the one card it pays for (fiche 2.3)',
        );
        self::assertSame('Fin de la phase Principale', $offer->actions[0]->kind->label());

        $tries = [[1 - $active, 'end_main_phase'], [$active, 'keep_hand'], [$active, 'end_main_phase:s0-c01']];
        foreach ($tries as $try) {
            $ruling = $referee->answer($game, $try[0], $try[1]);
            self::assertFalse($ruling->verdict->isAccepted(), $try[1]);
            self::assertSame('6.5.2', $ruling->verdict->rule);
            self::assertSame($game, $ruling->game);
        }

        $fact = TurnGames::endMainPhase($game)->log->facts[3];
        self::assertSame(
            ['seat' => $active, 'kind' => 'end_main_phase', 'cards' => [], 'answers' => 'end_main_phase'],
            $fact->toArray(),
        );
    }

    /**
     * 9.2.1.2, 1.2.2.2 — « n'a plus de cartes dans son deck »: the deck that the Draw phase empties ends the game for
     * its owner at the very next step (9.1.2), in that same turn, before its DON!! phase places anything — never at a
     * later draw that would fail. The opponent wins (1.2.1). Until fiche 2.6 the turns went on past an empty deck.
     */
    public function test_the_draw_that_empties_a_deck_ends_the_game_for_its_owner(): void
    {
        $game = TurnGames::setUp(5, TurnGames::ROBIN, TurnGames::KOALA);
        for ($turn = 1; $turn <= 200 && null === $game->state->outcome; ++$turn) {
            $game = TurnGames::endMainPhase(TurnGames::held($game)); // the count held: no draw of ADR 0462
            self::assertSame([], GameStateInvariants::violations($game->state));
        }

        $state = $game->state;
        $loser = $state->activeSeat;
        self::assertNotNull($loser);
        self::assertNotNull($state->outcome);
        self::assertSame(EndCause::EmptyDeck, $state->outcome->cause);
        self::assertSame('9.2.1.2', $state->outcome->cause->rule());
        self::assertSame(1 - $loser, $state->outcome->winner);
        self::assertSame(0, $state->seat($loser)->zone(ZoneKind::Deck)->count());
        self::assertGreaterThan(0, $state->seat(1 - $loser)->zone(ZoneKind::Deck)->count());
        self::assertSame(Phase::Don, $state->phase, 'the end comes right after the draw, before the DON!! phase');
        self::assertNull($state->pending);
    }

    /**
     * At the Main phase of turn T: a seat whose turns so far are k has 2k DON!! in its cost area (one fewer for the
     * first player, 6.4.1), at most ten (6.4.3); 5 cards in hand plus one per Draw phase, the first player's first
     * excepted (6.3.1). Nothing is played, so every DON!! of the cost area is active (6.2.4, 3.9.3).
     */
    private function assertCounted(GameState $state, int $seat, int $first): void
    {
        $turns = $seat === $first ? intdiv($state->turn + 1, 2) : intdiv($state->turn, 2);
        $dons = min(10, 2 * $turns - ($seat === $first && $turns > 0 ? 1 : 0));
        $hand = 5 + max(0, $turns - ($seat === $first ? 1 : 0));
        $side = $state->seat($seat);

        self::assertCount($dons, $side->donsIn(DonState::Active), sprintf('seat %d, turn %d', $seat, $state->turn));
        self::assertSame([], $side->donsIn(DonState::Rested));
        self::assertCount(10 - $dons, $side->donsIn(DonState::Deck));
        self::assertSame($hand, $side->zone(ZoneKind::Hand)->count(), sprintf('seat %d, turn %d', $seat, $state->turn));
    }
}
