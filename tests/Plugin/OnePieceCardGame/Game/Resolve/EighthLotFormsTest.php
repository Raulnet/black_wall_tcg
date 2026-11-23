<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.25, point 7 — the remains of form: « your … Character cards » of the field (`set_active`), « up to 1 of
 * your Character cards … from your trash » (`add`), « Your opponent chooses one: » — on REAL cards and their REAL
 * artefacts.
 */
final class EighthLotFormsTest extends TestCase
{
    private const string SET_ACTIVE = 'OP01-040'; // [When Attacking] Set up to 1 of your {The Akazaya Nine} …
    private const string AKAZAYA = 'OP01-032';    // a {The Akazaya Nine} Character of cost 3 or less
    private const string CHOOSES = 'ST07-010';    // [On Play] Your opponent chooses one: • … • …

    /** « Set up to 1 of your {The Akazaya Nine} type Character cards … as active »: a Character of the field. */
    public function test_a_character_card_of_the_field_is_set_active(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $akazaya] = FieldGames::place($game, 0, self::AKAZAYA, 'rested');
        $instruction = (new ArtefactFiles())->effects(self::SET_ACTIVE)[1]->instructions()[0];
        $current = new ResolvingEffect(new QueuedEffect(0, 's0-c00', self::SET_ACTIVE, 't1', 'when_attacking'));
        $verbs = FieldGames::readers()->verbs;

        self::assertContains($akazaya, $verbs->pick($game->state, $current, $instruction)->candidates);
        $state = $verbs->apply($game->state, $current, $instruction, [$akazaya]);

        $cards = array_values(array_filter(
            $state->seat(0)->zone(ZoneKind::Character)->cards,
            static fn ($card): bool => $card->id === $akazaya,
        ));
        self::assertSame(Orientation::Active, $cards[0]->orientation ?? null);
    }

    /** « Your opponent chooses one: » — the branch is asked to the opponent of the effect's player. */
    public function test_the_opponent_chooses_the_branch(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $card] = ResolveGames::inHand(FieldGames::allDon($game, 0), 0, self::CHOOSES);

        $asked = ResolveGames::play($game, $card);

        self::assertSame(RequestKind::Choice, $asked->state->pending?->kind);
        self::assertSame(1, $asked->state->pending->seat);
        $done = ResolveGames::answer($asked, ResolveGames::ids($asked)[0]);
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** The cards of the corpus read in full, without a game. */
    public function test_cards_printing_the_forms_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        foreach (['OP01-003', self::SET_ACTIVE, 'OP01-042', 'OP01-059', 'OP15-082', 'OP18-091', 'ST14-014',
            'OP17-049', self::CHOOSES, 'ST07-015', 'ST20-005'] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }
}
