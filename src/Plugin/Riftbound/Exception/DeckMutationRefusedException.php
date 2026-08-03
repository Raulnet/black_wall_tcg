<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Exception;

use RuntimeException;

/**
 * A deck mutation refused on a rule.
 *
 * **The rule number is required by the constructor**, and that is the whole point of the
 * class: a refusal a player cannot look up is a refusal they have to guess at, and the
 * checklist next to it cites its rules by number. The one refusal allowed to carry no
 * number is the one where the rulebook genuinely says nothing — the sideboard — and it is
 * not a refusal today.
 */
final class DeckMutationRefusedException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $rule,
        public readonly ?string $group = null,
    ) {
        parent::__construct($message);
    }
}
