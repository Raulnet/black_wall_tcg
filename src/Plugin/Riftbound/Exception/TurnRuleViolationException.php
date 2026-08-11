<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Exception;

use RuntimeException;

/**
 * A turn structure rule that was asked to be broken — refused on the rule that forbids it.
 *
 * The turn engine's counterpart to `MulliganPolicyViolationException`, and the split is the same
 * one: that exception is a **decision** that broke its contract, this one is an **order** that
 * broke the turn's. Performing the Channel Phase's task while the game sits in its Draw Phase,
 * or passing a Main Phase for a seat that is not the Turn Player, are both this.
 *
 * It carries a rule number for the reason every refusal in this project does: the caller is a
 * service that has to turn it into a `422` naming the rule, and a refusal that cannot say which
 * rule refused is indistinguishable from a bug.
 */
final class TurnRuleViolationException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $rule,
    ) {
        parent::__construct($message);
    }
}
