<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **190.2 / 170.11.a — « *if you control a battlefield with exactly two units there* »** (task-199,
 * `Keeper of Law`) : un Battlefield CONTRÔLÉ par un camp, borné par ce qui l'OCCUPE.
 *
 * ```
 * 190.2.    Control is a binary state for Battlefields and an Identifier for players.
 * 170.11.a. Battlefields can be “occupied.” This means they have a Unit present.
 * 198.1.    Locations include the Battlefields and the Bases.
 * ```
 *
 * <a id="une-case-et-ses-occupants"></a>
 * ## Une case, puis le compte de ce qui s'y trouve
 *
 * Un Battlefield est une **case** et non un objet que {@see BoardPopulation} trouverait
 * (`ExistenceConditionShape` `#un-battlefield-nest-pas-un-objet`) : le camp se lit sur
 * `Battlefield::controllerIndex()` (190.2, `null` = personne, 190.2.b), relativement à la source
 * (740.1.a — le `seatIndex` reçu est le contrôleur de l'item). Ce que la case porte se compte
 * ensuite par le **même** balayage qu'une existence, borné à cette Location
 * ({@see CountMatches} `#le-lieu-du-fait`) : une population, une comparaison, un nombre imprimé —
 * écrit pour X camp, X population et X comparaison, jamais pour « deux unités ».
 *
 * La condition est vraie dès qu'**une** case du camp la satisfait (« *a battlefield* », 355.9).
 * Rien n'est stocké : le contrôle et l'occupation se relisent à chaque question.
 */
final readonly class ControlsABattlefieldWithOccupants implements BoardPredicate
{
    public function __construct(
        /** Le camp qui contrôle la case, relativement à la source (740.1.a). */
        private TargetController $camp,
        /** Ce que les objets comptés doivent être (355.9) — type, contrôleur. */
        private TargetRequirement $occupants,
        private CountComparison $comparison,
        /** Le nombre que la carte imprime. */
        private int $quantity,
        private BoardPopulation $population,
    ) {
    }

    public function rule(): string
    {
        return '190.2';
    }

    public function label(): string
    {
        return 'controls_battlefield:' . $this->camp->value . ':occupants:' . $this->comparison->value . ':'
            . $this->quantity;
    }

    public function isSatisfiedBy(
        Boardgame $game,
        int $seatIndex,
        ?string $subject,
        EventFacts $facts = new EventFacts(),
    ): bool {
        foreach ($game->battlefields() as $index => $battlefield) {
            $controller = $battlefield->controllerIndex();

            // 190.2.b — une case que personne ne contrôle n'appartient à aucun camp.
            if ($controller === null || !$this->camp->admits($seatIndex, $controller)) {
                continue;
            }

            $found = $this->population->matching(
                $game,
                $seatIndex,
                $subject,
                $this->occupants,
                false,
                ZoneId::Battlefield->value . ':' . $index,
            );

            if ($found !== null && $this->comparison->satisfiedBy(count($found), $this->quantity)) {
                return true;
            }
        }

        return false;
    }
}
