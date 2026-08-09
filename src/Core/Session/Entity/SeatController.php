<?php

declare(strict_types=1);

namespace App\Core\Session\Entity;

/**
 * Qui décide, pour un siège donné.
 *
 * **Deux valeurs et pas trois**, parce que c'est la seule distinction que le moteur puisse
 * agir : soit une décision est calculée sans attendre personne, soit la partie s'arrête et
 * demande. Un « CPU difficile » et un « CPU facile » ne sont pas deux contrôleurs, ce sont
 * deux comportements du même — et le comportement appartient au plugin, pas ici.
 *
 * Le Core peut porter cet enum parce que la distinction est vraie de tout TCG. Ce qu'il ne
 * peut pas porter, et ne porte pas, c'est **comment** un siège CPU décide : pour Riftbound
 * c'est une `MulliganPolicy` aujourd'hui, un profil d'IA demain, et le Core n'en sait rien —
 * il ne stocke que l'identifiant que le plugin lui rend (`GameSessionSeat::$behaviour`).
 */
enum SeatController: string
{
    /** Un être humain décide. La partie s'arrête à chaque décision de ce siège et attend. */
    case Human = 'human';

    /**
     * La machine décide, selon le comportement nommé par le siège.
     *
     * Un siège CPU sans comportement nommé est un siège qui ne sait rien décider : c'est
     * refusé à la création plutôt que rattrapé par un défaut, sinon la mesure d'une partie ne
     * pourrait plus dire quelle stratégie l'a jouée.
     */
    case Cpu = 'cpu';
}
