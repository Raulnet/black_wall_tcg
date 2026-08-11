<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\MulliganOutcome;

/**
 * Ce qu'un siège CPU a décidé à la règle 117, et sous quel nom.
 *
 * Les quatre champs se ressemblent et disent quatre choses distinctes, dont deux qu'on confond
 * volontiers :
 *
 * - **`actionId`** est l'action, dans le vocabulaire du joueur (`declared:0,2`) ;
 * - **`decidedBy`** est la stratégie qui l'a choisie (`unplayable_first_turn`).
 *
 * Les inscrire tous deux est ce qui rend le journal comparable entre un humain et une machine, et
 * il a fallu une ligne fausse à l'écran pour le voir : le chemin CPU consignait le nom de sa
 * politique *comme action*, si bien qu'une décision de machine se lisait
 * « unplayable_first_turn par unplayable_first_turn » et qu'aucune requête ne pouvait rapprocher
 * les deux populations.
 *
 * **`handSize` est mesuré avant que 117 ne touche à quoi que ce soit**, parce qu'il sert à
 * énumérer les alternatives : après coup la main est revenue à quatre et la liste serait la même
 * par coïncidence — jusqu'au jour où une décision changera la taille d'une main.
 */
final readonly class CpuMulliganStep
{
    public function __construct(
        public MulliganOutcome $outcome,
        public string $actionId,
        public string $decidedBy,
        public int $handSize,
    ) {
    }
}
