<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Effect\ProgramCost;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\Payment;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * <a id="les-cartes-payables"></a>
 * **An effect that plays a card paying its cost offers only the cards its player can pay for** — cyberpunk
 * E8/2.23.6, 11.7.1.1, 11.7.1.2, ADR 0707: the target of a `play` that is not « for free » keeps, among the
 * candidates the inner {@see Targets} serves, in their order, the cards whose cost — what every effect on it gives at
 * the time of the offer (11.11.2, [`ProgramCost`](../../Effect/ProgramCost.php#le-cout-d-un-program): its own cost
 * changes and « your next Program » of another card) — the effect's controller can pay now
 * ([`Payment`](../Turn/Payment.php#payable)); a card with a null cost cannot be paid (3.11.2.1). So no choice loses
 * the effect: with no card payable nothing is offered (10.7) and the effect plays nothing. Any other role and any
 * other instruction is served as the inner port serves it.
 */
final readonly class PayableTargets implements Targets
{
    private Payment $payment;

    public function __construct(
        private Targets $inner,
        private CharacteristicsReader $cards,
        private Abilities $abilities,
    ) {
        $this->payment = new Payment($cards);
    }

    public function candidates(GameState $state, Asked $asked, string $role): Candidates
    {
        $candidates = $this->inner->candidates($state, $asked, $role);
        $node = $asked->node;
        if ('target' !== $role || 'play' !== $node->verb || true === ($node->fields['free'] ?? null)) {
            return $candidates;
        }
        $seat = $asked->effect->controller;
        $payable = $this->payment->payable($state->seat($seat));
        $costs = new ProgramCost($this->abilities, null, $this->cards); // built only for such a play: it is rare
        $kept = array_values(array_filter(
            $candidates->designations,
            fn (string $id): bool => $this->cost($state, $seat, $costs, $id) <= $payable,
        ));

        return new Candidates($kept, $candidates->mayFailToFind);
    }

    /** The €$ the seat would pay for the card `$id` (11.11.2), `PHP_INT_MAX` for a null cost (3.11.2.1). */
    private function cost(GameState $state, int $seat, ProgramCost $costs, string $id): int
    {
        foreach ($state->seats as $one) {
            foreach ($one->allCards() as $card) {
                if ($card->id !== $id) {
                    continue;
                }
                $printed = $this->cards->characteristics($card->card)->cost;

                return null === $printed ? \PHP_INT_MAX : $costs->of($state, $seat, $card->card, $printed);
            }
        }

        throw new \LogicException(sprintf('%s is a candidate of no seat.', $id));
    }
}
