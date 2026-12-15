<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Engine\Referee;
use App\Plugin\CyberpunkTCG\Game\State\Attack;
use App\Plugin\CyberpunkTCG\Game\State\AttackStep;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkCards;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkOfferPrices;
use App\Plugin\CyberpunkTCG\Service\GameSetup\CyberpunkSeatMask;
use PHPUnit\Framework\TestCase;

/**
 * The price of an optional effect — cyberpunk E9/5.31, lines 6.6 and 6.7 of the board kit: `apply_effect` of an
 * optional « you may pay N €$ » serves N as its `cost` (2.7, [the price of an
 * offer](../../../../../src/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkOfferPrices.php#le-prix)), `decline_effect`
 * none. Jackie Welles, Mama's Favorite (« If a friendly Unit would be defeated, you may pay 1 €$ to defeat this Legend
 * instead », 10.26) asked when `s1-x` loses its fight, the request read by the pure engine, without a base.
 */
final class CyberpunkOptionalCostTest extends TestCase
{
    private const string BIG = 'rockn-rockerboy';

    private const string SMALL = 'emergency-atlus';

    public function test_an_optional_pay_serves_its_amount_on_apply_and_nothing_on_decline(): void
    {
        $cards = new CyberpunkCards();
        $abilities = $cards->abilities();
        $state = self::jackie();
        $referee = Referee::for($state, null, $cards->reader(), $abilities);
        $settled = $referee->settle($state)->state;
        $offer = $referee->offer($settled);
        self::assertNotNull($offer);
        self::assertSame('optional_effect', $offer->request->kind->value);

        $prices = new CyberpunkOfferPrices($cards->reader(), $abilities);
        $actions = CyberpunkSeatMask::actions($offer, $settled, 1, $abilities, $prices);

        self::assertSame(
            ['apply_effect' => 1, 'decline_effect' => null],
            array_column($actions, 'cost', 'kind'),
            '2.7: the €$ paid when applied, none when declined',
        );
    }

    /** `s0-a` (power 8) fights `s1-x` (power 4), Jackie Welles face up in seat 1's Legends area, one ready Eddie. */
    private static function jackie(): GameState
    {
        $deck = static fn (int $seat): array => array_map(
            static fn (int $i): CardInstance => new CardInstance(sprintf('s%d-d%d', $seat, $i), self::SMALL, $seat),
            range(1, 5),
        );
        $seats = [
            (new SeatState(0))->withCards(ZoneKind::Field, [self::unit('s0-a', self::BIG, 0)])
                ->withCards(ZoneKind::Deck, $deck(0)),
            (new SeatState(1))->withCards(ZoneKind::Field, [self::unit('s1-x', self::SMALL, 1)])
                ->withCards(ZoneKind::Deck, $deck(1))
                ->withCards(ZoneKind::Legends, [new CardInstance('s1-j', 'jackie-welles-mama-s-favorite', 1, true, null)])
                ->withCards(ZoneKind::Eddies, [new CardInstance('s1-e1', self::SMALL, 1, false, Readiness::Ready)]),
        ];

        return (new GameState(7, $seats))->withFirstPlayer(0)->withTurn(3, 0, Phase::Main)
            ->withAttack(new Attack('s0-a', 's1-x', AttackStep::Fight));
    }

    private static function unit(string $id, string $card, int $seat): CardInstance
    {
        return new CardInstance($id, $card, $seat, true, Readiness::Ready);
    }
}
