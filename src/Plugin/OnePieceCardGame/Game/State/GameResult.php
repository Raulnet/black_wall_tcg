<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * The three ends of a game (1.2, ADR 0295), never confused: a VICTORY — one seat wins, the other loses (1.2.1); a
 * DOUBLE DEFEAT — both seats meet a defeat condition at the same rule processing and both lose (9.2.1, « ces joueurs
 * perdent la partie »), each with its own cause; a DRAW — the « match nul » of an infinite loop nobody can stop
 * (11.1.1.1), the only one the rulebook names. A double defeat is not a draw: in a tournament a win is worth 2 points,
 * a loss 0 and a draw 1 each — here each seat has 0.
 */
#[Draft]
enum GameResult: string implements CitesRule
{
    case Victory = 'victory';
    case DoubleDefeat = 'double_defeat';
    case Draw = 'draw';

    public function rule(): string
    {
        return match ($this) {
            self::Victory => '1.2.1',
            self::DoubleDefeat => '9.2.1',
            self::Draw => '11.1.1.1',
        };
    }
}
