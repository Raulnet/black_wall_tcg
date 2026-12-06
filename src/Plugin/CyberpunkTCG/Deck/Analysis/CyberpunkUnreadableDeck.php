<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis;

/**
 * A deck the analysis cannot read — cyberpunk E5/2.1, ADR 0585: no population without its 3 Legends and a main deck.
 * It carries its reason and the count that decided it; an illegal but readable deck never throws it.
 */
final class CyberpunkUnreadableDeck extends \DomainException
{
    public function __construct(public readonly CyberpunkUnreadableDeckReason $reason, public readonly int $count)
    {
        parent::__construct($reason->message($count));
    }
}
