<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Cost;

use App\Plugin\OnePieceCardGame\Game\Battle\CurrentPower;
use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Cost\ActivatedEffects;
use App\Plugin\OnePieceCardGame\Game\Cost\CostPlan;
use App\Plugin\OnePieceCardGame\Game\Cost\CostReading;
use App\Plugin\OnePieceCardGame\Game\Cost\UnofferedActivations;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Policy\CpuAnswers;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\Conditions;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectActivation;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectCheck;
use App\Plugin\OnePieceCardGame\Game\Resolve\HeadCondition;
use App\Plugin\OnePieceCardGame\Game\Resolve\Interference;
use App\Plugin\OnePieceCardGame\Game\Resolve\KoGuards;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Battle\BattleGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Turn\TurnGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.4 — the costs of effects and the activation (8.3, 6.5.4), one test per cost form the decks print, on REAL
 * cards: the cost node, the window and the restrictions as the compiler wrote them. Where the rest of the effect is a
 * verb the engine does not execute yet, its instructions are replaced by « Draw 1 card » (`PatchedTexts`).
 */
final class CostTest extends TestCase
{
    /** OP16-049 « [Activate: Main] You may rest this Character: Draw 1 card. » — one fact, no buffer. */
    public function test_rest_this_character_is_paid_by_activating(): void
    {
        [$game, $ace] = CostGames::onField($this->turnFive(), 0, 'OP16-049');
        $hand = $game->state->seat(0)->zone(ZoneKind::Hand)->count();
        self::assertContains('activate_effect:' . $ace . '=0', ResolveGames::ids($game));

        $done = ResolveGames::answer($game, 'activate_effect:' . $ace . '=0');

        self::assertSame(RequestKind::Main, $done->state->pending?->kind);
        self::assertSame(['activate_effect'], $this->kinds($done));
        $fact = $done->log->facts[0];
        self::assertSame('t0', $fact->option);
        self::assertSame(['rest' => 0, 'return' => [], 'cards' => [$ace]], $fact->payment->toArray());
        self::assertSame(Orientation::Rested, $done->state->seat(0)->cardsById()[$ace]->orientation);
        self::assertSame($hand + 1, $done->state->seat(0)->zone(ZoneKind::Hand)->count());
        self::assertSame('activate_main', $done->state->resolution->outcomes[0]->window);
        self::assertSame(EffectOutcome::EXECUTED, $done->state->resolution->outcomes[0]->status);
        self::assertNotContains('activate_effect:' . $ace . '=0', ResolveGames::ids($done), 'rested: not payable');
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * EB04-032 « [On Play] You may trash 1 {Animal Kingdom Pirates} type card from your hand: Draw 2 cards. » — the
     * cost asked as a `choice`, the card chosen in the buffer (`target`), ONE fact `respond_to_effect` carrying it.
     */
    public function test_trash_a_typed_card_from_the_hand_is_chosen_then_paid(): void
    {
        [$game, $queen] = $this->queenInHand([1 => 'OP08-074', 2 => 'OP17-061']);
        $typed = $game->state->seat(0)->zone(ZoneKind::Hand)->ids();
        $asked = ResolveGames::play($game, $queen);
        self::assertSame(RequestKind::Choice, $asked->state->pending?->kind);
        self::assertSame([], $asked->state->resolution->outcomes, 'executed or not: the cost decides');
        $hand = $asked->state->seat(0)->zone(ZoneKind::Hand)->count();

        $choosing = ResolveGames::answer($asked, 'apply_effect');

        self::assertSame(RequestKind::Target, ResolveGames::offerKind($choosing));
        self::assertSame($asked->log->count(), $choosing->log->count(), 'no fact before the cost is paid');
        $choices = ['choose_target:' . $typed[1], 'choose_target:' . $typed[2]];
        sort($choices);
        self::assertSame(['choose_nothing', ...$choices, 'decline_cost'], ResolveGames::ids($choosing));
        $done = ResolveGames::answer($choosing, 'choose_target:' . $typed[2]);

        self::assertSame(['play_card', 'respond_to_effect'], $this->kinds($done));
        self::assertSame([$typed[2]], $done->log->facts[1]->payment->cards);
        self::assertSame($typed[2], $done->state->seat(0)->zone(ZoneKind::Trash)->ids()[0]);
        self::assertSame($hand - 1 + 2, $done->state->seat(0)->zone(ZoneKind::Hand)->count());
        self::assertSame(EffectOutcome::EXECUTED, $done->state->resolution->outcomes[0]->status ?? null);
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));

