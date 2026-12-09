<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\State;

use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\DieShape;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateInvariants;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\PhaseStep;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The invariants of the state (cyberpunk E8/1.1): six dice per seat, the cards of a deck spread across the areas.
 */
final class GameStateInvariantsTest extends TestCase
{
    public function test_a_placed_game_and_a_game_in_progress_hold(): void
    {
        self::assertSame([], GameStateInvariants::violations(States::placed()));
        self::assertSame([], GameStateInvariants::violations(States::midGame()));
    }

    public function test_the_two_requests_of_the_setup_hold_at_their_moment(): void
    {
        $choose = States::placed()->withRequest(new PendingRequest(1, RequestKind::FirstOrSecond));
        $mulligan = States::placed()->withFirstPlayer(1)->withRequest(new PendingRequest(1, RequestKind::Mulligan));

        self::assertSame([], GameStateInvariants::violations($choose));
        self::assertSame([], GameStateInvariants::violations($mulligan));
    }

    public function test_a_request_out_of_its_moment_is_reported_with_its_rule(): void
    {
        $decided = States::placed()->withFirstPlayer(0)->withRequest(new PendingRequest(0, RequestKind::FirstOrSecond));
        $early = States::placed()->withRequest(new PendingRequest(0, RequestKind::Mulligan));
        $late = States::midGame()->withRequest(new PendingRequest(0, RequestKind::Mulligan));

        self::assertSame(
            ['Who goes first is asked while nobody has said it (7.5.2).'],
            GameStateInvariants::violations($decided),
        );
        self::assertSame(
            ['The mulligan is asked once the player going first is known (7.9.2).'],
            GameStateInvariants::violations($early),
        );
        self::assertSame(
            ['The `mulligan` request is asked during the pre-game setup only (7.4).'],
            GameStateInvariants::violations($late),
        );
    }

    /** @return iterable<string, array{\Closure(): GameState, list<string>}> */
    public static function turnRequestsOutOfTheirMoment(): iterable
    {
        yield 'before the first turn' => [
            static fn (): GameState => States::placed()->withRequest(new PendingRequest(0, RequestKind::RollIn)),
            ['The `roll_in` request is asked during a turn only (8.1).'],
        ];
        yield 'a roll in in the Main Phase, to the other seat' => [
            static fn (): GameState => States::midGame()->withRequest(new PendingRequest(1, RequestKind::RollIn)),
            [
                'The `roll_in` request is asked in the start phase only (8.6.5).',
                'The `roll_in` request is asked to the turn player (8.6.5).',
                'A Gig is rolled in after the draw of the Start Phase (8.6, 8.6.4, 8.6.5).',
            ],
        ];
        yield 'a Main Phase during an attack' => [
            static fn (): GameState => States::turning()->withRequest(new PendingRequest(0, RequestKind::MainPhase)),
            ['The Main Phase is open only once the attack has ended (8.9, 9.24).'],
        ];
        yield 'a Main Phase in the Start Phase' => [
            static fn (): GameState => States::midGame()->withTurn(3, 0, Phase::Start)
                ->withRequest(new PendingRequest(0, RequestKind::MainPhase)),
            ['The `main_phase` request is asked in the main phase only (8.10).'],
        ];
        yield 'a React Step without an attack, to the attacker' => [
            static fn (): GameState => States::midGame()->withRequest(new PendingRequest(0, RequestKind::React)),
            [
                'The `react` request is asked in the React Step of an attack only (9.7).',
                'The `react` request is asked to the defending player (9.7.1).',
            ],
        ];
        yield 'a steal outside the Steal Step' => [
            static fn (): GameState => States::midGame()->withRequest(new PendingRequest(0, RequestKind::Steal)),
            ['The `steal` request is asked in the Steal Step of an attack only (11.5.1.4).'],
        ];
        yield 'a steal to the defender' => [
            static fn (): GameState => States::turning()->withRequest(new PendingRequest(1, RequestKind::Steal)),
            ['The `steal` request is asked to the attacking player (11.5.1.1.1).'],
        ];
    }

