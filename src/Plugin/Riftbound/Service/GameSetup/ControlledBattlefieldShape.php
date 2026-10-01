<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\Condition\ThisBattlefieldIsControlled;

/**
 * <a id="while-you-control-this-battlefield"></a>
 * **190.6.a / 190.6.d — « *While you control this battlefield, …* »**, la forme que la grammaire
 * écrit (task-171).
 *
 * La phrase devient une `existence` dont le sujet est la SOURCE elle-même — `determiner: self`,
 * `reference.role: self`, aucun filtre, non niée. Mesuré sur les 1 180 artefacts : **cinq** la
 * portent, et ce sont exactement les cinq Battlefields qui impriment « *control this battlefield* »
 * (`Forge of the Fluft`, `Marai Spire`, `Ornn's Forge`, `Forgotten Library`, `Piltovan Forge`). Le
 * refus `condition:existence` les lisait comme une existence GÉNÉRALE, qu'aucun lecteur de
 * population ne sait borner à « moi » ; ce lecteur-ci les lit comme ce que la 190.6 dit déjà : la
 * capacité n'a d'effet que si le lieu a un contrôleur ({@see ThisBattlefieldIsControlled}).
 *
 * **Une seule forme, et la garde est exacte** : une existence NIÉE de la source
 * (`Disintegrate`, « *If this kills it* », la sixième du corpus) ou portant un filtre garde le
 * refus de sa famille — ce lecteur ne répond `true` qu'à la forme mesurée.
 */
final class ControlledBattlefieldShape
{
    /** @param array<string, mixed>|null $condition */
    public static function reads(?array $condition): bool
    {
        if ($condition === null || ($condition['kind'] ?? null) !== 'existence' || ($condition['negated'] ?? false) !== false) {
            return false;
        }

        $target = is_array($condition['target'] ?? null) ? $condition['target'] : [];
        $reference = is_array($target['reference'] ?? null) ? $target['reference'] : [];

        return ($target['determiner'] ?? null) === 'self'
            && ($reference['role'] ?? null) === 'self'
            && ($target['filter'] ?? []) === []
            && ($target['zone'] ?? null) === null
            && ($target['quantity'] ?? null) === null
            && ($target['bindingId'] ?? null) === null;
    }

    public static function read(): ThisBattlefieldIsControlled
    {
        return new ThisBattlefieldIsControlled();
    }
}
