<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\SlugCharacteristics;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\TurnStates;
use PHPUnit\Framework\TestCase;

/**
 * The activated effects — cyberpunk E8/2.19, 8.14, 10.18 to 10.21: the offer, the costs paid in printed order, the
 * effect opened at once and resolved before what its `{Spend}` made pending, then the Main Phase open again. The lines
 * are written as the CardAst of the corpus prints them (Hanako Arasaka, Panam Palmer), on `legend-2` (`s0-l3`, a
 * face-up ready Legend of seat 0 that does not pay) and `unit-3-act` (`s0-m5`).
 */
final class ActivatedEffectsTest extends TestCase
{
    private const array SWAP = [
        'kind' => 'instruction', 'verb' => 'swap', 'text' => 'Swap a friendly Gig with a rival Gig',
        'target' => ['quantifier' => 'a', 'allegiance' => 'friendly', 'types' => ['gig'], 'text' => 'a friendly Gig'],
        'object' => ['quantifier' => 'a', 'allegiance' => 'rival', 'types' => ['gig'], 'text' => 'a rival Gig'],
    ];

    /** 11.19, 10.20: « {Spend} Swap a friendly Gig with a rival Gig » — the Legend spent, the swap chosen and done. */
    public function test_a_spend_cost_spends_the_card_and_the_effect_resolves_before_the_main_phase_opens(): void
    {
        $origin = EffectGames::state(3, [2]);
        $referee = self::referee($origin, ['legend-2' => [self::activated(0, [self::SWAP], '{Spend}')]]);

        self::assertContains('activate:s0-l3,l0', self::offered($referee, $origin));
        $answer = $referee->answer($origin, 0, 'activate:s0-l3,l0');
        $state = $answer->state;
        self::assertSame(['s0-l3'], $answer->paid, '11.19.1: the card itself pays {Spend}');
        self::assertSame(Readiness::Spent, self::card($state, 's0-l3')->readiness);
        self::assertNull($state->request, '10.18.1: no action while it resolves');
        self::assertSame('s0-l3', $state->effects->resolving?->effect->source->id);

        [$state, $asked] = self::resolve($referee, $state);
        self::assertSame(['choose_targets', 'choose_targets'], $asked);
        self::assertSame(RequestKind::MainPhase, $state->request?->kind, '10.20.7: the Main Phase opens again');
        self::assertSame(1, \count($state->seat(1)->dice(ZoneKind::Gig)));
        self::assertSame(0, $state->seat(1)->dice(ZoneKind::Gig)[0]->owner, 'the swap took place');
        self::assertNotContains('activate:s0-l3,l0', self::offered($referee, $state), '10.19.2: spent, not again');
    }

    /** 10.20.1, 10.7: with no friendly Gig to swap, the effect is invalid and is not activated. */
    public function test_an_effect_with_no_target_to_choose_is_not_activated(): void
    {
        $origin = TurnStates::main();
        $referee = self::referee($origin, ['legend-2' => [self::activated(0, [self::SWAP], '{Spend}')]]);

        self::assertNotContains('activate:s0-l3,l0', self::offered($referee, $origin));
        self::assertSame('10.20.1', $referee->offer($origin)?->judge(0, 'activate:s0-l3,l0')->rule);
    }

    /**
     * 10.19.3, 11.20.1.1: « 2 €$, {Spend} » pays the Eddies first, the card spent for {Spend} set aside, then spends
     * it; 4 €$ are more than seat 0's three payers.
     */
    public function test_a_double_cost_pays_its_eddies_then_spends_the_card(): void
    {
        $origin = EffectGames::state();
        $draw = LineAbilities::draw(1);
        $referee = self::referee($origin, ['legend-2' => [self::activated(0, [$draw], '2 €$, {Spend}', 2)]]);
        $answer = $referee->answer($origin, 0, 'activate:s0-l3,l0');

        self::assertSame(['s0-m8', 's0-l1', 's0-l3'], $answer->paid);
        [$state] = self::resolve($referee, $answer->state);
        self::assertCount(\count(EffectGames::hand($origin)) + 1, EffectGames::hand($state));

        $dear = self::referee($origin, ['legend-2' => [self::activated(0, [$draw], '4 €$, {Spend}', 4)]]);
        self::assertSame('11.1.2', $dear->offer($origin)?->judge(0, 'activate:s0-l3,l0')->rule);
    }