    /**
     * @param \Closure(): GameState $state
     * @param list<string>          $expected
     */
    #[DataProvider('turnRequestsOutOfTheirMoment')]
    public function test_a_request_of_the_turn_out_of_its_moment_is_reported_with_its_rule(
        \Closure $state,
        array $expected,
    ): void {
        self::assertSame($expected, GameStateInvariants::violations($state()));
    }

    public function test_a_request_of_the_turn_holds_at_its_moment(): void
    {
        $steal = States::turning()->withRequest(new PendingRequest(0, RequestKind::Steal));
        $main = States::midGame()->withRequest(new PendingRequest(0, RequestKind::MainPhase));
        $roll = States::midGame()->withTurn(3, 0, Phase::Start)->withPhaseStep(PhaseStep::Draw)
            ->withRequest(new PendingRequest(0, RequestKind::RollIn));

        self::assertSame([], GameStateInvariants::violations($steal));
        self::assertSame([], GameStateInvariants::violations($main));
        self::assertSame([], GameStateInvariants::violations($roll));
    }

    public function test_the_cards_of_a_deck_spread_across_the_areas_are_conserved(): void
    {
        self::assertSame([], GameStateInvariants::conservation(States::placed(42), States::midGame()));
    }

    public function test_a_lost_card_breaks_conservation(): void
    {
        $state = States::midGame();
        $seat = $state->seat(0);
        $lost = $state->withSeat($seat->withCards(ZoneKind::Trash, []));

        self::assertSame(['Card s0-m8 left the game\'s areas.'], GameStateInvariants::conservation($state, $lost));
    }

    public function test_a_card_from_nowhere_or_with_another_owner_breaks_conservation(): void
    {
        $state = States::placed();
        $seat = $state->seat(1);
        $hand = [new CardInstance('s1-m99', 'card-1', 1), $seat->cards(ZoneKind::Deck)[0]];
        $changed = $state->withSeat($seat->withCards(ZoneKind::Hand, [new CardInstance('s1-m1', 'card-2', 0)])
            ->withCards(ZoneKind::Deck, array_slice($seat->cards(ZoneKind::Deck), 1)));
        $added = $state->withSeat($seat->withCards(ZoneKind::Hand, $hand)
            ->withCards(ZoneKind::Deck, array_slice($seat->cards(ZoneKind::Deck), 1)));

        self::assertSame(
            ['Card s1-m1 changed its card or its owner (1.7.3).'],
            GameStateInvariants::conservation($state, $changed),
        );
        self::assertSame(
            ['Card s1-m99 entered the game from nowhere.'],
            GameStateInvariants::conservation($state, $added),
        );
    }

    public function test_a_card_twice_in_the_game_is_named(): void
    {
        $state = States::placed();
        $seat = $state->seat(0);
        $twice = $state->withSeat($seat->withCards(ZoneKind::Hand, [$seat->cards(ZoneKind::Deck)[0]]));

        self::assertSame(['Identity s0-m1 appears twice in the game.'], GameStateInvariants::violations($twice));
    }

    public function test_each_seat_owns_six_dice_one_of_each_shape(): void
    {
        $state = States::placed();
        $seat = $state->seat(0);
        $five = $state->withSeat($seat->withDice(ZoneKind::Fixer, array_slice($seat->dice(ZoneKind::Fixer), 1)));
        $seven = $state->withSeat($seat->withDice(ZoneKind::Gig, [new GigDie(0, DieShape::D4, 2)]));

        self::assertSame(['Seat 0 owns 0 d20, not one (6.1.1, 7.2).'], GameStateInvariants::violations($five));
        self::assertSame(['Seat 0 owns 2 d4, not one (6.1.1, 7.2).'], GameStateInvariants::violations($seven));
    }

    public function test_a_stolen_gig_still_counts_for_its_owner(): void
    {
        $state = States::midGame();

        self::assertSame(1, $state->seat(0)->dice(ZoneKind::Gig)[1]->owner, 'the d6 of seat 1 is in seat 0\'s area');
        self::assertSame([], GameStateInvariants::violations($state));
    }

