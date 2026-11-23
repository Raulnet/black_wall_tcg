<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.19 — `place` of a card of the field at the bottom of its owner's deck (`FieldVerbForms#placer`) and the
 * verb `choose` of cards of the field (`FieldVerbForms#choisir`), on REAL cards and their REAL artefacts.
 */
final class PlaceAndChooseTest extends TestCase
{
    private const string PLACE = 'OP01-070';    // [On Play] Place up to 1 Character with a cost of 7 or less …
    private const string ALL_MINE = 'OP05-119'; // [On Play] DON!! −10: Place all of your Characters except this …
    private const string TWO_THEIRS = 'ST33-003'; // … Place up to 2 of your opponent's Characters … owner's deck.
    private const string SELECT = 'OP01-085';   // [On Play] If your Leader has the {Baroque Works} type, select …
    private const string YAMATO = 'OP17-074';   // cost 3
    private const string CROCODILE = 'OP01-062'; // a {Baroque Works} Leader

    /** OP01-070 — the opponent's Character chosen goes to the bottom of ITS owner's deck; the game replays. */
    public function test_a_character_is_placed_at_the_bottom_of_its_owners_deck(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $yamato] = FieldGames::place($game, 1, self::YAMATO);
        [$game, $card] = ResolveGames::inHand($game, 0, self::PLACE);

        $asked = ResolveGames::play($game, $card);
        self::assertContains('choose_target:' . $yamato, ResolveGames::ids($asked));
        $done = PlayGames::effectAnswers(ResolveGames::answer($asked, 'choose_target:' . $yamato));

        $deck = $done->state->seat(1)->zone(ZoneKind::Deck)->ids();
        self::assertSame($yamato, $deck[count($deck) - 1]);
        self::assertNotContains($yamato, $done->state->seat(1)->zone(ZoneKind::Character)->ids());
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * OP05-119 — several of the player's own Characters, « in any order »: one verified answer whose order is the
     * order they are placed in (3.1.7, ADR 0302, ADR 0310), the last one selected the bottom card.
     */
    public function test_several_of_the_players_own_are_placed_in_the_order_of_their_selection(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $a] = FieldGames::place($game, 0, self::YAMATO);
        [$game, $b] = FieldGames::place($game, 0, self::YAMATO);
        [$game, $self] = FieldGames::place($game, 0, self::ALL_MINE);
        $instruction = (new ArtefactFiles())->effects(self::ALL_MINE)[0]->instructions()[0];
        $current = new ResolvingEffect(new QueuedEffect(0, $self, self::ALL_MINE, 't0', 'on_play'));
        $verbs = FieldGames::readers()->verbs;

        $pick = $verbs->pick($game->state, $current, $instruction);
        self::assertTrue($pick->arranged());
        self::assertSame([[$a, $b], [2]], [$pick->candidates, $pick->sizes]);
        self::assertTrue($pick->allows([$b, $a]));
        $after = $verbs->apply($game->state, $current, $instruction, [$b, $a]);

        self::assertSame([$b, $a], array_slice($after->seat(0)->zone(ZoneKind::Deck)->ids(), -2));
    }

    /** ST33-003 — two that may be the opponent's: their owner orders them (3.1.7), a gap named, never guessed. */
    public function test_several_of_the_opponents_are_a_named_gap(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        $missing = array_map(
            static fn ($remainder): string => $remainder->missing,
            $coverage->card(self::TWO_THEIRS)->remainders,
        );

        self::assertSame(['plusieurs cartes rangées au deck de leur propriétaire adverse (3.1.7)'], $missing);
    }

    /**
     * OP01-085 — « select up to 1 of your opponent's Characters … The selected Character cannot attack … »: a
     * `target` request, nothing done to the card, and the prohibition on « the selected Character » (the anaphora).
     */
    public function test_the_selected_character_is_designated_and_kept_for_the_anaphora(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        $game = PlayGames::arranged($game, 0, static function (array $data): array {
            $data['zones']['leader'][0]['card'] = self::CROCODILE;

            return $data;
        });
        [$game, $yamato] = FieldGames::place($game, 1, self::YAMATO);
        [$game, $card] = ResolveGames::inHand($game, 0, self::SELECT);

        $asked = ResolveGames::play($game, $card);
        self::assertSame(RequestKind::Target, ResolveGames::offerKind($asked));
        self::assertSame(['choose_nothing', 'choose_target:' . $yamato], ResolveGames::ids($asked));
        $done = PlayGames::effectAnswers(ResolveGames::answer($asked, 'choose_target:' . $yamato));

        self::assertContains($yamato, $done->state->seat(1)->zone(ZoneKind::Character)->ids());
        self::assertNotSame([], $done->state->effects->on($yamato), 'the prohibition is on the selected Character');
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** Cards of both forms are executable in full, without a game. */
    public function test_the_forms_are_whole(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());

        foreach ([self::PLACE, self::SELECT, 'OP02-110', 'EB02-027', 'OP09-051', 'P-098'] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }
}
