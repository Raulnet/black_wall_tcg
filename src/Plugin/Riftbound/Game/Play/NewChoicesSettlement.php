<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **753 / 753.2 — où en sont les nouveaux choix d'un item** ({@see NewChoicesReader}, task-226).
 *
 * Trois issues et pas deux, parce que la 753.2 en ajoute une que « une question reste ? » ne sait pas dire : quand le
 * nouveau contrôleur n'a AUCUN choix légal à faire, l'instruction de nouveaux choix est NIÉE — l'item reprend ses
 * choix tels quels, et rien ne crie `chosen` (754), là où des choix refaits, même à l'identique, crient.
 */
enum NewChoicesSettlement
{
    /** Une question reste au contrôleur de l'item. */
    case Asking;

    /** 753 — tous les choix sont refaits ; les cibles crient `chosen` (754). */
    case Made;

    /** 753.2 — aucun choix légal : l'instruction est niée, l'item garde ses choix d'origine. */
    case Negated;
}
