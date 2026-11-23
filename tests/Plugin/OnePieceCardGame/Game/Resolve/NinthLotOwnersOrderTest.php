<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche E5/3.6.29, point 2 — several cards placed at the bottom of their OWNER's deck, that may be the opponent's
 * (`OwnersOrder#rangees-par-leur-proprietaire`, 3.1.7): each owner orders their own, the turn player first (the FAQ,
 * `qa_op05`). OP05-058 is played IN FULL, its second instruction (`eachActor`) included.
 */
final class NinthLotOwnersOrderTest extends TestCase
{
    private const string WASTE = 'OP05-058';    // [Main] Place all Characters with a cost of 3 or less at the bottom …
    private const string COST_TWO = 'OP01-012'; // a Character, cost 2, no text
    private const string SMOKER = 'ST33-003';   // [On Play] You may trash 1 …: Place up to 2 of your opponent's …

    public function test_each_owner_orders_their_cards_the_turn_player_first(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $mine1] = FieldGames::place($game, 0, self::COST_TWO);
        [$game, $mine2] = FieldGames::place($game, 0, self::COST_TWO);
        [$game, $theirs1] = FieldGames::place($game, 1, self::COST_TWO);
        [$game, $theirs2] = FieldGames::place($game, 1, self::COST_TWO);
        $game = self::hand($game, 0, 9);
        $game = self::hand($game, 1, 7);
        [$game, $waste] = ResolveGames::inHand($game, 0, self::WASTE);

        $mine = ResolveGames::play($game, $waste);
        self::assertSame([RequestKind::Target, 0], [$mine->state->pending?->kind, $mine->state->pending?->seat]);
        self::assertSame([$mine1, $mine2], ResolveGames::arrangements($mine)[0]->candidates);
        $theirs = ResolveGames::answer($mine, ActionKind::PlaceInOrder->value . ':' . $mine2 . ',' . $mine1);
        self::assertSame([RequestKind::Target, 1], [$theirs->state->pending?->kind, $theirs->state->pending?->seat]);
        $placed = ResolveGames::answer($theirs, ActionKind::PlaceInOrder->value . ':' . $theirs1 . ',' . $theirs2);

        self::assertSame([$mine2, $mine1], array_slice($placed->state->seat(0)->zone(ZoneKind::Deck)->ids(), -2));
        self::assertSame([$theirs1, $theirs2], array_slice($placed->state->seat(1)->zone(ZoneKind::Deck)->ids(), -2));
        $done = PlayGames::effectAnswers($placed);
        self::assertSame([5, 5], [$done->state->seat(0)->zone(ZoneKind::Hand)->count(),
            $done->state->seat(1)->zone(ZoneKind::Hand)->count()], 'then each trashes down to 5');
        self::assertNull($done->state->resolution->current);
        self::assertSame(
            SetupGames::bytes($done->state),
            SetupGames::bytes(SetupGames::referee()->replay($done->log)),
        );
    }

    /** One card of an owner asks no order; the other owner alone orders theirs. */
    public function test_a_single_card_asks_no_order(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $mine] = FieldGames::place($game, 0, self::COST_TWO);
        [$game, $theirs1] = FieldGames::place($game, 1, self::COST_TWO);
        [$game, $theirs2] = FieldGames::place($game, 1, self::COST_TWO);
        [$game, $waste] = ResolveGames::inHand($game, 0, self::WASTE);

        $asked = ResolveGames::play($game, $waste);
        self::assertSame([RequestKind::Target, 1], [$asked->state->pending?->kind, $asked->state->pending?->seat]);
        $placed = ResolveGames::answer($asked, ActionKind::PlaceInOrder->value . ':' . $theirs2 . ',' . $theirs1);
        $deck = $placed->state->seat(0)->zone(ZoneKind::Deck)->ids();
        self::assertSame($mine, $deck[count($deck) - 1]);
        self::assertSame([$theirs2, $theirs1], array_slice($placed->state->seat(1)->zone(ZoneKind::Deck)->ids(), -2));
    }

    public function test_the_cards_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        foreach ([self::WASTE, self::SMOKER, 'OP06-058', 'OP17-041'] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    /** `$seat`'s hand of exactly `$count` cards, through the JSON form. */
    private static function hand(LiveGame $game, int $seat, int $count): LiveGame
    {
        return PlayGames::arranged($game, $seat, static function (array $data) use ($count): array {
            while (count($data['zones']['hand']) < $count) {
                $data['zones']['hand'][] = array_shift($data['zones']['deck']);
            }
            while (count($data['zones']['hand']) > $count) {
                $data['zones']['deck'][] = array_pop($data['zones']['hand']);
            }

            return $data;
        });
    }
}
