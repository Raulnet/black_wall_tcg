<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Cost;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactApplier;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\StateResolution;

/**
 * 6.5.4, 8.1.3.2 — the fact `activate_effect`: the card (`Fact::$cards`), the effect (`Fact::$option`, its artefact
 * id) and its cost PAID (`Fact::$payment`, ADR 0224: the activation with its cost, one fact).
 *
 * <a id="activer"></a>
 * In this order: the effect must be one the seat may activate now (`ActivatedEffects`, else refused, 6.5.4.1); its
 * cost is paid as the payment says (`CostApplier`, 8.3.1.1, refused when it does not pay in full, 8.3.1.3); a
 * `[Une fois par tour]` effect is remembered (10.2.13.3); the effect joins the queue with the window `activate_main`
 * (8.6), where the executor resolves it at the next step — the card may no longer be on the field, its cost having
 * trashed it: an activated effect is not an automatic one, 8.1.3.1.3 does not apply.
 */
#[Draft]
final readonly class ActivationApplier implements FactApplier
{
    public function __construct(
        private ActivatedEffects $effects,
        private CostApplier $costs,
    ) {
    }

    public function kinds(): array
    {
        return [FactKind::ActivateEffect];
    }

    public function apply(GameState $state, Fact $fact): GameState
    {
        $seat = $fact->seat;
        $pending = $state->pending;
        if (null === $pending || RequestKind::Main !== $pending->kind || $seat !== $pending->seat) {
            throw new \DomainException(sprintf('Seat %d is not asked the `main` request (6.5.2).', $seat));
        }
        $cardId = 1 === count($fact->cards) ? $fact->cards[0] : '';
        $effect = $this->effects->find($state, $seat, $cardId, (string) $fact->option)
            ?? throw new \DomainException(sprintf(
                'Seat %d cannot activate effect %s of [%s] now (6.5.4.1).',
                $seat,
                $fact->option ?? '?',
                implode(', ', $fact->cards),
            ));
        $number = $state->seat($seat)->cardsById()[$cardId]->cardNumber;
        $cost = $effect->node->node('cost');
        $parts = null === $cost ? [] : CostReading::parts($cost);
        if (!is_array($parts)) {
            throw new \LogicException('An activable effect has a cost this engine pays.');
        }
        $state = OncePerTurn::activated($state, $cardId, $effect->node); // 10.2.13.5: activated, THEN its cost paid
        $queued = new QueuedEffect($seat, $cardId, $number, $effect->id(), CostReading::ACTIVATE_MAIN);
        if (CostApplier::knocksOut($parts)) { // CostApplier#apres: the effect before what the K.O. opens
            $state = StateResolution::replaced($state, $state->resolution->queued($queued));

            return $this->costs->pay($state, $seat, $cardId, $parts, $fact->payment)->withPending(null);
        }
        $state = $this->costs->pay($state, $seat, $cardId, $parts, $fact->payment); // a cost that moves it: 10.2.13.4

        return StateResolution::replaced($state, $state->resolution->queued($queued))->withPending(null);
    }
}
