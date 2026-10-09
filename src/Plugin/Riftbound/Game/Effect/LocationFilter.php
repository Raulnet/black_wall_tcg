<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Play\TargetController;

/**
 * <a id="le-filtre-de-lieux"></a>
 * **451.1 / 355.4 / 170.11 — ce qu'une carte dit d'un BATTLEFIELD qu'on choisit** (task-192).
 *
 * ```
 * 451.1.    The source of the Move will provide details on any restrictions on legality for Destination.
 * 355.4.    For Spells and Abilities that Move one or more Units, choose a valid Location as the Move
 *           Destination for each Move that will be performed.
 * 170.11.a. Battlefields can be "occupied." This means they have a Unit present.
 * 199.1.    A Battlefield is both a location and also a Game Object at that location.
 * ```
 *
 * UN filtre, lu aux DEUX endroits où une carte borne un Battlefield qu'on nomme — la destination d'un Move
 * ({@see EffectStep::$destinationFilter}, la question de la 451.1) et un Battlefield désigné
 * ({@see \App\Plugin\Riftbound\Game\Play\TargetRequirement::$battlefieldIs}, 355.5) :
 *
 * | Texte | Carte | Champ |
 * |---|---|---|
 * | « *to a battlefield you control* » | `Call to Battle` | `$controller` amie |
 * | « *to an occupied enemy battlefield* » | `Maduli the Gatekeeper` | `$controller` ennemie, `$occupants` sans contrôleur |
 * | « *a battlefield where you have units* » | `Moonfall`, `Shadow Dash` (VEN) | `$occupants` amie |
 *
 * **Le contrôle se lit sur le Battlefield** (`Battlefield::controllerIndex()`) et jamais sur son carton :
 * un Battlefield sans contrôleur n'est ni ami ni ennemi. « *Occupé* » (170.11.a) est une unité PRÉSENTE,
 * qui qu'en soit le contrôleur ; « *where you have units* » en borne le contrôleur.
 */
final readonly class LocationFilter
{
    public function __construct(
        /** « *a battlefield you control* » / « *an enemy battlefield* », relu pour le siège qui choisit. */
        public ?TargetController $controller = null,
        /** 170.11.a — une unité est présente ; `$occupantController` en borne le contrôleur. */
        public bool $occupied = false,
        /** « *where YOU have units* » (`Friendly`), « *where an opponent has units* » (`Enemy`). */
        public ?TargetController $occupantController = null,
    ) {
        if ($occupantController !== null && !$occupied) {
            throw new \LogicException('Rule 170.11.a: units of a controller present make a battlefield occupied.');
        }
    }

    /** Le Battlefield à l'index `$battlefieldIndex` répond-il, pour le siège `$seatIndex` ? */
    public function admits(Boardgame $game, int $battlefieldIndex, int $seatIndex): bool
    {
        $battlefield = $game->battlefieldAt($battlefieldIndex);
        $controller = $battlefield->controllerIndex();

        if ($this->controller !== null && ($controller === null || !$this->controller->admits($seatIndex, $controller))) {
            return false;
        }

        if (!$this->occupied) {
            return true;
        }

        foreach ($battlefield->units->cards() as $unit) {
            if ($this->occupantController?->admits($seatIndex, $unit->controllerIndex()) ?? true) {
                return true;
            }
        }

        return false;
    }

    /** Ce que le filtre ajoute au détail d'un refus ou d'une description. */
    public function label(): string
    {
        return implode('+', array_filter([
            $this->controller === null ? null : 'controller:' . $this->controller->value,
            $this->occupied ? 'occupied' . ($this->occupantController === null ? '' : ':' . $this->occupantController->value) : null,
        ]));
    }
}
