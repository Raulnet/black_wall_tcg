<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/** The five steps of a battle (7.1), from the Attack step (7.1.1) to the End of the battle (7.1.5). */
#[Draft]
enum BattleStep: string implements CitesRule
{
    case Attack = 'attack';
    case Block = 'block';
    case Counter = 'counter';
    case Damage = 'damage';
    case End = 'end';

    public function rule(): string
    {
        return match ($this) {
            self::Attack => '7.1.1',
            self::Block => '7.1.2',
            self::Counter => '7.1.3',
            self::Damage => '7.1.4',
            self::End => '7.1.5',
        };
    }
}
