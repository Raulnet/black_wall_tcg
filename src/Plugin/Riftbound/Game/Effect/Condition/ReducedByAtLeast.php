<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **479.4 — « *When you reduce the Might of an enemy unit here BY 1 OR MORE* » : le fait est une réduction d'au moins
 * N** (`Ahri, Confident`, task-223).
 *
 * ```
 * 479.4.a. This layer deals with the mathematics of increasing and decreasing the numeric values of the traits of
 *          Game Objects.
 * ```
 *
 * Le cri `might_reduced` porte le montant de la baisse posée (`EventFact::ReducedBy`, `GameEvent::MightReduced`
 * `#une-might-reduite`) ; la carte en exige au moins N. Posé sur l'oreille par le compilateur (la restriction
 * `reduced_by` du sujet), relu à la détection avec la charge utile du fait. Un fait qui ne porte pas le montant ne le
 * satisfait pas.
 */
final readonly class ReducedByAtLeast implements BoardPredicate
{
    public function __construct(private int $atLeast)
    {
        if ($atLeast < 1) {
            throw new \LogicException('Rule 479.4: a reduction is of at least one.');
        }
    }

    public function rule(): string
    {
        return '479.4';
    }

    public function label(): string
    {
        return 'reduced_by:' . $this->atLeast;
    }

    /** Le sujet n'est jamais lu : le montant appartient au FAIT. */
    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        $amount = $facts->count(EventFact::ReducedBy);

        return $amount !== null && $amount >= $this->atLeast;
    }
}
