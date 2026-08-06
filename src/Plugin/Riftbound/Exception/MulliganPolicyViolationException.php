<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Exception;

use RuntimeException;

/**
 * A Mulligan policy that broke its contract — refused on the rule it did not meet.
 *
 * Distinct from `GameSetupFailedException`, which is about a **deck** that cannot be put into
 * play. Here the deck is fine and the *decision* is not: a policy set aside three cards, named
 * a card twice, or returned an index no hand has. The two failures are fixed in different
 * places, so they are not the same exception.
 *
 * The rule number is required for the same reason it is there: a policy is the piece of this
 * design meant to be replaced often, and "your policy is wrong" is useless to whoever writes
 * the next one unless it says which rule it broke.
 */
final class MulliganPolicyViolationException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $rule,
        public readonly ?string $policyName = null,
    ) {
        parent::__construct($message);
    }
}
