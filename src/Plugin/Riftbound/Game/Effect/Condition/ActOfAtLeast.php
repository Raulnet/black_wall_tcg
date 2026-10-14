<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;

/**
 * **Le fait est le DERNIER cri d'un ACTE d'au moins N objets** — « *When you draw 1 OR MORE cards* » (414.1, `Zero Point
 * Inflection`, task-218) et « *when you exhaust THREE OR MORE friendly units AT THE SAME TIME* » (144.3.c / 370.1.a.2,
 * `Seraphine, Inspiring`, task-232).
 *
 * ```
 * 414.1.       Drawing a card takes a single card from a zone and adds it to the player's Hand.
 * 144.3.c.     The Costs of Exhausting the Units are also paid Simultaneously.
 * 370.1.a.2.   An event can occur simultaneously with other events only when those events are all the result of the
 *              same Game Action or change in state occurring.
 * ```
 *
 * <a id="un-acte"></a>
 * Les deux Game Actions crient par objet (`GameEvent::Draw` `#un-cri-par-carte`, `Exhaust` `#la-transition-seule`) ; la
 * carte écoute l'ACTE. Le dernier cri d'un acte porte sa taille (`EventFact::ActSize`, `Draw` `#la-taille-de-lacte`,
 * `Exhaust` `#un-acte`) et lui seul, donc la capacité part une fois par acte, quelle qu'en soit la taille. Posée sur
 * l'oreille par le compilateur (la restriction `act` du sujet), relue à la détection avec la charge utile du fait.
 *
 * **Le sujet n'est jamais lu** : un acte appartient au JOUEUR qui l'accomplit. Pour l'épuisement, ce joueur est le
 * contrôleur des objets que le cri nomme — un épuisement accompli par un AUTRE siège ne porte pas de taille
 * (`Exhaust` `#le-siege-qui-agit`), donc « *you exhaust* » ne part jamais sur le geste d'un adversaire.
 */
final readonly class ActOfAtLeast implements BoardPredicate
{
    public function __construct(private int $atLeast, private GameEvent $event = GameEvent::Draw)
    {
        if ($atLeast < 1) {
            throw new \LogicException('Rule 414.1 / 370.1.a.2: an act takes at least one object.');
        }

        if ($event !== GameEvent::Draw && $event !== GameEvent::UnitExhausted) {
            throw new \LogicException('Rule 370.1.a.2: only a draw and an exhaustion carry the size of their act.');
        }
    }

    public function rule(): string
    {
        return $this->event === GameEvent::Draw ? '414.1' : '370.1.a.2';
    }

    public function label(): string
    {
        return ($this->event === GameEvent::Draw ? 'draw_act:' : 'exhaust_act:') . $this->atLeast;
    }

    /** Le sujet n'est jamais lu : un acte appartient au JOUEUR qui l'accomplit (`#un-acte`). */
    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        $size = $facts->count(EventFact::ActSize);

        return $size !== null && $size >= $this->atLeast;
    }
}
