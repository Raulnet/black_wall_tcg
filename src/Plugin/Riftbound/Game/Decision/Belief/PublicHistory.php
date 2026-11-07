<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Belief;

use App\Plugin\Riftbound\Exception\InvalidPublicHistory;

/**
 * **L'historique public d'un siège, tel que ce siège l'a vu** — la première des trois entrées du service de
 * croyance (guideline §3.1).
 *
 * <a id="definition"></a>
 * ## Une définition, pas deux
 *
 * ⚖️ D2 (fiche 1.14, confirmé le 2026-11-07) : l'historique public d'un siège est **la suite de ses projections
 * masquées**, une par snapshot. Le public n'a donc qu'une définition — celle du masque par siège que le
 * navigateur reçoit (`RiftboundSessionProjection::project(..., $forSeat)`) —, et un test peut comparer ce que
 * l'IA sait à ce que l'écran a montré. Les événements émis (`EmittedEvent`) ne sont pas stockés : ils ne sont pas
 * une entrée possible.
 *
 * <a id="frontiere"></a>
 * ## Des entiers et des tableaux, rien d'autre
 *
 * L'objet ne lit aucune session et ne tient ni `Boardgame`, ni `GameSnapshot`, ni `GameSession` : la fabrique de
 * la task 3.7 le construit depuis les snapshots et le masque. Ce qui l'en sépare est tenu par
 * `PublicHistoryTest` (par réflexion) et par `DecisionAnalysisBoundaryTest`.
 *
 * <a id="invariants"></a>
 * ## Invariants
 *
 * Au moins un pas (un siège a vu le snapshot 0), des rangs strictement croissants, jamais deux pas au même rang.
 * Chaque refus est nommé par {@see InvalidPublicHistory}.
 */
final readonly class PublicHistory implements \Countable
{
    /** @param list<PublicStep> $steps dans l'ordre des rangs */
    public function __construct(
        public int $seatIndex,
        public array $steps,
    ) {
        if ([] === $steps) {
            throw InvalidPublicHistory::empty($seatIndex);
        }
        $previous = null;
        foreach ($steps as $step) {
            if (null !== $previous && $step->rank === $previous) {
                throw InvalidPublicHistory::duplicateRank($step->rank);
            }
            if (null !== $previous && $step->rank < $previous) {
                throw InvalidPublicHistory::outOfOrder($step->rank, $previous);
            }
            $previous = $step->rank;
        }
    }

    /** Le dernier pas vu — l'état public courant de ce siège. */
    public function last(): PublicStep
    {
        return $this->steps[\count($this->steps) - 1];
    }

    /**
     * L'historique tel qu'il était au rang `$rank`, inclus : les pas de rang ≤ `$rank`, dans le même ordre. Un rang
     * antérieur au premier pas refuse — l'historique serait vide.
     */
    public function upTo(int $rank): self
    {
        $first = $this->steps[0]->rank;
        if ($rank < $first) {
            throw InvalidPublicHistory::beforeFirst($rank, $first);
        }

        return new self(
            $this->seatIndex,
            array_values(array_filter($this->steps, static fn (PublicStep $step): bool => $step->rank <= $rank)),
        );
    }

    public function count(): int
    {
        return \count($this->steps);
    }
}
