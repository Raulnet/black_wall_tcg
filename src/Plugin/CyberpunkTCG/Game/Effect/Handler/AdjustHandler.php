<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\Event\Occurrence;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\Adjustment;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;

/**
 * <a id="ajuster"></a>
 * The verbs `adjust`, `increase` and `decrease` — cyberpunk E8/2.16, 6.4: « Adjust a Gig by up to 1 » (Dexter
 * DeShawn: One Last Chance), « Increase a Gig by up to 4 » (Industrial Assembly), « increase it by up to 5 » (V: Roamer
 * of the Badlands). The die is chosen first (`choose_targets`, 10.32), or is the one its antecedent's binding names
 * (`ref`); then the number (`choose_number`, [bounded by the die's faces](../../Request/Effect/Adjustment.php#l-ajustement)).
 *
 * **The die keeps its place and its owner**; only its top face changes (6.3). A change of 0 (« up to » answered 0,
 * FAQ A25, A82) or one that would leave the faces (6.3.3 — never offered, a printed fixed amount alone could) does
 * nothing: 6.4.3, « the effect fails » — no binding, so an « if you do » after it is passed over. A die no longer in
 * a Gig area (stolen, swapped, it stays one; returned to the fixer area, never today) is no Gig: nothing (5.10.4).
 *
 * What it does not read: a target that is neither one Gig chosen (`a`, a span) nor a `ref`; an amount that is not a
 * number (`value`, `upTo`).
 */
final readonly class AdjustHandler implements VerbHandler
{
    public function __construct(private string $verb)
    {
        if (!\in_array($verb, Adjustment::VERBS, true)) {
            throw new \InvalidArgumentException(sprintf('« %s » adjusts no Gig (6.4).', $verb));
        }
    }

    public function verb(): string
    {
        return $this->verb;
    }

    public function unread(Effect $node): ?string
    {
        $amount = $node->fields['amount'] ?? null;
        if (!\is_array($amount) || !\is_int($amount['value'] ?? null)
            || [] !== array_diff(array_keys($amount), ['value', 'upTo'])) {
            return sprintf('%s: its amount', $this->verb);
        }

        return GigTarget::unread($node, 'target') ?? NodeForm::unread($node, ['target', 'amount']);
    }

    public function roles(Effect $node): array
    {
        return NodeForm::chosen($node);
    }

    public function resolve(Resolving $context, Effect $node, string $at): Resolved
    {
        $located = GigTarget::die($context, $node, $at, 'target');
        $bound = $context->bound($at . '.amount');
        $amount = $bound->amount ?? (int) ($node->fields['amount']['value'] ?? 0);
        $delta = Adjustment::delta($this->verb, $amount, $bound?->option);
        if (null === $located) {
            return new Resolved($context->state, null);
        }
        [$seat, $die] = $located;
        $value = $die->value + $delta;
        if (0 === $delta || !$die->shape->allows($value)) {
            return new Resolved($context->state, null); // 6.4.3, 6.3.3: the effect fails
        }

        $state = GigMoves::valued($context->state, $seat, $die, $value);
        $dice = [['die' => GigMoves::identity($die), 'value' => $value, 'seat' => $seat]]; // 6.4.1, 6.4.2: an adjust
        $event = new Occurrence('adjust', $context->effect()->controller, dice: $dice);
        $heard = $context->triggering?->heard($state, $event);

        return new Resolved(
            $heard->state ?? $state,
            new Binding($at, dice: [GigMoves::identity($die)]),
            [
                'gigs' => [GigMoves::seen($die, $seat, $seat, $value)],
                ...(null === $heard ? [] : ['pending' => $heard->count]),
            ],
            $heard->skipped ?? [],
        );
    }
}
