<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Effect\Delayed;
use App\Plugin\CyberpunkTCG\Game\Effect\ProgramCost;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\DieShape;
use App\Plugin\CyberpunkTCG\Game\State\Effect\DelayedTiming;
use App\Plugin\CyberpunkTCG\Game\State\Effect\DelayedTrigger;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectSource;
use App\Plugin\CyberpunkTCG\Game\State\EffectInvariants;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateInvariants;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\HeldCards;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\SlugCharacteristics;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\TurnStates;
use PHPUnit\Framework\TestCase;

/**
 * The Programs' text, the choices and the triggers an effect creates — cyberpunk E8/2.17: each game written as the
 * CardAst of the corpus prints its lines, played by the engine's loop.
 */
final class ProgramsAndChoicesTest extends TestCase
{
    private const string PROGRAM = 'program-1-text';

    /** 4.14.2: in no area while its text resolves, held by its effect, then on top of its owner's trash. */
    public function test_a_program_is_held_by_its_effect_then_enters_its_owner_s_trash(): void
    {
        [$referee, $state] = self::game([self::program(0, [LineAbilities::draw(1)])]);

        $played = $referee->answer($state, 0, 'play_program:s0-m4')->state;
        self::assertNull($played->seat(0)->zoneOf('s0-m4'), '4.14.2: outside of every area');
        self::assertArrayHasKey('s0-m4', HeldCards::of($played));
        self::assertSame([], EffectInvariants::violations($played));
        self::assertSame([], GameStateInvariants::violations($played));
        self::assertNull($played->request, '10.11.1: the Main Phase is closed while it resolves');

        $settled = $referee->settle($played);
        self::assertContains('s0-m11', EffectGames::hand($settled->state), 'its text resolved: draw 1');
        self::assertSame('s0-m4', $settled->state->seat(0)->cards(ZoneKind::Trash)[0]->id, '5.9.4: on top');
        self::assertSame(['card' => 's0-m4', 'printed' => self::PROGRAM, 'to' => 'trash'], self::revealed(
            $settled->steps,
            'program',
        ));
        self::assertSame('main_phase', $settled->state->request?->kind->value, 'the Main Phase resumes');
    }

    /** 10.31, FAQ A79: « Choose one effect » asks the controller, every option offered; the one taken resolves. */
    public function test_choose_one_asks_its_chooser_and_resolves_the_option_taken(): void
    {
        [$referee, $state] = self::game([
            self::program(0, [self::choice('one', [[LineAbilities::draw(2)], [LineAbilities::draw(1)]])]),
            ['index' => 1, 'text' => 'a // b', 'genre' => 'choice_options', 'rule' => '10.31', 'status' => 'read',
                'ofLine' => 0],
        ]);
        $state = self::twoInDeck($state);

        $asked = $referee->settle($referee->answer($state, 0, 'play_program:s0-m4')->state)->state;
        self::assertSame('choose_option', $asked->request?->kind->value);
        self::assertSame(['choose_option:o0', 'choose_option:o1'], self::ids($referee, $asked));

        $settled = $referee->settle($referee->answer($asked, 0, 'choose_option:o1')->state);
        self::assertSame(['s0-m12'], array_map(
            static fn (CardInstance $card): string => $card->id,
            $settled->state->seat(0)->cards(ZoneKind::Deck),
        ), 'the option taken draws 1, not 2');
        self::assertSame(1, self::revealed($settled->steps, 'choice'));
        self::assertSame('s0-m4', $settled->state->seat(0)->cards(ZoneKind::Trash)[0]->id);
    }

    /** FAQ A215, A269: « choose both » resolves its options one after the other, in printed order, asking nothing. */
    public function test_choose_both_resolves_every_option_in_printed_order(): void
    {
        [$referee, $state] = self::game([self::program(0, [self::choice('both', [[LineAbilities::draw(1)], [
            LineAbilities::draw(1),
        ]])])]);
        $state = self::twoInDeck($state);

        $settled = $referee->settle($referee->answer($state, 0, 'play_program:s0-m4')->state);
        self::assertSame('both', self::revealed($settled->steps, 'choice'));
        self::assertContains('s0-m11', EffectGames::hand($settled->state));
        self::assertContains('s0-m12', EffectGames::hand($settled->state));
        self::assertSame('main_phase', $settled->state->request?->kind->value);
    }

