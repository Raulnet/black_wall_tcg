<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Event;

/**
 * A copy of a card whose line waits for an event — cyberpunk E8/2.18: the copy (`id`, `card`), the seat it reads the
 * event for (its controller in play, the seat whose area holds it elsewhere — « friendly », « you », « a Rival »),
 * and what « this » names there (`self`: the copy, or the card a Gear is equipped to when its line is borne by the
 * equipped card, 4.11.3, ADR 0558). `inPlay` says whether its triggers work where it stands (10.22.3 read for
 * triggers: the field, the Legends area face up, a Gear equipped there).
 */
final readonly class Listener
{
    public function __construct(
        public string $id,
        public string $card,
        public int $seat,
        public string $self,
        public bool $inPlay,
    ) {
    }
}
