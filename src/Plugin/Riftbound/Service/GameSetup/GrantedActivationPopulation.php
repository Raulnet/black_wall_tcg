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
    ) {
    }

    /** @param list<string> $types les classifications de l'objet visé */
    public function admitsTypes(array $types): bool
    {
        return array_intersect($types, $this->cardTypeIds) !== [];
    }
}
