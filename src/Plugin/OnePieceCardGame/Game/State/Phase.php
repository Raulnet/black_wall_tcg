<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * The five phases of a turn, in the order of 6.1.1: Refresh, Draw, DON!!, Main, End.
 *
 * The setup (5.2) is not a phase: before the first turn starts (5.2.1.8) the state's phase is null.
 */
#[Draft]
enum Phase: string implements CitesRule
{
    case Refresh = 'refresh';
    case Draw = 'draw';
    case Don = 'don';
    case Main = 'main';
    case End = 'end';

    public function rule(): string
    {
        return match ($this) {
            self::Refresh => '6.2',
            self::Draw => '6.3',
            self::Don => '6.4',
            self::Main => '6.5',
            self::End => '6.6',
        };
    }
}
