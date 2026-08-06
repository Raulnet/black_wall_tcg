<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

/**
 * What one seat's Mulligan actually did — the report without which a simulated value is not
 * comparable to anything.
 *
 * It carries the **policy name** for the reason `MulliganDecision` does: two runs reporting
 * different numbers are indistinguishable from two runs of the same policy on different seeds
 * unless the strategy is named. And it carries the card ids on both sides, because "mulliganed
 * 2" and "mulliganed these 2" answer different questions — the second is what lets a surprising
 * result be reopened on the exact hand that produced it.
 *
 * Cards are named by origin id and not by instance id: an instance id is an artefact of this
 * match (`p0:main-3:1`), while an origin id is the card, which is what a reader compares.
 */
final readonly class MulliganOutcome
{
    /**
     * @param list<string> $setAsideCardIds in the order they sat in the hand (117.1)
     * @param list<string> $drawnCardIds    in the order they came off the deck (117.2)
     */
    public function __construct(
        public int $seatIndex,
        public string $policyName,
        public array $setAsideCardIds,
        public array $drawnCardIds,
    ) {
    }

    public function count(): int
    {
        return count($this->setAsideCardIds);
    }

    public function isKeep(): bool
    {
        return $this->setAsideCardIds === [];
    }
}
