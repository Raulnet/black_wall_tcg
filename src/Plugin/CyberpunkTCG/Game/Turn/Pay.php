<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Request\Turn\Payment;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="payer"></a>
 * Pay — 11.11.1, cyberpunk E8/2.7, the gesture every cost of the turn shares (Call a Legend here, a card played by
 * fiche 2.8): spend as many cards as the cost, each paying 1 €$ (5.8.1.3, 5.7.2), taken from
 * [`Payment::payers()`](../Request/Turn/Payment.php#ordre) — the READY Eddies in the order of the Eddies area, then
 * the READY Legends that pay, left to right (a face-up Legend without a Sell Tag does not, 5.7.2.2, 3.12.2). The order
 * is the kit's (`pay()`, Eddies first), the rules naming none; the seat never chooses which card pays.
 *
 * **All or nothing** (11.1.2): the cards are counted BEFORE any is spent, and a cost not paid in full throws — the
 * offer refused it already (`Payment::shortfall()`), so reaching it is a defect, never a half-paid cost. A spent card
 * keeps its face: the card sold this turn pays face up (ADR 0689). `$except` is the Legend played to the field, which
 * does not pay for itself (fiche 1.5).
 */
final readonly class Pay
{
    public function __construct(private Payment $payment)
    {
    }

    /** @return array{0: SeatState, 1: list<string>} the seat with its payers spent, and their identities in order */
    public function spend(SeatState $seat, int $cost, ?string $except = null): array
    {
        $payers = array_slice($this->payment->payers($seat, $except), 0, $cost);
        if (count($payers) < $cost) {
            throw new \LogicException(sprintf(
                'Seat %d cannot pay %d €$ in full (11.1.2): the offer refuses that cost.',
                $seat->seat,
                $cost,
            ));
        }
        $spent = array_map(static fn (CardInstance $card): string => $card->id, $payers);
        foreach ([ZoneKind::Eddies, ZoneKind::Legends] as $zone) {
            $seat = $seat->withCards($zone, array_map(
                static fn (CardInstance $card): CardInstance => in_array($card->id, $spent, true)
                    ? $card->withReadiness(Readiness::Spent)
                    : $card,
                $seat->cards($zone),
            ));
        }

        return [$seat, $spent];
    }
}
