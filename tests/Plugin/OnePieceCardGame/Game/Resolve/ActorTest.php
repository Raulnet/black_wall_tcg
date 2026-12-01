<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.19 — the instruction the OPPONENT performs (`Resolve/Actor#l-acteur`), on REAL cards and their REAL
 * artefacts: the opponent is asked what it designates and whether it does a « may », the verb applies on its side.
 */
final class ActorTest extends TestCase
{
    private const string TRASHES = 'OP18-089'; // [On Play] You may trash 1 card from your hand: Your opponent trashes 1 …
    private const string MAY_ADD = 'OP12-075'; // [On Play] K.O. up to 1 … Then, your opponent may add 1 DON!! card …
    private const string PLACES = 'OP05-079';  // [On Play] Your opponent places 3 cards from their trash at the bottom …
    private const string RETURNS = 'OP06-051'; // [On Play] You may trash 2 cards …: Your opponent returns 1 of their …
    private const string YAMATO = 'OP17-074';

    /** OP18-089 — the opponent chooses the card of THEIR hand: the `target` request is theirs, the card their trash. */
    public function test_the_opponent_chooses_and_trashes_a_card_of_their_hand(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $card] = ResolveGames::inHand($game, 0, self::TRASHES);
        $theirs = $game->state->seat(1)->zone(ZoneKind::Hand)->ids();

        $asked = ResolveGames::answer(ResolveGames::play($game, $card), 'apply_effect');
        $paid = ResolveGames::answer($asked, ResolveGames::ids($asked)[1]); // a card of seat 0's hand, the cost

        self::assertSame([RequestKind::Target, 1], [$paid->state->pending?->kind, $paid->state->pending?->seat]);
        $done = ResolveGames::answer($paid, 'choose_target:' . $theirs[2]);
        self::assertSame($theirs[2], $done->state->seat(1)->zone(ZoneKind::Trash)->ids()[0]);
        self::assertNotContains($theirs[2], $done->state->seat(1)->zone(ZoneKind::Hand)->ids());
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** OP12-075 — « your opponent may add »: the opponent decides (FAQ `qa_op17`, the same « may » of an actor). */
    public function test_the_opponent_decides_a_may(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $card] = ResolveGames::inHand($game, 0, self::MAY_ADD);
        $deck = count($game->state->seat(1)->donsIn(DonState::Deck));

        $asked = self::untilSeat(ResolveGames::play($game, $card), 1);
        self::assertSame(RequestKind::Choice, $asked->state->pending?->kind);
        $declined = PlayGames::effectAnswers(ResolveGames::answer($asked, 'decline_effect'));
        self::assertSame($deck, count($declined->state->seat(1)->donsIn(DonState::Deck)));

        $applied = PlayGames::effectAnswers(ResolveGames::answer($asked, 'apply_effect'));
        self::assertSame($deck - 1, count($applied->state->seat(1)->donsIn(DonState::Deck)));
        self::assertSame(
            1 + count($asked->state->seat(1)->donsIn(DonState::Active)),
            count($applied->state->seat(1)->donsIn(DonState::Active)),
        );
    }

    /**
     * OP05-079 — three cards of the opponent's trash to the bottom of THEIR deck in any order: one verified answer, the
     * opponent's, the order of their selection the order placed (3.1.7, ADR 0302, ADR 0310).
     */
    public function test_the_opponent_places_cards_of_their_trash_in_the_order_of_their_selection(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        $game = ResolveGames::keep($game, 1, 'hand', 1);
        [$a, $b, $c] = array_slice($game->state->seat(1)->zone(ZoneKind::Trash)->ids(), 0, 3);
        [$game, $card] = ResolveGames::inHand($game, 0, self::PLACES);

        $asked = ResolveGames::play($game, $card);
        self::assertSame([RequestKind::Target, 1], [$asked->state->pending?->kind, $asked->state->pending?->seat]);
        self::assertSame([3], ResolveGames::arrangements($asked)[0]->sizes);
        $done = ResolveGames::answer($asked, 'choose_target:' . $c . ',' . $a . ',' . $b);

        self::assertSame([$c, $a, $b], array_slice($done->state->seat(1)->zone(ZoneKind::Deck)->ids(), -3));
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** OP06-051 — the opponent chooses which of THEIR Characters goes back to their hand. */
    public function test_the_opponent_returns_one_of_their_characters(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $first] = FieldGames::place($game, 1, self::YAMATO);
        [$game, $second] = FieldGames::place($game, 1, self::YAMATO);
        [$game, $card] = ResolveGames::inHand($game, 0, self::RETURNS);

        $asked = self::untilSeat(ResolveGames::play($game, $card), 1);
        self::assertSame(RequestKind::Target, $asked->state->pending?->kind);
        self::assertSame(['choose_target:' . $first, 'choose_target:' . $second], ResolveGames::ids($asked));
        $done = ResolveGames::answer($asked, 'choose_target:' . $second);

        self::assertContains($second, $done->state->seat(1)->zone(ZoneKind::Hand)->ids());
        self::assertSame([$first], $done->state->seat(1)->zone(ZoneKind::Character)->ids());
    }

    /** Cards of the forms the actor reaches are executable in full, without a game. */
    public function test_the_forms_are_whole(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        $whole = [self::TRASHES, self::MAY_ADD, self::PLACES, self::RETURNS, 'OP14-065', 'OP17-053', 'ST06-015',
            'OP01-038', 'OP06-093', 'OP11-091'];

        foreach ($whole as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    /** The effect's own requests answered (the first action that refuses nothing) until `$seat` is asked. */
    private static function untilSeat(LiveGame $game, int $seat): LiveGame
    {
        while ($seat !== $game->state->pending?->seat) {
            $ids = array_values(array_filter(
                ResolveGames::ids($game),
                static fn (string $id): bool => !in_array($id, ['choose_nothing', 'decline_cost', 'decline_effect'], true),
            ));
            $game = ResolveGames::answer($game, $ids[0]);
        }

        return $game;
    }
}
