<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\PendingKnockOut;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.20, the second and third groups — the protections from a K.O. read with a condition, filters on their
 * target and a limit « once per turn » (`KoGuards#lu-en-plus`, ADR 0272), and the actions of a replacement
 * (`ReplacementActions`), on REAL cards and their REAL artefacts.
 */
final class ProtectionsTest extends TestCase
{
    private const string DENJIRO = 'OP06-109'; // [DON!! x2] If your opponent has 3 or less Life cards, …
    private const string LUFFY = 'OP10-118';   // Once per turn, this Character cannot be K.O.'d by …
    private const string MORLEY = 'OP16-033';  // If this Character would be K.O.'d, you may rest 2 of your cards …
    private const string IVANKOV = 'OP13-008'; // If your {Revolutionary Army} type Character would be K.O.'d by …
    private const string ARMY = 'OP05-012';    // a {Revolutionary Army} type Character, no text
    private const string OTHER = 'OP01-066';   // a {Krieg Pirates} type Character, no text

    /** OP06-109 — protected while its condition holds (3 Life cards for the opponent), K.O.'d otherwise. */
    public function test_a_condition_gates_the_protection(): void
    {
        $readers = FieldGames::readers();
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $denjiro] = FieldGames::place($game, 0, self::DENJIRO);
        [$game] = FieldGames::give($game, 0, $denjiro);
        [$game] = FieldGames::give($game, 0, $denjiro);

        $knocked = $readers->knockOut->of($game->state, 0, $denjiro, 1);
        self::assertContains($denjiro, $knocked->seat(0)->zone(ZoneKind::Trash)->ids(), 'five Life cards');

        $three = ResolveGames::keep($game, 1, 'life', 3);
        $kept = $readers->knockOut->of($three->state, 0, $denjiro, 1);
        self::assertContains($denjiro, $kept->seat(0)->zone(ZoneKind::Character)->ids(), 'three Life cards: protected');
    }

    /** OP10-118 — ADR 0272: the first K.O. by an effect of the opponent this turn does not happen, the second does. */
    public function test_once_per_turn_the_protection_applies_by_itself(): void
    {
        $readers = FieldGames::readers();
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $luffy] = FieldGames::place($game, 0, self::LUFFY);

        $first = $readers->knockOut->of($game->state, 0, $luffy, 1);
        self::assertContains($luffy, $first->seat(0)->zone(ZoneKind::Character)->ids());
        self::assertSame([['card' => $luffy, 'effect' => 't0']], $first->resolution->activated);

        $second = $readers->knockOut->of($first, 0, $luffy, 1);
        self::assertContains($luffy, $second->seat(0)->zone(ZoneKind::Trash)->ids());
    }

    /** OP13-008 — its target's filter judged on the K.O.'d card; applied, « trash this Character » instead. */
    public function test_the_filter_of_a_replacement_and_trash_this(): void
    {
        $readers = FieldGames::readers();
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $ivankov] = FieldGames::place($game, 0, self::IVANKOV);
        [$game, $army] = FieldGames::place($game, 0, self::ARMY);
        [$game, $other] = FieldGames::place($game, 0, self::OTHER);

        self::assertSame([], $readers->replacements->choices($game->state, new PendingKnockOut(0, $other, 1), 0));
        $choices = $readers->replacements->choices($game->state, new PendingKnockOut(0, $army, 1), 0);
        self::assertCount(1, $choices);
        [$queued, $effect, $designates] = $choices[0];

        $asked = $readers->knockOut->of($game->state, 0, $army, 1);
        self::assertSame(RequestKind::Choice, $asked->pending?->kind);
        $replaced = $readers->replacements->applied($game->state, $queued, $effect, $designates, $readers->knockOut);

        self::assertContains($ivankov, $replaced->seat(0)->zone(ZoneKind::Trash)->ids(), 'trashed, not K.O.\'d');
        self::assertContains($army, $replaced->seat(0)->zone(ZoneKind::Character)->ids());
    }

    /** OP16-033 — « rest 2 of your cards »: each pair of active cards and DON!! (FAQ qa_op14_eb04), itself too. */
    public function test_rest_n_of_your_cards(): void
    {
        $readers = FieldGames::readers();
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $morley] = FieldGames::place($game, 0, self::MORLEY);

        $choices = $readers->replacements->choices($game->state, new PendingKnockOut(0, $morley, 1), 0);
        self::assertNotEmpty($choices);
        $pair = array_slice($choices[0][2], 1);
        self::assertCount(2, $pair);
        self::assertContains($morley, array_merge(...array_column($choices, 2)));

        [$queued, $effect, $designates] = $choices[0];
        $replaced = $readers->replacements->applied($game->state, $queued, $effect, $designates, $readers->knockOut);
        foreach ($pair as $id) {
            $card = $replaced->seat(0)->cardsById()[$id] ?? null;
            self::assertSame(Orientation::Rested, $card?->orientation, $id);
        }
    }

    /** The cards of the corpus read in full by these forms. */
    public function test_cards_printing_them_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        $numbers = [self::DENJIRO, self::MORLEY, self::IVANKOV, 'ST08-002', 'P-025', 'OP15-098', 'ST09-010'];
        foreach ($numbers as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }
}
