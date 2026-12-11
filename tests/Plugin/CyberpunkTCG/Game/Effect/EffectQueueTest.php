<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Effect\EffectEngine;
use App\Plugin\CyberpunkTCG\Game\Effect\EffectStep;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Effects;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectSource;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Resolution;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\SlugCharacteristics;
use PHPUnit\Framework\TestCase;

/**
 * The queue of the pending effects — cyberpunk E8/2.12, 10.13, 10.14: who resolves first, and an effect that becomes
 * pending while another resolves.
 */
final class EffectQueueTest extends TestCase
{
    /** 10.13: the turn player resolves their pending effects before their Rival, whatever their order of arrival. */
    public function test_the_turn_player_resolves_first(): void
    {
        $state = self::state([self::effect(1, 1, 's1-m1'), self::effect(2, 0, 's0-m5')]);
        $engine = self::engine();

        $first = $engine->next($state);
        self::assertSame(EffectStep::OpenEffect, $first?->step);
        self::assertSame(0, $first->seat);
        self::assertSame(2, $first->state->effects->resolving?->effect->id);

        $opened = [];
        $state = $first->state;
        while (null !== $step = $engine->next($state)) {
            if (EffectStep::OpenEffect === $step->step) {
                $opened[] = [$step->seat, $step->revealed['effect']];
            }
            $state = $step->state;
            if (EffectStep::ResumeMainPhase === $step->step) {
                break;
            }
        }
        self::assertSame([[1, 1]], $opened, 'then the Rival\'s');
        self::assertSame(['s1-m3'], array_map(
            static fn (CardInstance $card): string => $card->id,
            $state->seat(1)->cards(ZoneKind::Hand),
        ));
    }

    /** 10.14, 10.2.4: an effect pending while another resolves waits until that one is finished. */
    public function test_an_effect_pending_during_a_resolution_waits_for_its_end(): void
    {
        $resolving = new Resolution(self::effect(1, 0, 's0-m5'), 'effects.0');
        $state = self::state([self::effect(2, 0, 's0-m6')], $resolving);
        $engine = self::engine();

        $steps = [];
        while (null !== $step = $engine->next($state)) {
            $steps[] = $step->step->value;
            $state = $step->state;
            if (EffectStep::ResumeMainPhase === $step->step) {
                break;
            }
        }

        self::assertSame([
            'resolve_instruction', 'finish_effect', 'open_effect', 'resolve_instruction', 'finish_effect',
            'resume_main_phase',
        ], $steps);
    }

    public function test_a_card_whose_type_the_trigger_does_not_fire_leaves_its_line_skipped(): void
    {
        $engine = new EffectEngine(new SlugCharacteristics(), new LineAbilities([
            'gear-2' => [LineAbilities::play(0, [LineAbilities::draw(1, ['modality' => 'may'])], null, 'call')],
        ]));

        $pended = $engine->pend(EffectGames::state(), 'call', 's0-m10');

        self::assertSame(0, $pended->count, 'a Gear\'s {CALL} is no Legend\'s (11.22.1)');
        self::assertTrue($pended->left);
    }

    private static function engine(): EffectEngine
    {
        return new EffectEngine(new SlugCharacteristics(), new LineAbilities([
            'unit-3' => [LineAbilities::play(0, [LineAbilities::draw(1)])],
        ]));
    }

    /** @param list<EffectInstance> $pending */
    private static function state(array $pending, ?Resolution $resolving = null): GameState
    {
        $state = EffectGames::state()->withRequest(null);
        $one = $state->seat(1);

        return $state
            ->withSeat($one->withCards(ZoneKind::Deck, [new CardInstance('s1-m3', 'unit-1', 1)]))
            ->withEffects(new Effects(2, $pending, $resolving));
    }

    private static function effect(int $id, int $seat, string $card): EffectInstance
    {
        $source = new EffectSource($card, 'unit-3', $seat, $seat, ZoneKind::Field, true, 3);

        return new EffectInstance($id, $seat, $source, 0, 0);
    }
}
