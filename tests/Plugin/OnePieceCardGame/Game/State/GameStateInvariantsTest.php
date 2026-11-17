<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\State\Battle;
use App\Plugin\OnePieceCardGame\Game\State\BattleStep;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\CardZone;
use App\Plugin\OnePieceCardGame\Game\State\DonCard;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateInvariants;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\Phase;
use App\Plugin\OnePieceCardGame\Game\State\SeatState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use PHPUnit\Framework\TestCase;

/**
 * The verifier every later fiche calls: each invariant holds on a real state, and each breaks with its rule named.
 */
final class GameStateInvariantsTest extends TestCase
{
    public function test_the_four_real_decks_hold_every_invariant(): void
    {
        foreach (RealDeckStates::REAL_LISTS as $index => $list) {
            $state = RealDeckStates::shuffled($index, $list, RealDeckStates::REAL_LISTS[($index + 1) % 4]);
            GameStateInvariants::assertHolds($state);
            foreach ($state->seats as $seat) {
                self::assertCount(10, $seat->dons);
                self::assertCount(10, $seat->donsIn(DonState::Deck));
                self::assertSame(50, $seat->zone(ZoneKind::Deck)->count());
                self::assertCount(51, $seat->cardsById());
            }
        }
    }

    public function test_ten_don_per_seat_in_every_state(): void
    {
        $seat = $this->state()->seat(0);
        $this->assertBreaks($seat->withDons(array_slice($seat->dons, 1)), '5.1.2');
        $this->assertBreaks($seat->withDons([...$seat->dons, new DonCard('s0-d11')]), '5.1.2');
        $this->assertBreaks($seat->withDons([...array_slice($seat->dons, 1), $seat->dons[1]]), '5.1.2');

        $moved = $seat->dons;
        $moved[0] = $moved[0]->withState(DonState::Rested);
        $moved[1] = $moved[1]->givenTo('s0-c00');
        self::assertSame([], GameStateInvariants::violations($this->state()->withSeat($seat->withDons($moved))));
    }

    public function test_a_given_don_points_to_a_card_on_its_own_field(): void
    {
        $seat = $this->state()->seat(0);
        $dons = $seat->dons;
        $dons[0] = $dons[0]->givenTo('s0-c01');
        $this->assertBreaks($seat->withDons($dons), '6.5.5.1');

        $this->expectException(\InvalidArgumentException::class);
        new DonCard('s0-d01', DonState::Active, 's0-c00');
    }

    public function test_the_fifty_one_cards_are_spread_without_loss_nor_duplicate(): void
    {
        $seat = $this->state()->seat(0);
        $deck = $seat->zone(ZoneKind::Deck)->cards;
        $this->assertBreaks($seat->withZone(new CardZone(ZoneKind::Deck, array_slice($deck, 1))), '5.1.2');
        $this->assertBreaks($seat->withZone(new CardZone(ZoneKind::Hand, [$deck[0]])), '5.1.2');
    }

    public function test_capacities_of_leader_character_and_stage(): void
    {
        $seat = $this->state()->seat(0);
        $deck = $seat->zone(ZoneKind::Deck)->cards;
        $active = array_map(
            static fn (CardInstance $card): CardInstance => $card->withOrientation(Orientation::Active),
            $deck,
        );

        $this->assertBreaks($this->moveTo($seat, ZoneKind::Character, array_slice($active, 0, 6)), '3.7.6');
        $this->assertBreaks($this->moveTo($seat, ZoneKind::Stage, array_slice($active, 0, 2)), '3.8.5');
        $this->assertBreaks($this->moveTo($seat, ZoneKind::Leader, []), '3.6.1');
        self::assertSame([], GameStateInvariants::violations(
            $this->state()->withSeat($this->moveTo($seat, ZoneKind::Character, array_slice($active, 0, 5))),
        ));
    }

    public function test_orientation_only_on_the_field_and_face_up_only_in_the_life(): void
    {
        $seat = $this->state()->seat(0);
        $deck = $seat->zone(ZoneKind::Deck)->cards;

        $rested = $deck[0]->withOrientation(Orientation::Rested);
        $this->assertBreaks($this->moveTo($seat, ZoneKind::Hand, [$rested]), '4.4.1');
        $this->assertBreaks($this->moveTo($seat, ZoneKind::Character, [$deck[0]]), '4.4.1');
        $this->assertBreaks($this->moveTo($seat, ZoneKind::Hand, [$deck[0]->withFaceUp(true)]), '3.10.2.1');
        self::assertSame([], GameStateInvariants::violations(
            $this->state()->withSeat($this->moveTo($seat, ZoneKind::Life, [$deck[0]->withFaceUp(true)])),
        ));
    }

    public function test_no_identity_twice_across_the_two_seats(): void
    {
        $state = $this->state();
        $foreign = $state->seat(1)->zone(ZoneKind::Deck)->cards[0];
        $seat = $this->moveTo($state->seat(0), ZoneKind::Hand, [$foreign]);

        $violations = GameStateInvariants::violations($state->withSeat($seat));
        self::assertNotEmpty(array_filter($violations, static fn (string $v): bool => str_contains($v, 'twice')));
        self::assertNotEmpty(array_filter($violations, static fn (string $v): bool => str_contains($v, 'not its own')));
    }

    public function test_the_turn_fields_agree(): void
    {
        $state = $this->state();
        self::assertNotSame([], GameStateInvariants::violations($state->withTurn(0, 0, Phase::Main)));
        self::assertNotSame([], GameStateInvariants::violations(
            $state->withTurn(2, 1, Phase::End)->withBattle(new Battle(BattleStep::Attack, 's1-c00')),
        ));
        self::assertNotSame([], GameStateInvariants::violations(
            $state->withTurn(2, 1, Phase::Main)->withBattle(new Battle(BattleStep::Attack, 's0-c00', 's1-c00')),
        ));
        self::assertSame([], GameStateInvariants::violations(
            $state->withTurn(2, 1, Phase::Main)->withBattle(new Battle(BattleStep::Attack, 's1-c00')),
        ));
    }

    private function state(): GameState
    {
        return RealDeckStates::shuffled(5, RealDeckStates::REAL_LISTS[3], RealDeckStates::REAL_LISTS[1]);
    }

    /**
     * Moves the given cards of the deck to a zone, replacing what that zone held (the Leader goes back to the deck).
     *
     * @param list<CardInstance> $cards
     */
    private function moveTo(SeatState $seat, ZoneKind $zone, array $cards): SeatState
    {
        $moved = array_map(static fn (CardInstance $card): string => $card->id, $cards);
        $deck = array_values(array_filter(
            $seat->zone(ZoneKind::Deck)->cards,
            static fn (CardInstance $card): bool => !in_array($card->id, $moved, true),
        ));
        $displaced = array_map(
            static fn (CardInstance $card): CardInstance => $card->withOrientation(null),
            $seat->zone($zone)->cards,
        );

        return $seat->withZone(new CardZone(ZoneKind::Deck, [...$deck, ...$displaced]))
            ->withZone(new CardZone($zone, $cards));
    }

    private function assertBreaks(SeatState $seat, string $rule): void
    {
        $violations = GameStateInvariants::violations($this->state()->withSeat($seat));
        self::assertNotEmpty(
            array_filter($violations, static fn (string $v): bool => str_contains($v, $rule)),
            sprintf('Expected a violation citing %s, got: %s', $rule, implode(' | ', $violations)),
        );
    }
}
