<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Interaction\Graph;

/**
 * A card of the deck in its interaction graph — cyberpunk E5/2.10: one node per CARD, whatever its printings and
 * whatever the keys it touches; `$section` is `legends` or `main` (the sideboard is never in the graph, ADR 0592).
 */
final readonly class CyberpunkGraphCardNode
{
    public function __construct(
        public string $cardId,
        public string $name,
        public string $section,
        public string $type,
        public int $copies,
    ) {
    }

    public function id(): string
    {
        return 'card:'.$this->cardId;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id(),
            'kind' => 'card',
            'card_id' => $this->cardId,
            'name' => $this->name,
            'section' => $this->section,
            'type' => $this->type,
            'copies' => $this->copies,
        ];
    }
}
