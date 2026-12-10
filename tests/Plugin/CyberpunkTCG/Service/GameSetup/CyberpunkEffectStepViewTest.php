<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSeatMask;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkStepView;
use App\Tests\Plugin\CyberpunkTCG\Game\Effect\EffectGames;
use App\Tests\Plugin\CyberpunkTCG\Game\Effect\LineAbilities;
use PHPUnit\Framework\TestCase;

/**
 * The view of the effects' steps — cyberpunk E8/2.12, kit B6: the effect a Unit played makes pending, then each step
 * of its resolution, the cards drawn seen by their seat alone.
 */
final class CyberpunkEffectStepViewTest extends TestCase
{
    public function test_the_play_serves_its_pending_effect_and_the_draw_its_cards_to_their_seat_only(): void
    {
        $state = EffectGames::state();
        $referee = EffectGames::referee($state, [LineAbilities::play(0, [LineAbilities::draw(2)])]);
        $played = EffectGames::play($referee, $state);
        self::assertNotNull($played->fact);

        $after = $played->state;
        $answer = CyberpunkStepView::answer($played->fact, null, $state, $after, $played->paid, $played->skipped);
        $pending = ['effect' => 1, 'card' => 's0-m12', 'printed' => 'unit-0-play', 'line' => 0];
        self::assertSame([$pending], $answer['pending']);

        $open = $referee->advance($played->state);
        self::assertNotNull($open);
        $view = CyberpunkStepView::imposed($open, $played->state);
        self::assertSame('open_effect', $view['step']);
        self::assertSame(['effect' => 1, 'card' => 's0-m12', 'printed' => 'unit-0-play', 'line' => 0,
            'condition' => null], $view['revealed']);

        $draw = $referee->advance($open->state);
        self::assertNotNull($draw);
        $view = CyberpunkStepView::imposed($draw, $open->state);
        self::assertSame('resolve_instruction', $view['step']);
        self::assertSame([['seat' => 0, 'cards' => ['s0-m21', 's0-m22']]], $view['drawn']);
        self::assertSame(['effect' => 1, 'at' => 'effects.0', 'verb' => 'draw', 'done' => true], $view['revealed']);

        $rival = CyberpunkSeatMask::step($view, $open->state, $draw->state, 1);
        self::assertNotContains('s0-m21', $rival['drawn'][0]['cards'], 'a card drawn is hidden to the Rival');
        self::assertSame($view['drawn'], CyberpunkSeatMask::step($view, $open->state, $draw->state, 0)['drawn']);
    }
}
