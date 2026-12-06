<?php

declare(strict_types=1);

namespace App\Core\Deck\Sheet;

/**
 * Les **emplacements** de la fiche commune d'un deck (`templates/deck/show.html.twig`) où un jeu peut déposer un
 * morceau — une liste fermée, que {@see \App\Core\Contract\DeckSheetInterface} remplit et que
 * {@see \App\Core\Deck\Service\DeckSheetService::pieces()} vérifie (ADR 0632, ADR 0634).
 *
 * La fiche garde tout le reste : l'en-tête et ses actions, la bascule de vue, la liste des cartes, la checklist de
 * légalité et l'aperçu de carte. Un emplacement nomme une PLACE dans la page, jamais ce qu'on y met : ce que le
 * morceau dit appartient au jeu.
 */
enum DeckSheetSlot: string
{
    /** Au-dessus de la liste des cartes, dans sa colonne, avant la bascule de vue. */
    case AboveList = 'above_list';

    /** Sous la liste des cartes, dans la même colonne. */
    case BelowList = 'below_list';

    /**
     * La colonne collante, sous la checklist de légalité : il REMPLACE le cadre d'analyse commun (le résumé, « Never
     * analysed » ou « No analysis for this game »), la checklist restant celle de la fiche.
     */
    case Aside = 'aside';

    /** À la fin du bloc `stylesheets` de la page : les feuilles que les morceaux demandent. */
    case Stylesheets = 'stylesheets';

    /** À la fin du bloc `javascripts` de la page, après les scripts communs : ceux que les morceaux demandent. */
    case Javascripts = 'javascripts';
}
