<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State;

/**
 * Why a game ended (chapter 01, « Win Conditions » and « Lose Conditions »): the cause the final state carries.
 *
 * - `seven_gigs` — seven Gig dice or more in the friendly Gig area at the start of a turn (1.10, 1.10.1, 8.6.1);
 * - `overtime` — seven or more at any point in overtime (1.11), or already when it begins (1.11.2);
 * - `empty_deck` — a card drawn from an empty deck (1.14, 1.14.1, 8.6.4.1);
 * - `concession` — a player concedes (1.16).
 *
 * The alternate conditions of a card effect (1.12, 1.15) are the palier C's: a version of the contract adds them.
 */
enum GameEnd: string
{
    case SevenGigs = 'seven_gigs';
    case Overtime = 'overtime';
    case EmptyDeck = 'empty_deck';
    case Concession = 'concession';

    public function rule(): string
    {
        return match ($this) {
            self::SevenGigs => '1.10',
            self::Overtime => '1.11',
            self::EmptyDeck => '1.14',
            self::Concession => '1.16',
        };
    }
}
