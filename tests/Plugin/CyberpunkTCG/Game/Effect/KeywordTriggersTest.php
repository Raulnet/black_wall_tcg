<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\Attack;
use App\Plugin\CyberpunkTCG\Game\State\AttackStep;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Game\Turn\SkippedEffect;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\SlugCharacteristics;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\TurnStates;
use PHPUnit\Framework\TestCase;

/**
 * The trigger keywords on hand-written positions — cyberpunk E8/2.13: `{CALL}` in the Main Phase and as a reaction,
 * `{PLAY}` of a Legend played to the field and of a Gear, `{DEFEATED}` of a piece and of its Gear read on the field it
 * left. The board is {@see TurnStates::main()}'s; each card's lines are written by hand ({@see LineAbilities}).
 */
final class KeywordTriggersTest extends TestCase
{
    /** 11.14.1.4, 11.22.2, FAQ A27: the {CALL} pends, a line not executed stays skipped, the {PLAY} does not fire. */
    public function test_a_call_makes_its_call_pending_and_never_its_play(): void
    {
        $state = self::swap(TurnStates::main(), 0, ZoneKind::Legends, 's0-l1', 'legend-x-sell-call-play');
        $referee = self::referee($state, ['legend-x-sell-call-play' => [
            LineAbilities::play(0, [LineAbilities::draw(1)], null, 'call'),
            LineAbilities::play(1, [['kind' => 'instruction', 'verb' => 'defeat', 'text' => 'defeat']], null, 'call'),
            LineAbilities::play(2, [LineAbilities::draw(1)]),
        ]]);

        $called = $referee->answer($state, 0, 'call_legend:s0-l1');

        self::assertNull($called->state->request, '10.11.1: the Main Phase request is closed');
        self::assertSame([[1, 's0-l1', 0, 0]], self::pending($called->state));
        self::assertSame(['s0-l1:call'], self::skipped($called->skipped), 'its line 1 is not executed: skipped');
        $settled = $referee->settle($called->state);
        self::assertSame(
            ['open_effect', 'resolve_instruction', 'finish_effect', 'resume_main_phase'],
            self::steps($settled->steps),
        );
        self::assertContains('s0-m11', self::ids($settled->state, 0, ZoneKind::Hand));
        self::assertSame(RequestKind::MainPhase, $settled->state->request?->kind);
    }

    /** 9.8, 9.11: a Legend called as a reaction — the React Step closed while its {CALL} resolves, then open again. */
    public function test_a_call_as_a_reaction_resolves_then_the_react_step_opens_again(): void
    {
        $state = self::swap(TurnStates::react(), 1, ZoneKind::Legends, 's1-l1', 'legend-x-sell-call');
        $one = $state->seat(1);
        $state = $state->withSeat($one->withCards(ZoneKind::Deck, [new CardInstance('s1-m9', 'unit-1', 1)]));
        $referee = self::referee($state, ['legend-x-sell-call' => [
            LineAbilities::play(0, [LineAbilities::draw(1)], null, 'call'),
        ]]);

        $called = $referee->answer($state, 1, 'react_call_legend:s1-l1');
        self::assertNull($called->state->request);
        $settled = $referee->settle($called->state);

        self::assertSame(
            ['open_effect', 'resolve_instruction', 'finish_effect', 'resume_react_step'],
            self::steps($settled->steps),
        );
        self::assertSame(['seat' => 1, 'kind' => 'react'], $settled->state->request?->toArray());
        self::assertSame(AttackStep::React, $settled->state->attack?->step);
        self::assertSame(['s1-m9'], self::ids($settled->state, 1, ZoneKind::Hand));
    }

    /** 4.5, 11.24.2 (doubt 13 of E8/5.2): a Legend played to the field makes its {PLAY} pending; so does a Gear. */
    public function test_a_legend_played_to_the_field_and_a_gear_make_their_play_pending(): void
    {
        $state = self::swap(TurnStates::main(), 0, ZoneKind::Legends, 's0-l3', 'legend-2-play');
        $state = self::swap($state, 0, ZoneKind::Hand, 's0-m3', 'gear-1-sell-play');
        $referee = self::referee($state, [
            'legend-2-play' => [LineAbilities::play(0, [LineAbilities::draw(1)])],
            'gear-1-sell-play' => [LineAbilities::play(0, [LineAbilities::draw(1)])],
        ]);

        $legend = $referee->answer($state, 0, 'play_legend:s0-l3');
        self::assertSame([[1, 's0-l3', 0, 0]], self::pending($legend->state));
        self::assertSame(ZoneKind::Field, $legend->state->effects->pending[0]->source->zone);
        self::assertSame([], $legend->skipped);

        $gear = $referee->answer($state, 0, 'play_gear:s0-m3,s0-m5');
        self::assertSame([[1, 's0-m3', 0, 0]], self::pending($gear->state));
        self::assertNull($gear->state->request);
    }