    public function test_a_die_of_the_fixer_area_shows_its_highest_value_and_a_gig_its_roll(): void
    {
        $state = States::placed();
        $zero = $state->seat(0);
        $dice = $zero->dice(ZoneKind::Fixer);
        $lowered = $state->withSeat($zero
            ->withDice(ZoneKind::Fixer, [$dice[0]->withValue(4), ...array_slice($dice, 1)]));
        $rolled = $state->withSeat($zero->withDice(ZoneKind::Fixer, array_slice($dice, 1))
            ->withDice(ZoneKind::Gig, [$dice[0]->withValue(4)]));

        self::assertSame(
            ['The d20 of seat 0 in the fixer area of seat 0 shows 4, not its highest value 20 (ADR 0666).'],
            GameStateInvariants::violations($lowered),
        );
        self::assertSame([], GameStateInvariants::violations($rolled), '8.6.5.2: the roll replaces the fixer value');
        self::assertSame([], GameStateInvariants::violations($state));
    }

    public function test_a_die_without_a_value_is_not_built(): void
    {
        foreach ([0, 21] as $value) {
            try {
                new GigDie(0, DieShape::D20, $value);
                self::fail(sprintf('A d20 showing %d was built.', $value));
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
        self::assertSame(20, GigDie::atFixer(0, DieShape::D20)->value);
    }

    public function test_ready_or_spent_lives_on_the_field_the_legends_and_the_eddies_only(): void
    {
        $state = States::placed();
        $seat = $state->seat(0);
        $deck = $seat->cards(ZoneKind::Deck);
        $broken = $state->withSeat($seat
            ->withCards(ZoneKind::Hand, [$deck[0]->withReadiness(Readiness::Ready)])
            ->withCards(ZoneKind::Eddies, [$deck[1]])
            ->withCards(ZoneKind::Deck, array_slice($deck, 2)));

        self::assertSame([
            'Card s0-m1 in the hand area of seat 0 is ready or spent (8.6.3).',
            'Card s0-m2 in the eddies area of seat 0 is neither ready nor spent (8.6.3).',
        ], GameStateInvariants::violations($broken));
    }

    public function test_the_faces_and_owners_of_the_piles(): void
    {
        $state = States::placed();
        $zero = $state->seat(0);
        $one = $state->seat(1);
        $theirs = $one->cards(ZoneKind::Deck)[0];
        $deck = $zero->cards(ZoneKind::Deck);
        $broken = $state
            ->withSeat($zero
                ->withCards(ZoneKind::Deck, [$deck[0]->withFaceUp(true), ...array_slice($deck, 1)])
                ->withCards(ZoneKind::Trash, [$theirs->withFaceUp(true)]))
            ->withSeat($one->withCards(ZoneKind::Deck, array_slice($one->cards(ZoneKind::Deck), 1)));

        self::assertSame([
            'Card s0-m1 in the deck area of seat 0 is face up (5.5.3, 5.3.2.1).',
            'Card s1-m1 in the trash area of seat 0 is owned by seat 1 (5.9.4.1).',
        ], GameStateInvariants::violations($broken));
    }

    public function test_the_turn_fields_agree(): void
    {
        $state = States::placed();

        self::assertSame(
            ['Before the first turn no seat is active and no phase runs (7.4).'],
            GameStateInvariants::violations($state->withTurn(0, 1, null)),
        );
        self::assertSame(
            ['Turn 1 has a phase, an active seat and a first player (8.1, 7.5.2).'],
            GameStateInvariants::violations($state->withTurn(1, 1, Phase::Start)),
        );
        self::assertSame(
            ['The first turn is the first player\'s (7.5.2).'],
            GameStateInvariants::violations($state->withFirstPlayer(0)->withTurn(1, 1, Phase::Start)),
        );
        self::assertSame([], GameStateInvariants::violations($state->withFirstPlayer(1)->withTurn(1, 1, Phase::Start)));
    }

    public function test_the_controller_is_read_from_the_area_never_stored(): void
    {
        $state = States::midGame();

        self::assertSame(0, $state->controllerOf('s0-m5'), 'on the field (1.7.2)');
        self::assertSame(0, $state->controllerOf('s0-l2'), 'in the Legends area (1.7.2)');
        self::assertSame(0, $state->controllerOf('s0-m6'), 'in the Eddies area (1.7.2)');
        self::assertNull($state->controllerOf('s0-m1'), 'in the hand: not in play');
        self::assertNull($state->controllerOf('s0-m8'), 'in the trash');
        self::assertNull($state->controllerOf('nowhere'));
    }
}