        $back = ResolveGames::answer($choosing, 'choose_nothing');
        self::assertSame(RequestKind::Choice, $back->state->pending?->kind, 'choosing none is not paying');
    }

    /** 8.3.1.4 — declining the cost is not activating the effect; 8.3.1.3 — a cost that cannot be paid is not asked. */
    public function test_a_declined_or_unpayable_cost_does_not_activate_the_effect(): void
    {
        [$game, $queen] = $this->queenInHand([1 => 'OP08-074']);
        $asked = ResolveGames::play($game, $queen);
        $hand = $asked->state->seat(0)->zone(ZoneKind::Hand)->count();
        $declined = ResolveGames::answer($asked, 'decline_effect');
        self::assertSame(RequestKind::Main, $declined->state->pending?->kind);
        self::assertSame($hand, $declined->state->seat(0)->zone(ZoneKind::Hand)->count());
        self::assertSame(['not_activated', '8.3.1.4'], [$declined->state->resolution->outcomes[0]->status,
            $declined->state->resolution->outcomes[0]->missing]);

        $paid = ResolveGames::answer($asked, 'apply_effect');
        self::assertSame(['play_card', 'respond_to_effect'], $this->kinds($paid), 'one card possible: no target');

        [$game, $queen] = $this->queenInHand([]);
        $none = ResolveGames::play($game, $queen);
        self::assertSame(RequestKind::Main, $none->state->pending?->kind);
        self::assertSame('8.3.1.3', $none->state->resolution->outcomes[0]->missing);
    }

    /**
     * EB04-032 « [Activate: Main] [Once Per Turn] You may rest 2 of your DON!! cards: … » — two DON!! rested through
     * the buffer and `pay_cost`, one fact; a second activation in the same turn is not offered, the next turn it is.
     */
    public function test_rest_don_through_the_buffer_once_per_turn(): void
    {
        $referee = CostGames::referee(new PatchedTexts('EB04-032', 't1'));
        [$game, $queen] = CostGames::onField($this->turnFive(), 0, 'EB04-032');
        $action = 'activate_effect:' . $queen . '=1';
        self::assertContains($action, ResolveGames::ids($game, $referee));

        $paying = ResolveGames::answer($game, $action, $referee);
        $offer = $referee->offer($paying);
        self::assertSame(RequestKind::Pay, $offer?->request->kind);
        self::assertSame(2, $offer->request->amount);
        self::assertSame(['decline_cost', 'pay_cost'], $this->ids((CpuAnswers::of($offer)->actions ?? [])));
        $done = ResolveGames::answer($paying, 'pay_cost', $referee);

        self::assertSame(['activate_effect'], $this->kinds($done));
        self::assertSame(2, $done->log->facts[0]->payment->rested);
        self::assertCount(3, $done->state->seat(0)->donsIn(DonState::Active));
        self::assertSame([['card' => $queen, 'effect' => 't1']], $done->state->resolution->activated);
        self::assertNotContains($action, ResolveGames::ids($done, $referee), '10.2.13.3: once this turn');
        self::assertFalse($referee->answer($done, 0, $action)->verdict->isAccepted(), 'forced, refused');
        $next = TurnGames::turns($done, 2);
        self::assertSame([], $next->state->resolution->activated, 'forgotten at the end of the turn');
    }

    /**
     * OP17-063 « [Activate: Main] [Once Per Turn] DON!! −1: … » — one `pay_cost` per ORIGIN; the DON!! returned from
     * the Leader takes its power away, and the seat still holds ten DON!!.
     */
    public function test_don_minus_returns_a_given_don_by_origin(): void
    {
        $referee = CostGames::referee(new PatchedTexts('OP17-063', 't1', true));
        [$game, $kaido] = CostGames::onField($this->turnFive(), 0, 'OP17-063');
        $game = ResolveGames::answer($game, 'give_don:s0-c00=1', $referee);
        $given = $game->state->seat(0)->donsGivenTo('s0-c00')[0]->id;
        $power = new CurrentPower(SetupGames::corpus());
        $before = $power->of($game->state, 0, $game->state->seat(0)->cardsById()['s0-c00']);

        $paying = ResolveGames::answer($game, 'activate_effect:' . $kaido . '=1', $referee);
        $offer = $referee->offer($paying);
        self::assertSame(RequestKind::Pay, $offer?->request->kind);
        $pays = array_values(array_filter(
            $this->ids($offer->actions),
            static fn (string $id): bool => str_starts_with($id, 'pay_cost'),
        ));
        $expected = ['pay_cost:' . $paying->state->seat(0)->donsIn(DonState::Active)[0]->id, 'pay_cost:' . $given];
        sort($expected);
        self::assertSame($expected, $pays, 'one per origin, never per DON!!');
        $done = ResolveGames::answer($paying, 'pay_cost:' . $given, $referee);

        self::assertSame(['given:s0-c00'], $done->log->facts[1]->payment->toArray()['return']);
        self::assertSame($before - 1000, $power->of($done->state, 0, $done->state->seat(0)->cardsById()['s0-c00']));
        self::assertCount(10, $done->state->seat(0)->dons);
        self::assertSame(DonState::Deck, $this->don($done, $given));
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes($referee->replay($done->log)));
    }

    /** OP10-082 « [Activate: Main] You may trash this Character: Draw 1 card. … » — it resolves from the trash. */
    public function test_trash_this_character_then_the_effect_resolves(): void
    {
        $referee = CostGames::referee(new PatchedTexts('OP10-082', 't1'));
        [$game, $kuzan] = CostGames::onField($this->turnFive(), 0, 'OP10-082');
        $hand = $game->state->seat(0)->zone(ZoneKind::Hand)->count();

        $done = ResolveGames::answer($game, 'activate_effect:' . $kuzan . '=1', $referee);

        self::assertSame($kuzan, $done->state->seat(0)->zone(ZoneKind::Trash)->ids()[0]);
        self::assertSame($hand + 1, $done->state->seat(0)->zone(ZoneKind::Hand)->count());
        self::assertSame(EffectOutcome::EXECUTED, $done->state->resolution->outcomes[0]->status);
    }

    /** OP15-088 « [On Play] You may trash 3 cards from the top of your deck: … » — no choice, no DON!!: one fact. */
    public function test_trash_from_the_top_of_the_deck(): void
    {
        $referee = CostGames::referee(new PatchedTexts('OP15-088', 't1'));
        [$game, $stage] = ResolveGames::inHand($this->turnFive(), 0, 'OP15-088');
        $deck = $game->state->seat(0)->zone(ZoneKind::Deck)->ids();
        $asked = ResolveGames::play($game, $stage, $referee);

        $done = ResolveGames::answer($asked, 'apply_effect', $referee);

        self::assertSame(['play_card', 'respond_to_effect'], $this->kinds($done));
        self::assertSame([], $done->log->facts[1]->payment->cards, 'the top of the deck is not chosen');
        $trash = $done->state->seat(0)->zone(ZoneKind::Trash)->ids();
        self::assertSame(array_reverse(array_slice($deck, 0, 3)), array_slice($trash, 0, 3));
        self::assertContains($deck[3], $done->state->seat(0)->zone(ZoneKind::Hand)->ids(), 'then the draw');
    }

    /**
     * ADR 0294 — the symbol ① before an AUTOMATIC effect is an optional cost, as ADR 0251's `DON!! −X`: OP01-093
     * « [On Play] ① …: Add up to 1 DON!! card … » and OP05-032 « [End of Your Turn] ①: Set this Character as active. »
     * are no gap, and no question is left (OP01-060's ① too: its gap is now its `reveal`); the Event OP15-078 « [Main]
     * DON!! −2: … » is no gap either — its cost is paid with the card (ADR 0255).
     */
    public function test_the_symbol_one_is_an_optional_cost_and_an_event_s_main_don_minus_is_no_gap(): void
    {
        $texts = new ArtefactFiles();
        $check = new EffectCheck(new Conditions(SetupGames::corpus()), new EffectActivation($texts));
        $gaps = [];
        foreach (['OP01-093', 'OP05-032', 'OP15-078'] as $number) {
            $effect = $texts->effects($number)[0];
            $gaps[] = $check->gap($effect)?->missing;
            if ('automatic' === $effect->node->string('category')) {
                self::assertTrue(CostReading::optionalAction($effect->node), $number);
            }
        }

        self::assertSame([null, null, null], $gaps);
        self::assertTrue(CostReading::optionalAction($texts->effects('OP01-060')[0]->node));
    }

    /**
     * EB05-055 « [Trigger] You may trash 1 card from your hand: … » — « Révéler et activer », then the cost asked;
     * refused, the effect is not activated (8.3.1.4) and the card still follows 10.1.5.3: to the trash, not to the hand.
     */
    public function test_a_trigger_with_a_cost_asks_it_after_the_reveal(): void
    {
        $referee = CostGames::referee(new PatchedTexts('EB05-055', 'g0'));
        $game = BattleGames::atTurn(3, ResolveGames::KAIDO, ResolveGames::ROBIN, 3);
        $attacker = BattleGames::active($game);
        $defender = 1 - $attacker;
        $game = PlayGames::arranged($game, $defender, static function (array $data): array {
            $data['zones']['life'][0]['card'] = 'EB05-055';
            foreach (array_keys($data['zones']['hand']) as $position) {
                $data['zones']['hand'][$position]['card'] = 'EB05-055'; // no Counter: no `counter` request (3.5)
            }

            return $data;
        });
        $card = $game->state->seat($defender)->zone(ZoneKind::Life)->ids()[0];
        $hand = $game->state->seat($defender)->zone(ZoneKind::Hand)->count();
        $declared = ResolveGames::answer($game, sprintf('declare_attack:s%d-c00', $attacker), $referee);
        $asked = BattleGames::leaderActionDeclined(
            ResolveGames::answer($declared, sprintf('attack_target:s%d-c00', $defender), $referee),
            $referee,
        );
        self::assertSame(RequestKind::Trigger, $asked->state->pending?->kind);

        $revealed = ResolveGames::answer($asked, 'reveal_trigger:' . $card, $referee);

        self::assertSame([RequestKind::Choice, $defender, [$card]], [$revealed->state->pending?->kind,
            $revealed->state->pending?->seat, $revealed->state->pending?->about]);
        self::assertSame(['apply_effect', 'decline_effect'], ResolveGames::ids($revealed, $referee));
        $declined = ResolveGames::answer($revealed, 'decline_effect', $referee);
        $outcome = $declined->state->resolution->outcomes[0] ?? null;
        self::assertSame(['trigger', 'not_activated', '8.3.1.4'], [$outcome?->window, $outcome?->status,
            $outcome?->missing]);
        self::assertSame($card, $declined->state->seat($defender)->zone(ZoneKind::Trash)->ids()[0], '10.1.5.3');
        self::assertSame($hand, $declined->state->seat($defender)->zone(ZoneKind::Hand)->count());
        self::assertSame(RequestKind::Main, $declined->state->pending?->kind);

        $choosing = ResolveGames::answer($revealed, 'apply_effect', $referee);
        self::assertSame(RequestKind::Target, ResolveGames::offerKind($choosing, $referee));
        $paid = ResolveGames::answer($choosing, ResolveGames::ids($choosing, $referee)[1], $referee);
        self::assertSame(EffectOutcome::EXECUTED, $paid->state->resolution->outcomes[0]->status ?? null);
        self::assertSame($hand - 1 + 1, $paid->state->seat($defender)->zone(ZoneKind::Hand)->count(), 'paid, drew 1');
        self::assertSame($card, $paid->state->seat($defender)->zone(ZoneKind::Trash)->ids()[0]);
        self::assertSame(SetupGames::bytes($paid->state), SetupGames::bytes($referee->replay($paid->log)));
    }

    /**
     * OP08-074 — an `[Activate: Main]` a checker cannot execute is not offered by it, and said why: here a checker
     * whose conditions have no field reader (`Conditions` alone), which reads no filter on a counted group. The
     * engine's own readers read it since fiche 3.6.15 (the instruction deferred to the end of the turn, `until`,
     * `DeferredReturnTest`): offered by the referee.
     */
    public function test_an_activation_the_engine_cannot_execute_is_named_not_offered(): void
    {
        [$game, $card] = CostGames::onField($this->turnFive(), 0, 'OP08-074');
        $corpus = SetupGames::corpus();
        $texts = new ArtefactFiles();
        $plan = new CostPlan($corpus);
        $check = new EffectCheck($conditions = new Conditions($corpus), new EffectActivation($texts));
        $interference = new Interference($texts, new KoGuards($texts));
        $effects = new ActivatedEffects($texts, $check, $interference, $plan, new HeadCondition($conditions));

        $unoffered = (new UnofferedActivations($texts, $effects))->inPlay($game->state, 0);

        self::assertContains('activate_effect:' . $card . '=0', ResolveGames::ids($game), 'the engine reads it');
        $named = $unoffered[$card . ' t0'] ?? [];
        // In play, the head condition is checked first (« no other [Black Maria] Characters »): its gap is named.
        self::assertSame(['OP08-074', 'moteur', '`filters` d\'un sélecteur compté'], [$named['number'] ?? null,
            $named['cause'] ?? null, $named['missing'] ?? null]);
    }

    private function turnFive(): LiveGame
    {
        return ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
    }

    /**
     * Queen in the hand of seat 0 (Robin), the other cards of the hand renamed as given.
     *
     * @param array<int, string> $others
     *
     * @return array{0: LiveGame, 1: string}
     */
    private function queenInHand(array $others): array
    {
        [$game, $queen] = ResolveGames::inHand($this->turnFive(), 0, 'EB04-032');

        return [CostGames::hand($game, 0, $others), $queen];
    }

    private function don(LiveGame $game, string $id): DonState
    {
        foreach ($game->state->seat(0)->dons as $don) {
            if ($don->id === $id) {
                return $don->state;
            }
        }

        throw new \LogicException('No DON!! ' . $id);
    }

    /** @return list<string> */
    private function kinds(LiveGame $game): array
    {
        return array_map(static fn ($fact): string => $fact->kind->value, $game->log->facts);
    }

    /**
     * @param list<\App\Plugin\OnePieceCardGame\Game\Request\LegalAction> $actions
     *
     * @return list<string>
     */
    private function ids(array $actions): array
    {
        return array_map(static fn ($action): string => $action->id, $actions);
    }
}
