<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredGame;
use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredPoint;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\DieShape;
use App\Plugin\CyberpunkTCG\Game\State\GameEnd;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\PhaseStep;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Game\Turn\TurnStep;
use App\Tests\Plugin\CyberpunkTCG\Game\Card\Corpus;
use App\Tests\Plugin\CyberpunkTCG\Game\Declared\TurnDeclarations;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\SlugCharacteristics;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\TurnStates;
use PHPUnit\Framework\TestCase;

/**
 * The Start Phase (8.6), step by step — cyberpunk E8/2.6: check, effects, ready, draw, the roll in asked and answered,
 * the Main Phase opened, then nothing more played. Its steps and 7.7.4 are played on a declared game (E8/2.11); the
 * positions no short declaration reaches — seven Gigs or an empty deck at the start of a turn, an empty fixer area —
 * stay written by hand on the state of `TurnStates::main()`, its seat 0 put back at the start of its turn 3.
 */
final class StartPhaseTest extends TestCase
{
    /**
     * Seat 0's turn 3 in the declared game of `TurnDeclarations` (cyberpunk E8/2.11): its sale and its Legends spent on
     * turn 1, its Unit on the field.
     */
    public function test_a_start_phase_takes_its_steps_one_by_one_asks_the_roll_in_and_opens_the_main_phase(): void
    {
        $game = self::game();
        $start = $game->to(DeclaredPoint::phase(3, Phase::Start));
        self::assertSame(
            ['s0-l1:spent', 's0-l2:spent', 's0-l3:spent', 's0-m37:spent'],
            self::readiness($start->state, 0, ZoneKind::Legends, ZoneKind::Eddies),
        );
        $top = $start->state->seat(0)->cards(ZoneKind::Deck)[0]->id;

        $asked = $game->to(DeclaredPoint::request(RequestKind::RollIn, 0, 3), $start->log, $start->state);
        $state = $asked->state;

        self::assertSame(['check_seven_gigs', 'start_of_turn_effects', 'ready', 'draw'], array_map(
            static fn (StepTaken $step): string => $step->step->value,
            $asked->steps,
        ));
        self::assertSame(PhaseStep::Draw, $state->phaseStep);
        self::assertSame(
            ['s0-l1:ready', 's0-l2:ready', 's0-l3:ready', 's0-m37:ready', 's0-m01:ready'],
            self::readiness($state, 0, ZoneKind::Legends, ZoneKind::Eddies, ZoneKind::Field),
            '8.6.3: the spent cards of the field, the Legends and the Eddies area are readied',
        );
        self::assertSame($top, array_slice($state->seat(0)->cards(ZoneKind::Hand), -1)[0]->id, '8.6.4');

        $rolled = $game->referee->answer($state, 0, 'roll_gig:s0-d6');
        self::assertTrue($rolled->isAccepted());
        self::assertSame(['owner' => 0, 'shape' => 'd6', 'value' => 5], array_slice(
            $rolled->state->seat(0)->dice(ZoneKind::Gig),
            -1,
        )[0]->toArray(), '8.6.5.2: the value declared (ADR 0688)');
        self::assertSame($state->randomDraws + 1, $rolled->state->randomDraws, 'the one draw of the phase');
        $again = $game->referee->answer($state, 0, 'roll_gig:s0-d6')->state;
        self::assertSame($rolled->state->toArray(), $again->toArray(), 'the same declaration, the same roll');

        $open = $game->referee->advance($rolled->state);
        self::assertSame(TurnStep::OpenMainPhase, $open?->step);
        self::assertSame([Phase::Main, null], [$open->state->phase, $open->state->phaseStep]);
        self::assertSame(['seat' => 0, 'kind' => 'main_phase'], $open->state->request?->toArray());
        self::assertNull($game->referee->advance($open->state), 'the turn player is asked: no step until it answers');
    }

    public function test_an_action_of_the_main_phase_from_the_other_seat_is_refused_with_its_rule(): void
    {
        $main = TurnStates::main();
        $referee = Referee::for($main, null, new SlugCharacteristics());
        self::assertContains('pass_turn', array_map(
            static fn (LegalAction $action): string => $action->id,
            $referee->offer($main)->actions ?? [],
        ), '8.9: offered to the turn player');

        $refused = $referee->answer($main, 1, 'pass_turn');

        self::assertSame([false, '8.10', null], [$refused->isAccepted(), $refused->verdict->rule, $refused->fact]);
        self::assertSame($main, $refused->state);
    }

    public function test_the_d20_is_refused_while_another_gig_remains_in_the_fixer_area(): void
    {
        $state = TurnStates::rollIn(DieShape::D20, DieShape::D6);
        $referee = Referee::for($state);

        self::assertFalse($referee->answer($state, 0, 'roll_gig:s0-d20')->isAccepted(), '8.6.5.1.1');
        self::assertFalse($referee->answer($state, 1, 'roll_gig:s0-d6')->isAccepted(), 'the turn player only');
        $last = $referee->answer(TurnStates::rollIn(DieShape::D20), 0, 'roll_gig:s0-d20');
        self::assertTrue($last->isAccepted());
        self::assertSame([], $last->state->seat(0)->dice(ZoneKind::Fixer));
    }

