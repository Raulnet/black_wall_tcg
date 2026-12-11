<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\Payment;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\Turn\Pay;

/**
 * <a id="pay"></a>
 * The verb `pay` — cyberpunk E8/2.21, 11.11.1, 2.7: « You may pay 2 €$. If you do, … », « you may pay 1 €$ to defeat
 * this Legend instead ». The controller of the effect (10.1.6) pays the amount as every cost of the game is paid —
 * [`Turn\Pay`](../../Turn/Pay.php#payer): its ready Eddies first, then its ready Legends that pay, each spent paying
 * 1 €$ —, **in full or not at all** (11.1.2): short of it, nothing is paid and the instruction did nothing, so « if you
 * do » does not hold (10.6.1). An optional payment is offered only when it can be paid in full (`EffectOffer`, 2.7,
 * 10.27). Each card spent is a `spend` event (« When … is spent », E8/2.18). Its binding lists the cards spent and the
 * amount paid.
 *
 * `insteadOf: event` is the replacement's (« … instead » replaces the action of the « would » event, not the payment):
 * read by `Effect\Replacement`, not here. Anything else beside the amount is named unread.
 */
final readonly class PayHandler implements VerbHandler
{
    public function verb(): string
    {
        return 'pay';
    }

    public function unread(Effect $node): ?string
    {
        $amount = $node->fields['amount'] ?? null;
        $value = \is_array($amount) ? ($amount['value'] ?? null) : null;
        if (!\is_array($amount) || !\is_int($value) || [] !== array_diff(array_keys($amount), ['value'])) {
            return 'pay: its amount';
        }

        return NodeForm::unread($node, ['amount']);
    }

    public function roles(Effect $node): array
    {
        return [];
    }

    public function resolve(Resolving $context, Effect $node, string $at): Resolved
    {
        $amount = (int) ($node->fields['amount']['value'] ?? 0);
        $seat = $context->effect()->controller;
        $payment = new Payment($context->cards);
        if (null !== $payment->shortfall($context->state->seat($seat), $amount, 'the payment')) {
            return new Resolved($context->state, null, ['paid' => 0]); // 11.1.2: in full or not at all
        }
        [$owner, $spent] = (new Pay($payment))->spend($context->state->seat($seat), $amount);
        $state = $context->state->withSeat($owner);
        $heard = $context->triggering?->spent($state, $spent);

        return new Resolved(
            $heard->state ?? $state,
            new Binding($at, $spent, amount: $amount),
            ['paid' => $amount, 'spent' => $spent, ...(null === $heard ? [] : ['pending' => $heard->count])],
            $heard->skipped ?? [],
        );
    }
}
