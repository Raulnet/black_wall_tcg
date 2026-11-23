<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Fact\PaymentMode;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\PaymentBuffer;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\Battle;
use App\Plugin\OnePieceCardGame\Game\State\BattleStep;
use App\Plugin\OnePieceCardGame\Game\State\CardZone;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateInvariants;
use App\Plugin\OnePieceCardGame\Game\State\NewGameState;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\PendingRequest;
use App\Plugin\OnePieceCardGame\Game\State\Phase;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use PHPUnit\Framework\TestCase;

/**
 * The state of a game: immutable, complete (E5-7), serialisable and re-read to the byte, storing nothing that
 * re-derives (E5-5), and with the payment buffer beside it rather than inside (ADR 0224).
 */
final class GameStateTest extends TestCase
{
    public function test_a_state_of_two_real_decks_serialises_and_rereads_to_the_byte(): void
    {
        foreach ([[0, 1], [2, 3], [3, 0]] as [$a, $b]) {
            $state = RealDeckStates::shuffled(42, RealDeckStates::REAL_LISTS[$a], RealDeckStates::REAL_LISTS[$b]);
            $json = $this->json($state);

            self::assertSame($json, $this->json(GameState::fromArray($this->decode($json))));
            self::assertSame([], GameStateInvariants::violations($state));
        }
    }

    public function test_a_state_in_the_middle_of_a_battle_rereads_to_the_byte(): void
    {
        $state = $this->midGame();
        $json = $this->json($state);

        self::assertSame($json, $this->json(GameState::fromArray($this->decode($json))));
        self::assertSame([], GameStateInvariants::violations($state));
    }

    public function test_the_same_lists_give_the_same_identities_whatever_the_seed(): void
    {
        [$leader, $deck] = RealDeckStates::read(RealDeckStates::REAL_LISTS[0]);
        $one = NewGameState::from(1, 'no-artefacts', $leader, $deck, $leader, $deck);
        $other = NewGameState::from(2, 'no-artefacts', $leader, $deck, $leader, $deck);

        self::assertSame($one->seat(0)->toArray(), $other->seat(0)->toArray());
        self::assertSame('s0-c00', $one->seat(0)->zone(ZoneKind::Leader)->ids()[0]);
        self::assertSame('s1-c50', $one->seat(1)->zone(ZoneKind::Deck)->ids()[49]);
        self::assertSame('s1-d10', $one->seat(1)->dons[9]->id);
    }

    public function test_withers_return_a_new_state_and_leave_the_old_one_untouched(): void
    {
        $state = RealDeckStates::shuffled(7, RealDeckStates::REAL_LISTS[1], RealDeckStates::REAL_LISTS[2]);
        $before = $this->json($state);
        $next = $state->withTurn(1, 0, Phase::Refresh)->withFirstPlayer(0);

        self::assertNotSame($state, $next);
        self::assertSame($before, $this->json($state));
        self::assertSame(Phase::Refresh, $next->phase);
    }

    /** E5-7: the hidden zones keep identity AND order — a per-seat projection is a function to add, not a rewrite. */
    public function test_hidden_cards_keep_their_identity_and_their_order(): void
    {
        $state = RealDeckStates::shuffled(42, RealDeckStates::REAL_LISTS[0], RealDeckStates::REAL_LISTS[3]);
        $deck = $state->seat(0)->zone(ZoneKind::Deck)->ids();
        $reread = GameState::fromArray($this->decode($this->json($state)));

        self::assertSame($deck, $reread->seat(0)->zone(ZoneKind::Deck)->ids());
        self::assertNotSame(NewGameState::cardId(0, 1), $deck[0], 'the test shuffle moved the top card');
        self::assertCount(50, array_unique($deck));
    }

    /** E5-5: nothing re-derivable is stored — no power, no cost, at any depth of the serialised state. */
    public function test_no_field_of_the_serialised_state_carries_a_power_or_a_cost(): void
    {
        $keys = $this->keys($this->midGame()->toArray());

        self::assertNotEmpty($keys);
        foreach ($keys as $key) {
            self::assertDoesNotMatchRegularExpression('/power|cost|counter|life_value|puissance/i', $key);
        }
    }

    /** ADR 0224: the buffer is served beside the state, never in it. */
    public function test_the_payment_buffer_lives_beside_the_state_not_inside(): void
    {
        $state = $this->midGame();
        $buffer = (new PaymentBuffer())
            ->open(new Fact(0, FactKind::PlayCard, ['s0-c05']), 1)
            ->engage($state, 's0-d03', PaymentMode::Rest);
        $live = new LiveGame($state, $buffer);

        self::assertSame($this->json($state), $this->json($live->state));
        self::assertStringNotContainsString('engaged', $this->json($live->state));
        self::assertSame(['s0-d03'], $live->buffer->toArray()['engaged']['rest']);
        self::assertTrue($live->withBuffer(new PaymentBuffer())->buffer->isEmpty());
    }

