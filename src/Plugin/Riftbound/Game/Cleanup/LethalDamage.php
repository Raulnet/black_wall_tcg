<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Cleanup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;

/**
 * **142.4.b — ce que « Lethal Damage » veut dire, écrit UNE fois** (task-144).
 *
 * ```
 * 142.4.a. Lethal Damage is the amount of marked Damage that will cause a unit to die in a cleanup.
 * 142.4.b. Lethal Damage for a Unit is a non-zero amount greater than or equal to that Unit's Might.
 * 323.5.   3b. All Units that have Lethal Damage marked on them are killed …
 * ```
 *
 * <a id="un-seul-lecteur"></a>
 * ## Deux lecteurs, une définition
 *
 * Le Cleanup l'inventorie (323.3, `Cleanup::outstandingBoardState()`) et « *If this kills it* »
 * (`Disintegrate`) la lit à l'EXÉCUTION de l'instruction liée
 * ({@see \App\Plugin\Riftbound\Game\Effect\Condition\BoundObjectHasLethalDamage}) : la 321
 * interdit le Cleanup pendant la résolution, donc la mort n'a pas encore eu lieu et ce qui se lit
 * est la condition qui la fera avoir lieu. Deux copies de ce test auraient fait deux définitions
 * de « tué », et la première divergence — la 142.4.c, un jour — aurait tué une unité que la carte
 * disait survivante.
 *
 * **Le « non-zero » n'est pas décoratif** : la 142.4.b le dit avec son propre exemple — une unité
 * à 0 Might et 0 dégât ne meurt pas d'exister.
 */
final class LethalDamage
{
    private function __construct()
    {
    }

    /** 142.4.b — les dégâts marqués sont non nuls et atteignent la Might COURANTE (710). */
    public static function isMarkedOn(UnitMight $might, Boardgame $game, CardInstance $card): bool
    {
        $current = $might->of($game, $card);

        if ($current === null || $card->damage() < 1) {
            return false;
        }

        if ($card->damage() >= $current) {
            return true;
        }

        // 142.4.c (task-193) — « *Some effects may alter this amount* » : un siège dont une passive rend
        // létal tout dégât qu'il a marqué ({@see UnitMight} `#tout-degat-suffit`, `CardInstance` `#marque-par`).
        foreach ($card->damagedBy() as $seat) {
            if ($might->killedByAnyDamageOf($game, $card, $seat)) {
                return true;
            }
        }

        return false;
    }
}
