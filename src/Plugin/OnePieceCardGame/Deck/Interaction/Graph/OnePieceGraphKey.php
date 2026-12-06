<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Interaction\Graph;

/**
 * A key node of a deck's graph — one-piece E8/2.3: a composed key (ADR 0612) on one side, what feeds it and the cards
 * that ask for it. Never card against card: provider → key → demander.
 *
 * `$label` is the form's English screen label, its `{value}` filled; `$mark` the mark of an unsided key, « Your
 * opponent can also fill it » (ADR 0616); the family `opponent` is « Against the opponent » (ADR 0615).
 */
final readonly class OnePieceGraphKey
{
    /**
     * @param list<OnePieceGraphEdge> $providers rules first, then cards by number
     * @param list<OnePieceGraphEdge> $demanders by number
     */
    public function __construct(
        public string $key,
        public string $form,
        public string $family,
        public string $side,
        public string $label,
        public ?string $mark,
        public array $providers,
        public array $demanders,
    ) {
    }

    /** The node's identifier: the composed key and its side. */
    public function id(): string
    {
        return $this->key . '@' . $this->side;
    }

    /** @return list<string> the card numbers that provide the key, rules left out */
    public function providerCards(): array
    {
        $cards = array_filter(
            $this->providers,
            static fn (OnePieceGraphEdge $e): bool => OnePieceGraphEdge::RULE !== $e->by,
        );

        return array_values(array_map(static fn (OnePieceGraphEdge $e): string => $e->node, $cards));
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        return ['id' => $this->id(), 'key' => $this->key, 'form' => $this->form, 'family' => $this->family,
            'side' => $this->side, 'label' => $this->label, 'mark' => $this->mark,
            'providers' => array_map(static fn (OnePieceGraphEdge $e): array => $e->payload(), $this->providers),
            'demanders' => array_map(static fn (OnePieceGraphEdge $e): array => $e->payload(), $this->demanders)];
    }
}
