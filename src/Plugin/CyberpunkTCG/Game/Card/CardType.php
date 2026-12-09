<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Card;

/**
 * The four card types (4.1), each written as the corpus writes `card_type` — cyberpunk E8/1.5.
 *
 * The type a card is PRINTED with: a Legend on the field is also a Unit (4.2.1), which the area it sits in says, not
 * its type. What the type decides for the offer of a turn: a Unit is played to the field (4.6), a Gear equipped
 * (4.10), a Program resolved then trashed (4.14), a Legend played from the Legends area only (4.5, 4.4).
 */
enum CardType: string
{
    case Legend = 'Legend';
    case Unit = 'Unit';
    case Gear = 'Gear';
    case Program = 'Program';

    /** The rule that says how a card of this type is played. */
    public function playRule(): string
    {
        return match ($this) {
            self::Legend => '4.5',
            self::Unit => '4.6',
            self::Gear => '4.10',
            self::Program => '4.14',
        };
    }
}
