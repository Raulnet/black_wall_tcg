<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.22, first slice — the Life by an effect (`Resolve/LifeVerbForms#defausser-de-la-vie`, `#poser-en-vie`,
 * `Resolve/LifeLooks`, `Cost/CostPart#la-vie-defaussee`) and `trash` (`Resolve/FieldVerbForms#defausser-du-terrain`,
 * `Resolve/VerbForms#de-la-main-adverse`), on REAL cards and their REAL artefacts.
 */
final class FifthLotLifeTest extends TestCase
{
    private const string LIFE_TRASH = 'OP18-113'; // [On Play]/[On K.O.] Trash up to 1 card from the top of your opp…
    private const string HAND_TRASH = 'OP06-097'; // [Main] Trash 1 card from your opponent's hand.
    private const string FIELD_TRASH = 'OP09-009'; // [On Play] Trash up to 1 of your opponent's Characters with 6000…
    private const string LOOK = 'ST07-008';       // [On Play] Look at up to 1 card from the top of your or your opp…
    private const string COST = 'OP08-117';       // [Main] You may trash 1 card from the top of your Life cards: K.O…
    private const string TO_LIFE = 'OP06-106';    // [On Play] You may add 1 card … to your hand: Add up to 1 card …
    private const string WEAK = 'EB01-017';       // a Character, 2000 power

    /** OP18-113 — the top card of the opponent's Life goes to their trash, no damage (3.10.2, 10.1.5.1). */
    public function test_the_top_card_of_the_opponents_life_is_trashed(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $card] = ResolveGames::inHand($game, 0, self::LIFE_TRASH);
        $life = $game->state->seat(1)->zone(ZoneKind::Life)->ids();

        $asked = ResolveGames::play($game, $card);
        $done = PlayGames::effectAnswers(ResolveGames::answer($asked, 'choose_target:' . $life[0]));

        $side = $done->state->seat(1);
        self::assertSame(array_slice($life, 1), $side->zone(ZoneKind::Life)->ids());
        self::assertSame($life[0], $side->zone(ZoneKind::Trash)->ids()[0]);
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** OP06-097 — the effect's player chooses the card of the opponent's hand (FAQ `qa_op17`, `qa_op03`). */
    public function test_a_card_of_the_opponents_hand_is_trashed_by_the_effects_player(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $card] = ResolveGames::inHand($game, 0, self::HAND_TRASH);
        $hand = $game->state->seat(1)->zone(ZoneKind::Hand)->ids();

        $asked = ResolveGames::play($game, $card);
        self::assertSame([RequestKind::Target, 0], [ResolveGames::offerKind($asked), $asked->state->pending?->seat]);
        $done = ResolveGames::answer($asked, 'choose_target:' . $hand[1]);

        $side = $done->state->seat(1);
        self::assertNotContains($hand[1], $side->zone(ZoneKind::Hand)->ids());
        self::assertSame($hand[1], $side->zone(ZoneKind::Trash)->ids()[0]);
    }

    /** OP09-009 — the Character goes to its owner's trash; it is not K.O.'d (10.2.1.3). */
    public function test_a_character_of_the_field_is_trashed(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $weak] = FieldGames::place($game, 1, self::WEAK);
        [$game, $card] = ResolveGames::inHand($game, 0, self::FIELD_TRASH);

        $asked = ResolveGames::play($game, $card);
        $done = PlayGames::effectAnswers(ResolveGames::answer($asked, 'choose_target:' . $weak));

        $side = $done->state->seat(1);
        self::assertNotContains($weak, $side->zone(ZoneKind::Character)->ids());
        self::assertSame($weak, $side->zone(ZoneKind::Trash)->ids()[0]);
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** ST07-008 — the opponent's top Life card looked at, then placed at the bottom of that Life. */
    public function test_a_life_card_looked_at_is_placed_at_the_bottom(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $card] = ResolveGames::inHand($game, 0, self::LOOK);
        $life = $game->state->seat(1)->zone(ZoneKind::Life)->ids();

        $asked = ResolveGames::play($game, $card);
        self::assertContains('choose_target:' . $life[0], ResolveGames::ids($asked));
        $placing = ResolveGames::answer($asked, 'choose_target:' . $life[0]);
        $done = ResolveGames::answer($placing, ResolveGames::first(ResolveGames::arrangements($placing)[0]));

        self::assertSame([...array_slice($life, 1), $life[0]], $done->state->seat(1)->zone(ZoneKind::Life)->ids());
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** OP08-117 — the cost trashes the top Life card (3.10.2), then the K.O. */
    public function test_a_life_card_is_trashed_as_a_cost(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $card] = ResolveGames::inHand($game, 0, self::COST);
        $life = $game->state->seat(0)->zone(ZoneKind::Life)->ids();

        $done = PlayGames::effectAnswers(ResolveGames::answer(ResolveGames::play($game, $card), 'apply_effect'));

        $side = $done->state->seat(0);
        self::assertSame(array_slice($life, 1), $side->zone(ZoneKind::Life)->ids());
        self::assertContains($life[0], $side->zone(ZoneKind::Trash)->ids());
    }

    /** OP06-106 — the top Life card to the hand (the cost), then a card of the hand on top of the Life, face down. */
    public function test_a_card_of_the_hand_is_added_to_the_top_of_the_life(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $card] = ResolveGames::inHand($game, 0, self::TO_LIFE);
        $chosen = $game->state->seat(0)->zone(ZoneKind::Hand)->ids()[1];

        $paying = ResolveGames::answer(ResolveGames::play($game, $card), 'apply_effect');
        $asked = self::untilTarget($paying);
        $done = PlayGames::effectAnswers(ResolveGames::answer($asked, 'choose_target:' . $chosen));

        $top = $done->state->seat(0)->zone(ZoneKind::Life)->cards[0];
        self::assertSame([$chosen, false], [$top->id, $top->faceUp]);
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** The cards of the corpus read in full, without a game. */
    public function test_cards_printing_the_forms_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        $numbers = [self::LIFE_TRASH, 'OP10-109', 'ST04-001', self::HAND_TRASH, 'OP17-075', self::FIELD_TRASH,
            self::LOOK, 'OP03-104', self::COST, 'OP03-121', self::TO_LIFE, 'OP10-103', 'OP18-099'];
        foreach ($numbers as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    /** The answers of the cost settled (a card chosen in the Life, the payment), up to the next `target`. */
    private static function untilTarget(LiveGame $game): LiveGame
    {
        while (RequestKind::Target !== PlayGames::kind($game) || !$game->buffer->isEmpty()) {
            // the last answer but « Ne pas payer ce coût », offered beside the cards of a cost (one-piece E5/4.24.1)
            $ids = array_values(array_diff(ResolveGames::ids($game), ['decline_cost']));
            $game = ResolveGames::answer($game, $ids[count($ids) - 1]);
        }

        return $game;
    }
}
