<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Card\CurrentPower;
use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Policy\CpuBehaviour;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectDuration;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectSource;
use App\Plugin\CyberpunkTCG\Game\State\Effect\LastingEffect;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\PhaseStep;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Game\Turn\StartPhaseSteps;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\SlugCharacteristics;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\TurnStates;
use PHPUnit\Framework\TestCase;

/**
 * The power derived, the effects with a duration and the verbs of the field — cyberpunk E8/2.15: each game written as
 * the CardAst of the corpus prints its lines, played by the engine's loop.
 */
final class PowerAndFieldTest extends TestCase
{
    /**
     * The example of 10.16.1.1: a Unit of power 3 attacks; its {ATTACK} « if this Unit has power 5+, draw 1 » is pending
     * at power 3, its other {ATTACK} gives it +2 this turn first, and the condition read at the resolution holds. Then
     * 8.16.2: the bonus falls at the end of the turn.
     */
    public function test_a_condition_reads_the_power_at_the_resolution_and_a_this_turn_bonus_falls_at_the_end(): void
    {
        $state = self::swap(TurnStates::main(), 0, ZoneKind::Field, 's0-m5', 'unit-3-p3-atk');
        $state = $state->withSeat($state->seat(0)->withCards(ZoneKind::Deck, [new CardInstance('s0-m30', 'unit-1', 0)]));
        $referee = self::referee($state, ['unit-3-p3-atk' => [
            LineAbilities::play(0, [LineAbilities::draw(1)], self::powerAtLeast(5), 'attack'),
            LineAbilities::play(1, [self::give(['ref' => 'this', 'types' => ['unit'], 'text' => 'this Unit'], 2)], null, 'attack'),
        ]]);
        $power = new CurrentPower(new SlugCharacteristics());

        $attacked = $referee->answer($state, 0, self::action($referee, $state, 'attack:s0-m5,'));
        $asked = $referee->settle($attacked->state)->state;
        self::assertSame('order_effects', $asked->request?->kind->value, '10.12: two {ATTACK} of the same seat');
        $settled = $referee->settle($referee->answer($asked, 0, 'resolve_effect:e2')->state);

        self::assertSame(5, $power->of($settled->state, 's0-m5'), '3.17.2: printed 3, +2 this turn');
        self::assertContains('s0-m30', self::ids($settled->state, 0, ZoneKind::Hand), '10.16.1.1: 5 at the resolution');
        self::assertCount(1, $settled->state->effects->lasting);

        $ended = $this->endTurn($referee, $settled->state);
        self::assertSame([], $ended->effects->lasting, '8.16.2: « this turn » ends');
        self::assertSame(3, $power->of($ended, 's0-m5'));
    }

    /** 8.6.2.1: « until your next turn » ends at the start of its controller's next turn, not of the Rival's. */
    public function test_until_your_next_turn_ends_at_the_start_of_its_controller_s_next_turn(): void
    {
        $lasting = new LastingEffect(
            new EffectSource('s0-m5', 'unit-3', 0, 0, ZoneKind::Field, true, 0),
            0,
            0,
            'effects.0',
            ['s1-m1'],
            -2,
            EffectDuration::UntilYourNextTurn,
            null,
            3,
        );
        $start = static fn (int $turn, int $seat): GameState => TurnStates::main()
            ->withEffects(TurnStates::main()->effects->withLasting([$lasting]))
            ->withTurn($turn, $seat, Phase::Start)->withPhaseStep(PhaseStep::CheckSevenGigs)->withRequest(null);

        $rival = (new StartPhaseSteps())->next($start(4, 1));
        self::assertCount(1, $rival->state->effects->lasting, 'the Rival\'s turn is not « your next turn »');
        self::assertSame([], $rival->revealed);

        $own = (new StartPhaseSteps())->next($start(5, 0));
        self::assertSame('start_of_turn_effects', $own->step->value);
        self::assertSame([], $own->state->effects->lasting);
        self::assertSame(['s1-m1'], $own->revealed['expired'][0]['cards'] ?? null);
    }

