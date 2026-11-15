<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Legality;

/**
 * The verdict of one checklist (one-piece E2/2.3), as {@see OnePieceDeckVerdict} reads it — read by the serializer.
 *
 * Counts are counts of **checks** (lines of the checklist), not of cards: two failing lines are « 2 checks failing »
 * whatever the number of cards they accuse, and each card the tracked list signals is its own `OPEN` line, so its own
 * point to check by hand.
 */
final readonly class DeckVerdict
{
    /**
     * @param list<string> $failingSubjects the `subject` of each `FAIL` check, once each, in checklist order
     * @param list<int>    $culpritCardIds  the `cardIds` of the `FAIL` checks, once each, in checklist order
     */
    public function __construct(
        public DeckVerdictState $state,
        public int $failingCount,
        public int $openCount,
        public array $failingSubjects,
        public array $culpritCardIds,
    ) {
    }

    /** The screen's line (design spec §5.1), singular and plural each where they belong. */
    public function label(): string
    {
        return match ($this->state) {
            DeckVerdictState::NotLegal => sprintf(
                'Not legal — %d %s failing',
                $this->failingCount,
                $this->failingCount === 1 ? 'check' : 'checks',
            ),
            DeckVerdictState::ToCheck => sprintf(
                'Construction holds — %d %s to check by hand',
                $this->openCount,
                $this->openCount === 1 ? 'point' : 'points',
            ),
            DeckVerdictState::Legal => 'Legal',
        };
    }
}
