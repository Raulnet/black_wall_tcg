<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\DeckHarvest;

/** A community deck that is not written, and every reason why. */
final class CyberpunkCommunityDeckRefused extends \RuntimeException
{
    /** @param non-empty-list<string> $reasons */
    public function __construct(public readonly array $reasons)
    {
        parent::__construct(implode(' ; ', $reasons));
    }
}
