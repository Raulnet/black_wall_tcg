<?php

declare(strict_types=1);

namespace App\Core\Session;

use App\Core\Session\Entity\GameSnapshot;
use App\Core\Session\Entity\SessionStatus;

/**
 * Ce qu'un retour arrière a produit — le pendant d'`AdvancedStep` pour le geste qui défait.
 *
 * Deux rangs et pas un, et c'est ce que l'écran doit dire : `from` est l'état que la partie
 * quittait, `to` celui qu'elle reprend. Les publier tous les deux est ce qui rend la phrase de
 * confirmation vérifiable après coup — « on est revenu du 27 au 14 » se relit, « on est revenu au
 * 14 » ne dit pas ce qu'on a laissé derrière.
 *
 * `snapshot` est le **nouvel** état, celui qui vient d'être ajouté : son rang n'est ni `from` ni
 * `to` mais `from + 1`, parce qu'un retour arrière ajoute au lieu d'effacer
 * (`GameSnapshot` `#rollback`).
 */
final readonly class RolledBack
{
    public function __construct(
        public GameSnapshot $snapshot,
        public int $from,
        public int $to,
        public SessionStatus $status,
    ) {
    }
}
