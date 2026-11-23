<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Cost\CostPart;
use App\Plugin\OnePieceCardGame\Game\Cost\CostPlan;
use App\Plugin\OnePieceCardGame\Game\Cost\CostReading;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.22, second slice — the costs that take the player's own cards of the field or of the trash
 * (`Cost/FieldCosts`), on REAL cards and their REAL artefacts.
 */
final class FifthLotCostTest extends TestCase
{
    private const string REST_CARD = 'OP14-033';   // [On K.O.] You may rest 1 of your cards: Play up to 1 …
    private const string REST_TYPED = 'OP10-043';  // [On Play] You may rest 1 of your {Dressrosa} type Leader or Stage
    private const string PLACE_TRASH = 'EB02-045'; // [On Play] You may place 2 cards from your trash at the bottom …
    private const string RETURN_THIS = 'P-074';    // [Activate: Main] You may return this Character to the owner's …
    private const string PLACE_ONE = 'EB03-026';   // [Activate: Main] [Once Per Turn] You may place 1 of your Chara…
    private const string GIVE_DON = 'OP12-017';    // [Main] You may give 1 active DON!! card to 1 of your [Silvers …
    private const string RAYLEIGH = 'OP08-118';    // Silvers Rayleigh
    private const string MODIFIER = 'EB01-004';    // [When Attacking] You may give your 1 active Leader −5000 power …

    /**
     * « Rest 1 of your cards »: the active Leader, Characters, Stage and DON!! of the player (FAQ `qa_op14_eb04`
     * `OP14-020`), never a rested one.
     */
    public function test_rest_one_of_your_cards_names_every_active_card_and_don(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $rested] = FieldGames::place($game, 0, self::RESTED_CHARACTER, 'rested');
        [$game, $active] = FieldGames::place($game, 0, self::RESTED_CHARACTER);
        $part = self::part(self::REST_CARD);
        $side = $game->state->seat(0);

        $candidates = self::plan()->candidates($game->state, 0, $part);

        self::assertContains($side->zone(ZoneKind::Leader)->ids()[0], $candidates);
        self::assertContains($active, $candidates);
        self::assertNotContains($rested, $candidates);
        self::assertSame(count($side->donsIn(DonState::Active)) + 2, count($candidates));
    }

    /** « Rest 1 of your {Dressrosa} type Leader or Stage cards »: none of the type, the cost cannot be paid (8.3.1.3). */
    public function test_a_typed_leader_or_stage_is_rested_only_when_it_has_the_type(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        $part = self::part(self::REST_TYPED);

        self::assertSame([], self::plan()->candidates($game->state, 0, $part));
        self::assertFalse(self::plan()->payable($game->state, 0, 's0-c00', [$part]));
    }

    /** « Place 2 cards from your trash at the bottom of your deck in any order »: the order of the selection (3.1.7). */
    public function test_cards_of_the_trash_are_placed_in_the_order_of_their_selection(): void
    {
        $game = ResolveGames::keep(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0, 'hand', 1);
        $part = self::part(self::PLACE_TRASH);
        $trash = $game->state->seat(0)->zone(ZoneKind::Trash)->ids();

        $pick = self::plan()->pick($game->state, 0, [$part]);

        self::assertNotNull($pick);
        self::assertSame($trash, $pick->candidates);
        self::assertTrue($pick->bySelection);
    }

    /** P-074 — the activation returns the Character to its owner's hand (3.1.6), then the effect resolves. */
    public function test_this_character_is_returned_as_a_cost(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $card] = FieldGames::place($game, 0, self::RETURN_THIS);

        $done = PlayGames::effectAnswers(self::activated($game, $card));

        $side = $done->state->seat(0);
        self::assertContains($card, $side->zone(ZoneKind::Hand)->ids());
        self::assertNotContains($card, $side->zone(ZoneKind::Character)->ids());
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /**
     * EB03-026 — « place 1 of your Characters at the bottom of the owner's deck »: the player's Characters, not the
     * opponent's (its effect, « … each », is point 4's).
     */
    public function test_one_of_your_characters_is_placed_at_the_bottom_of_the_deck(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        [$game, $mine] = FieldGames::place($game, 0, self::RESTED_CHARACTER);
        [$game, $theirs] = FieldGames::place($game, 1, self::RESTED_CHARACTER);
        $part = self::part(self::PLACE_ONE);

        $candidates = self::plan()->candidates($game->state, 0, $part);

        self::assertContains($mine, $candidates);
        self::assertNotContains($theirs, $candidates);
    }

    /** OP12-017 — one active DON!! given to the player's [Silvers Rayleigh] (6.5.5.1). */
    public function test_an_active_don_is_given_as_a_cost(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $rayleigh] = FieldGames::place($game, 0, self::RAYLEIGH);
        [$game, $card] = ResolveGames::inHand($game, 0, self::GIVE_DON);

        $done = PlayGames::effectAnswers(ResolveGames::answer(ResolveGames::play($game, $card), 'apply_effect'));

        $given = array_filter($done->state->seat(0)->dons, static fn ($don): bool => $rayleigh === $don->holder);
        self::assertCount(1, $given);
    }

    /** EB01-004 — « give your 1 active Leader −5000 power »: the active Leader only (its selector's `state`). */
    public function test_the_power_is_given_to_the_active_leader_only(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        $part = self::part(self::MODIFIER);
        $leader = $game->state->seat(0)->zone(ZoneKind::Leader)->ids()[0];

        self::assertSame([$leader], self::plan()->candidates($game->state, 0, $part));
        $rested = PlayGames::arranged($game, 0, static function (array $data): array {
            $data['zones']['leader'][0]['state'] = 'rested';

            return $data;
        });
        self::assertSame([], self::plan()->candidates($rested->state, 0, $part));
    }

    /** The cards of the corpus read in full, without a game. */
    public function test_cards_printing_the_forms_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        $numbers = [self::REST_CARD, self::REST_TYPED, 'OP04-091', self::PLACE_TRASH, 'OP07-083', self::RETURN_THIS,
            self::GIVE_DON, self::MODIFIER, 'OP07-006', 'EB04-048'];
        foreach ($numbers as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    private const string RESTED_CHARACTER = 'EB01-017';

    private static function plan(): CostPlan
    {
        return new CostPlan(SetupGames::corpus(), FieldGames::readers()->filters);
    }

    private static function part(string $number): CostPart
    {
        $effects = (new ArtefactFiles())->effects($number);
        foreach ($effects as $effect) {
            $cost = $effect->node->node('cost');
            if (null !== $cost) {
                $parts = CostReading::parts($cost);
                self::assertIsArray($parts);

                return $parts[0];
            }
        }
        self::fail($number . ' prints no cost.');
    }

    /** The `[Activate: Main]` of `$card` activated (its first effect). */
    private static function activated(LiveGame $game, string $card): LiveGame
    {
        $ids = array_values(array_filter(
            ResolveGames::ids($game),
            static fn (string $id): bool => str_starts_with($id, 'activate_effect:' . $card),
        ));
        self::assertNotEmpty($ids);

        return ResolveGames::answer($game, $ids[0]);
    }
}
