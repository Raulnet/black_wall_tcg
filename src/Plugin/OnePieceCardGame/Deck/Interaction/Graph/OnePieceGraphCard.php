<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Interaction\Graph;

/**
 * A card node of a deck's graph — one-piece E8/2.3: one per card NUMBER (ADR 0206), with its copies in the deck (the
 * Leader counts 1), its English name and its category.
 */
final readonly class OnePieceGraphCard
{
    public function __construct(
        public string $number,
        public ?string $name,
        public ?string $category,
        public int $copies,
        public bool $leader,
    ) {
    }

    /** @return array{number: string, name: ?string, category: ?string, copies: int, leader: bool} */
    public function payload(): array
    {
        return ['number' => $this->number, 'name' => $this->name, 'category' => $this->category,
            'copies' => $this->copies, 'leader' => $this->leader];
    }
}
