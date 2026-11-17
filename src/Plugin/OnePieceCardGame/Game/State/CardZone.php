<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * One of the seven zones of a seat that hold cards of the deck and the Leader, as an ordered list.
 *
 * <a id="l-ordre-d-une-zone"></a>
 * **Index 0 is the TOP.** The top of the deck is the next card drawn, the top of the Life the card that moves first
 * (3.10.2), the top of the trash the last card placed (3.5.2). A zone whose order means nothing (`ZoneKind::isOrdered`)
 * keeps one anyway, so that serialising a state twice gives the same bytes.
 *
 * The capacity of a zone (3.6.1, 3.7.6, 3.8.5) is not refused here but reported by `GameStateInvariants`: a rule that
 * makes a sixth Character arrive must first ask for a discard (3.7.6.1), and the verifier is what tells it did.
 */
#[Draft]
final readonly class CardZone
{
    /** @param list<CardInstance> $cards top first */
    public function __construct(
        public ZoneKind $kind,
        public array $cards = [],
    ) {
        if ($kind->holdsDon()) {
            throw new \InvalidArgumentException(sprintf(
                'Zone "%s" holds DON!! cards (%s), which the state keeps as DonCard.',
                $kind->value,
                $kind->rule(),
            ));
        }
    }

    /** @param list<CardInstance> $cards top first */
    public function with(array $cards): self
    {
        return new self($this->kind, $cards);
    }

    public function count(): int
    {
        return count($this->cards);
    }

    /** @return list<string> */
    public function ids(): array
    {
        return array_map(static fn (CardInstance $card): string => $card->id, $this->cards);
    }

    /** @return list<array<string, int|string|bool>> */
    public function toArray(): array
    {
        return array_map(static fn (CardInstance $card): array => $card->toArray(), $this->cards);
    }

    /** @param list<array<mixed>> $cards */
    public static function fromArray(ZoneKind $kind, array $cards): self
    {
        return new self($kind, array_map(CardInstance::fromArray(...), $cards));
    }
}
