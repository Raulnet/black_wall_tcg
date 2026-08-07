<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Mulligan;

use InvalidArgumentException;

/**
 * The criterion a combo deck actually opens on: **the hand holds at least one card of every group
 * of a named combo.**
 *
 * It is KPI 6's question, word for word, and asked of a realised hand instead of computed in
 * closed form — the same relation `AtLeastOnePlayableCardCriterion` has with KPI 11. Restating the
 * definition rather than borrowing it would have produced a second meaning of "the combo is
 * assembled", and the simulated number would then differ from `comboProbabilities` for a reason
 * nobody could name.
 *
 * **Why this criterion and not another.** Step 10's task 0 measured `openingHandKeep.keepable` over
 * the 34 corpus decks: the four decks it scores *highest* are combo decks — `Lux Infinite Combo`
 * at 0.983 — because "can I play something on turn 1" is trivially true for a cheap deck and says
 * nothing about whether the hand can do what the deck is for. The corpus named this criterion; it
 * was not chosen for symmetry.
 *
 * <a id="guaranteed"></a>
 * **A `guaranteed` group is already satisfied and must not be looked for in hand.** The Chosen
 * Champion sits in the Champion Zone from the start and is played straight from there (rules
 * 108.3.d, 419.1.a), so it is never drawn — demanding it in hand would make the criterion answer
 * "no" on hands that hold the whole combo. This is not a hypothetical: getting the same rule wrong
 * made the first measurement of KPI 6 too low by a factor of 3 to 10
 * (`document/deck-analyse/verification.md#bugs-trouves`).
 *
 * **The name carries the combo.** `MulliganPolicyCatalog` already learned this lesson on the other
 * axis — `declared` alone named a *family* rather than a strategy, and the round trip is what
 * revealed it. A deck has many combos (47 recursion and 10 tribal on the corpus), so a bare
 * `all_combo_groups_in_hand` would let two measurements of two different plans sit in one field
 * looking comparable. That is the step's second prohibition, and the suffix is what avoids it.
 */
final class HoldsComboPiecesCriterion implements MulliganCriterion
{
    public const NAME = 'all_combo_groups_in_hand';

    /** @var list<list<string>> the groups still to be found in hand, guaranteed ones already dropped */
    private readonly array $required;

    /**
     * @param string $comboName the combo's own name, as KPI 6 publishes it — what makes two
     *                          measurements of two plans distinguishable
     * @param list<array{cards: list<string>, guaranteed?: bool}> $groups KPI 6's `groups`, taken in
     *                          its own shape so the two stay one vocabulary rather than two
     */
    public function __construct(
        private readonly string $comboName,
        array $groups,
    ) {
        $required = [];
        foreach ($groups as $group) {
            if (($group['guaranteed'] ?? false) === true) {
                continue;
            }
            $cards = array_values(array_unique($group['cards']));
            if ($cards !== []) {
                $required[] = $cards;
            }
        }

        // A combo with no group at all is a caller's mistake, and it would answer "satisfied"
        // for every hand ever measured — a criterion that is always true is worse than none,
        // because it produces a column of 1.0 that looks like a finding. Refused here rather
        // than deeper: this is the criterion's own invariant, not the CLI's.
        if ($groups === []) {
            throw new InvalidArgumentException(
                sprintf('Combo "%s" declares no group, so no hand could ever fail to assemble it.', $comboName),
            );
        }

        $this->required = $required;
    }

    public function name(): string
    {
        return self::NAME . ':' . $this->comboName;
    }

    /**
     * Every required group must put a card in the hand. `$resources` and `$supply` are ignored on
     * purpose: assembling a combo is a question about *which cards* are held, not about paying for
     * them this turn. Reading them here would quietly make this criterion a conjunction of two
     * plans, which the step forbids summing.
     */
    public function isSatisfied(array $hand, int $resources, array $supply): bool
    {
        // No group left to find IS legitimately always true: a combo whose every group is
        // guaranteed sits in the Champion Zone and is assembled before a card is drawn. That is
        // a real answer, unlike a combo declared with no group at all — refused at construction.
        $held = [];
        foreach ($hand as $card) {
            $held[$card->cardId] = true;
        }

        foreach ($this->required as $group) {
            $found = false;
            foreach ($group as $cardId) {
                if (isset($held[$cardId])) {
                    $found = true;
                    break;
                }
            }

            if (!$found) {
                return false;
            }
        }

        return true;
    }

    /** How many groups this hand actually has to supply — 0 when every group is guaranteed. */
    public function requiredGroupCount(): int
    {
        return count($this->required);
    }
}
