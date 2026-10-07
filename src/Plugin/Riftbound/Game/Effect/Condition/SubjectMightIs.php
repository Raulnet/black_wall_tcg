<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **« *Choose a unit at a battlefield. If it has 3 [M] or less, banish it. Otherwise, return it* »** —
 * la Might COURANTE d'un objet désigné, comparée à un nombre au moment de la RÉSOLUTION (task-198,
 * `Wind and Ghosts`).
 *
 * ```
 * 710.        Units on the board are evaluated according to their current Might.
 * 359.3.e.14. Some instructions may reference Game Objects affected by … other instructions in a card.
 * 359.3.e.12. If an object is no longer in the zone it was in when it was targeted … its characteristics
 *             are undefined.
 * ```
 *
 * <a id="une-comparaison-et-pas-une-borne"></a>
 * ## Une COMPARAISON qui choisit l'instruction, et pas une borne de ciblage
 *
 * {@see \App\Plugin\Riftbound\Game\Play\MightBound} (`mightBound`, task-101) borne QUI peut être désigné ;
 * ici n'importe quelle unité l'est, et c'est la branche que la Might choisit — le pendant numérique de
 * {@see SubjectHasState} (`#letat-dune-cible`), lu sur le même sujet (le rang lié, 355.15) par le même
 * résolveur que toute Might du moteur. **Une cible partie du Board répond non** (359.3.e.12) : la branche
 * `else` vise alors un objet absent, et elle est ignorée à son tour (359.3.e.6).
 */
final readonly class SubjectMightIs implements BoardPredicate
{
    public function __construct(
        public StatComparison $comparison,
        public int $quantity,
        private UnitMight $might,
    ) {
    }

    public function rule(): string
    {
        return '710';
    }

    public function label(): string
    {
        return 'might:' . $this->comparison->value . ':' . $this->quantity;
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        $card = $subject === null ? null : $game->findCard($subject);

        if ($card === null || !$card->zone()->isOnBoard()) {
            return false;
        }

        $might = $this->might->of($game, $card);

        return $might !== null && $this->comparison->satisfiedBy($might, $this->quantity);
    }
}