    /** 8.16.1: « at the end of this turn » fires once at the turn's end, pending, then is gone. */
    /**
     * « Draw 1. You may draw 2 instead. » (bonnie-and-clyde's form): the « may » is asked before the instruction it
     * would replace; applied, that one is passed; declined, it resolves and the « may » is passed.
     */
    public function test_a_may_instead_is_asked_first_and_replaces_only_when_applied(): void
    {
        [$referee, $state] = self::game([self::program(0, [
            LineAbilities::draw(1),
            LineAbilities::draw(2, ['link' => 'instead', 'modality' => 'may']),
        ])]);
        $state = self::twoInDeck($state);
        $asked = $referee->settle($referee->answer($state, 0, 'play_program:s0-m4')->state);
        self::assertSame('optional_effect', $asked->state->request?->kind->value);
        self::assertSame('effects.0', self::revealed($asked->steps, 'instead'));

        $applied = $referee->settle($referee->answer($asked->state, 0, 'apply_effect')->state)->state;
        self::assertSame([], $applied->seat(0)->cards(ZoneKind::Deck), 'drew 2 instead');
        $declined = $referee->settle($referee->answer($asked->state, 0, 'decline_effect')->state)->state;
        self::assertCount(1, $declined->seat(0)->cards(ZoneKind::Deck), 'drew 1');
        self::assertSame('main_phase', $declined->request?->kind->value);
    }

    public function test_a_created_trigger_fires_at_the_end_of_its_turn(): void
    {
        [$referee, $state] = self::game([self::program(0, [
            ['kind' => 'delayed', 'trigger' => ['kind' => 'text', 'timing' => 'end_of_this_turn',
                'text' => 'at the end of this turn'], 'effects' => [LineAbilities::draw(1)],
                'text' => 'draw 1 at the end of this turn'],
        ])]);

        $settled = $referee->settle($referee->answer($state, 0, 'play_program:s0-m4')->state);
        self::assertSame('end_of_this_turn', self::revealed($settled->steps, 'created')['timing'] ?? null);
        self::assertCount(1, $settled->state->effects->delayed);
        self::assertNotContains('s0-m11', EffectGames::hand($settled->state), 'not yet');

        $fired = [];
        $state = $referee->answer($settled->state, 0, 'pass_turn')->state;
        while (null !== $step = $referee->advance($state)) {
            $state = $step->state;
            $fired = [...$fired, ...$step->revealed['fired'] ?? []];
            if ('begin_turn' === $step->step->value) {
                break;
            }
        }
        self::assertCount(1, $fired);
        self::assertSame([], $state->effects->delayed, 'it fires once');
        self::assertContains('s0-m11', EffectGames::hand($state), 'its effect resolved');
    }

    /** A trigger whose moment cannot come any more lapses at the end of a turn, without firing. */
    public function test_a_trigger_past_its_deadline_lapses(): void
    {
        $source = new EffectSource('s0-m5', 'unit-3', 0, 0, ZoneKind::Field, true);
        $next = new DelayedTrigger($source, 0, 0, 'effects.1', DelayedTiming::NextTimeThisTurn, 3, []);
        $later = new DelayedTrigger($source, 1, 0, 'effects.1', DelayedTiming::EndOfYourTurn, 3, []);
        $state = TurnStates::main()->withTurn(3, 0, Phase::Main);
        $state = $state->withEffects($state->effects->withDelayed([$next, $later]));

        [$unchanged, $fired] = Delayed::fired($state);
        self::assertSame([], $fired, 'neither is due at the end of seat 0\'s turn');
        [$lapsed, $gone] = Delayed::lapsed($unchanged);
        self::assertSame(['next_time_this_turn'], array_column($gone, 'timing'));
        self::assertSame([$later], $lapsed->effects->delayed);
    }

