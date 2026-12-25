<?php

declare(strict_types=1);

namespace App\Core\Simulation\Native;

/** Ce qu'un moteur natif sait servir — la liste fermée des routes de `native/core/CONTRACT.md#routes`. */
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

    /** Bâtir l'état d'origine d'une partie, sans la jouer. */
    case Origin = 'origin';

    /** Choisir pour un siège, sans appliquer son choix. */
    case Decide = 'decide';

    /** Lire un état comme un siège le voit. */
    case View = 'view';

    /** Dire ce qui a mené d'un état au suivant. */
    case Step = 'step';

    /** Servir à un siège les lignes du journal d'une partie. */
    case Journal = 'journal';

    /** Concéder. */
    case Concede = 'concede';

    /** Jouer une campagne de simulations, et n'en rendre que la synthèse. */
    case Campaign = 'campaign';
}
