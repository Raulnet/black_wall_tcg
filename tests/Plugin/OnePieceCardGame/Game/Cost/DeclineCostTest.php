<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Cost;

use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Resolve\ResolveGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Turn\TurnGames;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/4.24.1, ADR 0484 points 4 and 6 — « Ne pas payer ce coût » (`decline_cost`) in the buffer of a « You
 * may … : »: it IS the « Non », one gesture, one fact `respond_to_effect` `decline`, the effect not activated
 * (8.3.1.4), the question not asked again; and it is offered beside `choose_nothing` while the cards of a cost are
 * chosen. For an activation it stays the activation abandoned: no fact.
 */
final class DeclineCostTest extends TestCase
{
    /**
     * OP17-061 « [On Play] DON!! −1: … » — « Yes » opens the `pay` buffer (one DON!! to return), `decline_cost` records
     * the « Non » at once: the buffer emptied, one fact more, the effect not activated, nothing returned, the `main`
     * request back — the bytes of `decline_effect` answered to the question.
     */
    public function test_decline_cost_in_the_buffer_of_a_you_may_is_the_no_in_one_gesture(): void
    {
        $game = TurnGames::heldTurns(ResolveGames::atTurnFive(ResolveGames::KAIDO, ResolveGames::ROBIN), 4);
        [$game, $card] = ResolveGames::inHand($game, 0, 'OP17-061');
        $asked = ResolveGames::play($game, $card);
        $paying = ResolveGames::answer($asked, 'apply_effect');
        self::assertSame(RequestKind::Pay, ResolveGames::offerKind($paying));
        self::assertContains('decline_cost', ResolveGames::ids($paying));

        $declined = ResolveGames::answer($paying, 'decline_cost');

        self::assertTrue($declined->buffer->isEmpty());
        self::assertSame($asked->log->count() + 1, $declined->log->count(), 'one fact: the « Non »');
        $fact = $declined->log->facts[count($declined->log->facts) - 1]->toArray();
        self::assertSame(['respond_to_effect', 'decline', 'decline_effect'], [$fact['kind'], $fact['option'] ?? null,
            $fact['answers'] ?? null]);
        $last = $declined->state->resolution->outcomes[count($declined->state->resolution->outcomes) - 1] ?? null;
        self::assertSame([$card, EffectOutcome::NOT_ACTIVATED, '8.3.1.4'], [$last?->card, $last?->status,
            $last?->missing]);
        self::assertSame(
            $asked->state->seat(0)->donsIn(DonState::Deck),
            $declined->state->seat(0)->donsIn(DonState::Deck),
            'nothing returned',
        );
        self::assertSame(RequestKind::Main, $declined->state->pending?->kind, 'the question is not asked again');
        $no = ResolveGames::answer($asked, 'decline_effect');
        self::assertSame(SetupGames::bytes($no->state), SetupGames::bytes($declined->state), 'the « Non »');
        self::assertSame(
            SetupGames::bytes($declined->state),
            SetupGames::bytes(SetupGames::referee()->replay($declined->log)),
        );
    }

    /**
     * EB04-032 « [On Play] You may trash 1 {Animal Kingdom Pirates} type card from your hand: Draw 2 cards. » — « Yes »
     * opens the buffer on its cards: `decline_cost` is offered beside `choose_nothing`; `decline_cost` is the « Non »,
     * `choose_nothing` empties the buffer and the question is asked again (the 4.24's gesture, unchanged).
     */
    public function test_decline_cost_is_offered_while_the_cards_of_a_you_may_cost_are_chosen(): void
    {
        $turnFive = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $queen] = ResolveGames::inHand($turnFive, 0, 'EB04-032');
        $game = CostGames::hand($game, 0, [1 => 'OP08-074', 2 => 'OP17-061']);
        $asked = ResolveGames::play($game, $queen);
        $choosing = ResolveGames::answer($asked, 'apply_effect');
        self::assertSame(RequestKind::Target, ResolveGames::offerKind($choosing));
        $ids = ResolveGames::ids($choosing);
        self::assertSame(['choose_nothing', 'decline_cost'], array_values(array_filter(
            $ids,
            static fn (string $id): bool => !str_starts_with($id, 'choose_target:'),
        )));

        $declined = ResolveGames::answer($choosing, 'decline_cost');
        self::assertSame($asked->log->count() + 1, $declined->log->count());
        self::assertSame(RequestKind::Main, $declined->state->pending?->kind);
        self::assertSame(
            $asked->state->seat(0)->zone(ZoneKind::Hand)->ids(),
            $declined->state->seat(0)->zone(ZoneKind::Hand)->ids(),
            'nothing trashed',
        );
        $back = ResolveGames::answer($choosing, 'choose_nothing');
        self::assertSame([$asked->log->count(), RequestKind::Choice], [$back->log->count(),
            $back->state->pending?->kind]);
    }

    /**
     * OP09-081 « [Activate: Main] You may trash 1 card from your hand: … » — the activation's buffer on its cards
     * offers `decline_cost` too, and it abandons the activation: no fact, the `main` request back, as
     * `choose_nothing`.
     */
    public function test_decline_cost_while_the_cards_of_an_activation_are_chosen_abandons_it(): void
    {
        $turnFive = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $field] = CostGames::onField($turnFive, 0, 'OP09-081');
        $game = CostGames::hand($game, 0, ['OP17-061', 'OP17-061']);
        $action = self::activation($game, $field);
        $choosing = ResolveGames::answer($game, $action);
        self::assertSame(RequestKind::Target, ResolveGames::offerKind($choosing));
        self::assertContains('decline_cost', ResolveGames::ids($choosing));

        $abandoned = ResolveGames::answer($choosing, 'decline_cost');
        self::assertTrue($abandoned->buffer->isEmpty());
        self::assertSame($game->log->count(), $abandoned->log->count(), 'no fact');
        self::assertSame(SetupGames::bytes($game->state), SetupGames::bytes($abandoned->state));
        $nothing = ResolveGames::answer($choosing, 'choose_nothing');
        self::assertSame(SetupGames::bytes($nothing->state), SetupGames::bytes($abandoned->state));
    }

    private static function activation(LiveGame $game, string $card): string
    {
        foreach (ResolveGames::ids($game) as $id) {
            if (str_starts_with($id, 'activate_effect:' . $card . '=')) {
                return $id;
            }
        }
        self::fail('OP09-081 is not offered its activation.');
    }
}
