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
 *
 * <a id="plan"></a>
 * **`plan` est la cinquième chose, et c'est celle qu'aucune des quatre autres ne pouvait dire.**
 * `decidedBy` nomme le critère (`keeps_for:chain_distance:…`), jamais le fichier qui l'a produit
 * ni sa version — or un plan dérivé bouge quand l'étude bouge, donc comparer un critère consigné
 * au playbook *courant* cesse d'être juste dès la première re-dérivation. Il porte donc ce que
 * {@see ResolvedSeatPolicy::planDetail()} a construit, et **reste vide quand aucun plan n'a
 * décidé** : l'absence est l'information.
 */
final readonly class CpuMulliganStep
{
    /** @param array<string, mixed> $plan vide quand le siège n'a suivi aucun plan dérivé */
    public function __construct(
        public MulliganOutcome $outcome,
        public string $actionId,
        public string $decidedBy,
        public int $handSize,
        public array $plan = [],
    ) {
    }

    /**
     * Ce que le journal consigne — les cartes, et le plan quand il y en a un.
     *
     * Assemblé ici plutôt que chez les deux appelants : `RiftboundAdvanceSession` écrit ce détail
     * **deux fois** (la ligne de `session_decisions` et l'`AdvancedStep` rendu au client), et deux
     * assemblages côte à côte finissent par diverger d'un champ.
     *
     * @return array<string, mixed>
     */
    public function detail(): array
    {
        return [
            'setAside' => $this->outcome->setAsideCardIds,
            'drawn' => $this->outcome->drawnCardIds,
            ...$this->plan,
        ];
    }
}
