<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Played;

use App\Plugin\CyberpunkTCG\Deck\CyberpunkColor;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkDeckSection;
use App\Plugin\CyberpunkTCG\Deck\CyberpunkRam;

/**
 * What a deck list read for a game needs of a printed card, without a database — cyberpunk E8/2.2.
 *
 * - `$slug` is **the key of the card** in the corpus, the one a state names: a card, never
 *   a printing (ADR 0563 — 7.3.3 counts copies « *even if they have different card numbers* »). It is also the name of
 *   the card's CardAst artifact.
 * - `$name` and `$subtitle` are the two halves of its displayed name (3.9, 3.10): 7.3.1 compares Legends by NAME
 *   (3.9.4), 7.3.3 counts copies by name AND subtitle (3.10.2).
 * - `$type` is the card type as the corpus writes it (`Legend`, `Unit`, `Gear`, `Program`): 7.3 sorts a deck by it.
 * - `$color` and `$ram` are its RAM value (3.20.1, 3.20.1.2: the RAM's colour is the card's), read by 7.3.4 — `null`
 *   RAM for a card that prints none, which is not a RAM of 0.
 * - `$sellTag` is whether it prints a Sell Tag (3.12.1). 7.3 does not read it: the opening hand of a playbook does.
 *
 * No cost, no power, no text: 7.3 reads none of them.
 */
final readonly class PrintedCard
{
    public function __construct(
        public string $slug,
        public string $name,
        public ?string $subtitle,
        public string $type,
        public ?CyberpunkColor $color,
        public ?int $ram,
        public bool $sellTag = false,
    ) {
    }

    /** `Name: Subtitle`, or `Name` — the line of a deck list, the corpus's `display_name`, unique per card. */
    public function displayName(): string
    {
        return null === $this->subtitle ? $this->name : $this->name . ': ' . $this->subtitle;
    }

    /** 7.3: « 3 Legend cards and a "main deck" of 40-50 non-Legend cards » — the type sorts the two parts. */
    public function isLegend(): bool
    {
        return CyberpunkDeckSection::LEGEND_TYPE === $this->type;
    }

    /** 3.20.1: a number and a colour; `null` when the card prints no RAM or has no colour. */
    public function ram(): ?CyberpunkRam
    {
        return null === $this->color || null === $this->ram ? null : new CyberpunkRam($this->color, $this->ram);
    }
}
