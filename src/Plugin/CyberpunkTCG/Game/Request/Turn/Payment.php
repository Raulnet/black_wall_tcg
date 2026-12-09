<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Turn;

use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Request\ActionVerdict;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * What a seat can pay — cyberpunk E8/1.5, read to offer only what is paid in full (11.1.2).
 *
 * <a id="payable"></a>
 * **The €$ payable** are the cards that can be spent for 1 €$ each (11.11.1): every READY card of the Eddies area,
 * whatever its face — the card sold this turn pays from the turn of its sale (5.8.1.1, 5.8.1.3, ADR 0689) —, and every
 * READY Legend of the Legends area, face down, or face up with a Sell Tag (5.7.2, 5.7.2.2, 3.12.2). An equipped Gear is
 * neither: it has no orientation of its own.
 *
 * <a id="automatique"></a>
 * **Paying is not a choice of the seat**: `cp-anim-kit.html` pays by itself (B4, B9, `pay()`), Eddies first, then
 * Legends — a reading of the kit, the rules naming no order. So the offer counts, it never asks which card pays; the
 * step that pays ([`Turn\Pay`](../../Turn/Pay.php), fiche 2.7) spends them in [that order](#ordre).
 *
 * **A Legend played to the field does not pay for itself** (`$except`): the kit leaves it out of its own payment
 * (B13, `pay(6, 'p1', royce)`), and it leaves the Legends area as it is played (4.5.1).
 */
final readonly class Payment
{
    public function __construct(private CharacteristicsReader $cards)
    {
    }

    public function payable(SeatState $seat, ?string $except = null): int
    {
        return count($this->payers($seat, $except));
    }

    /**
     * <a id="ordre"></a>
     * The cards that pay, in the order they are spent (fiche E8/2.7, `Turn\Pay`): the ready Eddies in the order of
     * the Eddies area, then the ready Legends that pay, left to right (7.7.4) — the kit's `pay()`, Eddies first.
     *
     * @return list<CardInstance>
     */
    public function payers(SeatState $seat, ?string $except = null): array
    {
        $eddies = array_filter(
            $seat->cards(ZoneKind::Eddies),
            static fn (CardInstance $card): bool => Readiness::Ready === $card->readiness,
        );
        $legends = array_filter(
            $seat->cards(ZoneKind::Legends),
            fn (CardInstance $card): bool => Readiness::Ready === $card->readiness && $card->id !== $except
                && (!$card->faceUp || $this->cards->characteristics($card->card)->sellTag),
        );

        return [...array_values($eddies), ...array_values($legends)];
    }

    /** 11.1.2: null when `$seat` pays `$cost` in full, else the refusal with what is missing (kit B9). */
    public function shortfall(SeatState $seat, int $cost, string $what, ?string $except = null): ?ActionVerdict
    {
        $payable = $this->payable($seat, $except);
        if ($payable >= $cost) {
            return null;
        }

        return ActionVerdict::refuse('11.1.2', sprintf(
            'Missing %d €$: %s costs %d, seat %d has %d €$ payable. A cost is paid in full.',
            $cost - $payable,
            $what,
            $cost,
            $seat->seat,
            $payable,
        ));
    }
}
