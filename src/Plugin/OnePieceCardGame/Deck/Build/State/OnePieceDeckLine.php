<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build\State;

use App\Plugin\OnePieceCardGame\Deck\Build\OnePieceBuildEntry;
use App\Plugin\OnePieceCardGame\Deck\Legality\DeckConstructionOverride;

/**
 * One line of the deck panel — one-piece E2/3.5: a CARD NUMBER of the deck, its printings added together.
 *
 * **Its card is a catalogue entry** ({@see OnePieceBuildEntry}, E2/3.3): `toArray()` starts with the very keys of
 * `OnePieceBuildEntry::toArray()`, so the screen renders a vignette and a line with the same code, and adds what only
 * a deck knows — the quantity, the checks the number fails, the printed sentence of the tracked list. One difference
 * of reading, never of shape: on a line `printings` counts the `deck_card` rows the number is made of (« 2 printings »
 * beside `5 / 4`, design spec §6), where the catalogue counts the printings of the corpus.
 */
final readonly class OnePieceDeckLine
{
    /**
     * @param list<string> $failingSubjects the `subject` of each `FAIL` check accusing this number, in checklist order
     */
    public function __construct(
        public OnePieceBuildEntry $entry,
        public int $quantity,
        public array $failingSubjects,
        public ?DeckConstructionOverride $override,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            ...$this->entry->toArray(),
            'quantity' => $this->quantity,
            'failing' => $this->failingSubjects !== [],
            'failingSubjects' => $this->failingSubjects,
            'override' => $this->override === null ? null : [
                'printed' => $this->override->printed,
                'rule' => $this->override->rule,
                'kind' => $this->override->kind,
            ],
        ];
    }
}
