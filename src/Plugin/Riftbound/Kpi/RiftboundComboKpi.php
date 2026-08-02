<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Kpi;

use App\Core\Game\Entity\Classification;
use App\Core\Math\Hypergeometric;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;

/**
 * KPI 6 — the probability of holding at least one card of **each** group of a combo at the
 * same time, for any number of groups.
 *
 * It gets a class of its own despite being a single KPI because it is the only one that
 * reasons on *sets of cards* rather than on one card at a time: resolving the groups,
 * making them disjoint and combining them by inclusion-exclusion is a different kind of
 * work from "probability of drawing this card", and folding it into the draw family would
 * put a third of that class's code behind a single payload.
 */
final class RiftboundComboKpi
{
    public function __construct(
        private readonly Hypergeometric $hypergeometric,
    ) {
    }

    /**
     * Probability of holding at least one card of **every** group of a combo at once, for any
     * number of groups.
     *
     * General inclusion-exclusion over the complements, summed on the subsets of groups:
     *
     *     P(all present) = Σ over S ⊆ groups of (−1)^|S| × P(none of the cards in S)
     *
     * The two-group form this KPI started with —
     * `P(A∩B) = 1 − P(¬A) − P(¬B) + P(¬A∩¬B)` — is exactly the `|groups| = 2` case, so nothing
     * was replaced: a pair is a combo with two groups. `docs/PROJECT_GUIDELINES.md` §5.5 talks
     * about chains of 2 to 3 cards, which the pair form could not express at all.
     *
     * **The groups must be disjoint, and this method makes them so.** Inclusion-exclusion
     * folds a subset by summing its copies, so a card appearing in two groups would be counted
     * twice in that sum and the result would be wrong — silently, since the number stays in
     * `[0, 1]`. Each group therefore keeps only the cards no earlier group already claimed.
     * Declaration order decides who keeps a shared card, which is why it is stated here rather
     * than left to chance.
     *
     * A group holding the Chosen Champion is `guaranteed`: that copy sits in the Champion Zone
     * from the start and can be played straight from there (rules 108.3.d, 419.1.a), so it is
     * never drawn for. Guaranteed groups drop out of the inclusion-exclusion entirely — they
     * are always satisfied — leaving the probability of the remaining ones. Getting that wrong
     * is what made the first measurement of this KPI too low by a factor of 3 to 10
     * (`src/Plugin/Riftbound/document/deck-analyse/verification.md#bugs-trouves`).
     *
     * With no `combos` parameter, one pair is derived from the deck: its champion units against
     * its gear, the association rule 103.2.a describes.
     *
     * @return list<array{
     *     name: string,
     *     groups: list<array{cards: list<string>, copies: int, guaranteed: bool}>,
     *     byTurn: array<int, float>
     * }>
     */
    public function comboProbabilities(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $combos = [];
        foreach ($this->resolveCombos($composition, $window) as $combo) {
            $groups = $this->disjointGroups($composition, $window, $combo['groups']);
            if ($groups === []) {
                continue;
            }

            $byTurn = [];
            foreach ($window->turns as $turn) {
                $byTurn[$turn] = $window->round($this->comboProbability(
                    $window->mainDeckSize,
                    $groups,
                    $window->cardsSeen($turn),
                ));
            }

            $combos[] = ['name' => $combo['name'], 'groups' => $groups, 'byTurn' => $byTurn];
        }

        return $combos;
    }

    /**
     * Resolves each declared group against the deck, dropping from every group the cards an
     * earlier one already claimed. A combo where any group ends up empty is dropped whole: it
     * cannot be assembled, and reporting a probability for it would answer about a different
     * combo.
     *
     * @param list<list<string>> $declared
     *
     * @return list<array{cards: list<string>, copies: int, guaranteed: bool}>
     */
    private function disjointGroups(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
        array $declared,
    ): array {
        $claimed = [];
        $groups = [];

        foreach ($declared as $originIds) {
            $group = $window->group($composition, array_values(array_diff($originIds, $claimed)));
            if ($this->isEmptyGroup($group)) {
                return [];
            }

            $claimed = array_merge($claimed, $originIds);
            $groups[] = $group;
        }

        return count($groups) >= 2 ? $groups : [];
    }

