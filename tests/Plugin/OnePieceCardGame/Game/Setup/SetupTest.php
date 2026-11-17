<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Setup;

use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactLog;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Move\Draw;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Setup\LifeAndFirstTurn;
use App\Plugin\OnePieceCardGame\Game\Setup\OpeningHands;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateInvariants;
use App\Plugin\OnePieceCardGame\Game\State\PendingRequest;
use App\Plugin\OnePieceCardGame\Game\State\Phase;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * 5.2.1 from end to end, through THE loop (`Referee`): two real decks, a seed, a sequence of answers — and every state
 * on the way holds the invariants of fiche 1.1.
 */
final class SetupTest extends TestCase
{
    private const string ROBIN = 'robin_dalen_11_12_2026';
    private const string KOALA = 'koala_hand_cream_11_10_2026';

    public function test_the_setup_reaches_the_first_turn_through_three_answers(): void
    {
        $game = SetupGames::started(7, self::ROBIN, self::KOALA);
        $this->assertAsked($game, RequestKind::FirstOrSecond, ['play_first', 'play_second']);
        $chooser = $this->asked($game)->seat;
        self::assertSame(3, $game->state->draws, 'two shuffles and the draw of who chooses');

        $game = $this->answer($game, $chooser, 'play_first');
        self::assertSame($chooser, $game->state->firstPlayer);
        $this->assertAsked($game, RequestKind::Mulligan, ['keep_hand', 'redraw_hand']);
        self::assertSame($chooser, $this->asked($game)->seat, 'the first player is asked first (5.2.1.6)');
        foreach ($game->state->seats as $seat) {
            self::assertSame(5, $seat->zone(ZoneKind::Hand)->count());
            self::assertSame(45, $seat->zone(ZoneKind::Deck)->count());
        }

        $game = $this->answer($game, $chooser, 'keep_hand');
        self::assertSame(1 - $chooser, $this->asked($game)->seat);
        $game = $this->answer($game, 1 - $chooser, 'redraw_hand');

        $state = $game->state;
        self::assertSame([1, $chooser, Phase::Main], [$state->turn, $state->activeSeat, $state->phase]);
        foreach ($state->seats as $seat) {
            $life = SetupGames::corpus()->card($seat->zone(ZoneKind::Leader)->cards[0]->cardNumber)->life;
            self::assertSame($life, $seat->zone(ZoneKind::Life)->count());
            self::assertSame(45 - $life, $seat->zone(ZoneKind::Deck)->count());
        }
        self::assertSame(3, $game->log->count());
        // its end, the one DON!! of the first turn to give (fiche 2.4), its one card of cost 1 it pays for (fiche 2.3)
        $this->assertAsked($game, RequestKind::Main, [
            'end_main_phase',
            sprintf('give_don:s%d-c00=1', $chooser),
            'play_card:s1-c01',
        ]);
        self::assertSame($chooser, $this->asked($game)->seat, 'the turn takes over: the first player\'s Main phase');
    }

    public function test_the_facts_name_the_actions_they_record(): void
    {
        $game = $this->played(7, ['play_second', 'redraw_hand', 'keep_hand']);
        $chooser = $game->log->facts[0]->seat;

        self::assertSame([
            ['seat' => $chooser, 'kind' => 'choose_turn_order', 'cards' => [], 'option' => 'second',
                'answers' => 'play_second'],
            ['seat' => 1 - $chooser, 'kind' => 'mulligan', 'cards' => [], 'option' => 'redraw',
                'answers' => 'redraw_hand'],
            ['seat' => $chooser, 'kind' => 'mulligan', 'cards' => [], 'option' => 'keep', 'answers' => 'keep_hand'],
        ], array_map(static fn (Fact $fact): array => $fact->toArray(), $game->log->facts));
        self::assertSame(1 - $chooser, $game->state->firstPlayer);
    }

    public function test_replaying_the_log_from_its_origin_gives_the_same_bytes(): void
    {
        $game = $this->played(11, ['play_first', 'redraw_hand', 'redraw_hand']);
        $referee = SetupGames::referee();

        self::assertSame(SetupGames::bytes($game->state), SetupGames::bytes($referee->replay($game->log)));
        $reread = FactLog::fromArray(json_decode(json_encode($game->log->toArray(), JSON_THROW_ON_ERROR), true));
        self::assertSame(SetupGames::bytes($game->state), SetupGames::bytes($referee->replay($reread)));
        self::assertSame(SetupGames::bytes($game->state), SetupGames::bytes($game->log->replay($referee->rules())));
        self::assertSame(0, $game->log->origin->draws, 'the origin is the state before any imposed step');
    }

    public function test_the_same_seed_gives_the_same_game_and_another_seed_another(): void
    {
        $one = $this->played(42, ['play_first', 'redraw_hand', 'keep_hand']);
        $two = $this->played(42, ['play_first', 'redraw_hand', 'keep_hand']);
        $other = $this->played(43, ['play_first', 'redraw_hand', 'keep_hand']);

        self::assertSame(SetupGames::bytes($one->state), SetupGames::bytes($two->state));
        self::assertNotSame(SetupGames::bytes($one->state), SetupGames::bytes($other->state));
    }

