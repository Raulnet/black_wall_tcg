<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\GiveDon;

use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Fact\FactLog;
use App\Plugin\OnePieceCardGame\Game\Fact\PaymentMode;
use App\Plugin\OnePieceCardGame\Game\GiveDon\GiveDonApplier;
use App\Plugin\OnePieceCardGame\Game\GiveDon\GiveDonSource;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Move\DonFollowsCard;
use App\Plugin\OnePieceCardGame\Game\PaymentRefused;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\CardZone;
use App\Plugin\OnePieceCardGame\Game\State\DonCard;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateInvariants;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\PendingRequest;
use App\Plugin\OnePieceCardGame\Game\State\Phase;
use App\Plugin\OnePieceCardGame\Game\State\SeatState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Turn\TurnGames;
use PHPUnit\Framework\TestCase;

/**
 * 6.5.5 — giving DON!! through THE loop on a real game, the offer and its refusals on built boards, and 6.5.5.4: the
 * DON!! follow the card that leaves its zone.
 */
final class GiveDonTest extends TestCase
{
    /**
     * The whole cycle: given on turn N (neither active nor rested, 4.4.2), they pay nothing, stay given during the
     * opponent's turn, and come back rested then stand at their owner's next Refresh (6.2.3, 6.2.4). One fact per
     * gift, the ten DON!! and their holders on every state, the log replayed to the same bytes.
     */
    public function test_a_gift_lasts_until_the_next_refresh_of_its_owner(): void
    {
        $game = TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA);
        $owner = $game->state->activeSeat;
        self::assertNotNull($owner);
        $leader = $game->state->seat($owner)->zone(ZoneKind::Leader)->ids()[0];

        $facts = $game->log->count();
        $game = $this->answer($game, sprintf('give_don:%s=1', $leader));
        self::assertSame($facts + 1, $game->log->count(), 'one gift, one fact');
        $given = $game->state->seat($owner)->donsGivenTo($leader);
        self::assertCount(1, $given);
        self::assertSame(DonState::Given, $given[0]->state);
        self::assertSame([], $game->state->seat($owner)->donsIn(DonState::Active));
        self::assertSame([RequestKind::Main, $owner], [$game->state->pending?->kind, $game->state->pending?->seat]);
        $this->assertNotPayable($game, $given[0]->id);

        $game = TurnGames::endMainPhase($game);
        self::assertNotSame($owner, $game->state->activeSeat);
        self::assertSame(DonState::Given, $game->state->seat($owner)->dons[0]->state, 'given in the other\'s turn');
        self::assertSame($leader, $game->state->seat($owner)->dons[0]->holder);

        $game = TurnGames::endMainPhase($game);
        self::assertSame($owner, $game->state->activeSeat);
        self::assertSame([], $game->state->seat($owner)->donsIn(DonState::Given), '6.2.3: back to the cost area');
        self::assertCount(3, $game->state->seat($owner)->donsIn(DonState::Active), '6.2.4, then two more (6.4)');

        $game = $this->answer($game, sprintf('give_don:%s=3', $leader));
        self::assertCount(3, $game->state->seat($owner)->donsGivenTo($leader));
        self::assertSame($facts + 4, $game->log->count());

