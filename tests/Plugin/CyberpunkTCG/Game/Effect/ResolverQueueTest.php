<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\EffectEngine;
use App\Plugin\CyberpunkTCG\Game\Effect\EffectStep;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\DrawHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\PlayTrigger;
use App\Plugin\CyberpunkTCG\Game\Effect\Handlers;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Effects;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectSource;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\SlugCharacteristics;
use PHPUnit\Framework\TestCase;

/**
 * 10.14.1 — cyberpunk E8/2.13: the seat resolving its pending effects finishes all of its own, the new ones included,
 * before its Rival resolves theirs — even when that Rival is the turn player. The effect resolving makes one effect of
 * each seat pending by a verb written for the test (`spark`): no verb of the corpus executed today triggers anything.
 */
final class ResolverQueueTest extends TestCase
{
    public function test_the_rival_resolving_finishes_its_new_effect_before_the_turn_player_s(): void
    {
        $state = self::state([self::effect(1, 1, 's1-m2', 0)]);
        $engine = self::engine();

        $opened = [];
        $resolvers = [];
        while (null !== $step = $engine->next($state)) {
            $state = $step->state;
            if (EffectStep::OpenEffect === $step->step) {
                $opened[] = [$step->seat, $step->revealed['card']];
                $resolvers[] = $state->effects->resolver;
            }
            if (EffectStep::ResumeMainPhase === $step->step) {
                break;
            }
        }

        self::assertSame([[1, 's1-m2'], [1, 's1-m1'], [0, 's0-m5']], $opened, '10.14.1, not 10.13');
        self::assertSame([1, 1, 0], $resolvers);
        self::assertNull($state->effects->resolver, 'nobody resolves once nothing is pending');
        self::assertSame(['s1-m3'], array_map(
            static fn (CardInstance $card): string => $card->id,
            $state->seat(1)->cards(ZoneKind::Hand),
        ));
    }

    public function test_with_nobody_resolving_the_turn_player_comes_first(): void
    {
        $state = self::state([self::effect(1, 1, 's1-m2', 1), self::effect(2, 0, 's0-m5', 1)]);

        $first = self::engine()->next($state);
        self::assertNotNull($first);

        self::assertSame([EffectStep::OpenEffect, 0], [$first->step, $first->seat], '10.13');
        self::assertSame(0, $first->state->effects->resolver);
    }

    private static function engine(): EffectEngine
    {
        $spark = new class () implements VerbHandler {
            public function verb(): string
            {
                return 'spark';
            }

            public function unread(Effect $node): ?string
            {
                return null;
            }

            public function roles(Effect $node): array
            {
                return [];
            }

            /** One effect of each seat becomes pending, the turn player's first (10.14). */
            public function resolve(Resolving $context, Effect $node, string $at): Resolved
            {
                $effects = $context->state->effects;
                $pending = [
                    ...$effects->pending,
                    ResolverQueueTest::effect($effects->sequence + 1, 0, 's0-m5', 1),
                    ResolverQueueTest::effect($effects->sequence + 2, 1, 's1-m1', 1),
                ];

                return new Resolved($context->state->withEffects(
                    $effects->queued($pending, $effects->resolving, $effects->sequence + 2),
                ), null);
            }
        };
        $handlers = Handlers::of([new DrawHandler(), $spark], [], [new PlayTrigger()]);

        return new EffectEngine(new SlugCharacteristics(), new LineAbilities(['unit-3' => [
            LineAbilities::play(0, [['kind' => 'instruction', 'verb' => 'spark', 'text' => 'spark']]),
            LineAbilities::play(1, [LineAbilities::draw(1)]),
        ]]), $handlers);
    }

    /** @param list<EffectInstance> $pending */
    private static function state(array $pending): GameState
    {
        $state = EffectGames::state()->withRequest(null);
        $one = $state->seat(1);

        return $state
            ->withSeat($one->withCards(ZoneKind::Deck, [new CardInstance('s1-m3', 'unit-1', 1)]))
            ->withEffects(new Effects(2, $pending));
    }

    public static function effect(int $id, int $seat, string $card, int $line): EffectInstance
    {
        $source = new EffectSource($card, 'unit-3', $seat, $seat, ZoneKind::Field, true, 3);

        return new EffectInstance($id, $seat, $source, $line, 0);
    }
}
