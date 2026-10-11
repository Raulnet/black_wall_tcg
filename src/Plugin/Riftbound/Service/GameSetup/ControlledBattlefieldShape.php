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
    /**
     * <a id="le-battlefield-de-la-source"></a>
     * **190.4.a / 190.5 — `controls_my_battlefield` (CardAst 2.189, task-227)** : la condition NOMMÉE que la grammaire
     * écrit depuis pour « *if you control this battlefield* » (`Resource Extractor`) et « *while you or an ally control
     * this battlefield* » (`Bushwhack Trap`), deux gears déployés à un Battlefield (830) — le même prédicat que les cinq
     * Battlefields ci-dessus, dont le « *this battlefield* » est eux-mêmes ({@see ThisBattlefieldIsControlled}
     * `#la-case-de-la-source`). Son `of` dit QUEL joueur : `controller`, ou `self_or_teammate` pour « *you or an
     * ally* », RÉDUIT au contrôleur — le moteur est Duel seul (`CLAUDE.md`), un allié n'y existe pas (⚖️ n°4 en A, la
     * stance de « *you or allies control* » dans `TargetPhraseParser`) : moins que la règle en Team mode, jamais faux.
     */
    private const CONTROLS_MY_BATTLEFIELD = 'controls_my_battlefield';

    /** @param array<string, mixed>|null $condition */
    public static function reads(?array $condition): bool
    {
        if ($condition !== null && ($condition['kind'] ?? null) === 'named'
            && ($condition['conditionId'] ?? null) === self::CONTROLS_MY_BATTLEFIELD
        ) {
            return in_array($condition['of']['reference']['role'] ?? null, ['controller', 'self_or_teammate'], true);
        }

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
