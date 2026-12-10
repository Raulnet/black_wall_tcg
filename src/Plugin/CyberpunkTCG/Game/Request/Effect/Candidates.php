<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Effect;

/**
 * The pieces a target may designate — cyberpunk E8/1.8, served by a {@see Targets}: their designations in the order
 * written (a card by its identity, a die `s0-d6`), and whether choosing among them reads information that is not
 * public — a hidden area (5.3.2.1) and a criterion (a type, a filter, a state): then the seat may fail to find
 * (5.3.2.4.1, 11.17.4.1).
 */
final readonly class Candidates
{
    /** @param list<string> $designations */
    public function __construct(public array $designations, public bool $mayFailToFind = false)
    {
    }
}
