<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSeatMask;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkStepView;
use App\Tests\Plugin\CyberpunkTCG\Game\Effect\EffectGames;
use App\Tests\Plugin\CyberpunkTCG\Game\Effect\LineAbilities;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\SlugCharacteristics;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\TurnStates;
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

    /** E8/2.13: the call of a Legend serves the {CALL} it makes pending, as a played Unit serves its {PLAY}. */
    /** E8/2.23.5, 11.15.3: a Program sent under its owner's deck is named by its place there, to the Rival. */
    public function test_a_program_sent_under_the_deck_is_named_by_its_place(): void
    {
        $state = EffectGames::state();
        $view = ['step' => 'finish_effect', 'revealed' => ['effect' => 1, 'card' => 's0-m23', 'printed' => 'program-1',
            'program' => ['card' => 's0-m23', 'printed' => 'program-1', 'to' => 'bottom']]];

        $rival = CyberpunkSeatMask::step($view, $state, $state, 1);
        self::assertNotSame('s0-m23', $rival['revealed']['card']);
        self::assertSame($rival['revealed']['card'], $rival['revealed']['program']['card']);
        self::assertSame('program-1', $rival['revealed']['program']['printed'], 'played face up: public');
    }

    public function test_a_call_serves_the_effect_it_makes_pending(): void
    {
        $main = TurnStates::main();
        $zero = $main->seat(0);
        $state = $main->withSeat($zero->withCards(ZoneKind::Legends, array_map(
            static fn (CardInstance $one): CardInstance => 's0-l1' === $one->id
                ? new CardInstance('s0-l1', 'legend-x-sell-call', 0, false, $one->readiness)
                : $one,
            $zero->cards(ZoneKind::Legends),
        )));
        $referee = Referee::for($state, null, new SlugCharacteristics(), new LineAbilities([
            'legend-x-sell-call' => [LineAbilities::play(0, [LineAbilities::draw(1)], null, 'call')],
        ]));

        $called = $referee->answer($state, 0, 'call_legend:s0-l1');
        self::assertNotNull($called->fact);
        $answer = CyberpunkStepView::answer($called->fact, null, $state, $called->state, $called->paid, $called->skipped);

        self::assertSame(
            [['effect' => 1, 'card' => 's0-l1', 'printed' => 'legend-x-sell-call', 'line' => 0]],
            $answer['pending'],
        );
    }
}
