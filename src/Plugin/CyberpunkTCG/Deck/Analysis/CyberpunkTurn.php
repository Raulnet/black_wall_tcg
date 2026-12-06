<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Analysis;

/**
 * What one turn of the measured seat gives, without reading any deck — cyberpunk E5/2.2, built by
 * {@see CyberpunkTurnModel}.
 *
 * `$turn` is a turn of the measured seat (its 1st, its 2nd…), never a turn of the game. `$legends` is the €$ the
 * Legends area pays (5.7.2), `$eddies` the €$ of the Eddies sold under the one-sale-per-turn assumption (ADR 0580);
 * their sum is the CEILING, which overestimates a deck that plays its Sell Tag cards rather than selling them.
 */
final readonly class CyberpunkTurn
{
    public function __construct(
        public CyberpunkSeat $seat,
        public int $turn,
        public int $cardsSeen,
        public int $legends,
        public int $eddies,
    ) {
    }

    /** The €$ available this turn under the one-sale-per-turn assumption (ADR 0580): Legends plus Eddies. */
    public function ceiling(): int
    {
        return $this->legends + $this->eddies;
    }
}