    public function test_seven_gigs_at_the_start_of_the_turn_win_before_anything_else(): void
    {
        $six = array_map(static fn (DieShape $shape): GigDie => new GigDie(0, $shape, 1), DieShape::cases());
        $state = self::start();
        $state = $state
            ->withSeat($state->seat(0)->withDice(ZoneKind::Fixer, [])
                ->withDice(ZoneKind::Gig, [...$six, new GigDie(1, DieShape::D4, 3)]))
            ->withSeat($state->seat(1)->withDice(ZoneKind::Gig, []));
        $referee = Referee::for($state);

        $check = $referee->advance($state);
        self::assertNotNull($check);

        self::assertSame([TurnStep::CheckSevenGigs, ['gigs' => 7]], [$check->step, $check->revealed]);
        self::assertSame([0, GameEnd::SevenGigs], [$check->state->result?->winner, $check->state->result?->cause]);
        self::assertNull($referee->advance($check->state), 'the game is over: nothing more of the phase');
    }

    public function test_a_draw_from_an_empty_deck_loses_and_nothing_is_asked(): void
    {
        $state = self::start();
        $state = $state->withSeat($state->seat(0)->withCards(ZoneKind::Deck, []));
        $referee = Referee::for($state);

        [$steps, $lost] = self::advance($referee, $state);

        self::assertSame(['check_seven_gigs', 'start_of_turn_effects', 'ready', 'draw'], $steps);
        self::assertSame([1, GameEnd::EmptyDeck], [$lost->result?->winner, $lost->result?->cause]);
        self::assertNull($lost->request);
    }

    public function test_an_empty_fixer_area_rolls_nothing_and_opens_the_main_phase(): void
    {
        $six = array_map(static fn (DieShape $shape): GigDie => new GigDie(0, $shape, 1), DieShape::cases());
        $state = self::start();
        $state = $state->withSeat($state->seat(0)->withDice(ZoneKind::Fixer, [])->withDice(ZoneKind::Gig, $six));
        $referee = Referee::for($state);

        [$steps, $open] = self::advance($referee, $state);

        self::assertSame(['check_seven_gigs', 'start_of_turn_effects', 'ready', 'draw', 'open_main_phase'], $steps);
        self::assertSame(RequestKind::MainPhase, $open->request?->kind);
        self::assertSame($state->randomDraws, $open->randomDraws, 'no roll, no draw');
        self::assertSame(0, $open->emptyFixerTurns, 'seat 1 still has its fixer dice (1.11.1)');
    }

    /** 7.7.4: on turn 1 the two Legends spent by the setup are not readied; from turn 2 on, they are (E8/2.11). */
    public function test_the_legends_spent_by_the_setup_stay_spent_on_turn_1_only(): void
    {
        $game = self::game();

        $first = $game->to(DeclaredPoint::step(1, PhaseStep::Ready))->state;
        $third = $game->to(DeclaredPoint::step(3, PhaseStep::Ready))->state;

        self::assertSame(['s0-l1:spent', 's0-l2:spent', 's0-l3:ready'], self::readiness($first, 0, ZoneKind::Legends));
        self::assertSame(['s0-l1:ready', 's0-l2:ready', 's0-l3:ready'], self::readiness($third, 0, ZoneKind::Legends));
    }

    /** Seat 0 at the start of its turn `$turn`, nobody asked, no step of the phase taken. */
    private static function start(int $turn = 3): GameState
    {
        return TurnStates::main()->withRequest(null)->withTurn($turn, 0, Phase::Start);
    }

    /**
     * Every imposed step until a request is open, the game over or nothing is left to take.
     *
     * @return array{list<string>, GameState}
     */
    private static function advance(Referee $referee, GameState $state): array
    {
        $steps = [];
        while (null !== $step = $referee->advance($state)) {
            $steps[] = $step->step->value;
            $state = $step->state;
            if (null !== $state->request && RequestKind::MainPhase !== $state->request->kind) {
                break;
            }
        }

        return [$steps, $state];
    }

    /** @return list<string> `id:readiness` of the cards of the zones, in order */
    private static function readiness(GameState $state, int $seat, ZoneKind ...$zones): array
    {
        $cards = [];
        foreach ($zones as $zone) {
            $cards = [...$cards, ...array_map(
                static fn (CardInstance $card): string => $card->id . ':' . $card->readiness?->value,
                $state->seat($seat)->cards($zone),
            )];
        }

        return $cards;
    }

    /** The declared game of `TurnDeclarations`, its cards' abilities read from the CardAst as a session reads them. */
    private static function game(): DeclaredGame
    {
        $cards = Corpus::cards();

        $declaration = TurnDeclarations::declaration();

        return DeclaredGame::of(TurnDeclarations::origin(), $declaration, $cards, $cards->abilities());
    }
}
