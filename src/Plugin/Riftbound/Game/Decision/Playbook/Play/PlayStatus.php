<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Play;

/**
 * **L'étape du cycle de vie d'un Play** — l'enum `status` de `Play.schema.json` (task 1.8 ; guideline §5.4, note du
 * 2026-10-21 §3). Seuls {@see self::Validated} et {@see self::Integrated} servent en partie, et seulement référencés
 * par un Playbook : c'est le magasin (task 3.2) qui le filtre, pas cet enum.
 */
enum PlayStatus: string
{
    /** Trouvé (en partie, par un coup humain, par simulation), pas encore relu. */
    case Discovered = 'discovered';

    /** Proposé, à valider par le concepteur. */
    case Candidate = 'candidate';

    /** Validé par le concepteur. */
    case Validated = 'validated';

    /** Référencé par un Playbook. */
    case Integrated = 'integrated';

    /** Écarté, avec son motif dans `discovery.discardReason`. */
    case Discarded = 'discarded';
}
