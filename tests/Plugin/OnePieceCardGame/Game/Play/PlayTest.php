<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Play;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Fact\FactLog;
use App\Plugin\OnePieceCardGame\Game\Fact\Payment;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\PaymentRefused;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateInvariants;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Turn\TurnGames;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 2.3 — playing a card by paying for it (6.5.3, 2.7, 3.7, 3.8): the play opens the payment buffer, its
 * gestures are no fact, the payment made is ONE fact (ADR 0224).
 */
final class PlayTest extends TestCase
{
    public function test_a_card_played_in_gestures_is_one_fact_and_the_buffer_is_never_recorded(): void
    {
        [$game, $play, $cost] = $this->aPlayCostingTwoOrMore();
        $before = SetupGames::bytes($game->state);
        $facts = $game->log->count();
        $card = substr($play, strlen('play_card:'));

        $open = PlayGames::answer($game, $play);
        self::assertSame([$facts, $before], [$open->log->count(), SetupGames::bytes($open->state)]);
        self::assertSame(RequestKind::Main, $open->state->pending?->kind, 'the recorded state still waits for main');
        $offer = SetupGames::referee()->offer($open);
        self::assertNotNull($offer);
        self::assertSame(
            ['kind' => 'pay', 'seat' => $offer->request->seat, 'about' => [$card], 'amount' => $cost],
            $offer->request->toArray(),
        );
        self::assertSame([], PlayGames::of($open, ActionKind::DisengageDon));
        self::assertSame(['decline_play:' . $card], PlayGames::of($open, ActionKind::DeclinePlay));
        self::assertSame(['pay_cost'], PlayGames::of($open, ActionKind::PayCost));

        $engaged = PlayGames::answer($open, PlayGames::of($open, ActionKind::EngageDon)[0]);
        $don = $engaged->buffer->resting[0];
        self::assertSame(['disengage_don:' . $don], PlayGames::of($engaged, ActionKind::DisengageDon));
        $served = $engaged->served();
        self::assertSame(['rest' => [$don], 'return' => []], $served['payment']['engaged']);
        self::assertSame($before, json_encode($served['state'], JSON_THROW_ON_ERROR), 'the state served is unchanged');
        $undone = PlayGames::answer($engaged, 'disengage_don:' . $don);
        self::assertSame([], $undone->buffer->resting);

        $paid = $undone;
        while ([] !== PlayGames::of($paid, ActionKind::EngageDon)) {
            $paid = PlayGames::answer($paid, PlayGames::of($paid, ActionKind::EngageDon)[0]);
        }
        self::assertSame($facts, $paid->log->count(), 'gestures are no fact');
        $paid = PlayGames::answer($paid, 'pay_cost');

        self::assertSame($facts + 1, $paid->log->count(), 'one fact for the play and its payment');
        $fact = $paid->log->facts[$facts];
        self::assertSame(['seat' => $fact->seat, 'kind' => 'play_card', 'cards' => [$card],
            'payment' => ['rest' => $cost, 'return' => [], 'cards' => []], 'answers' => $play], $fact->toArray());
        self::assertTrue($paid->buffer->isEmpty());
        // The card is OP17-082 Sanji « [On Play] Draw 2 cards and trash 2 cards from your hand. »: two drawn, the two
        // to trash asked — executed since the Koala Leader's second effect is read (E4/5.1.2).
        self::assertSame([RequestKind::Target, 2], [PlayGames::kind($paid), $paid->state->pending?->amount]);
        $this->assertNoBuffer($paid);
        self::assertSame(
            SetupGames::bytes($paid->state),
            SetupGames::bytes(SetupGames::referee()->replay($paid->log)),
            'the replay from the seed and the facts is the game played with its gestures',
        );
    }

    public function test_a_payment_in_one_answer_is_the_same_fact_and_the_same_state(): void
    {
        [$game, $play] = $this->aPlayCostingTwoOrMore();
        $gestures = $this->paidInGestures(PlayGames::answer($game, $play));
        $direct = PlayGames::answer(PlayGames::answer($game, $play), 'pay_cost');

        self::assertSame(SetupGames::bytes($gestures->state), SetupGames::bytes($direct->state));
        self::assertSame(
            json_encode($gestures->log->toArray(), JSON_THROW_ON_ERROR),
            json_encode($direct->log->toArray(), JSON_THROW_ON_ERROR),
        );
    }

