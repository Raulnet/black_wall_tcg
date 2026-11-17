<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/** 4.4.1: a card of the Leader, Character, Stage or cost area is active (upright) or rested (sideways). */
#[Draft]
enum Orientation: string implements CitesRule
{
    case Active = 'active';
    case Rested = 'rested';

    public function rule(): string
    {
        return match ($this) {
            self::Active => '4.4.1.1',
            self::Rested => '4.4.1.2',
        };
    }
}