    /**
     * FAQ A231: a rival Unit of power 5 given -2 is « power 4 or less »: defeated, its {DEFEATED} pending in the trash
     * with the power of the field (3), and the effect that named it gone with it.
     */
    public function test_a_defeat_filtered_by_a_power_modified_and_its_defeated_triggered(): void
    {
        $state = self::swap(EffectGames::state(), 1, ZoneKind::Field, 's1-m1', 'unit-3-p5-dft');
        $state = $state->withEffects($state->effects->withLasting([new LastingEffect(
            new EffectSource('s0-m5', 'unit-3', 0, 0, ZoneKind::Field, true, 0),
            0,
            0,
            'effects.0',
            ['s1-m1'],
            -2,
            EffectDuration::ThisTurn,
            null,
            $state->turn,
        )]));
        $defeat = ['kind' => 'instruction', 'verb' => 'defeat', 'target' => [
            'quantifier' => 'a', 'allegiance' => 'rival', 'types' => ['unit'], 'text' => 'a rival Unit with power 4 or less',
            'filters' => [['property' => 'power', 'comparison' => 'le', 'value' => 4, 'text' => 'power 4 or less']],
        ], 'text' => 'Defeat a rival Unit with power 4 or less'];
        $referee = EffectGames::referee($state, [LineAbilities::play(0, [$defeat])], [
            'unit-3-p5-dft' => [LineAbilities::play(0, [LineAbilities::draw(1)], null, 'defeated')],
        ]);

        [$after, $asked] = HandAndDeckGames::run($referee, $state, ['choose_targets:s1-m1']);

        self::assertContains('choose_targets:s1-m1', $asked[0][2] ?? [], json_encode($asked) ?: '');
        self::assertSame(['s1-m1'], HandAndDeckGames::zone($after, 1, ZoneKind::Trash));
        self::assertSame([], $after->effects->lasting, 'the card gone, the effect that named it ends');
        self::assertNotContains('choose_targets:s1-m1', self::offered($referee, $state, false));
    }

    /** FAQ A197: « Spend this Unit and a rival Unit » — both spent, an already spent one not turned again. */
    public function test_spend_this_unit_and_a_rival_unit(): void
    {
        $state = EffectGames::state();
        $referee = EffectGames::referee($state, [LineAbilities::play(0, [
            ['kind' => 'instruction', 'verb' => 'spend', 'target' => ['ref' => 'this', 'types' => ['unit'],
                'text' => 'this Unit'], 'text' => 'Spend this Unit'],
            ['kind' => 'instruction', 'verb' => 'spend', 'target' => ['quantifier' => 'a', 'allegiance' => 'rival',
                'types' => ['unit'], 'text' => 'a rival Unit'], 'text' => 'a rival Unit'],
        ])]);

        [$after] = HandAndDeckGames::run($referee, $state, ['choose_targets:s1-m2']);

        $readiness = static fn (int $seat, string $id): ?Readiness => array_values(array_filter(
            $after->seat($seat)->cards(ZoneKind::Field),
            static fn (CardInstance $card): bool => $card->id === $id,
        ))[0]->readiness;
        self::assertSame(Readiness::Spent, $readiness(0, EffectGames::PLAYED));
        self::assertSame(Readiness::Spent, $readiness(1, 's1-m2'));
    }

    /** ADR 0558, 4.11.3: « ready this Unit » of a Gear's {ATTACK} readies the Unit it is equipped to. */
    public function test_this_unit_of_a_gear_s_line_is_its_holder(): void
    {
        $state = self::swap(TurnStates::main(), 0, ZoneKind::Field, 's0-m10', 'gear-2-atk');
        $referee = self::referee($state, ['gear-2-atk' => [[
            ...LineAbilities::play(0, [['kind' => 'instruction', 'verb' => 'ready', 'target' => [
                'ref' => 'this', 'types' => ['unit'], 'designates' => 'equipped_card', 'text' => 'this Unit',
            ], 'text' => 'ready this Unit']], null, 'attack'),
            'bearer' => ['by' => 'equipped_card', 'rule' => '4.11.3', 'because' => 'head_keyword'],
        ]]]);

        $attacked = $referee->answer($state, 0, self::action($referee, $state, 'attack:s0-m5,'));
        $settled = $referee->settle($attacked->state)->state;

        $attacker = array_values(array_filter(
            $settled->seat(0)->cards(ZoneKind::Field),
            static fn (CardInstance $card): bool => 's0-m5' === $card->id,
        ))[0];
        self::assertSame(Readiness::Ready, $attacker->readiness, 'the attacker, spent to attack, readied by its Gear');
    }

