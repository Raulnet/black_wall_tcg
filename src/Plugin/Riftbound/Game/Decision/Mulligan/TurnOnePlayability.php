<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Mulligan;

/**
 * Whether a card can be played on turn 1 — **one predicate, two supplies**, and that is the whole
 * reason it is a class rather than a private method.
 *
 * `UnplayableFirstTurnPolicy` asks it with the seat's **deck composition** as the supply: could
 * these Domains ever be paid? That is a ceiling, and it is all a policy can know at rule 117,
 * where no Rune is channelled yet.
 *
 * The measurement asks the same question with the **runes actually on top of the shuffled Rune
 * Deck** as the supply. Realised instead of forecast.
 *
 * Keeping the two in one place is what makes the measured gap mean something: if the policy
 * optimised one predicate and the measurement scored another, the difference between them would
 * be a difference between two definitions rather than between a forecast and an outcome. The
 * supply is the variable; the rule is not.
 *
 * Both clauses mirror `RiftboundResourceKpi::isPayable()`, which is the KPI 11 side of the same
 * question, so the three answers stay comparable.
 */
final class TurnOnePlayability
{
    /**
     * @param array<string, int> $supply Domain origin id => how many Runes of it are available,
     *                                   whether that means "in the deck" or "on top of it"
     */
    public function isPayable(MulliganCardView $card, int $resources, array $supply): bool
    {
        if ($card->convertedCost > $resources) {
            return false;
        }

        if ($card->powerCost <= 0) {
            return true;
        }

        $available = 0;
        foreach ($card->domainIds as $domainId) {
            $available += $supply[$domainId] ?? 0;
        }

        return $available >= $card->powerCost;
    }

    /**
     * @param list<MulliganCardView> $hand
     * @param array<string, int>     $supply
     */
    public function holdsAPlayableCard(array $hand, int $resources, array $supply): bool
    {
        foreach ($hand as $card) {
            if ($this->isPayable($card, $resources, $supply)) {
                return true;
            }
        }

        return false;
    }
}
