<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Entity;

/**
 * A card colour, a closed vocabulary of the plugin (Règles complètes 2.3.3) : « Il existe six couleurs : rouge, vert,
 * bleu, violet, noir et jaune. » A card may hold several (2.3.4) and holds each of them (2.3.5).
 */
enum OnePieceColor: string
{
    case Red = 'rouge';
    case Green = 'vert';
    case Blue = 'bleu';
    case Purple = 'violet';
    case Black = 'noir';
    case Yellow = 'jaune';
}
