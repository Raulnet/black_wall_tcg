<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Information;

/**
 * **Les deux familles de cases** — la guideline §2.2 : « *l'information est paramétrée par cases, en deux
 * familles avec dépendances : information et calcul* ».
 *
 * Une case d'**information** donne accès à une chose que le siège lit telle quelle (sa main, une decklist,
 * l'état complet) ; une case de **calcul** donne le droit de dériver un nombre de ce que d'autres cases
 * ouvrent déjà, et c'est pourquoi seules les cases de calcul requièrent ({@see InformationBox::requires()}).
 */
enum InformationFamily: string
{
    case Information = 'information';

    case Calcul = 'calcul';
}
