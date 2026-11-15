<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * One Set of a fetch (one-piece E1/4.1): its page READ ({@see CardListReading}, which may still report blocks), or
 * the reason it could not be had — exactly one of the two.
 */
final readonly class CardListSetHarvest
{
    private function __construct(
        public CardListSet $set,
        public ?CardListReading $reading,
        public ?string $error,
    ) {
    }

    public static function read(CardListSet $set, CardListReading $reading): self
    {
        return new self($set, $reading, null);
    }

    public static function failed(CardListSet $set, string $error): self
    {
        return new self($set, null, $error);
    }

    /** Fully read: the page was had, and every block of it is a printing. */
    public function isComplete(): bool
    {
        return $this->reading !== null && $this->reading->reports === [];
    }
}