    /** Ends the attack by `baseline`, passes the turn and takes every step until the next one has begun. */
    private function endTurn(Referee $referee, GameState $state): GameState
    {
        for ($guard = 0; $guard < 20 && 'main_phase' !== $state->request?->kind->value; ++$guard) {
            $offer = $referee->offer($state) ?? self::fail('nobody is asked');
            $seat = (int) $state->request?->seat;
            $chosen = CpuBehaviour::Baseline->profile()->answer($offer)->actionId;
            $state = $referee->settle($referee->answer($state, $seat, $chosen)->state)->state;
        }
        $state = $referee->answer($state, 0, 'pass_turn')->state;
        while (null !== $step = $referee->advance($state)) {
            $state = $step->state;
            if ('end_of_turn_effects' === $step->step->value) {
                self::assertNotEmpty($step->revealed['expired'] ?? []);
            }
            if ('begin_turn' === $step->step->value) {
                break;
            }
        }

        return $state;
    }

    /** @return list<string> the actions of `choose_targets` the play of `unit-0-play` is offered, with or without the effect */
    private static function offered(Referee $referee, GameState $state, bool $lasting): array
    {
        $state = $lasting ? $state : $state->withEffects($state->effects->withLasting([]));
        $asked = $referee->settle(EffectGames::play($referee, $state)->state)->state;
        $offer = $referee->offer($asked);

        return null === $offer ? [] : array_map(static fn (LegalAction $action): string => $action->id, $offer->actions);
    }

    private static function action(Referee $referee, GameState $state, string $prefix): string
    {
        foreach ($referee->offer($state)->actions ?? [] as $action) {
            if (str_starts_with($action->id, $prefix)) {
                return $action->id;
            }
        }

        self::fail(sprintf('No action %s… is offered.', $prefix));
    }

    /**
     * @param array<string, mixed> $target
     *
     * @return array<string, mixed>
     */
    private static function give(array $target, int $power): array
    {
        return ['kind' => 'instruction', 'verb' => 'give', 'target' => $target, 'power' => ['value' => $power],
            'duration' => 'this_turn', 'text' => sprintf('Give it %+d power this turn', $power)];
    }

    /** @return array<string, mixed> « this Unit has power N+ » */
    private static function powerAtLeast(int $power): array
    {
        return [
            'kind' => 'condition', 'test' => 'compare', 'comparison' => 'ge', 'value' => $power,
            'left' => ['property' => 'power', 'of' => ['ref' => 'this', 'types' => ['unit']], 'text' => 'this Unit'],
            'text' => sprintf('this Unit has power %d+', $power),
        ];
    }

    /** @param array<string, list<array<string, mixed>>> $lines */
    private static function referee(GameState $state, array $lines): Referee
    {
        return Referee::for($state, null, new SlugCharacteristics(), new LineAbilities($lines));
    }

    private static function swap(GameState $state, int $seat, ZoneKind $zone, string $id, string $card): GameState
    {
        $owner = $state->seat($seat);

        return $state->withSeat($owner->withCards($zone, array_map(
            static fn (CardInstance $one): CardInstance => $one->id === $id
                ? new CardInstance($id, $card, $one->owner, $one->faceUp, $one->readiness, $one->lag, $one->equippedTo)
                : $one,
            $owner->cards($zone),
        )));
    }

    /** @return list<string> */
    private static function ids(GameState $state, int $seat, ZoneKind $zone): array
    {
        return array_map(static fn (CardInstance $card): string => $card->id, $state->seat($seat)->cards($zone));
    }
}