    public function test_declining_the_play_empties_the_buffer_and_records_nothing(): void
    {
        [$game, $play] = $this->aPlayCostingTwoOrMore();
        $open = PlayGames::answer(PlayGames::answer($game, $play), PlayGames::of(
            PlayGames::answer($game, $play),
            ActionKind::EngageDon,
        )[0]);
        $declined = PlayGames::answer($open, 'decline_play:' . substr($play, strlen('play_card:')));

        self::assertSame('Ne pas jouer cette carte', ActionKind::DeclinePlay->label());
        self::assertTrue($declined->buffer->isEmpty());
        self::assertSame($game->log->count(), $declined->log->count());
        self::assertSame(SetupGames::bytes($game->state), SetupGames::bytes($declined->state));
        self::assertSame(PlayGames::ids($game), PlayGames::ids($declined), 'the main request is back, as it was');
    }

    public function test_going_back_during_a_payment_gives_an_empty_buffer_and_the_main_request(): void
    {
        [$game, $play] = $this->aPlayCostingTwoOrMore();
        $open = PlayGames::answer(PlayGames::answer($game, $play), PlayGames::of(
            PlayGames::answer($game, $play),
            ActionKind::EngageDon,
        )[0]);
        $back = SetupGames::referee()->rewind($open, $open->log->count());

        self::assertTrue($back->buffer->isEmpty());
        self::assertSame(RequestKind::Main, PlayGames::kind($back));
        self::assertSame(SetupGames::bytes($game->state), SetupGames::bytes($back->state));
    }

    public function test_a_card_its_seat_cannot_pay_for_is_not_offered_and_forced_it_is_refused(): void
    {
        $game = TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA);
        $seat = $game->state->activeSeat;
        self::assertNotNull($seat);
        self::assertCount(1, $game->state->seat($seat)->donsIn(DonState::Active));
        $dear = $this->handCard($game, $seat, static fn (?int $cost): bool => null !== $cost && $cost >= 2);

        self::assertNotContains('play_card:' . $dear, PlayGames::ids($game));
        $ruling = SetupGames::referee()->answer($game, $seat, 'play_card:' . $dear);
        self::assertFalse($ruling->verdict->isAccepted());
        self::assertSame('6.5.2', $ruling->verdict->rule);

        $cost = SetupGames::corpus()->card($this->number($game, $seat, $dear))->cost;
        self::assertNotNull($cost);
        foreach ([new Payment(1), new Payment($cost)] as $payment) {
            $fact = new Fact($seat, FactKind::PlayCard, [$dear], payment: $payment);
            try {
                $game->record($fact, SetupGames::referee()->rules());
                self::fail('an unpaid play is refused');
            } catch (\DomainException $refused) {
                self::assertStringContainsString('(2.7.2)', $refused->getMessage());
            }
        }

