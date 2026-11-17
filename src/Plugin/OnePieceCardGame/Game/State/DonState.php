<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * The four states of a DON!! card, whose sum is always ten per seat (5.1.2).
 *
 * - `deck`: in the DON!! deck (3.3);
 * - `active` / `rested`: in the cost area (3.9), upright or sideways (4.4.1.1, 4.4.1.2);
 * - `given`: placed under the Leader or a Character (6.5.5.1) — neither active nor rested (4.4.2). A given DON!!
 *   is on the field, in the zone of the card that holds it, which `DonCard::$holder` names.
 */
#[Draft]
enum DonState: string implements CitesRule
{
    case Deck = 'deck';
    case Active = 'active';
    case Rested = 'rested';
    case Given = 'given';

    public function rule(): string
    {
        return match ($this) {
            self::Deck => '3.3',
            self::Active => '4.4.1.1',
            self::Rested => '4.4.1.2',
            self::Given => '4.4.2',
        };
    }

    /** The zone a DON!! in this state is in; null for a given one, which is in its holder's zone. */
    public function zone(): ?ZoneKind
    {
        return match ($this) {
            self::Deck => ZoneKind::DonDeck,
            self::Active, self::Rested => ZoneKind::Cost,
            self::Given => null,
        };
    }
}