    /** FAQ A56: carnage's « -1 €$ for each friendly Gig with 8+ value, to a minimum of 1 € $ » changes the €$ paid. */
    public function test_a_program_s_cost_change_reads_its_friendly_gigs(): void
    {
        $line = [
            'index' => 0, 'text' => 'cost', 'genre' => 'persistent', 'rule' => '10.22', 'status' => 'read',
            'ability' => ['triggers' => [], 'quick' => false, 'cost' => null, 'condition' => null, 'effects' => [],
                'costChanges' => [[
                    'kind' => 'instruction', 'verb' => 'play', 'text' => 'Play this Program for -1 €$…',
                    'target' => ['ref' => 'this', 'types' => ['program'], 'text' => 'this Program'],
                    'costChange' => ['value' => -1], 'minimum' => 1,
                    'forEach' => ['quantifier' => 'each', 'allegiance' => 'friendly', 'types' => ['gig'],
                        'filters' => [['property' => 'value', 'comparison' => 'ge', 'value' => 8, 'text' => '8+']],
                        'text' => 'each friendly Gig with 8+ value'],
                ]]],
        ];
        $costs = new ProgramCost(new LineAbilities(['program-5-text' => [$line]]));
        $gigs = static fn (int ...$values): GameState => TurnStates::main()->withSeat(TurnStates::main()->seat(0)
            ->withDice(ZoneKind::Gig, array_values(array_map(
                static fn (int $v): GigDie => new GigDie(0, DieShape::D20, $v),
                $values,
            ))));

        self::assertSame(5, $costs->of($gigs(3, 7), 0, 'program-5-text', 5));
        self::assertSame(3, $costs->of($gigs(8, 12, 2), 0, 'program-5-text', 5));
        self::assertSame(1, $costs->of($gigs(8, 9, 10, 11, 12, 13), 0, 'program-5-text', 5), 'to a minimum of 1');
        self::assertSame(0, $costs->of($gigs(8), 0, 'program-0-text', 0), 'no line, no change');
    }

    /**
     * @param list<array<string, mixed>> $lines
     *
     * @return array{Referee, GameState}
     */
    private static function game(array $lines): array
    {
        $state = TurnStates::main();
        $owner = $state->seat(0);
        $state = $state->withSeat($owner->withCards(ZoneKind::Hand, array_map(
            static fn (CardInstance $card): CardInstance => 's0-m4' === $card->id
                ? new CardInstance('s0-m4', self::PROGRAM, 0)
                : $card,
            $owner->cards(ZoneKind::Hand),
        )));
        $abilities = new LineAbilities([self::PROGRAM => $lines]);

        return [Referee::for($state, null, new SlugCharacteristics(), $abilities), $state];
    }

    /**
     * @param list<array<string, mixed>> $effects
     *
     * @return array<string, mixed>
     */
    private static function program(int $index, array $effects): array
    {
        return ['index' => $index, 'text' => 'program line', 'genre' => 'program_effect', 'rule' => '4.14',
            'status' => 'read', 'ability' => ['triggers' => [], 'quick' => false, 'cost' => null,
                'condition' => null, 'effects' => $effects]];
    }

    /**
     * @param list<list<array<string, mixed>>> $options
     *
     * @return array<string, mixed>
     */
    private static function choice(string $mode, array $options): array
    {
        return ['kind' => 'choice', 'mode' => $mode, 'text' => 'Choose one effect', 'options' => array_map(
            static fn (array $effects): array => ['text' => 'an option', 'effects' => $effects],
            $options,
        )];
    }

    private static function twoInDeck(GameState $state): GameState
    {
        return $state->withSeat($state->seat(0)->withCards(ZoneKind::Deck, [
            new CardInstance('s0-m11', 'unit-1-c', 0),
            new CardInstance('s0-m12', 'unit-1-d', 0),
        ]));
    }

    /** @param list<StepTaken> $steps */
    private static function revealed(array $steps, string $key): mixed
    {
        foreach ($steps as $step) {
            if (\array_key_exists($key, $step->revealed)) {
                return $step->revealed[$key];
            }
        }

        self::fail(sprintf('No step reveals « %s ».', $key));
    }

    /** @return list<string> */
    private static function ids(Referee $referee, GameState $state): array
    {
        return array_map(static fn ($action): string => $action->id, $referee->offer($state)->actions ?? []);
    }
}
