<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\Resolve\EffectCheck;
use App\Plugin\OnePieceCardGame\Game\Resolve\Interference;
use App\Plugin\OnePieceCardGame\Game\Resolve\KoGuards;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateInvariants;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.27, point 1 — « Add up to 1 of your opponent's Characters … to the top or bottom of your opponent's Life
 * cards face-up » (`LifeVerbForms#ajouter-a-la-vie`): a Character of the FIELD, by the convention of `return`, on REAL
 * cards and their REAL artefacts.
 */
final class OriginTest extends TestCase
{
    private const string GUM_GUM = 'OP04-117'; // [Main] Add up to 1 of your opponent's Characters … top or bottom …
    private const string YAMATO = 'OP17-074';  // cost 3
    private const string GUARD = 'EB04-057';   // « … cannot be removed from the field by your opponent's effects »

    /**
     * OP04-117 — the opponent's Character chosen, on top of ITS owner's Life, face up: its DON!! rested in the cost
     * area (6.5.5.4), no window of a K.O.; the game replays to the byte.
     */
    public function test_a_character_of_the_field_goes_to_the_top_of_its_owners_life(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $yamato] = FieldGames::place($game, 1, self::YAMATO);
        [$game, $don] = FieldGames::give($game, 1, $yamato);
        [$game, $event] = ResolveGames::inHand($game, 0, self::GUM_GUM);
        $life = $game->state->seat(1)->zone(ZoneKind::Life)->ids();

        $asked = ResolveGames::play($game, $event);
        $arrangement = ResolveGames::arrangements($asked)[0];
        self::assertTrue($arrangement->sides, 'the top or the bottom, asked');
        self::assertContains($yamato, $arrangement->candidates);
        $done = PlayGames::effectAnswers(ResolveGames::answer($asked, 'place_in_order:' . $yamato . '=1'));

        $theirs = $done->state->seat(1);
        self::assertSame([$yamato, ...$life], $theirs->zone(ZoneKind::Life)->ids());
        self::assertTrue($theirs->zone(ZoneKind::Life)->cards[0]->faceUp);
        self::assertNotContains($yamato, $theirs->zone(ZoneKind::Character)->ids());
        foreach ($theirs->dons as $card) {
            if ($card->id === $don) {
                self::assertSame([DonState::Rested, null], [$card->state, $card->holder]);
            }
        }
        self::assertSame([], GameStateInvariants::violations($done->state));
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** « … or bottom »: answered with no card on top, the Character is the last card of the Life. */
    public function test_to_the_bottom_of_the_life(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $yamato] = FieldGames::place($game, 1, self::YAMATO);
        [$game, $event] = ResolveGames::inHand($game, 0, self::GUM_GUM);

        $asked = ResolveGames::play($game, $event);
        $done = PlayGames::effectAnswers(ResolveGames::answer($asked, 'place_in_order:' . $yamato . '=0'));

        $life = $done->state->seat(1)->zone(ZoneKind::Life)->ids();
        self::assertSame($yamato, $life[count($life) - 1]);
    }

    /**
     * A departure from the field (ADR 0331): the effect performs a `leave`, so a protection of `leave` in play is
     * read before it — never a K.O.
     */
    public function test_it_leaves_the_field(): void
    {
        $effect = (new ArtefactFiles())->effects(self::GUM_GUM)[0];
        self::assertSame(['add', 'leave'], EffectCheck::verbs($effect));

        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game] = FieldGames::place($game, 1, self::GUARD);
        $texts = new ArtefactFiles();
        $interference = new Interference($texts, new KoGuards($texts));
        self::assertNotNull($interference->gap($game->state, EffectCheck::verbs($effect), 0));
    }

    /** The cards of the form, read in full or at their next gap — none of `ast` cause on the `add`. */
    public function test_the_added_characters_are_no_ast_gap(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        foreach ([self::GUM_GUM, 'OP04-097', 'OP11-116', 'OP05-111', 'EB02-057', 'OP12-117'] as $number) {
            foreach ($coverage->card($number)->remainders as $remainder) {
                self::assertStringNotContainsString('`from` absent', $remainder->missing, $number);
            }
        }
        self::assertSame([], $coverage->card('OP11-116')->remainders);
    }
}
