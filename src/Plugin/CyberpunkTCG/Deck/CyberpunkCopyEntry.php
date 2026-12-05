<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck;

/**
 * One line of a deck as {@see CyberpunkCopyLimit} counts it — cyberpunk E4/2.3: a section, a card's name and
 * subtitle, a quantity. No card number and no printing: rule 7.3.3 counts copies « *even if they have different card
 * numbers* », so two printings of a card are two entries with the same name and subtitle, counted together.
 */
final readonly class CyberpunkCopyEntry
{
    public function __construct(
        public CyberpunkDeckSection $section,
        public string $name,
        public ?string $subtitle,
        public int $quantity,
    ) {
    }

    /** `Name: Subtitle` — the identity rule 7.3.3 counts by (3.10.2: a subtitle makes a different card). */
    public function displayName(): string
    {
        return null === $this->subtitle ? $this->name : $this->name.': '.$this->subtitle;
    }
}
