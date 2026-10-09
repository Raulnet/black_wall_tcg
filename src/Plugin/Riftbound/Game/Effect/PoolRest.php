<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

/**
 * **Ce qu'une carte fait des cartes du lot qu'on n'a PAS prises** — un vocabulaire fermé à deux
 * valeurs, mesuré sur les cinq cartes du corpus (task-136).
 *
 * ```
 * 417.1. Recycling is the act of putting one or more cards from a zone into their owner's Main Deck.
 * 414.1. Drawing a card takes a single card from a zone and adds it to the player's Hand.
 * ```
 *
 * Deux valeurs et pas un booléen, pour la raison de {@see \App\Plugin\Riftbound\Game\Play\LimitedPlayDestination}
 * `#pourquoi-un-enum` : ce sont deux **Game Actions** distinctes, dont l'une donne des cartes au
 * joueur et l'autre les lui retire. Un troisième verbe serait refusé par son nom.
 */
enum PoolRest: string
{
    /** 417 — « *Then recycle the rest* » (`Rek'Sai`, `Void Burrower`, `Stacked Deck`). */
    case Recycle = 'recycle';

    /** 414 — « *Draw any you did not play this way* » (`Void Rush`, sfd-188-221). */
    case Draw = 'draw';

    /**
     * <a id="au-trash"></a>
     * **124 — « *Put the rest into your trash* »** (`Lightning Rush`, task-200) : le reste du lot quitte le
     * Main Deck pour le Trash de son propriétaire, une carte à la fois et par son nom
     * (`PlaceInZone`, la destination `trash`). Ce n'est ni un Recycle (417) ni un Burn (441, qui prend le
     * DESSUS du deck sans regarder) : ce sont CELLES du lot.
     */
    case Trash = 'trash';
}
