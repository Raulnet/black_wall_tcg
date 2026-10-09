<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

/**
 * **370.1 — les instructions qu'un Replacement « *that chooses me* » sait remplacer** (`ChosenReplacement`
 * `#remplacer-ce-qui-me-choisit`, task-197), nommées par l'événement que la grammaire écrit.
 */
enum ChosenInstruction: string
{
    /** 424 — rendre Stunned. */
    case Stun = 'unit_stunned';

    /** 479.4 — un modificateur de Might NÉGATIF (« *give me -[M]* »). */
    case MightReduced = 'might_reduced';

    /** 124.1 — le retour en main (« *return me to hand* »). */
    case ReturnToHand = 'returned';
}
