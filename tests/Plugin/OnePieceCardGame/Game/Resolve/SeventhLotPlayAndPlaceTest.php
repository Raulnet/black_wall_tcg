<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Card\TrackedCorpus;
use App\Plugin\OnePieceCardGame\Game\Cost\CostApplier;
use App\Plugin\OnePieceCardGame\Game\Cost\CostPart;
use App\Plugin\OnePieceCardGame\Game\Cost\CostPlan;
use App\Plugin\OnePieceCardGame\Game\Cost\CostReading;
use App\Plugin\OnePieceCardGame\Game\Coverage\StaticCoverage;
use App\Plugin\OnePieceCardGame\Game\Fact\Payment;
use App\Plugin\OnePieceCardGame\Game\Resolve\PlayForms;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\ResolvingEffect;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use PHPUnit\Framework\TestCase;

/**
 * Fiche 3.6.24, point 6 — play and place: « a Character » of the hand is a Character card, a cost counted with the
 * card of the effect, one card of the hand to the top (or the top or bottom) of the deck, and the cost « place N cards
 * from your hand at the bottom / top of your deck » — on REAL cards and their REAL artefacts.
 */
final class SeventhLotPlayAndPlaceTest extends TestCase
{
    private const string PLAY_RED = 'OP02-010';    // Play up to 1 red Character other than [Dogura] with a cost of 1 …
    private const string COUNTED = 'OP08-098';     // Play up to 1 {Shandian Warrior} … cost ≤ the DON!! on your field
    private const string HAND_TOP = 'ST17-001';    // … draw 2 cards and place 1 card from your hand at the top …
    private const string COST_BOTTOM = 'OP01-011'; // You may place 1 card from your hand at the bottom of your deck: …
    private const string COST_TOP = 'ST17-005';    // You may place 1 card from your hand at the top of your deck: …

    /** « a red Character … from your hand » and « a cost equal to or less than the number of DON!! … » are read. */
    public function test_a_character_of_the_hand_and_a_counted_cost(): void
    {
        self::assertNull(PlayForms::gap(self::instruction(self::PLAY_RED, 0), false));
        self::assertNull(PlayForms::gap(self::instruction(self::COUNTED, 0), false));
    }

    /** One card of the hand chosen goes to the top of the deck. */
    public function test_one_card_of_the_hand_to_the_top_of_the_deck(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        $card = $game->state->seat(0)->zone(ZoneKind::Hand)->cards[1]->id;
        $instruction = self::instruction(self::HAND_TOP, 2);
        $current = new ResolvingEffect(new QueuedEffect(0, 's0-c00', self::HAND_TOP, 't0', 'on_play'));

        $state = FieldGames::readers()->verbs->apply($game->state, $current, $instruction, [$card]);
        self::assertSame($card, $state->seat(0)->zone(ZoneKind::Deck)->cards[0]->id);
        self::assertNotContains($card, $state->seat(0)->zone(ZoneKind::Hand)->ids());
    }

    /** The cost « place 1 card from your hand at the bottom / top of your deck », paid with the card chosen. */
    public function test_a_cost_placing_a_card_of_the_hand(): void
    {
        $game = ResolveGames::atTurnFive(ResolveGames::ROBIN, ResolveGames::KAIDO);
        $plan = new CostPlan(SetupGames::corpus(), FieldGames::readers()->filters);
        $applier = new CostApplier($plan);
        $hand = $game->state->seat(0)->zone(ZoneKind::Hand)->ids();
        foreach ([self::COST_BOTTOM => false, self::COST_TOP => true] as $number => $top) {
            $parts = self::parts($number);
            self::assertSame(CostPart::PLACE_HAND, $parts[0]->kind, $number);
            self::assertSame($hand, $plan->candidates($game->state, 0, $parts[0]));

            $state = $applier->pay($game->state, 0, 's0-c00', $parts, new Payment(0, [], [$hand[0]]));
            $deck = $state->seat(0)->zone(ZoneKind::Deck)->ids();
            self::assertSame($hand[0], $top ? $deck[0] : $deck[count($deck) - 1], $number);
        }
    }

    /** The cards of the corpus read in full, without a game. */
    public function test_cards_printing_the_forms_are_read_in_full(): void
    {
        $coverage = StaticCoverage::create(new TrackedCorpus(), new ArtefactFiles());
        foreach ([self::PLAY_RED, 'OP02-035', self::COUNTED, 'OP08-062', 'OP13-099', self::HAND_TOP, 'EB03-034',
            'OP08-002', 'OP08-056', self::COST_BOTTOM, self::COST_TOP, 'OP09-060'] as $number) {
            self::assertSame([], $coverage->card($number)->remainders, $number);
        }
    }

    private static function instruction(string $number, int $index): Node
    {
        return (new ArtefactFiles())->effects($number)[0]->instructions()[$index]
            ?? self::fail('no instruction ' . $index . ' on ' . $number);
    }

    /** @return list<CostPart> */
    private static function parts(string $number): array
    {
        foreach ((new ArtefactFiles())->effects($number) as $effect) {
            $cost = $effect->node->node('cost');
            if (null !== $cost) {
                $parts = CostReading::parts($cost);
                self::assertIsArray($parts);

                return $parts;
            }
        }
        self::fail($number . ' prints no cost.');
    }
}