    /** 7.1.4.1.1.1, 9.2.1.1: a damage dealt to a Leader with no Life is kept on its seat, written only when true. */
    public function test_a_damage_to_a_leader_without_life_is_kept_and_rereads(): void
    {
        $state = $this->midGame();
        self::assertStringNotContainsString('leaderDamagedWithoutLife', $this->json($state));
        $damaged = $state->withSeat($state->seat(1)->withLeaderDamagedWithoutLife());
        $reread = GameState::fromArray($this->decode($this->json($damaged)));
        self::assertTrue($reread->seat(1)->leaderDamagedWithoutLife);
        self::assertFalse($reread->seat(0)->leaderDamagedWithoutLife);
        self::assertSame($this->json($damaged), $this->json($reread));
        $seat = $damaged->seat(1);
        self::assertTrue($seat->withZone($seat->zone(ZoneKind::Hand))->withDons($seat->dons)->leaderDamagedWithoutLife);
    }

    public function test_a_payload_the_state_cannot_carry_is_refused_on_reread(): void
    {
        $data = $this->decode($this->json($this->midGame()));
        $broken = [
            'unknown phase' => ['phase' => 'combat'] + $data,
            'missing seed' => array_diff_key($data, ['seed' => true]),
            'missing artefacts' => array_diff_key($data, ['artefacts' => true]),
            'an effect without its shape' => ['effects' => [['kind' => 'power']]] + $data,
            'a damage without Life written false' => ['seats' => [
                ['leaderDamagedWithoutLife' => false] + $data['seats'][0],
                $data['seats'][1],
            ]] + $data,
        ];
        foreach ($broken as $label => $payload) {
            try {
                GameState::fromArray($payload);
                self::fail($label . ' was re-read.');
            } catch (\InvalidArgumentException|\ValueError) {
                $this->addToAssertionCount(1);
            }
        }
    }

    /** A state fabricated by hand: turn 3, Main phase, seat 0 attacking with DON!! given, a face-up Life card. */
    private function midGame(): GameState
    {
        $state = RealDeckStates::shuffled(42, RealDeckStates::REAL_LISTS[0], RealDeckStates::REAL_LISTS[2]);
        $seat = $state->seat(0);
        $deck = $seat->zone(ZoneKind::Deck)->cards;
        $leader = $seat->zone(ZoneKind::Leader)->cards[0]->withOrientation(Orientation::Rested);
        $character = $deck[0]->withOrientation(Orientation::Active)->withArrivedOnTurn(3);
        $life = [$deck[1]->withFaceUp(true), $deck[2], $deck[3]];
        $dons = $seat->dons;
        $dons[0] = $dons[0]->givenTo($leader->id);
        $dons[1] = $dons[1]->withState(DonState::Rested);
        $dons[2] = $dons[2]->withState(DonState::Active);
        $seat = $seat->withZone(new CardZone(ZoneKind::Deck, array_slice($deck, 6)))
            ->withZone(new CardZone(ZoneKind::Hand, [$deck[4]]))
            ->withZone(new CardZone(ZoneKind::Trash, [$deck[5]]))
            ->withZone(new CardZone(ZoneKind::Leader, [$leader]))
            ->withZone(new CardZone(ZoneKind::Character, [$character]))
            ->withZone(new CardZone(ZoneKind::Life, $life))
            ->withDons($dons);

        return $state->withSeat($seat)
            ->withFirstPlayer(0)
            ->withTurn(3, 0, Phase::Main)
            ->withBattle(new Battle(BattleStep::Counter, $leader->id, 's1-c00'))
            ->withPending(new PendingRequest(1, RequestKind::Counter));
    }

    /**
     * @param array<mixed> $data
     *
     * @return list<string>
     */
    private function keys(array $data): array
    {
        $keys = [];
        foreach ($data as $key => $value) {
            if (is_string($key)) {
                $keys[] = $key;
            }
            if (is_array($value)) {
                array_push($keys, ...$this->keys($value));
            }
        }

        return $keys;
    }

    private function json(GameState $state): string
    {
        return json_encode($state->toArray(), JSON_THROW_ON_ERROR);
    }

    /** @return array<mixed> */
    private function decode(string $json): array
    {
        $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        return $data;
    }
}
