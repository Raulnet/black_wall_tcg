<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkBoard;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSeatMask;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkStepPowers;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkStepView;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\SlugCharacteristics;
use App\Tests\Plugin\CyberpunkTCG\Game\Request\TurnStates;
use PHPUnit\Framework\TestCase;

/**
 * What a seat reads of a turn — cyberpunk E8/4.6: the offer naming a face-down Legend by its place, the card sold seen
 * by both seats until the end of the turn then hidden to all (ADR 0667, ADR 0680), an Eddie put face down hidden to
 * every seat (ADR 0690), the board (powers, Gears, counts, €$, Street Cred) and the powers of a step, and the
 * invariance of the board to what a seat does not see. Played by the pure engine on `TurnStates`, without a base.
 */
final class CyberpunkTurnProjectionTest extends TestCase
{
    public function test_a_face_down_legend_the_offer_designates_is_named_by_its_place_and_read_back(): void
    {
        $main = TurnStates::main();
        $offer = Referee::for($main, null, new SlugCharacteristics())->offer($main);
        self::assertNotNull($offer);
        self::assertContains('call_legend:s0-l1', array_column($offer->toArray()['legalActions'], 'id'));

        $served = CyberpunkSeatMask::actions($offer, $main, 0);
        $ids = array_column($served, 'id');

        self::assertContains('call_legend:s0-legends-00', $ids);
        self::assertStringNotContainsString('s0-l1', (string) json_encode($served), 'its identity is not served');
        $sorted = $ids;
        sort($sorted, SORT_STRING);
        self::assertSame($sorted, $ids, 'sorted by the identifier served, not by the identities');
        self::assertCount(count($offer->actions), $served);
        self::assertSame('call_legend:s0-l1', CyberpunkSeatMask::unmask('call_legend:s0-legends-00', $main, 0));
        self::assertSame('sell_for_turn:s0-m3', CyberpunkSeatMask::unmask('sell_for_turn:s0-m3', $main, 0));
        self::assertSame('pass_turn', CyberpunkSeatMask::unmask('pass_turn', $main, 0));
    }

    /** ADR 0667, ADR 0680: sold, it is face up for both seats; turned at `reset_turn_actions`, it is hidden to all. */
    public function test_a_card_sold_is_seen_by_both_seats_until_the_end_of_the_turn_then_hidden_to_all(): void
    {
        $state = TurnStates::main();
        $referee = Referee::for($state, null, new SlugCharacteristics());
        $state = $referee->answer($state, 0, 'sell_for_turn:s0-m3')->state;
        foreach ([0, 1] as $viewer) {
            $eddies = CyberpunkSeatMask::state($state, $viewer)['seats'][0]['zones']['eddies'];
            self::assertContains('s0-m3', array_column($eddies, 'id'), 'seat ' . $viewer);
        }
        $state = $referee->answer($state, 0, 'pass_turn')->state;
        $flipped = null;
        while (null === $flipped && null !== $step = $referee->advance($state)) {
            $view = CyberpunkStepView::imposed($step, $state);
            if (isset($view['flipped'])) {
                $flipped = [$view, $state, $step->state];
            }
            $state = $step->state;
        }
        self::assertNotNull($flipped, 'reset_turn_actions is taken');
        foreach ([0, 1] as $viewer) {
            $seen = CyberpunkSeatMask::state($state, $viewer);
            self::assertStringNotContainsString('s0-m3', (string) json_encode($seen), 'seat ' . $viewer);
            [$view, $before, $after] = $flipped;
            self::assertSame(['s0-eddies-02'], CyberpunkSeatMask::step($view, $before, $after, $viewer)['flipped']);
        }
    }

    /** ADR 0690: a card put in the Eddies area by an effect enters face down — hidden to both seats, its own too. */
    public function test_an_eddie_put_face_down_is_hidden_to_every_seat(): void
    {
        $main = TurnStates::main();
        $one = $main->seat(1);
        $main = $main->withSeat($one->withCards(ZoneKind::Eddies, [
            TurnStates::card('s1-m9', 'unit-2', 1, false, Readiness::Ready),
        ]));

        foreach ([0, 1] as $viewer) {
            $seen = CyberpunkSeatMask::state($main, $viewer);
            self::assertSame(
                [['id' => 's1-eddies-00', 'hidden' => true, 'state' => 'ready']],
                $seen['seats'][1]['zones']['eddies'],
            );
            self::assertStringNotContainsString('s1-m9', (string) json_encode($seen));
        }
        self::assertSame(
            4,
            CyberpunkBoard::of($main, new SlugCharacteristics())['seats'][1]['payable'],
            'it pays whatever its face (ADR 0689), with the three ready face-down Legends (5.7.2)',
        );
    }

