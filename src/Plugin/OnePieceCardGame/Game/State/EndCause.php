<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * Why a game ended (1.2).
 *
 * The two defeat conditions read at rule processing (9.2.1.1, 9.2.1.2), conceding (1.2.3), a card effect that makes a
 * player win or lose (1.2.5), and the draw of an infinite loop nobody can stop (11.1.1.1) — the only end without a
 * winner the rulebook names.
 */
#[Draft]
enum EndCause: string implements CitesRule
{
    case LeaderDamagedWithoutLife = 'no_life';
    case EmptyDeck = 'deck_out';
    case Concession = 'concession';
    case CardEffect = 'card_effect';
    case UnstoppableLoop = 'loop';

    public function rule(): string
    {
        return match ($this) {
            self::LeaderDamagedWithoutLife => '9.2.1.1',
            self::EmptyDeck => '9.2.1.2',
            self::Concession => '1.2.3',
            self::CardEffect => '1.2.5',
            self::UnstoppableLoop => '11.1.1.1',
        };
    }
}
