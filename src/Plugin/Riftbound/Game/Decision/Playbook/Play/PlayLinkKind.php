<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Play;

/** **La nature d'un lien entre deux Plays** — l'enum `kind` de `$defs.Link` de `Play.schema.json` (task 1.8). */
enum PlayLinkKind: string
{
    /** Les deux Plays ne se jouent pas ensemble. */
    case Excludes = 'excludes';

    /** Ce Play ouvre l'autre. */
    case Enables = 'enables';
}