        $referee = SetupGames::referee();
        self::assertSame(SetupGames::bytes($game->state), SetupGames::bytes($referee->replay($game->log)));
        $reread = FactLog::fromArray(json_decode(json_encode($game->log->toArray(), JSON_THROW_ON_ERROR), true));
        self::assertSame(SetupGames::bytes($game->state), SetupGames::bytes($referee->replay($reread)));
    }

    /** The fact a gift records: its receiver, its count, the action it answers — and no payment (ADR 0224). */
    public function test_the_fact_of_a_gift(): void
    {
        $game = TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA);
        $owner = (int) $game->state->activeSeat;
        $leader = $game->state->seat($owner)->zone(ZoneKind::Leader)->ids()[0];
        $game = $this->answer($game, sprintf('give_don:%s=1', $leader));

        self::assertSame(
            ['seat' => $owner, 'kind' => 'give_don', 'cards' => [$leader], 'count' => 1,
                'answers' => sprintf('give_don:%s=1', $leader)],
            $game->log->facts[count($game->log->facts) - 1]->toArray(),
        );
    }

    /**
     * The worst case: ten active DON!!, a Leader and five Characters — one action per (receiver, n), sixty, plus the
     * end of the phase. Deterministic (same identifiers, same order) and ordered by the bytes of the identifier.
     */
    public function test_the_offer_is_one_action_per_receiver_and_count(): void
    {
        $state = $this->fullBoard();
        $offer = SetupGames::referee()->offer(new LiveGame($state));
        self::assertNotNull($offer);
        $ids = array_map(static fn (LegalAction $action): string => $action->id, $offer->actions);
        $gifts = array_values(array_filter($ids, static fn (string $id): bool => str_starts_with($id, 'give_don:')));

        self::assertCount(60, $gifts);
        self::assertContains('give_don:s0-c00=10', $gifts);
        self::assertContains('end_main_phase', $ids);
        $sorted = $ids;
        sort($sorted, SORT_STRING);
        self::assertSame($sorted, $ids, 'the order is the bytes of the identifier, never a preference');
        $again = SetupGames::referee()->offer(new LiveGame($state));
        self::assertSame($ids, array_map(static fn (LegalAction $action): string => $action->id, $again->actions ?? []));
    }

    /** Refused through the loop: an opposing card, more than the active DON!!, a seat that is not asked. */
    public function test_the_loop_refuses_what_the_offer_does_not_hold(): void
    {
        $game = TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA);
        $owner = (int) $game->state->activeSeat;
        $referee = SetupGames::referee();
        $opposing = $game->state->seat(1 - $owner)->zone(ZoneKind::Leader)->ids()[0];
        $own = $game->state->seat($owner)->zone(ZoneKind::Leader)->ids()[0];

        foreach ([[$owner, 'give_don:' . $opposing . '=1'], [$owner, 'give_don:' . $own . '=2'],
            [1 - $owner, 'give_don:' . $opposing . '=1']] as [$seat, $id]) {
            $ruling = $referee->answer($game, $seat, $id);
            self::assertFalse($ruling->verdict->isAccepted(), $id);
            self::assertSame('6.5.2', $ruling->verdict->rule, $id);
            self::assertSame($game->log->count(), $ruling->game->log->count(), 'a refusal records nothing');
        }
    }

    /** Refused by the rule that applies it, each with its number: rested, given, opposing, too many, not asked. */
    public function test_the_applier_refuses_with_the_rule(): void
    {
        $state = $this->fullBoard();
        $applier = new GiveDonApplier();
        $allAs = static fn (DonState $don, ?string $holder = null): GameState => $state->withSeat(
            $state->seat(0)->withDons(array_map(
                static fn (DonCard $card): DonCard => null === $holder ? $card->withState($don) : $card->givenTo($holder),
                $state->seat(0)->dons,
            )),
        );
        $give = static fn (string $card, int $count = 1, int $seat = 0): Fact
            => new Fact($seat, FactKind::GiveDon, [$card], count: $count);
        $ended = $state->withPending(null)->withTurn($state->turn, 0, Phase::End);
        $cases = [
            'a rested DON!!' => [$allAs(DonState::Rested), $give('s0-c00'), '6.5.5.3'],
            'a given DON!!' => [$allAs(DonState::Given, 's0-c00'), $give('s0-c00'), '6.5.5.3'],
            'an opposing card' => [$state, $give('s1-c00'), '6.5.5.1'],
            'a card in the hand' => [$state, $give($this->handCard($state)), '6.5.5.1'],
            'eleven' => [$state, $give('s0-c00', 11), '6.5.5.3'],
            'a seat not asked' => [$state, $give('s1-c00', 1, 1), '6.5.2'],
            'outside the Main phase' => [$ended, $give('s0-c00'), '6.5.2'],
        ];
        foreach ($cases as $case => [$at, $fact, $rule]) {
            try {
                $applier->apply($at, $fact);
                self::fail($case . ' is accepted');
            } catch (\DomainException $refused) {
                self::assertStringContainsString($rule, $refused->getMessage(), $case);
            }
        }
    }

    /** While a `pay` request is pending, the gift is not offered: the source answers `main` only. */
    public function test_nothing_is_offered_while_a_payment_is_asked(): void
    {
        $state = $this->fullBoard();
        $pay = $state->withPending(new PendingRequest(0, RequestKind::Pay, [], 3));

        self::assertCount(60, (new GiveDonSource())->actions(new LiveGame($state)));
        self::assertSame([], (new GiveDonSource())->actions(new LiveGame($pay)));
    }

    /**
     * 6.5.5.4 — a Character that leaves with two DON!!: moved WITHOUT `DonFollowsCard`, the verifier reports the
     * holder off the field; with it, the DON!! are rested in the cost area and the state holds.
     */
    public function test_the_don_follow_the_card_that_leaves(): void
    {
        $state = $this->fullBoard();
        $character = $state->seat(0)->zone(ZoneKind::Character)->cards[0];
        $state = (new GiveDonApplier())->apply($state, new Fact(0, FactKind::GiveDon, [$character->id], count: 2));
        self::assertSame([], GameStateInvariants::violations($state));

        $moved = $this->trash($state->seat(0), $character);
        $forgotten = GameStateInvariants::violations($state->withSeat($moved));
        self::assertCount(2, $forgotten);
        self::assertStringContainsString('6.5.5.4', $forgotten[0]);

        $followed = $state->withSeat(DonFollowsCard::leaving($moved, $character->id));
        self::assertSame([], GameStateInvariants::violations($followed));
        self::assertSame([], $followed->seat(0)->donsGivenTo($character->id));
        self::assertSame(['s0-d01', 's0-d02'], array_map(
            static fn (DonCard $don): string => $don->id,
            $followed->seat(0)->donsIn(DonState::Rested),
        ));
        self::assertSame($moved->toArray(), DonFollowsCard::leaving($moved, 's0-c00')->toArray(), 'nothing to follow');
    }

    private function answer(LiveGame $game, string $id): LiveGame
    {
        $ruling = SetupGames::referee()->answer($game, (int) $game->state->pending?->seat, $id);
        self::assertTrue($ruling->verdict->isAccepted(), (string) $ruling->verdict->reason);
        self::assertSame([], GameStateInvariants::violations($ruling->game->state));

        return $ruling->game;
    }

    /** A given DON!! pays nothing: the payment buffer refuses to rest it (8.3.1.5 takes an active one). */
    private function assertNotPayable(LiveGame $game, string $donId): void
    {
        $seat = (int) $game->state->activeSeat;
        $hand = $game->state->seat($seat)->zone(ZoneKind::Hand)->ids()[0];
        $paying = $game->openPayment(new Fact($seat, FactKind::PlayCard, [$hand]), 1);
        try {
            $paying->engage($donId, PaymentMode::Rest);
            self::fail('a given DON!! is engaged to pay');
        } catch (PaymentRefused) {
            $this->addToAssertionCount(1);
        }
    }

    /** Seat 0 in its Main phase, asked `main`: ten active DON!!, its Leader and five Characters from its deck. */
    private function fullBoard(): GameState
    {
        $state = TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA)->state;
        $seat = $state->seat(0);
        $deck = $seat->zone(ZoneKind::Deck)->cards;
        $characters = array_map(
            static fn (CardInstance $card): CardInstance => $card->withOrientation(Orientation::Active),
            array_slice($deck, 0, 5),
        );
        $seat = $seat
            ->withZone(new CardZone(ZoneKind::Deck, array_slice($deck, 5)))
            ->withZone(new CardZone(ZoneKind::Character, $characters))
            ->withDons(array_map(static fn (DonCard $don): DonCard => $don->withState(DonState::Active), $seat->dons));
        $state = $state->withSeat($seat)->withTurn(3, 0, Phase::Main)->withFirstPlayer(0)
            ->withPending(new PendingRequest(0, RequestKind::Main));
        self::assertSame([], GameStateInvariants::violations($state));

        return $state;
    }

    private function handCard(GameState $state): string
    {
        return $state->seat(0)->zone(ZoneKind::Hand)->ids()[0];
    }

    private function trash(SeatState $seat, CardInstance $card): SeatState
    {
        $staying = array_values(array_filter(
            $seat->zone(ZoneKind::Character)->cards,
            static fn (CardInstance $other): bool => $other->id !== $card->id,
        ));

        return $seat
            ->withZone(new CardZone(ZoneKind::Character, $staying))
            ->withZone(new CardZone(ZoneKind::Trash, [
                $card->withOrientation(null),
                ...$seat->zone(ZoneKind::Trash)->cards,
            ]));
    }
}
