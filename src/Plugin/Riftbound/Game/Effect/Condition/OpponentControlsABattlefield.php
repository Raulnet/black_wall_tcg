<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **« *If an opponent controls a battlefield…* »** (190.2) — le seul prédicat de ce dossier dont la
 * population ne soit **pas** un objet posé sur le Board.
 *
 * ```
 * 190.2.a.   A Battlefield is Controlled or Uncontrolled.
 * 190.2.b.   A Battlefield is Controlled by a specific player or Controlled by no one.
 * 141.1.a.1. Units are at one of several Locations while on the Board: a Battlefield or their Base.
 * 740.1.a.   A "friendly" object is an object controlled by the same player.
 * ```
 *
 * <a id="pourquoi-pas-un-comptage"></a>
 * ## Pourquoi il ne passe pas par {@see BoardPopulation}
 *
 * Un Battlefield est une **case** du Board et non un objet posé dessus : la 141.1.a.1 en fait une
 * Location, et {@see BoardPopulation} balaie les deux Bases et les garnisons, c'est-à-dire ce qui
 * est *à* une Location. Un `cardTypeIds: ['battlefield']` y rendrait donc **toujours zéro**, sans
 * erreur et sans trace — c'est exactement le refus `count:filter:type:battlefield` que la task-101
 * a nommé pour un MONTANT, lu ici pour une existence.
 *
 * <a id="null-nest-pas-un-adversaire"></a>
 * **`null` n'est pas un adversaire** (190.2.b) : un Battlefield que personne ne contrôle
 * n'appartient à aucun camp, donc la 740.1.a n'en fait pas un lieu « *enemy* ». C'est la même
 * lecture que `PlayPermissions::isAnOccupiedEnemyBattlefield()` fait de l'autre côté, et la seule
 * façon de se tromper ici.
 *
 * **Le camp est celui de la SOURCE** (740.1.a) : le `seatIndex` que ce prédicat reçoit est le
 * contrôleur de l'item, donc « un adversaire » est tout siège qui n'est pas lui — ce qui, en Duel,
 * n'en désigne qu'un (485).
 */
final readonly class OpponentControlsABattlefield implements BoardPredicate
{
    public function rule(): string
    {
        return '190.2';
    }

    public function label(): string
    {
        return 'an opponent controls a battlefield';
    }

    public function isSatisfiedBy(
        Boardgame $game,
        int $seatIndex,
        ?string $subject,
        EventFacts $facts = new EventFacts(),
    ): bool {
        foreach ($game->battlefields() as $battlefield) {
            $controller = $battlefield->controllerIndex();

            if ($controller !== null && $controller !== $seatIndex) {
                return true;
            }
        }

        return false;
    }
}
