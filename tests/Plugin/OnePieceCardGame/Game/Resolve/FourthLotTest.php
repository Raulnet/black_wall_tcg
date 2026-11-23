<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Cost\CostPlan;
use App\Plugin\OnePieceCardGame\Game\Cost\CostReading;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Play\PlayGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.21, first slice — a Life card turned as a cost (`Cost/CostPart#la-vie-retournee`), a « You may » on one
 * action of a cost (`Cost/CostReading#une-action-facultative`) and `add` from the player's own Life
 * (`Resolve/LifeVerbForms#sa-vie`), on REAL cards and their REAL artefacts.
 */
final class FourthLotTest extends TestCase
{
    private const string TURN_UP = 'EB03-056'; // [On Play] You may turn 1 card from the top of your Life cards …
    private const string TURN_TWO = 'OP08-058'; // [When Attacking] You may turn 2 cards from the top … face-up: …
    private const string RESTED = 'OP04-052';   // [Activate: Main] ② You may rest this Character: Draw 1 card.
    private const string OWN_LIFE = 'OP15-115'; // [Main] K.O. up to 1 … Then, add 1 card from the top of your Life …

    /**
     * EB03-056 — the cost asked (8.3.1.4), paid: the top Life card is turned face up and stays on top (3.10.2.1). A
     * second copy finds that card face up: the cost cannot be paid (8.3.1.3, FAQ `qa_eb01` on `EB01-040`: « If the card
     * at the top of my Life cards is face-up, can I still use this [Activate: Main] effect … ? No, you cannot. »).
     */
    public function test_the_top_life_card_is_turned_face_up(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $card] = ResolveGames::inHand($game, 0, self::TURN_UP);
        $top = $game->state->seat(0)->zone(ZoneKind::Life)->ids()[0];

        $asked = ResolveGames::play($game, $card);
        self::assertSame(RequestKind::Choice, $asked->state->pending?->kind);
        $done = PlayGames::effectAnswers(ResolveGames::answer($asked, 'apply_effect'));

        $life = $done->state->seat(0)->zone(ZoneKind::Life)->cards;
        self::assertSame([$top, true], [$life[0]->id, $life[0]->faceUp]);
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));

        [$again, $second] = ResolveGames::inHand($done, 0, self::TURN_UP);
        $after = ResolveGames::play(FieldGames::allDon($again, 0), $second);
        self::assertSame(RequestKind::Main, $after->state->pending?->kind);
        $outcome = $after->state->resolution->outcomes[0] ?? null;
        self::assertSame(['not_activated', '8.3.1.3'], [$outcome?->status, $outcome?->missing]);
    }

    /** OP08-058 — « turn 2 cards »: both top cards face down (FAQ `qa_op08`: one face up, it cannot be paid). */
    public function test_two_cards_are_turned_only_when_both_are_face_down(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        $plan = new CostPlan(SetupGames::corpus(), FieldGames::readers()->filters);
        $cost = (new ArtefactFiles())->effects(self::TURN_TWO)[0]->node->node('cost');
        self::assertNotNull($cost);
        $parts = CostReading::parts($cost);
        self::assertIsArray($parts);
        $life = $game->state->seat(0)->zone(ZoneKind::Life)->ids();

        self::assertSame(array_slice($life, 0, 2), $plan->candidates($game->state, 0, $parts[0]));
        $second = self::lifeFaceUp($game, 0, 1);
        self::assertSame([], $plan->candidates($second->state, 0, $parts[0]));
        self::assertFalse($plan->payable($second->state, 0, 's0-c00', $parts));
    }

    /**
     * OP04-052 — « ② You may rest this Character: »: the « You may » is on the action, the activation pays it
     * (6.5.4.1);
     * the Character is rested and the card drawn.
     */
    public function test_a_you_may_on_one_action_is_paid_by_the_activation(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $card] = FieldGames::place($game, 0, self::RESTED);
        $hand = $game->state->seat(0)->zone(ZoneKind::Hand)->count();

        $activated = ResolveGames::answer($game, 'activate_effect:' . $card . '=0');
        $paid = RequestKind::Pay === ResolveGames::offerKind($activated)
            ? ResolveGames::answer($activated, 'pay_cost')
            : $activated;
        $done = PlayGames::effectAnswers($paid);

        $side = $done->state->seat(0);
        self::assertSame(Orientation::Rested, $side->cardsById()[$card]->orientation);
        self::assertSame($hand + 1, $side->zone(ZoneKind::Hand)->count());
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** OP15-115 — « Then, add 1 card from the top of your Life cards to your hand »: the top card (3.10.2). */
    public function test_the_top_life_card_is_added_to_the_hand(): void
    {
        $game = FieldGames::allDon(ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO), 0);
        [$game, $card] = ResolveGames::inHand($game, 0, self::OWN_LIFE);
        $life = $game->state->seat(0)->zone(ZoneKind::Life)->ids();

        $done = PlayGames::effectAnswers(ResolveGames::play($game, $card));

        $side = $done->state->seat(0);
        self::assertContains($life[0], $side->zone(ZoneKind::Hand)->ids());
        self::assertSame(array_slice($life, 1), $side->zone(ZoneKind::Life)->ids());
        self::assertSame(SetupGames::bytes($done->state), SetupGames::bytes(SetupGames::referee()->replay($done->log)));
    }

    /** The cards of the corpus read in full, without a game. */
    public function test_cards_printing_the_forms_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        $numbers = [self::TURN_UP, self::TURN_TWO, 'EB01-040', 'OP11-100', self::RESTED,
            'OP05-033', 'OP16-078', self::OWN_LIFE, 'OP02-001', 'P-009'];
        foreach ($numbers as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    /** The `$index`-th Life card of `$seat` is face up. */
    private static function lifeFaceUp(LiveGame $game, int $seat, int $index): LiveGame
    {
        return PlayGames::arranged($game, $seat, static function (array $data) use ($index): array {
            $data['zones']['life'][$index]['faceUp'] = true;

            return $data;
        });
    }
}
