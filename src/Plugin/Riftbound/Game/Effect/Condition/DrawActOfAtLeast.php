<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **414.1 — « *When you draw 1 OR MORE cards* » : le fait est le dernier cri d'un ACTE de pioche d'au moins N cartes**
 * (`Zero Point Inflection`, task-218).
 *
 * ```
 * 414.1. Drawing a card takes a single card from a zone and adds it to the player's Hand.
 * ```
 *
 * La pioche crie par carte (`GameEvent::Draw` `#un-cri-par-carte`) ; la carte écoute l'ACTE. Le dernier cri d'un acte
 * porte sa taille (`EventFact::ActSize`, `Draw` `#la-taille-de-lacte`) et lui seul, donc la capacité part une fois par
 * acte, quelle qu'en soit la taille — et jamais deux fois sur un « *Draw 2* ». Posée sur l'oreille par le compilateur
 * (la restriction `act` du sujet), relue à la détection avec la charge utile du fait.
 */
final readonly class DrawActOfAtLeast implements BoardPredicate
{
    public function __construct(private int $atLeast)
    {
        if ($atLeast < 1) {
            throw new \LogicException('Rule 414.1: an act of drawing takes at least one card.');
        }
    }

    public function rule(): string
    {
        return '414.1';
    }

    public function label(): string
    {
        return 'draw_act:' . $this->atLeast;
    }

    /** Le sujet n'est jamais lu : un acte de pioche appartient au JOUEUR qui pioche. */
    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        $size = $facts->count(EventFact::ActSize);

        return $size !== null && $size >= $this->atLeast;
    }
}
