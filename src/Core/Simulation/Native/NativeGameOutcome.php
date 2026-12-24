<?php

declare(strict_types=1);

namespace App\Core\Simulation\Native;

/** L'issue d'une question posée à un moteur natif, telle qu'il l'annonce (`native/core/CONTRACT.md#reponses`). */
enum NativeGameOutcome: string
{
    /** Le moteur a répondu. */
    case Served = 'served';

    /** Une règle du jeu refuse : la requête est juste, la réponse est non. */
    case Refused = 'refused';

    /** La requête est juste, mais ce moteur ne sait pas encore la servir. */
    case NotMigrated = 'not_migrated';

    /**
     * La requête n'a pas la forme que la route lit, ou l'état envoyé est illisible, impossible (`invalid_state`) ou hors de
     * ce que le moteur sert (`unserved_form`) ; son `code` le dit.
     */
    case Rejected = 'rejected';

    /** Le moteur a échoué en jouant : une faute du moteur. */
    case Failed = 'failed';
}
