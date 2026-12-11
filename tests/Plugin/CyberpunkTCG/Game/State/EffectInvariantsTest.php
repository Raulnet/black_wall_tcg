<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\State;

use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\Effect\DelayedTiming;
use App\Plugin\CyberpunkTCG\Game\State\Effect\DelayedTrigger;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectDuration;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Effects;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectSource;
use App\Plugin\CyberpunkTCG\Game\State\Effect\LastingEffect;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Resolution;
use App\Plugin\CyberpunkTCG\Game\State\Effect\TurnMark;
use App\Plugin\CyberpunkTCG\Game\State\EffectInvariants;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\GameStateInvariants;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Cyberpunk E8/1.7 — what contract 1.5 adds holds, whatever step wrote it: one refusal per invariant, with its rule.
 * Pure: no kernel, no database.
 */
final class EffectInvariantsTest extends TestCase
{
    public function test_a_state_with_every_effect_key_holds(): void
    {
        self::assertSame([], GameStateInvariants::violations(States::effects()));
    }

    public function test_the_states_without_effect_hold(): void
    {
        foreach ([States::placed(), States::midGame(), States::turning(), States::over()] as $state) {
            self::assertSame([], EffectInvariants::violations($state));
        }
    }

    /** @return iterable<string, array{\Closure(): GameState, string}> */
    public static function broken(): iterable
    {
        $source = new EffectSource('s0-m5', 'card-6', 0, 0, ZoneKind::Field, true, 3);
        yield 'an effect before the first turn' => [
            static fn (): GameState => States::placed()->withEffects(new Effects(1)),
            '(7.4)',
        ];
        yield 'pending out of their order of arrival' => [
            static fn (): GameState => self::with(new Effects(5, [
                new EffectInstance(3, 0, $source, 0),
                new EffectInstance(2, 0, $source, 0),
            ])),
            'arrives after 3 (10.11)',
        ];
        yield 'an effect resolving still pending' => [
            static fn (): GameState => self::with(new Effects(
                4,
                [new EffectInstance(4, 0, $source, 0)],
                new Resolution(new EffectInstance(4, 0, $source, 0), 'effects.0'),
            )),
            '(10.11.3)',
        ];
        yield 'an effect ranked beyond the count' => [
            static fn (): GameState => self::with(new Effects(2, [new EffectInstance(3, 0, $source, 0)])),
            'beyond the 2 counted',
        ];
        yield 'a source of another card' => [
            static fn (): GameState => self::with(new Effects(1, [new EffectInstance(1, 0, new EffectSource(
                's0-m5',
                'card-9',
                0,
                0,
                ZoneKind::Field,
                true,
            ), 0)])),
            '(1.7.3)',
        ];
        yield 'a source no card of the game' => [
            static fn (): GameState => self::with(new Effects(1, [new EffectInstance(1, 0, new EffectSource(
                's9-x',
                'card-6',
                0,
                0,
                ZoneKind::Field, // E8/2.17: in no area, it would be a Program held by its effect (4.14.2)
                true,
            ), 0)])),
            'The source s9-x',
        ];
        yield 'a binding naming no card of the game' => [
            static fn (): GameState => self::with(new Effects(1, [
                new EffectInstance(1, 0, $source, 0, 0, null, [new Binding('triggers.0.event.actor', ['s9-x'])]),
            ])),
            'names s9-x',
        ];
        yield 'the main phase asked while an effect is pending' => [
            static fn (): GameState => self::with(new Effects(1, [new EffectInstance(1, 0, $source, 0)]))
                ->withAttack(null)->withRequest(new PendingRequest(0, RequestKind::MainPhase)),
            '(10.11.1)',
        ];
        yield 'an effect of this turn on the next' => [
            static fn (): GameState => self::with(new Effects(0, [], null, [
                new LastingEffect($source, 0, 0, 'effects.0', [], 2, EffectDuration::ThisTurn, null, 2),
            ])),
            '`this_turn` begun on turn 2 applies on turn 3 (10.23.1)',
        ];
        yield 'an effect until your next turn three turns on' => [
            static fn (): GameState => self::with(new Effects(0, [], null, [
                new LastingEffect($source, 0, 0, 'effects.0', [], null, EffectDuration::UntilYourNextTurn, null, 1),
            ]))->withAttack(null)->withTurn(4, 1, Phase::Main),
            '(10.23.1)',
        ];
        yield 'an effect begun after the current turn' => [
            static fn (): GameState => self::with(new Effects(0, [], null, [
                new LastingEffect($source, 0, 0, 'effects.0', [], null, EffectDuration::NextTurn, null, 4),
            ])),
            'begun on turn 4 applies on turn 3',
        ];
        yield 'a trigger of this turn on the next' => [
            static fn (): GameState => self::with(new Effects(0, [], null, [], [
                new DelayedTrigger($source, 0, 1, 'effects.1', DelayedTiming::NextTimeThisTurn, 2),
            ])),
            '(8.16.1)',
        ];
        yield 'a mark of another turn' => [
            static fn (): GameState => self::with(new Effects(0, [], null, [], [], [
                new TurnMark('card-6', 1, 0, null, 2),
            ])),
            'not this turn',
        ];
        yield 'a mark twice' => [
            static fn (): GameState => self::with(new Effects(0, [], null, [], [], [
                new TurnMark('card-6', 1, 0, 's0-m5', 3),
                new TurnMark('card-6', 1, 0, 's0-m5', 3),
            ])),
            'marked twice',
        ];
    }

    /** @param \Closure(): GameState $state */
    #[DataProvider('broken')]
    public function test_a_broken_invariant_is_named_with_its_rule(\Closure $state, string $named): void
    {
        $violations = EffectInvariants::violations($state());

        self::assertCount(1, $violations, implode("\n", $violations));
        self::assertStringContainsString($named, $violations[0]);
    }

    public function test_two_marks_of_one_line_for_two_pieces_or_two_seats_hold(): void
    {
        $state = self::with(new Effects(0, [], null, [], [], [
            new TurnMark('card-6', 1, 0, 's0-m5', 3),
            new TurnMark('card-6', 1, 0, 's0-m2', 3),
            new TurnMark('card-6', 1, 1, null, 3),
        ]));

        self::assertSame([], EffectInvariants::violations($state));
    }

    private static function with(Effects $effects): GameState
    {
        return States::turning()->withEffects($effects);
    }
}
