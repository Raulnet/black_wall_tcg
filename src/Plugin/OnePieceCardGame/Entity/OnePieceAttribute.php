<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Entity;

/**
 * A card attribute, a closed vocabulary of the plugin (Règles complètes 2.5.2) : « Il existe six attributs : Tranche,
 * Frappe, Distance, Spécial, Sagesse et ? ». A card may hold several (2.5.3) and holds each of them (2.5.4).
 *
 * The sixth attribute is printed as a bare `?` : its stable value is `interrogation`, since a punctuation mark is not
 * an identifier.
 */
enum OnePieceAttribute: string
{
    case Slash = 'tranche';
    case Strike = 'frappe';
    case Ranged = 'distance';
    case Special = 'special';
    case Wisdom = 'sagesse';
    case QuestionMark = 'interrogation';
}
