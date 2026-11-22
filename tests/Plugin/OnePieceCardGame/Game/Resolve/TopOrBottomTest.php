<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.17, ADR 0301, ADR 0310 — « at the top or bottom of the deck, in any order », card by card (ADR 0277, 0280,
 * 0308): ONE verified answer gives the cards in an order and how many go to the top; the engine checks it and the
 * fact records the final order.
 */
final class TopOrBottomTest extends TestCase
{
    private const string STREUSEN = 'OP17-050'; // [On Play] Look at 2 …, reorganize them … top or bottom. Then, draw 1.
    private const string ACE = 'P-103';         // [On Play] Draw 2 and place 2 cards from your hand at the top or …

    /**
     * OP17-050 — the two cards looked at are one arrangement, `sides`: the second kept on top, the first to the bottom
     * (`=1`); « Then, draw 1 card » draws the one left on top (ADR 0277). The fact is `respond_to_effect`, option
     * `top1`, its cards the final order; the game replays to the byte.
     */
    public function test_one_card_on_top_one_at_the_bottom_then_the_top_one_is_drawn(): void
    {
        [$asked, $deck] = self::streusen();
        [$a, $b] = array_slice($deck, 0, 2);

        self::assertSame([RequestKind::Target, 0], [$asked->state->pending?->kind, $asked->state->pending?->seat]);
        self::assertSame([], SetupGames::referee()->offer($asked)?->actions, 'nothing enumerated');
        $arrangement = ResolveGames::arrangements($asked)[0];
        self::assertSame([ActionKind::PlaceInOrder, [$a, $b], [2], true], [$arrangement->kind,
            $arrangement->candidates, $arrangement->sizes, $arrangement->sides]);

        $done = ResolveGames::answer($asked, 'place_in_order:' . $b . ',' . $a . '=1');

        $side = $done->state->seat(0);
        self::assertContains($b, $side->zone(ZoneKind::Hand)->ids(), 'the card left on top, drawn');
        self::assertSame($a, $side->zone(ZoneKind::Deck)->ids()[count($side->zone(ZoneKind::Deck)->ids()) - 1]);
        self::assertSame(array_slice($deck, 2), array_slice($side->zone(ZoneKind::Deck)->ids(), 0, -1));
        $fact = $done->log->facts[$done->log->count() - 1];
        self::assertSame([FactKind::RespondToEffect, [$b, $a], 'top1'], [$fact->kind, $fact->cards, $fact->option]);
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** Both to the bottom (`=0`), the last given the bottom card; the draw takes the next card of the deck. */
    public function test_both_to_the_bottom_in_the_order_given(): void
    {
        [$asked, $deck] = self::streusen();
        [$a, $b] = array_slice($deck, 0, 2);

        $done = ResolveGames::answer($asked, 'place_in_order:' . $b . ',' . $a . '=0');

        $after = $done->state->seat(0)->zone(ZoneKind::Deck)->ids();
        self::assertSame([$b, $a], array_slice($after, -2));
        self::assertContains($deck[2], $done->state->seat(0)->zone(ZoneKind::Hand)->ids());
    }

    /** The judgement: the top count is owed, at most the cards placed, every card placed, each once. */
    public function test_an_answer_out_of_the_arrangement_is_refused(): void
    {
        [$asked, $deck] = self::streusen();
        [$a, $b] = array_slice($deck, 0, 2);
        $referee = SetupGames::referee();

        foreach (['place_in_order:' . $a . ',' . $b, 'place_in_order:' . $a . ',' . $b . '=3',
            'place_in_order:' . $a . '=1', 'place_in_order:' . $a . ',' . $a . '=1',
            'place_in_order:' . $a . ',' . $deck[2] . '=1'] as $answer) {
            self::assertFalse($referee->answer($asked, 0, $answer)->verdict->isAccepted(), $answer);
        }
    }

    /**
     * P-103 (ADR 0308) — the two cards are chosen among the whole hand, in an order, and split: the first to the top
     * of the deck, the second to its bottom.
     */
    public function test_two_cards_of_the_hand_split_between_the_top_and_the_bottom(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $ace] = ResolveGames::inHand($game, 0, self::ACE);

        $asked = ResolveGames::play($game, $ace);

        $hand = $asked->state->seat(0)->zone(ZoneKind::Hand)->ids();
        $arrangement = ResolveGames::arrangements($asked)[0];
        self::assertSame([$hand, [2], true], [$arrangement->candidates, $arrangement->sizes, $arrangement->sides]);
        [$x, $y] = [$hand[3], $hand[1]];

        $placed = ResolveGames::answer($asked, 'place_in_order:' . $x . ',' . $y . '=1');
        $done = PlayGames::effectAnswers($placed);

        $deck = $done->state->seat(0)->zone(ZoneKind::Deck)->ids();
        self::assertSame([$x, $y], [$deck[0], $deck[count($deck) - 1]]);
        self::assertNotContains($x, $done->state->seat(0)->zone(ZoneKind::Hand)->ids());
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * The three forms card by card are read in full: « reorganize them … » (OP17-050), « place them at the top or
     * bottom of THE deck » (OP01-088, the deck looked at, ADR 0280), « place 2 cards from your hand … » (P-103).
     */
    public function test_the_three_forms_card_by_card_are_whole(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());

        foreach ([self::STREUSEN, 'OP01-088', self::ACE] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    /** @return array{0: LiveGame, 1: list<string>} OP17-050's request, and the deck before it */
    private static function streusen(): array
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $streusen] = ResolveGames::inHand($game, 0, self::STREUSEN);
        $deck = $game->state->seat(0)->zone(ZoneKind::Deck)->ids();

        return [ResolveGames::play($game, $streusen), $deck];
    }
}
