<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Effect\Condition\StatComparison;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Play\TargetController;

/**
 * <a id="deux-montants-derives"></a>
 * **Une comparaison entre DEUX montants dérivés, dont le second se lit à la destination CHOISIE**
 * (`Maduli the Gatekeeper`, task-192) — « *Move me to an occupied enemy battlefield if my Might is
 * greater than the total Might of enemy units there* ».
 *
 * ```
 * 359.3.f.2. Information referenced in an instruction in this way will be checked on execution of the
 *            instruction. Examples: A player moves Yasuo, Remorseful to an occupied enemy battlefield …
 * 451.1.     The source of the Move will provide details on any restrictions on legality for Destination.
 * ```
 *
 * Le montant de gauche est la Might COURANTE de l'objet déplacé (475-482, lue par {@see UnitMight}), celui
 * de droite la SOMME des Might courantes des unités de `$population` présentes à la destination (« *the
 * total Might of enemy units there* ») — les deux `stat_ref` de l'artefact. **Lue après la réponse et
 * juste avant le Move** : « *there* » est la case nommée, donc rien ne se lit avant qu'elle le soit ; la
 * question offre toutes les cases que le filtre admet, et une case où la comparaison échoue est une
 * réponse dont le Move n'a pas lieu. Ce n'est pas la 377.2.b : la carte ne pose aucune condition à
 * l'ACTIVATION (« *use only if* »), elle pose un « *if* » sur l'instruction.
 */
final readonly class MightAgainstDestination
{
    public function __construct(
        public StatComparison $comparison,
        /** 740.1.a — la population sommée, relue pour le siège de la résolution. */
        public ?TargetController $population,
    ) {
    }

    public function holds(
        Boardgame $game,
        UnitMight $might,
        CardInstance $moved,
        PlayLocation $destination,
        int $seatIndex,
    ): bool {
        $left = $might->of($game, $moved) ?? 0;
        $there = $destination->battlefieldIndex === null
            ? $game->player($seatIndex)->base->cards()
            : $game->battlefieldAt($destination->battlefieldIndex)->units->cards();
        $right = 0;

        foreach ($there as $unit) {
            if ($this->population?->admits($seatIndex, $unit->controllerIndex()) ?? true) {
                $right += $might->of($game, $unit) ?? 0;
            }
        }

        return $this->comparison->satisfiedBy($left, $right);
    }
}
