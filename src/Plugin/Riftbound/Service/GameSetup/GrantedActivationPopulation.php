<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;

/**
 * **Qui reçoit une capacité activée accordée par une passive** ({@see GrantedActivationShape}
 * `#la-capacite-accordee`) : des objets AMIS (740.1.a, relativement au contrôleur de la source) de
 * ces types, tant que la condition de la passive tient (363).
 */
final readonly class GrantedActivationPopulation
{
    /**
     * @param list<string> $cardTypeIds les classifications admises — `legend` pour `Forge of the Fluft`
     */
    public function __construct(
        public array $cardTypeIds,
        public ?BoardPredicate $condition,
        /**
         * <a id="les-deux-camps"></a>
         * **199.1 / 359.3.f.1 — « *Units here have "…"* »** (`Gardens of Becoming`, task-187) : une
         * population sans camp — toute unité, quel que soit son contrôleur, chacune activant la sienne.
         * Une passive qui ne dit ni « *you* » ni qui choisit s'applique aussi sous un lieu sans
         * contrôleur (190.6, la stance de `FriendlyGrant` `#les-deux-camps`).
         */
        public bool $anySide = false,
        /** 359.3.f.1 — « *here* » : l'objet est à la Location de la source (199.1 pour un lieu). */
        public bool $here = false,
    ) {
    }

    /** @param list<string> $types les classifications de l'objet visé */
    public function admitsTypes(array $types): bool
    {
        return array_intersect($types, $this->cardTypeIds) !== [];
    }
}