    /**
     * 11.23.2, 11.23.3, 11.6.2, 11.9.4 (doubt 16 of E8/5.2): the defending Unit is defeated with its Gear; its
     * {DEFEATED} and the Gear's, borne by the Unit, are pending in the trash, the Power read the field's (2 + 3).
     */
    public function test_a_defeated_unit_and_its_gear_resolve_from_the_trash_with_the_power_of_the_field(): void
    {
        $state = self::fight();
        $referee = self::referee($state, [
            'unit-2-p2-dft' => [LineAbilities::play(0, [LineAbilities::draw(1)], self::powerAtLeast(5), 'defeated')],
            'gear-1-p3-dft' => [[
                ...LineAbilities::play(0, [LineAbilities::draw(1)], null, 'defeated'),
                'bearer' => ['by' => 'equipped_card', 'rule' => '4.11.3', 'because' => 'head_keyword'],
            ]],
        ]);

        $fight = $referee->advance($state);
        self::assertSame('fight', $fight?->step->value);
        self::assertNull($fight->state->attack, '9.13: the defending Unit gone, the attack ends');
        self::assertNull($fight->state->request, '10.11.1: closed while the {DEFEATED} effects are pending');
        self::assertSame([[1, 's1-m1', 0, 0], [2, 's1-g1', 0, 0]], self::pending($fight->state));
        $source = $fight->state->effects->pending[0]->source;
        self::assertSame([ZoneKind::Trash, 5, 1], [$source->zone, $source->power, $source->seat]);

        $asked = $referee->advance($fight->state);
        self::assertNotNull($asked);
        self::assertSame(['ask_effect_order', 1], [$asked->step->value, $asked->seat], '10.12');
        $chosen = $referee->answer($asked->state, 1, 'resolve_effect:e1');
        self::assertTrue($chosen->state->effects->resolving?->effect->id === 1);
        $settled = $referee->settle($chosen->state);
        self::assertSame(['resolve_instruction', true], [$settled->steps[0]->step->value,
            $settled->steps[0]->revealed['done']], '11.23.3: its head condition read on the Power of the field, not 2');
        self::assertSame(['s1-m8', 's1-m9'], self::ids($settled->state, 1, ZoneKind::Hand), 'both drew');
        self::assertSame('resume_main_phase', $settled->steps[\count($settled->steps) - 1]->step->value);
        self::assertNull($settled->state->effects->resolver);
    }

    /** `s0-m5` (power 9) fights `s1-m1` (power 2, a Gear of power 3 equipped), seat 1's deck holding two cards. */
    private static function fight(): GameState
    {
        $state = self::swap(TurnStates::react(), 0, ZoneKind::Field, 's0-m5', 'unit-3-p9');
        $state = self::swap($state, 1, ZoneKind::Field, 's1-m1', 'unit-2-p2-dft');
        $one = $state->seat(1);
        $one = $one
            ->withCards(ZoneKind::Field, [
                ...$one->cards(ZoneKind::Field),
                TurnStates::card('s1-g1', 'gear-1-p3-dft', 1, true, null)->withEquippedTo('s1-m1'),
            ])
            ->withCards(ZoneKind::Deck, [
                new CardInstance('s1-m8', 'unit-1', 1),
                new CardInstance('s1-m9', 'unit-1', 1),
            ]);

        return $state->withSeat($one)->withAttack(new Attack('s0-m5', 's1-m1', AttackStep::Fight))->withRequest(null);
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

    /** @return list<array{int, string, int, ?int}> each pending effect: its id, its source, its line, its trigger */
    private static function pending(GameState $state): array
    {
        return array_map(
            static fn ($one): array => [$one->id, $one->source->id, $one->line, $one->trigger],
            $state->effects->pending,
        );
    }

    /**
     * @param list<SkippedEffect> $skipped
     *
     * @return list<string>
     */
    private static function skipped(array $skipped): array
    {
        return array_map(static fn (SkippedEffect $one): string => $one->card . ':' . $one->genre->value, $skipped);
    }

    /**
     * @param list<\App\Plugin\CyberpunkTCG\Game\Engine\StepTaken> $steps
     *
     * @return list<string>
     */
    private static function steps(array $steps): array
    {
        return array_map(static fn ($step): string => $step->step->value, $steps);
    }

    /** @return list<string> */
    private static function ids(GameState $state, int $seat, ZoneKind $zone): array
    {
        return array_map(static fn (CardInstance $card): string => $card->id, $state->seat($seat)->cards($zone));
    }
}
