<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Mulligan;

/**
 * Sets aside what the hand cannot play on turn 1 — **the policy KPI 11 assumes**, written as a
 * decision so that the gap eventually measured bears on *it* and not on something near it.
 *
 * KPI 11's model says a mulligan sets aside cards that are not the wanted one, "which is what
 * makes it a dig at all". Turned into a decision that a seat can actually take, that sentence
 * is this class, and its two clauses mirror `RiftboundResourceKpi::isPayable()` on purpose.
 *
 * **It predicts; it does not observe, and it cannot.** No Rune is channelled at rule 117 — the
 * Channel Phase belongs to a turn (315.3.b) and turns begin at rule 118 — so "playable on turn
 * 1" is a forecast made from two things a player genuinely knows:
 *
 * - how many Runes they will channel: 2 (315.3.b), plus 1 for the seat going second (485.7);
 * - whether their own Rune Deck can supply a card's Domains at all, which is a deck list fact.
 *
 * **Where it necessarily diverges from KPI 11, and this matters to whoever reads the result.**
 * KPI 11 averages over the Rune splits turn 1 can produce, because it answers a probability. A
 * policy has to *choose*, and there is nothing to average over at rule 117: it therefore tests
 * the deck's supply **ceiling** — could these Domains ever be paid — where the KPI weights
 * outcomes. The two are not the same predicate, and the difference is part of what the
 * measurement will show rather than something it should hide.
 *
 * **The tie-break is declared, not derived.** Rule 117.1 allows up to two cards and a hand of
 * four can hold three or four unplayable ones; nothing in the rules or in KPI 11 says which to
 * keep. This one sets aside the most expensive first — furthest from castable — and breaks
 * equal costs by hand position, which is arbitrary but deterministic. That choice is a property
 * of *this* policy, and being able to say so is exactly why policies carry a name.
 */
final class UnplayableFirstTurnPolicy implements MulliganPolicy
{
    public const NAME = 'unplayable_first_turn';

    public function name(): string
    {
        return self::NAME;
    }

    public function decide(MulliganView $view): MulliganDecision
    {
        $unplayable = [];
        foreach ($view->hand as $index => $card) {
            if (!$this->isPlayableOnTurnOne($card, $view)) {
                $unplayable[$index] = $card->convertedCost;
            }
        }

        return new MulliganDecision(self::NAME, $this->worstOf($unplayable));
    }

    /**
     * The same two clauses as `isPayable()`: the play must be affordable in Runes at all, and
     * a Power cost must be coverable by the card's own Domains.
     */
    private function isPlayableOnTurnOne(MulliganCardView $card, MulliganView $view): bool
    {
        if ($card->convertedCost > $view->runesAtTurnOne) {
            return false;
        }

        if ($card->powerCost <= 0) {
            return true;
        }

        return $view->runeSupplyFor($card->domainIds) >= $card->powerCost;
    }

    /**
     * The costliest unplayable cards, capped at rule 117.1's two, ties broken by hand position.
     *
     * `arsort` alone would not be enough: PHP's sort is stable since 8.0, but the guarantee
     * that matters here is that the *input* order is the hand order, so equal costs come out
     * lowest-index-first and the same hand always yields the same decision.
     *
     * @param array<int, int> $unplayable hand index => converted cost
     *
     * @return list<int>
     */
    private function worstOf(array $unplayable): array
    {
        arsort($unplayable);

        return array_slice(array_keys($unplayable), 0, MulliganDecision::MAX_SET_ASIDE);
    }
}