    /**
     * 8.14.1, 11.3.1.2 (FAQ A148): a lagging Unit does not activate its {Spend}; 11.19.3.1 (FAQ A191): the effect its
     * {Spend} made heard (« When this Unit is spent ») waits for the activated effect, then resolves.
     */
    public function test_lag_forbids_spend_and_the_spend_trigger_resolves_after_the_activated_effect(): void
    {
        $origin = self::placed(self::placed(EffectGames::state(), 's0-m5'), 's0-m6');
        $referee = self::referee($origin, ['unit-3-act' => [
            self::activated(0, [LineAbilities::draw(1)], '{Spend}'),
            self::whenSpent(1),
        ]]);

        self::assertSame('8.14.1', $referee->offer($origin)?->judge(0, 'activate:s0-m6,l0')->rule);
        $state = $referee->answer($origin, 0, 'activate:s0-m5,l0')->state;
        $activated = $state->effects->resolving?->effect;
        self::assertSame([0, 1], [$activated?->line, \count($state->effects->pending)]);
        self::assertSame(1, $state->effects->pending[0]->line, 'heard while paying, pending');

        $settled = $referee->settle($state);
        $steps = array_map(static fn ($step): string => $step->step->value, $settled->steps);
        self::assertSame(
            ['resolve_instruction', 'finish_effect', 'open_effect', 'resolve_instruction', 'finish_effect',
                'resume_main_phase'],
            $steps,
        );
        self::assertCount(\count(EffectGames::hand($origin)) + 2, EffectGames::hand($settled->state));
    }

    /**
     * @param array<string, list<array<string, mixed>>> $lines
     */
    private static function referee(GameState $state, array $lines): Referee
    {
        return Referee::for($state, null, new SlugCharacteristics(), new LineAbilities($lines));
    }

    /**
     * An activated line as the CardAst writes it (10.19).
     *
     * @param list<array<string, mixed>> $effects
     *
     * @return array<string, mixed>
     */
    private static function activated(int $index, array $effects, string $text, ?int $eddies = null): array
    {
        return ['index' => $index, 'text' => $text . ' …', 'genre' => 'activated', 'rule' => '10.18',
            'status' => 'read', 'ability' => ['triggers' => [], 'quick' => false,
                'cost' => ['eddies' => $eddies, 'spend' => true, 'text' => $text],
                'condition' => null, 'effects' => $effects]];
    }

    /** @return array<string, mixed> « When this Unit is spent, draw 1. » */
    private static function whenSpent(int $index): array
    {
        return ['index' => $index, 'text' => 'When this Unit is spent, draw 1.', 'genre' => 'triggered',
            'rule' => '10.16', 'status' => 'read', 'ability' => ['triggers' => [[
                'kind' => 'text', 'timing' => 'when', 'text' => 'When this Unit is spent',
                'event' => ['kind' => 'event', 'verbs' => ['spend'], 'target' => [
                    'ref' => 'this', 'types' => ['unit'], 'text' => 'this Unit',
                ], 'passive' => true, 'text' => 'this Unit is spent'],
            ]], 'quick' => false, 'cost' => null, 'condition' => null, 'effects' => [LineAbilities::draw(1)]]];
    }

    /** `$id`, on seat 0's field, becomes `unit-3-act`. */
    private static function placed(GameState $state, string $id): GameState
    {
        $owner = $state->seat(0);

        return $state->withSeat($owner->withCards(ZoneKind::Field, array_map(
            static fn (CardInstance $one): CardInstance => $id === $one->id
                ? new CardInstance($id, 'unit-3-act', 0, true, $one->readiness, $one->lag, $one->equippedTo)
                : $one,
            $owner->cards(ZoneKind::Field),
        )));
    }

    /**
     * The effect resolved, each request of an effect answered by its first action served (ADR 0698).
     *
     * @return array{GameState, list<string>} the state at rest, and the requests asked
     */
    private static function resolve(Referee $referee, GameState $state): array
    {
        $asked = [];
        for ($guard = 0; $guard < 20; ++$guard) {
            $state = $referee->settle($state)->state;
            $offer = $referee->offer($state);
            if (null === $offer || !$offer->request->kind->isEffect()) {
                return [$state, $asked];
            }
            $asked[] = $offer->request->kind->value;
            $state = $referee->answer($state, $offer->request->seat, $offer->actions[0]->id)->state;
        }

        self::fail('The effect did not come to rest.');
    }

    /** @return list<string> */
    private static function offered(Referee $referee, GameState $state): array
    {
        return array_map(
            static fn (LegalAction $action): string => $action->id,
            $referee->offer($state)->actions ?? [],
        );
    }

    private static function card(GameState $state, string $id): CardInstance
    {
        foreach ([ZoneKind::Field, ZoneKind::Legends] as $zone) {
            foreach ($state->seat(0)->cards($zone) as $card) {
                if ($id === $card->id) {
                    return $card;
                }
            }
        }

        self::fail(sprintf('%s is not on the board.', $id));
    }
}
