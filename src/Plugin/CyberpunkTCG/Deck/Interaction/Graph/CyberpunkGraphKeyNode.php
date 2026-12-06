<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Interaction\Graph;

/**
 * A key of the deck's interaction graph — cyberpunk E5/2.10: what sits between the cards, never a card itself.
 *
 * It carries the number of cards and of copies on each side — the providing cards (by their text or a printed
 * characteristic) and the demanding cards — and the rules that feed it, so that a screen can fold a crowded key
 * without counting anything itself. `$rival` marks the family « against the rival », which has no provider
 * (ADR 0601); `$unfed` a demand of the deck that nothing in the list, and no rule, provides.
 */
final readonly class CyberpunkGraphKeyNode
{
    /** @param list<string> $rules the numbers of the rules that feed it */
    public function __construct(
        public string $key,
        public string $family,
        public string $label,
        public bool $rival,
        public int $providerCards,
        public int $providerCopies,
        public int $demanderCards,
        public int $demanderCopies,
        public array $rules,
    ) {
    }

    public function id(): string
    {
        return 'key:'.$this->key;
    }

    public function unfed(): bool
    {
        return !$this->rival && 0 === $this->providerCards && [] === $this->rules;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id(),
            'kind' => 'key',
            'key' => $this->key,
            'family' => $this->family,
            'label' => $this->label,
            'rival' => $this->rival,
            'unfed' => $this->unfed(),
            'providers' => ['cards' => $this->providerCards, 'copies' => $this->providerCopies],
            'demanders' => ['cards' => $this->demanderCards, 'copies' => $this->demanderCopies],
            'rules' => $this->rules,
        ];
    }
}
