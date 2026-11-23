<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\Resolve\Interference;
use App\Plugin\OnePieceCardGame\Game\Resolve\KoGuards;
use App\Plugin\OnePieceCardGame\Game\Resolve\VerbForms;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateInvariants;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.18 — the verb `return`, on REAL cards and their REAL artefacts: a Character or a Stage of the field to its
 * owner's hand or to the bottom of its owner's deck (`Resolve/FieldVerbs#renvoyer`), and « them » of a `look_at` to the
 * top or bottom of the deck, card by card (ADR 0277, the verified answer of ADR 0310).
 */
final class ReturnTest extends TestCase
{
    private const string BROOK = 'P-043';        // [On Play] Return up to 1 Character with a cost of 3 or less …
    private const string SELF = 'ST12-012';      // [Activate: Main] Return this Character to the owner's hand.
    private const string BOTTOM = 'EB01-028';    // [Trigger] Return up to 1 Character … to the bottom of the deck.
    private const string LOOK = 'ST03-010';      // [On Play] Look at 3 cards … and return them to the top or bottom …
    private const string YAMATO = 'OP17-074';    // cost 3
    private const string GUARD = 'EB04-057';     // « … cannot be removed from the field by your opponent's effects »

    /**
     * P-043 — the opponent's Character chosen goes to ITS owner's hand: its DON!! back to the cost area rested
     * (6.5.5.4), its effects in progress gone (3.1.6); the game replays to the byte.
     */
    public function test_a_character_of_the_opponent_goes_back_to_its_owners_hand(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $yamato] = FieldGames::place($game, 1, self::YAMATO);
        [$game, $don] = FieldGames::give($game, 1, $yamato);
        [$game, $brook] = ResolveGames::inHand($game, 0, self::BROOK);

        $asked = ResolveGames::play($game, $brook);
        self::assertContains('choose_target:' . $yamato, ResolveGames::ids($asked));
        $done = PlayGames::effectAnswers(ResolveGames::answer($asked, 'choose_target:' . $yamato));

        $theirs = $done->state->seat(1);
        self::assertContains($yamato, $theirs->zone(ZoneKind::Hand)->ids());
        self::assertNotContains($yamato, $theirs->zone(ZoneKind::Character)->ids());
        foreach ($theirs->dons as $card) {
            if ($card->id === $don) {
                self::assertSame([DonState::Rested, null], [$card->state, $card->holder]);
            }
        }
        self::assertSame([], $done->state->effects->on($yamato));
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** ST12-012 — « Return this Character to the owner's hand »: no choice, the card itself. */
    public function test_this_character_returns_itself(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $self] = FieldGames::place($game, 0, self::SELF);

        $done = PlayGames::effectAnswers(ResolveGames::answer($game, 'activate_effect:' . $self . '=0'));

        self::assertContains($self, $done->state->seat(0)->zone(ZoneKind::Hand)->ids());
        self::assertNotContains($self, $done->state->seat(0)->zone(ZoneKind::Character)->ids());
    }

    /** EB01-028's [Trigger] — to the bottom of its OWNER's deck, the last card of it. */
    public function test_to_the_bottom_of_the_owners_deck(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $yamato] = FieldGames::place($game, 1, self::YAMATO);
        $trigger = self::effect(self::BOTTOM, 'g0');
        $instruction = $trigger->instructions()[0];
        self::assertNull(VerbForms::gap($instruction));

        $current = new ResolvingEffect(new QueuedEffect(0, 's0-c01', self::BOTTOM, 'g0', CompiledEffect::TRIGGER));
        $after = FieldGames::readers()->verbs->apply($game->state, $current, $instruction, [$yamato]);

        $deck = $after->seat(1)->zone(ZoneKind::Deck)->ids();
        self::assertSame($yamato, $deck[count($deck) - 1]);
        self::assertNotContains($yamato, $after->seat(1)->zone(ZoneKind::Character)->ids());
        self::assertSame([], GameStateInvariants::violations($after));
    }

    /** ST03-010 — the three cards looked at, one verified answer: the first on top, the two others at the bottom. */
    public function test_the_cards_looked_at_return_to_the_top_or_the_bottom(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $look] = ResolveGames::inHand($game, 0, self::LOOK);
        $deck = $game->state->seat(0)->zone(ZoneKind::Deck)->ids();
        [$a, $b, $c] = array_slice($deck, 0, 3);

        $asked = ResolveGames::play($game, $look);
        $arrangement = ResolveGames::arrangements($asked)[0];
        self::assertSame([[$a, $b, $c], [3], true], [$arrangement->candidates, $arrangement->sizes,
            $arrangement->sides]);
        $answer = 'place_in_order:' . $c . ',' . $a . ',' . $b . '=1';
        $done = PlayGames::effectAnswers(ResolveGames::answer($asked, $answer));

        $after = $done->state->seat(0)->zone(ZoneKind::Deck)->ids();
        self::assertSame($c, $after[0]);
        self::assertSame([$a, $b], array_slice($after, -2));
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * A protection of `leave` in play this engine cannot read — its condition, without a reader of conditions — skips
     * an effect that returns a card of the field, named (ADR 0331: a protection read applies at the return itself,
     * `ProtectionsTest`); a `return` of DON!! (no `leave`) is not concerned.
     */
    public function test_an_unread_protection_of_leaving_skips_the_return(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game] = FieldGames::place($game, 1, self::GUARD);
        $texts = new ArtefactFiles();
        $interference = new Interference($texts, new KoGuards($texts));

        self::assertNotNull($interference->gap($game->state, ['return', 'leave'], 0));
        self::assertNull($interference->gap($game->state, ['return'], 0));
    }

    /** The cards of the four forms read are executable in full, without a game. */
    public function test_the_forms_are_whole(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());

        foreach ([self::BROOK, self::SELF, self::LOOK, 'ST26-001', 'OP04-044'] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
        // EB01-028's [Counter] (« your opponent returns … ») is whole since fiche 3.6.19 (`Resolve/Actor`).
        self::assertSame([], $coverage->card(self::BOTTOM)->remainders);
    }

    private static function effect(string $number, string $id): CompiledEffect
    {
        foreach ((new ArtefactFiles())->effects($number) as $effect) {
            if ($effect->id() === $id) {
                return $effect;
            }
        }
        self::fail($number . ' ' . $id);
    }
}
