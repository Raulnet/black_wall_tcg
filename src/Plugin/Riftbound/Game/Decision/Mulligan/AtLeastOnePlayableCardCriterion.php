<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Mulligan;

/**
 * The criterion this project measured with before it could name one: **the hand holds at least one
 * card playable on turn 1.**
 *
 * It is KPI 11's question, and it stays word for word what it always was — this class wraps
 * `TurnOnePlayability` rather than restating it, because the same playability rule is read by
 * three callers under three different supplies (the policy's forecast, the measurement's realised
 * top-of-deck, the KPI's enumeration) and the three answers are only comparable while the rule
 * itself has one home. Restating it here would have made this class a fourth definition wearing
 * the same name.
 *
 * **Measured, it saturates**, and that is why step 10 exists rather than a taste for generality:
 * on the 34 corpus decks `openingHandKeep.keepable` runs from 0.502 to 0.986, and **20 of them sit
 * at 0.90 or above**. Worse, the four decks it scores highest are combo decks — `Lux Infinite
 * Combo` at 0.983 — whose plan is not "have something to play" but "have the pieces". The
 * criterion is not wrong; it is least informative exactly where a deck's plan differs most from
 * it. See `document/deck-analyse/roadmap.md#etape-10-sature`.
 *
 * A second criterion may therefore only push these numbers **down**: it adds a demand to hands
 * that already satisfied the only one being made of them. A value that rose would be a defect.
 */
final class AtLeastOnePlayableCardCriterion implements MulliganCriterion
{
    public const NAME = 'at_least_one_playable_card';

    public function __construct(
        private readonly TurnOnePlayability $playability,
    ) {
    }

    public function name(): string
    {
        return self::NAME;
    }

    public function isSatisfied(array $hand, int $resources, array $supply): bool
    {
        return $this->playability->holdsAPlayableCard($hand, $resources, $supply);
    }
}
