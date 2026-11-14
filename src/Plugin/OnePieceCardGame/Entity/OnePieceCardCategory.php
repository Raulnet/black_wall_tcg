<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Entity;

/**
 * The card category, a closed vocabulary of the plugin (Règles complètes 2.2).
 *
 * 2.2.2 names exactly five: « Il existe cinq catégories de carte : les cartes Leader, Personnage, Événement, Lieu et
 * DON!! ». DON!! is therefore a category in its own right, not a separate kind of object.
 *
 * The values are stable identifiers in lowercase without accents. What the source prints (`LEADER`, `PERSONNAGE`,
 * `ÉVÉNEMENTS`, `LIEU`) is mapped to them by the normalizer, never here.
 */
enum OnePieceCardCategory: string
{
    /** 2.2.3 — placed in the Leader area. */
    case Leader = 'leader';

    /** 2.2.4 — placed in the Character area. */
    case Character = 'personnage';

    /** 2.2.5 — activates its effect by moving from the hand to the trash. */
    case Event = 'evenement';

    /** 2.2.6 — placed in the Stage area. */
    case Stage = 'lieu';

    /** 2.2.2 — the fifth category. */
    case Don = 'don';
}
