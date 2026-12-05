<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck;

/**
 * One card line of a deck list, read — cyberpunk E4/2.1: `quantity Name: Subtitle`, or `quantity Name` when the card
 * has no subtitle.
 *
 * The name and the subtitle are kept as printed (trimmed, case untouched): resolving them to a card is the importer's
 * job (E4/3.2). `$heading` is the printed heading word in its canonical spelling (`Units`), `$section` the section it
 * opens — the three main-deck headings are a presentation, all `main` ({@see CyberpunkDeckSection::headings()}).
 */
final readonly class CyberpunkDeckListLine
{
    public function __construct(
        public int $lineNumber,
        public CyberpunkDeckSection $section,
        public string $heading,
        public int $quantity,
        public string $name,
        public ?string $subtitle,
    ) {
    }

    /** The displayed name of the card, `Name: Subtitle` — the corpus's `display_name`, unique per card. */
    public function displayName(): string
    {
        return null === $this->subtitle ? $this->name : $this->name.': '.$this->subtitle;
    }
}