        $cheap = $this->handCard($game, $seat, static fn (?int $cost): bool => 1 === $cost);
        $open = $game->openPayment(new Fact($seat, FactKind::PlayCard, [$cheap], answers: 'play_card:' . $cheap), 1);
        $this->expectException(PaymentRefused::class);
        $this->expectExceptionMessage('(8.3.1.3)');
        $open->pay(SetupGames::referee()->rules());
    }

    public function test_a_sixth_character_asks_which_of_five_is_discarded_after_the_payment(): void
    {
        $game = $this->board(TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA), 5);
        $seat = $game->state->activeSeat;
        self::assertNotNull($seat);
        $five = $game->state->seat($seat)->zone(ZoneKind::Character)->ids();
        $play = PlayGames::of($game, ActionKind::PlayCard)[0];
        $sixth = substr($play, strlen('play_card:'));

        $paid = PlayGames::answer(PlayGames::answer($game, $play), 'pay_cost');
        self::assertSame(
            ['kind' => 'discard_character', 'seat' => $seat, 'about' => [$sixth], 'amount' => null],
            $paid->state->pending?->toArray(),
        );
        self::assertContains($sixth, $paid->state->seat($seat)->zone(ZoneKind::Hand)->ids(), 'revealed, still in hand');
        self::assertGreaterThan(0, count($paid->state->seat($seat)->donsIn(DonState::Rested)), 'paid before');
        $choices = array_map(static fn (string $id): string => 'discard_character:' . $id, $five);
        sort($choices);
        self::assertSame($choices, PlayGames::ids($paid));

        $done = PlayGames::answer($paid, 'discard_character:' . $five[0]);
        $after = $done->state->seat($seat);
        self::assertSame($five[0], $after->zone(ZoneKind::Trash)->cards[0]->id, 'on top of the trash');
        self::assertSame([...array_slice($five, 1), $sixth], $after->zone(ZoneKind::Character)->ids());
        $placed = $after->zone(ZoneKind::Character)->cards[4];
        self::assertSame([Orientation::Active, $done->state->turn], [$placed->orientation, $placed->arrivedOnTurn]);
        self::assertSame([], $after->donsGivenTo($five[0]), '6.5.5.4: its DON!! leave with it');
        self::assertSame(DonState::Rested, $after->dons[0]->state, 'and come back rested to the cost area');
        self::assertSame(RequestKind::Main, PlayGames::kind($done));
        self::assertSame(2, $done->log->count() - $game->log->count(), 'the play, then the discard');
        $this->assertNoBuffer($done);
    }

    public function test_a_stage_replaces_the_one_in_place_and_an_event_goes_to_the_trash(): void
    {
        $game = TurnGames::setUp(7, PlayGames::BLACK_TEACH, PlayGames::BLACK_TEACH);
        $seat = $game->state->activeSeat;
        self::assertNotNull($seat);
        $stage = $this->deckNumber($game, $seat, OnePieceCardCategory::Stage);
        $event = $this->deckNumber($game, $seat, OnePieceCardCategory::Event);
        $game = PlayGames::arranged($game, $seat, function (array $data) use ($stage, $event): array {
            $data = $this->fromDeck($data, 'stage', $stage);
            $data = $this->fromDeck($data, 'hand', $stage);
            $data = $this->fromDeck($data, 'hand', $event);

            return $this->activeDon($data, 6);
        });
        $old = $game->state->seat($seat)->zone(ZoneKind::Stage)->ids()[0];
        [$newStage, $theEvent] = array_slice($game->state->seat($seat)->zone(ZoneKind::Hand)->ids(), -2);

        $game = PlayGames::answer(PlayGames::answer($game, 'play_card:' . $newStage), 'pay_cost');
        $after = $game->state->seat($seat);
        self::assertSame([$newStage], $after->zone(ZoneKind::Stage)->ids(), '3.8.5.1');
        self::assertSame(Orientation::Active, $after->zone(ZoneKind::Stage)->cards[0]->orientation, '3.8.4');
        self::assertSame($old, $after->zone(ZoneKind::Trash)->cards[0]->id);

        $game = PlayGames::answer(PlayGames::answer($game, 'play_card:' . $theEvent), 'pay_cost');
        $trash = $game->state->seat($seat)->zone(ZoneKind::Trash)->cards;
        self::assertSame([$theEvent, null], [$trash[0]->id, $trash[0]->orientation], '2.7.3: to the trash');
        // The Event is OP09-096 « [Main] Look at 3 cards from the top of your deck; reveal up to 1 {Blackbeard Pirates}
        // type card other than [My Era...Begins!!] … Then, trash the rest. »: its search runs (E4/5.1.2), the three top
        // cards looked at and still in the deck, a choice asked of the seat.
        self::assertSame('OP09-096', $event);
        self::assertSame([RequestKind::Target, $seat], [PlayGames::kind($game), $game->state->pending?->seat]);
        $deck = $game->state->seat($seat)->zone(ZoneKind::Deck)->ids();
        self::assertSame(array_slice($deck, 0, 3), $game->state->resolution->current?->designated['t0.i0.target']);
    }

    /** An Event without `[Principale]` in its artefact is not offered (6.5.3.1); a Character always may be. */
    public function test_only_an_event_with_a_main_window_is_offered(): void
    {
        $game = TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::ROBIN);
        $seat = $game->state->activeSeat;
        self::assertNotNull($seat);
        $counter = $this->deckNumber($game, $seat, OnePieceCardCategory::Event);
        $game = PlayGames::arranged($game, $seat, fn (array $data): array => $this->activeDon(
            $this->fromDeck($data, 'hand', $counter),
            6,
        ));
        $hand = $game->state->seat($seat)->zone(ZoneKind::Hand)->ids();

        self::assertNotContains('play_card:' . end($hand), PlayGames::ids($game));
    }

    /**
     * The corpus prints no cost of zero (the 26 Events it prints without a cost are unknown, not zero: `CurrentCost`),
     * so the path is shown on the printed cards with one Character's cost read as zero.
     */
    public function test_a_card_of_cost_zero_is_one_fact_without_a_payment_request(): void
    {
        $game = TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::ROBIN);
        $seat = $game->state->activeSeat;
        self::assertNotNull($seat);
        $card = $this->handCard($game, $seat, static fn (?int $cost): bool => null !== $cost);
        $referee = DraftRules::referee(new CostReadAsZero(SetupGames::corpus(), $this->number($game, $seat, $card)));
        $game = new LiveGame($game->state);

        $offer = $referee->offer($game);
        self::assertNotNull($offer);
        $ids = array_map(static fn ($action): string => $action->id, $offer->actions);
        self::assertContains('play_card:' . $card, $ids);
        $played = $referee->answer($game, $seat, 'play_card:' . $card)->game;
        self::assertTrue($played->buffer->isEmpty(), 'no payment request');
        self::assertSame(1, $played->log->count() - $game->log->count());
        self::assertSame(['rest' => 0, 'return' => [], 'cards' => []], $played->log->facts[0]->payment->toArray());
        self::assertSame($card, $played->state->seat($seat)->zone(ZoneKind::Character)->ids()[0]);
        $kind = $referee->offer($played)?->request->kind;
        self::assertNotSame(RequestKind::Pay, $kind, 'its [On Play] may ask, never a payment');
    }

    /**
     * A game in which the seats play what they can pay for: the facts of a turn are the cards played, the end of
     * the phase, one per discard and one per answer to an effect that asks — whatever the number of gestures — and
     * the replay is the same game.
     */
    #[DataProvider('lists')]
    public function test_a_game_where_the_seats_play_what_they_can_pay_for(string $list0, string $list1): void
    {
        $played = PlayGames::playWhatPays(TurnGames::setUp(11, $list0, $list1), 12);
        $game = $played['game'];

        $plays = 0;
        foreach ($played['turns'] as $turn) {
            self::assertSame($turn['plays'] + 1 + $turn['discards'] + $turn['effects'], $turn['facts']);
            $plays += $turn['plays'];
        }
        self::assertGreaterThan(5, $plays);
        $this->assertNoBuffer($game);
        $referee = SetupGames::referee();
        self::assertSame(SetupGames::bytes($game->state), SetupGames::bytes($referee->replay($game->log)));
        $reread = FactLog::fromArray(json_decode(json_encode($game->log->toArray(), JSON_THROW_ON_ERROR), true));
        self::assertSame(SetupGames::bytes($game->state), SetupGames::bytes($referee->replay($reread)));
        $kinds = array_unique(array_map(static fn (Fact $fact): string => $fact->kind->value, $game->log->facts));
        self::assertSame([], array_diff($kinds, ['choose_turn_order', 'mulligan', 'play_card', 'discard_character',
            'end_main_phase', 'respond_to_effect']), 'no gesture is a fact');
        self::assertSame([], GameStateInvariants::violations($game->state));
    }

    /** @return iterable<string, array{string, string}> */
    public static function lists(): iterable
    {
        $lists = SetupGames::LISTS;
        foreach ($lists as $index => $list) {
            $other = $lists[($index + 1) % count($lists)];
            yield $list . ' against ' . $other => [$list, $other];
        }
    }

    /** @return array{LiveGame, string, int} a game at a Main phase, an offered play of cost 2 or more, its cost */
    private function aPlayCostingTwoOrMore(): array
    {
        $game = TurnGames::turns(TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA), 4);
        $seat = $game->state->activeSeat;
        self::assertNotNull($seat);
        foreach (PlayGames::of($game, ActionKind::PlayCard) as $play) {
            $cost = SetupGames::corpus()->card($this->number($game, $seat, substr($play, 10)))->cost;
            if (null !== $cost && $cost >= 2) {
                return [$game, $play, $cost];
            }
        }
        self::fail('the fifth turn offers a play of cost 2 or more');
    }

    private function paidInGestures(LiveGame $game): LiveGame
    {
        while ([] !== PlayGames::of($game, ActionKind::EngageDon)) {
            $game = PlayGames::answer($game, PlayGames::of($game, ActionKind::EngageDon)[0]);
        }

        return PlayGames::answer($game, 'pay_cost');
    }

    /** The buffer is in no serialised state and in no fact: its keys appear nowhere. */
    private function assertNoBuffer(LiveGame $game): void
    {
        foreach ([json_encode($game->state->toArray()), json_encode($game->log->toArray())] as $json) {
            self::assertIsString($json);
            foreach (['"engaged"', '"due"', '"resting"', '"buffer"', '"payment":{"for"'] as $key) {
                self::assertStringNotContainsString($key, $json);
            }
        }
    }

    /** Five Characters of the seat's deck placed active, a DON!! given to the first, six DON!! active. */
    private function board(LiveGame $game, int $characters): LiveGame
    {
        $seat = $game->state->activeSeat;
        self::assertNotNull($seat);
        $number = $this->deckNumber($game, $seat, OnePieceCardCategory::Character, 4);

        return PlayGames::arranged($game, $seat, function (array $data) use ($number, $characters): array {
            for ($i = 0; $i < $characters; ++$i) {
                $data = $this->fromDeck($data, 'character', $number);
            }
            $data = $this->fromDeck($data, 'hand', $number);
            $data = $this->activeDon($data, 7);
            $first = $data['zones']['character'][0]['id'];
            $data['don'][0] = ['id' => $data['don'][0]['id'], 'state' => 'given', 'holder' => $first];

            return $data;
        });
    }

    /**
     * The top card of the deck moved to `$zone`, as card `$number` — active in a field zone.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function fromDeck(array $data, string $zone, string $number): array
    {
        $card = array_shift($data['zones']['deck']);
        $card['card'] = $number;
        if (in_array($zone, ['character', 'stage'], true)) {
            $card['state'] = 'active';
        }
        $data['zones'][$zone][] = $card;

        return $data;
    }

    /**
     * The first `$count` DON!! active in the cost area, the others in the DON!! deck.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function activeDon(array $data, int $count): array
    {
        foreach ($data['don'] as $index => $don) {
            $data['don'][$index] = ['id' => $don['id'], 'state' => $index < $count ? 'active' : 'deck'];
        }

        return $data;
    }

    private function deckNumber(LiveGame $game, int $seat, OnePieceCardCategory $category, int $maxCost = 9): string
    {
        foreach ($game->state->seat($seat)->cardsById() as $card) {
            $printed = SetupGames::corpus()->card($card->cardNumber);
            if ($category === $printed->category && null !== $printed->cost && $printed->cost <= $maxCost) {
                return $card->cardNumber;
            }
        }
        self::fail(sprintf('seat %d has a %s of cost %d or less', $seat, $category->value, $maxCost));
    }

    /** @param callable(?int): bool $cost */
    private function handCard(LiveGame $game, int $seat, callable $cost): string
    {
        foreach ($game->state->seat($seat)->zone(ZoneKind::Hand)->cards as $card) {
            $printed = SetupGames::corpus()->card($card->cardNumber);
            if (OnePieceCardCategory::Character === $printed->category && $cost($printed->cost)) {
                return $card->id;
            }
        }
        self::fail('the hand holds such a Character');
    }

    private function number(LiveGame $game, int $seat, string $cardId): string
    {
        return $game->state->seat($seat)->cardsById()[$cardId]->cardNumber;
    }
}