    public function test_the_board_serves_powers_gears_counts_payable_and_street_cred(): void
    {
        $board = CyberpunkBoard::of(self::powered(TurnStates::main()), new SlugCharacteristics());

        [$zero, $one] = $board['seats'];
        self::assertSame(
            ['hand' => 4, 'deck' => 1, 'field' => 4, 'legends' => 3, 'eddies' => 2, 'trash' => 0, 'removed' => 0],
            $zero['counts'],
        );
        self::assertSame(3, $zero['payable'], 's0-m8, s0-l1, s0-l2 (5.7.2.2 leaves s0-l3)');
        self::assertSame(2, $zero['readyLegends'], 's0-l1, s0-l2 of the three payers (cyberpunk E9/5.25)');
        self::assertSame($zero['payable'], $zero['eddies']['ready'] + $zero['readyLegends']);
        self::assertSame([0, null], [$zero['gigs'], $zero['streetCred']], 'Null without a Gig, distinct from 0');
        self::assertSame([1, 3], [$one['gigs'], $one['streetCred']]);
        self::assertSame(
            ['id' => 's0-m5', 'zone' => 'field', 'power' => 8, 'modifiers' => [], 'state' => 'ready',
                'lag' => false, 'gears' => ['s0-m10'], 'cannotAttack' => null, 'cannotAttackReason' => null,
                'goSolo' => null],
            $zero['bodies'][0],
        );
        self::assertSame(
            ['s0-m5', 's0-m6', 's0-m7', 's0-l2', 's0-l3'],
            array_column($zero['bodies'], 'id'),
            'the Gear is no body, the face-down Legend is not served',
        );
        self::assertTrue($zero['bodies'][1]['lag']);
        self::assertSame(['s1-m1', 's1-m2'], array_column($one['bodies'], 'id'));
        self::assertNull($board['attack']);
    }

    public function test_the_board_serves_the_powers_of_the_attack_in_progress(): void
    {
        $react = self::powered(TurnStates::react());

        self::assertSame(
            ['attacker' => 8, 'target' => null, 'chosen' => [], 'toSteal' => 1],
            CyberpunkBoard::of($react, new SlugCharacteristics())['attack'],
            'the Gig area has no power; power 8 steals 1 (9.20.1.2, E9/4.2)',
        );
    }

    /** The board reads no hidden card: seat 1's hidden Legends traded among themselves give the same board. */
    public function test_the_board_does_not_depend_on_what_no_seat_sees(): void
    {
        $main = TurnStates::main();
        $one = $main->seat(1);
        $legends = $one->cards(ZoneKind::Legends);
        $twin = $main->withSeat($one->withCards(ZoneKind::Legends, [
            TurnStates::card('s1-l3', 'legend-2', 1, false, Readiness::Ready),
            TurnStates::card('s1-l1', 'legend-x-sell', 1, false, Readiness::Ready),
            TurnStates::card('s1-l2', 'legend-5-sell', 1, false, Readiness::Ready),
        ]));
        self::assertNotSame($legends, $twin->seat(1)->cards(ZoneKind::Legends));

        self::assertSame(
            json_encode(CyberpunkBoard::of($main, new SlugCharacteristics())),
            json_encode(CyberpunkBoard::of($twin, new SlugCharacteristics())),
        );
        foreach ([0, 1] as $viewer) {
            self::assertSame(
                json_encode(CyberpunkSeatMask::state($main, $viewer)),
                json_encode(CyberpunkSeatMask::state($twin, $viewer)),
            );
        }
    }

    /** E8/2.8, E8/2.9 sent here: a Gear played serves its holder's power, an attack its attacker's and target's. */
    public function test_a_gear_played_and_an_attack_declared_serve_their_powers(): void
    {
        $main = self::powered(TurnStates::main());
        $hand = $main->seat(0)->cards(ZoneKind::Hand);
        $hand[2] = TurnStates::card('s0-m3', 'gear-1-p3', 0, false, null);
        $main = $main->withSeat($main->seat(0)->withCards(ZoneKind::Hand, array_values($hand)));
        $cards = new SlugCharacteristics();
        $referee = Referee::for($main, null, $cards);

        $gear = $referee->answer($main, 0, 'play_gear:s0-m3,s0-m5');
        self::assertNotNull($gear->fact);
        $view = CyberpunkStepView::answer($gear->fact, null, $main, $gear->state, $gear->paid, $gear->skipped);
        $served = CyberpunkStepPowers::add($view, $gear->state, $cards);
        self::assertSame(['played' => null, 'holder' => 11], $served['powers']);

        $attack = $referee->answer($main, 0, 'attack:s0-m5,s1-gig');
        self::assertNotNull($attack->fact);
        $view = CyberpunkStepView::answer($attack->fact, null, $main, $attack->state);
        $served = CyberpunkStepPowers::add($view, $attack->state, $cards);
        self::assertSame(['attacker' => 8, 'target' => null], $served['powers']);
        self::assertSame($served, CyberpunkSeatMask::step($served, $main, $attack->state, 1), 'public to both seats');
    }

    /** `TurnStates` with powers printed: `s0-m5` a Unit of 6, its Gear `s0-m10` of 2. */
    private static function powered(GameState $state): GameState
    {
        $zero = $state->seat(0);
        $field = $zero->cards(ZoneKind::Field);
        $field[0] = TurnStates::card('s0-m5', 'unit-3-p6', 0, true, $field[0]->readiness);
        $field[3] = TurnStates::card('s0-m10', 'gear-2-p2', 0, true, null)->withEquippedTo('s0-m5');

        return $state->withSeat($zero->withCards(ZoneKind::Field, array_values($field)));
    }
}