    public function test_an_answer_outside_the_offer_is_refused_with_its_rule_and_changes_nothing(): void
    {
        $game = SetupGames::started(7, self::ROBIN, self::KOALA);
        $chooser = $this->asked($game)->seat;
        $referee = SetupGames::referee();

        $attempts = [[$chooser, 'keep_hand'], [1 - $chooser, 'play_first'], [$chooser, 'play_first:s0-c01']];
        foreach ($attempts as [$seat, $id]) {
            $ruling = $referee->answer($game, $seat, $id);
            self::assertFalse($ruling->verdict->isAccepted(), $id);
            self::assertSame('5.2.1.5', $ruling->verdict->rule);
            self::assertSame($game, $ruling->game);
            self::assertSame(0, $ruling->game->log->count());
        }
    }

    public function test_a_redraw_returns_the_whole_hand_and_draws_five_again(): void
    {
        $game = $this->played(5, ['play_first']);
        $first = $game->state->firstPlayer;
        self::assertNotNull($first);
        $before = $game->state->seat($first);

        $after = $this->answer($game, $first, 'redraw_hand');
        $seat = $after->state->seat($first);

        self::assertSame($game->state->draws + 1, $after->state->draws, 'one shuffle (5.2.1.6.1)');
        self::assertSame(5, $seat->zone(ZoneKind::Hand)->count());
        $pool = [...$before->zone(ZoneKind::Deck)->ids(), ...$before->zone(ZoneKind::Hand)->ids()];
        $redrawn = [...$seat->zone(ZoneKind::Deck)->ids(), ...$seat->zone(ZoneKind::Hand)->ids()];
        sort($pool);
        sort($redrawn);
        self::assertSame($pool, $redrawn);
        self::assertSame($game->state->seat(1 - $first)->toArray(), $after->state->seat(1 - $first)->toArray());
    }

    /** « la carte du dessus de son deck soit au-dessous de sa zone de Vie » (5.2.1.7), on a deck in a known order. */
    public function test_the_top_card_of_the_deck_goes_to_the_bottom_of_the_life(): void
    {
        $state = SetupGames::origin(1, self::ROBIN, self::KOALA)->withFirstPlayer(0);
        foreach ([0, 1] as $index) {
            $state = $state->withSeat(Draw::cards($state->seat($index), OpeningHands::SIZE));
        }
        $deck = $state->seat(0)->zone(ZoneKind::Deck)->ids();

        $after = (new LifeAndFirstTurn(SetupGames::corpus()))->next($state);

        self::assertNotNull($after);
        $life = $after->seat(0)->zone(ZoneKind::Life)->ids();
        self::assertSame(array_reverse(array_slice($deck, 0, count($life))), $life);
        self::assertSame($deck[0], $life[count($life) - 1], 'the top of the deck is the bottom of the Life');
        self::assertSame(array_slice($deck, count($life)), $after->seat(0)->zone(ZoneKind::Deck)->ids());
        self::assertFalse($after->seat(0)->zone(ZoneKind::Life)->cards[0]->faceUp);
    }

    public function test_rewinding_to_no_fact_gives_the_first_request_again(): void
    {
        $game = $this->played(9, ['play_first', 'keep_hand']);
        $referee = SetupGames::referee();

        $start = SetupGames::bytes(SetupGames::started(9, self::ROBIN, self::KOALA)->state);
        self::assertSame($start, SetupGames::bytes($referee->rewind($game, 0)->state));
        $one = SetupGames::bytes($this->played(9, ['play_first'])->state);
        self::assertSame($one, SetupGames::bytes($referee->rewind($game, 1)->state));
    }

    /** @return iterable<string, array{string, string}> */
    public static function pairs(): iterable
    {
        $lists = SetupGames::LISTS;
        foreach ($lists as $position => $list) {
            $other = $lists[($position + 1) % count($lists)];
            yield $list . ' against ' . $other => [$list, $other];
        }
    }

    #[DataProvider('pairs')]
    public function test_every_list_of_the_folder_passes_the_setup(string $list0, string $list1): void
    {
        $game = $this->played(3, ['play_first', 'redraw_hand', 'redraw_hand'], $list0, $list1);

        self::assertSame(1, $game->state->turn);
        self::assertSame(Phase::Main, $game->state->phase);
    }

    /** @param list<string> $answers each to the seat asked, in order */
    private function played(
        int $seed,
        array $answers,
        string $list0 = self::ROBIN,
        string $list1 = self::KOALA,
    ): LiveGame {
        $game = SetupGames::started($seed, $list0, $list1);
        $this->assertHolds($game->state);
        foreach ($answers as $answer) {
            $game = $this->answer($game, $this->asked($game)->seat, $answer);
        }

        return $game;
    }

    private function answer(LiveGame $game, int $seat, string $actionId): LiveGame
    {
        $ruling = SetupGames::referee()->answer($game, $seat, $actionId);
        self::assertTrue($ruling->verdict->isAccepted(), (string) $ruling->verdict->reason);
        $this->assertHolds($ruling->game->state);

        return $ruling->game;
    }

    private function asked(LiveGame $game): PendingRequest
    {
        $pending = $game->state->pending;
        self::assertNotNull($pending);

        return $pending;
    }

    /** @param list<string> $ids */
    private function assertAsked(LiveGame $game, RequestKind $kind, array $ids): void
    {
        $offer = SetupGames::referee()->offer($game);
        self::assertNotNull($offer);
        self::assertSame($kind, $offer->request->kind);
        self::assertSame($ids, array_map(static fn ($action): string => $action->id, $offer->actions));
    }

    private function assertHolds(GameState $state): void
    {
        self::assertSame([], GameStateInvariants::violations($state));
        self::assertSame(SetupGames::bytes($state), SetupGames::bytes(GameState::fromArray($state->toArray())));
    }
}
