<?php

declare(strict_types=1);

namespace App\Core\Simulation\Native;

/** Ce qu'un moteur natif sait servir — la liste fermée des routes de jeu de `native/core/CONTRACT.md#routes`. */
enum NativeGameRoute: string
{
    /** Avancer d'un pas imposé. */
    case Advance = 'advance';

    /** Répondre à la demande ouverte. */
    case Answer = 'answer';

    /** Lister les actions légales de la demande ouverte. */
    case LegalActions = 'legal-actions';

    /** Jouer une partie entière. */
    case Play = 'play';
}
