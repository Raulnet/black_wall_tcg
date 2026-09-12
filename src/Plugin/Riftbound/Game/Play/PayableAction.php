<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **CE QU'ON PAIE**, sous les deux seules écritures que le corpus borne (377.2.b, task-104).
 *
 * ```
 * 353.    Playing a card is the action of putting it onto the Chain …
 * 399.    Activating an Ability is the action of putting it onto the Chain …
 * ```
 *
 * Le vocabulaire est celui du CardAst (`useRestriction.purposes[].action`) au caractère près, et
 * c'est délibéré : une poche fléchée est bornée par ce que la carte écrit, donc la question posée
 * au paiement doit se formuler dans les mêmes mots que la borne. Un troisième verbe demanderait
 * qu'une carte le nomme.
 *
 * **Ce qui n'est NI l'un NI l'autre n'a pas de valeur ici**, et c'est le `null` de
 * {@see Payable::$action} : payer le coût de base d'une capacité déclenchée (383.3.b) n'est ni
 * jouer ni activer — aucune borne d'action ne l'admet, une borne de MOMENT peut l'admettre.
 */
enum PayableAction: string
{
    case Play = 'play';
    case ActivateAbility = 'activate_ability';
}
