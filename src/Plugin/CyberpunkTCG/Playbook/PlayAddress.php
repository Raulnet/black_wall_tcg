<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;

/**
 * What names a play in an address (cyberpunk E17/4.2, `document/playbook/README.md#adresse`): the first twelve
 * characters of the SHA-256 of its cards and its links as one text ({@see ComboLinks::name()}). Computed, never
 * stored: it depends on nothing but what names the play, so it survives a derivation, and it needs no escaping.
 */
final class PlayAddress
{
    private const int LENGTH = 12;

    /** @param array<string, mixed> $play its cards and its links, in the order of the library */
    public static function of(array $play): string
    {
        return substr(hash('sha256', ComboLinks::name($play)), 0, self::LENGTH);
    }
}
