<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Build;

/**
 * A write to a Cyberpunk deck that {@see CyberpunkDeckMutator} refused — cyberpunk E4/3.4. It carries its reason as a
 * closed code ({@see CyberpunkDeckMutationRefusal}) and, when the refusal is about a card, the card id it was asked
 * for. Nothing has been written when it is thrown.
 */
final class CyberpunkDeckMutationRefused extends \DomainException
{
    public function __construct(
        public readonly CyberpunkDeckMutationRefusal $reason,
        string $message,
        public readonly ?int $cardId = null,
    ) {
        parent::__construct($message);
    }

    /** The rule the refusal cites, when it is a rule's. */
    public function rule(): ?string
    {
        return $this->reason->rule();
    }
}
