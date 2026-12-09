<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Card;

/**
 * What the offer of a turn reads of a card — cyberpunk E8/1.5, served by a {@see CharacteristicsReader}.
 *
 * - `$type` — its printed type (4.1);
 * - `$cost` — its cost value (3.11.1), **`null` for the null cost ( – ) of a Legend** (3.11.2): a null cost is not 0,
 *   it cannot be paid (3.11.2.1) and a Legend that carries one cannot be played to the field (4.5.3);
 * - `$sellTag` — whether it prints a Sell Tag (3.12): a card of the hand sells only with one (3.12.1, 8.11), and a
 *   face-up Legend pays 1 €$ only with one (3.12.2, 5.7.2.2).
 *
 * Nothing else: the power (3.17) and the effect text enter with the rules that read them (fiche 2.5).
 */
final readonly class Characteristics
{
    public function __construct(
        public CardType $type,
        public ?int $cost,
        public bool $sellTag,
    ) {
        if (null !== $cost && $cost < 0) {
            throw new \InvalidArgumentException(sprintf('A cost value is not negative, not %d.', $cost));
        }
    }
}
