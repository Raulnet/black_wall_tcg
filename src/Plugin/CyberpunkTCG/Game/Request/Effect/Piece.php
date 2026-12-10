<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Effect;

use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\DieIdentity;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * One piece a target may designate, where it lies — cyberpunk E8/1.8: a card or a die, the seat whose area holds it
 * and that area. Its designation is a card's identity or a die's `s0-d6` (`Designation::die()`).
 */
final readonly class Piece
{
    public function __construct(
        public int $seat,
        public ZoneKind $zone,
        public ?CardInstance $card = null,
        public ?GigDie $die = null,
    ) {
        if ((null === $card) === (null === $die)) {
            throw new \InvalidArgumentException('A piece is a card or a die.');
        }
    }

    public function designation(): string
    {
        if (null !== $this->card) {
            return $this->card->id;
        }
        $die = $this->die ?? throw new \LogicException('A piece is a card or a die.');

        return Designation::die(new DieIdentity($die->owner, $die->shape));
    }
}
