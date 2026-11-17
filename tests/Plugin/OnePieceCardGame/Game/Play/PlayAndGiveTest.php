<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Play;

use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Fact\PaymentMode;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\PaymentRefused;
use App\Plugin\OnePieceCardGame\Game\Play\CurrentCost;
use App\Plugin\OnePieceCardGame\Game\Play\PlayableCards;
use App\Plugin\OnePieceCardGame\Game\Play\UnknownCosts;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Turn\TurnGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiches 2.3 and 2.4 together: giving DON!! is a fact (6.5.5), paying is the buffer (2.7), and a DON!! given is not a
 * DON!! of the cost area — it cannot pay, it follows its card (6.5.5.4).
 */
final class PlayAndGiveTest extends TestCase
{
    /** While a `pay` request is pending, only its gestures are offered: no `give_don`, no other `main` action. */
    public function test_giving_is_not_offered_while_a_payment_is_in_progress(): void
    {
        $game = TurnGames::turns(TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA), 4);
        self::assertNotSame([], PlayGames::of($game, ActionKind::GiveDon));
        $open = PlayGames::answer($game, PlayGames::of($game, ActionKind::PlayCard)[0]);

        self::assertSame(RequestKind::Pay, PlayGames::kind($open));
        self::assertSame([], PlayGames::of($open, ActionKind::GiveDon));
        self::assertSame([], PlayGames::of($open, ActionKind::EndMainPhase));
        self::assertSame([], PlayGames::of($open, ActionKind::PlayCard));
    }

    /** A seat gives DON!!, then plays a card: the DON!! given are not offered to the buffer, forced they are refused. */
    public function test_a_don_given_cannot_be_engaged_to_pay(): void
    {
        $game = TurnGames::turns(TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::KOALA), 4);
        $seat = $game->state->activeSeat;
        self::assertNotNull($seat);
        $game = PlayGames::answer($game, sprintf('give_don:s%d-c00=2', $seat));
        $given = array_map(static fn ($don): string => $don->id, $game->state->seat($seat)->donsIn(DonState::Given));
        self::assertCount(2, $given);

        $play = PlayGames::of($game, ActionKind::PlayCard)[0];
        $open = PlayGames::answer($game, $play);
        foreach ($given as $don) {
            self::assertNotContains('engage_don:' . $don, PlayGames::ids($open));
            $ruling = SetupGames::referee()->answer($open, $seat, 'engage_don:' . $don);
            self::assertFalse($ruling->verdict->isAccepted());
            self::assertSame('2.7.2', $ruling->verdict->rule);
            try {
                $open->engage($don, PaymentMode::Rest);
                self::fail('a given DON!! is not engaged');
            } catch (PaymentRefused $refused) {
                self::assertSame('8.3.1.5', $refused->rule);
            }
        }
        $paid = PlayGames::answer($open, 'pay_cost');
        self::assertSame($given, array_map(
            static fn ($don): string => $don->id,
            $paid->state->seat($seat)->donsIn(DonState::Given),
        ), 'the DON!! given stay under the Leader');
    }

    /**
     * In one turn: give DON!! to a Character and to the Leader, play a card with the DON!! that remain, then a sixth
     * Character discarding the one that held DON!! — they come back RESTED to the cost area; one fact per decision,
     * and the replay is the same game byte for byte.
     */
    public function test_give_then_pay_then_a_sixth_character_whose_discarded_one_held_don(): void
    {
        $game = $this->fiveCharactersAndEightDon();
        $seat = $game->state->activeSeat;
        self::assertNotNull($seat);
        $five = $game->state->seat($seat)->zone(ZoneKind::Character)->ids();

        $game = PlayGames::answer($game, sprintf('give_don:%s=2', $five[0]));
        $game = PlayGames::answer($game, sprintf('give_don:s%d-c00=1', $seat));
        $held = array_map(static fn ($don): string => $don->id, $game->state->seat($seat)->donsGivenTo($five[0]));
        self::assertCount(2, $held);
        self::assertCount(5, $game->state->seat($seat)->donsIn(DonState::Active));

        $play = PlayGames::of($game, ActionKind::PlayCard)[0];
        $open = PlayGames::answer($game, $play);
        while ([] !== PlayGames::of($open, ActionKind::EngageDon)) {
            $open = PlayGames::answer($open, PlayGames::of($open, ActionKind::EngageDon)[0]);
        }
        $paid = PlayGames::answer($open, 'pay_cost');
        self::assertSame(RequestKind::DiscardCharacter, PlayGames::kind($paid));
        $done = PlayGames::answer($paid, 'discard_character:' . $five[0]);

        $after = $done->state->seat($seat);
        self::assertSame([], $after->donsGivenTo($five[0]));
        foreach ($held as $don) {
            $state = array_values(array_filter($after->dons, static fn ($d): bool => $d->id === $don))[0]->state;
            self::assertSame(DonState::Rested, $state, '6.5.5.4: back to the cost area, rested');
        }
        self::assertCount(1, $after->donsGivenTo(sprintf('s%d-c00', $seat)), 'the Leader keeps its DON!!');
        self::assertSame(
            ['give_don', 'give_don', 'play_card', 'discard_character'],
            array_map(static fn ($fact): string => $fact->kind->value, $done->log->facts),
        );
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** A card whose cost the corpus does not print is not offered — and the reading says so, by name. */
    public function test_a_card_without_a_printed_cost_is_named_not_offered(): void
    {
        $game = TurnGames::setUp(7, 'purple_kaido_shimomon_11_12_2026', 'purple_kaido_shimomon_11_12_2026');
        $seat = $game->state->activeSeat;
        self::assertNotNull($seat);
        $unprinted = null;
        foreach ($game->state->seat($seat)->cardsById() as $card) {
            $printed = SetupGames::corpus()->card($card->cardNumber);
            if (OnePieceCardCategory::Event === $printed->category && null === $printed->cost) {
                $unprinted = $card->cardNumber;
            }
        }
        self::assertNotNull($unprinted, 'the Kaido list holds an Event printed without a cost');
        $game = PlayGames::arranged($game, $seat, static function (array $data) use ($unprinted): array {
            $card = array_shift($data['zones']['deck']);
            $card['card'] = $unprinted;
            $data['zones']['hand'][] = $card;
            foreach ($data['don'] as $index => $don) {
                $data['don'][$index] = ['id' => $don['id'], 'state' => 'active'];
            }

            return $data;
        });
        $hand = $game->state->seat($seat)->zone(ZoneKind::Hand)->ids();
        $card = end($hand);

        $cost = new CurrentCost(SetupGames::corpus());
        $unknown = new UnknownCosts(new PlayableCards(SetupGames::corpus(), new ArtefactFiles()), $cost);
        self::assertNotContains('play_card:' . $card, PlayGames::ids($game));
        self::assertContains($card, $unknown->inHand($game->state, $seat));
    }

    private function fiveCharactersAndEightDon(): LiveGame
    {
        $game = TurnGames::setUp(7, TurnGames::ROBIN, TurnGames::ROBIN);
        $seat = $game->state->activeSeat;
        self::assertNotNull($seat);
        $number = null;
        foreach ($game->state->seat($seat)->cardsById() as $card) {
            $printed = SetupGames::corpus()->card($card->cardNumber);
            $character = OnePieceCardCategory::Character === $printed->category;
            if ($character && null !== $printed->cost && $printed->cost <= 4) {
                $number = $card->cardNumber;
            }
        }
        self::assertNotNull($number);

        return PlayGames::arranged($game, $seat, static function (array $data) use ($number): array {
            $data['zones']['hand'] = array_map(static function (array $card) use ($number): array {
                $card['card'] = $number;

                return $card;
            }, $data['zones']['hand']);
            for ($i = 0; $i < 5; ++$i) {
                $card = array_shift($data['zones']['deck']);
                $card['card'] = $number;
                $card['state'] = 'active';
                $data['zones']['character'][] = $card;
            }
            foreach ($data['don'] as $index => $don) {
                $data['don'][$index] = ['id' => $don['id'], 'state' => $index < 8 ? 'active' : 'deck'];
            }

            return $data;
        });
    }
}
