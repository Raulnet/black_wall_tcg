<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Policy;

/** A behaviour name outside the closed list of this plugin — refused, never interpreted. */
final class UnknownCpuBehaviour extends \InvalidArgumentException
{
    /** @param list<string> $known */
    public static function named(string $name, array $known): self
    {
        return new self(sprintf('Unknown CPU behaviour "%s": expected %s.', $name, implode(', ', $known)));
    }
}
