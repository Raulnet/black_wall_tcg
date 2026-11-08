<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Play;

/**
 * **La portée d'un Play** — l'enum `scope` de `Play.schema.json` (task 1.8, guideline §5.4) : un Play commun a des
 * préconditions génériques, un Play dédié est écrit pour un deck qu'il nomme.
 */
enum PlayScope: string
{
    /** Générique : ne nomme aucun deck. */
    case Common = 'common';

    /** Écrit pour un deck, nommé dans `deck`. */
    case Dedicated = 'dedicated';
}
