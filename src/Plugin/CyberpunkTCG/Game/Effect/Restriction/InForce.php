<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Restriction;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;

/**
 * One prohibition, restriction, permission or obligation in force now — cyberpunk E8/2.23.2, what
 * {@see Restrictions::inForce()} reads, persistent (10.22) or with a duration (10.23) alike:
 *
 * - `$node` — the instruction (`attack`, `ready`, `defeat`, `steal`) and its modality (`can`, `cannot`, `only`,
 *   `must`), read from the CardAst, never copied;
 * - `$controller`, `$card` — the seat that controls it and the printed card it comes from;
 * - `$self` — for a persistent line, the card « this » is (its holder for a Gear's inherited line), `null` otherwise;
 * - `$cards` — for an effect with a duration, the pieces it was given to (by identity), `null` for a persistent line;
 *   an empty list is a class (« rival Units »), read at each reading.
 */
final readonly class InForce
{
    /** @param list<string>|null $cards */
    public function __construct(
        public Effect $node,
        public int $controller,
        public string $card,
        public ?string $self,
        public ?array $cards,
    ) {
    }

    public function lasting(): bool
    {
        return null !== $this->cards;
    }
}
