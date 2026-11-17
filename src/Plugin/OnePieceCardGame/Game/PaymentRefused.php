<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game;

/**
 * A gesture of the payment buffer the recorded state does not allow — with its reason, and the rule that refuses it
 * when one does. `rule` is null for a gesture that breaks the buffer's own protocol rather than a rule of the game
 * (engaging when no payment is in progress, opening a second one).
 */
#[Draft]
final class PaymentRefused extends \DomainException
{
    public function __construct(
        public readonly string $reason,
        public readonly ?string $rule = null,
    ) {
        parent::__construct(null === $rule ? $reason : sprintf('%s (%s)', $reason, $rule));
    }
}
