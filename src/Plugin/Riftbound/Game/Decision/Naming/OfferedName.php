<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Naming;

/**
 * **Une valeur offerte à l'arrêt `naming`** (762 / 763, task-204), avec la LECTURE que le service en
 * a faite pour la politique — jamais une décision.
 */
final readonly class OfferedName
{
    public function __construct(
        /** l'identifiant d'action (`name:{rang}:{k}`) */
        public string $id,
        /** le nom, l'`originId` du tag, ou l'`instanceId` de l'unité */
        public string $value,
        /**
         * La lecture publique de cette valeur, du point de vue du siège qui nomme : combien de cartes
         * de ce nom l'adversaire a dans des zones PUBLIQUES (108.2.d), combien de ses unités du Board
         * portent ce tag, ou la Might courante de l'unité amie (710). `0` dit « rien vu ».
         */
        public int $reading,
    ) {
    }
}