    /**
     * The declared combos, or the champion/gear pair of rule 103.2.a when none is given.
     *
     * @return list<array{name: string, groups: list<list<string>>}>
     */
    private function resolveCombos(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        if ($window->parameters['combos'] !== []) {
            return $window->parameters['combos'];
        }

        $champions = $this->cardsClassifiedAs($composition, Classification::CATEGORY_SUPER_TYPE, 'champion');

        // The Champion Zone copy belongs to the group even when the main deck holds no
        // second copy of it (rule 103.2.a.1).
        $championOriginId = $composition->chosenChampion?->getOriginId();
        if ($championOriginId !== null && !in_array($championOriginId, $champions, true)) {
            $champions[] = $championOriginId;
        }

        $gear = $this->cardsClassifiedAs($composition, Classification::CATEGORY_CARD_TYPE, 'gear');
        if ($champions === [] || $gear === []) {
            return [];
        }

        return [['name' => 'champion_gear', 'groups' => [$champions, $gear]]];
    }

    /**
     * @return list<string> origin ids of the main deck cards carrying that classification
     */
    private function cardsClassifiedAs(
        RiftboundDeckComposition $composition,
        string $category,
        string $originId,
    ): array {
        $matching = [];
        foreach ($composition->mainCards as $cardOriginId => $entry) {
            foreach ($entry['card']->getClassifications() as $classification) {
                if ($classification->getCategory() === $category
                    && $classification->getOriginId() === $originId) {
                    $matching[] = (string) $cardOriginId;
                    break;
                }
            }
        }

        return $matching;
    }

    /**
     * @param array{cards: list<string>, copies: int, guaranteed: bool} $group
     */
    private function isEmptyGroup(array $group): bool
    {
        return $group['copies'] === 0 && !$group['guaranteed'];
    }

    /**
     * `P(all groups present) = Σ over S ⊆ groups of (−1)^|S| × none(deck, Σ copies in S, seen)`.
     *
     * `none(N, k, d)` is the probability of drawing none of `k` marked cards, so the term for
     * a subset is "none of any group in S" — which only equals a sum of copies because the
     * groups are disjoint by then (`disjointGroups()`).
     *
     * Guaranteed groups are removed before the sum rather than given a probability of 1: the
     * Champion Zone copy is not drawn, so folding it in as a certain draw would inflate the
     * copy counts of every subset it appears in. With all groups guaranteed the answer is a
     * flat 1.0.
     *
     * The subsets are enumerated by counting bits, which is 2^n terms — n is the number of
     * groups a human declared for one combo, so this is a handful of terms, not a cost.
     *
     * @param list<array{cards: list<string>, copies: int, guaranteed: bool}> $groups
     */
    private function comboProbability(int $deckSize, array $groups, int $seen): float
    {
        $drawn = [];
        foreach ($groups as $group) {
            if (!$group['guaranteed']) {
                $drawn[] = $group['copies'];
            }
        }

        if ($drawn === []) {
            return 1.0;
        }

        $probability = 0.0;
        $subsets = 1 << count($drawn);

        for ($mask = 0; $mask < $subsets; ++$mask) {
            $copies = 0;
            $size = 0;
            foreach ($drawn as $index => $groupCopies) {
                if (($mask >> $index & 1) === 1) {
                    $copies += $groupCopies;
                    ++$size;
                }
            }

            $sign = $size % 2 === 0 ? 1 : -1;
            $probability += $sign * $this->hypergeometric->none($deckSize, $copies, $seen);
        }

        return max(0.0, min(1.0, $probability));
    }
}
