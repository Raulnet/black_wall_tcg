<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

/** A behaviour name outside the closed list of this plugin — refused, never interpreted. */
final class CyberpunkUnknownBehaviour extends \InvalidArgumentException
{
    /** @param list<string> $known */
    public static function named(string $name, array $known): self
    {
        return new self(sprintf('Unknown CPU behaviour "%s": expected %s.', $name, implode(', ', $known)));
    }
}
