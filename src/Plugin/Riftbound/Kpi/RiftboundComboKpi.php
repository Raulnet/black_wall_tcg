<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Kpi;

use App\Core\Game\Entity\Classification;
use App\Core\Math\Hypergeometric;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;

/**
 * KPI 6 — the probability of holding at least one card of **each** group of a pair at the
 * same time.
 *
 * It gets a class of its own despite being a single KPI because it is the only one that
 * reasons on *sets of cards* rather than on one card at a time: resolving the pair,
 * deduplicating the groups and combining them by inclusion-exclusion is a different kind of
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
     * Inclusion-exclusion: `P(A∩B) = 1 − P(¬A) − P(¬B) + P(¬A∩¬B)`.
     *
     * A group holding the Chosen Champion is `guaranteed`: that copy sits in the Champion
     * Zone from the start of the game and can be played straight from there (rules 108.3.d,
     * 419.1.a), so it is never drawn for. The pair then reduces to the probability of drawing
     * the other group — which is what the first measurement of this KPI got wrong, by a
     * factor of 3 to 10 (`src/Plugin/Riftbound/document/deck-analyse/verification.md#bugs-trouves`).
     *
     * With no `combos` parameter the pair is derived from the deck: its champion units
     * against its gear, the association rule 103.2.a describes.
     *
     * @return list<array{
     *     name: string,
     *     groupA: array{cards: list<string>, copies: int, guaranteed: bool},
     *     groupB: array{cards: list<string>, copies: int, guaranteed: bool},
     *     byTurn: array<int, float>
     * }>
     */
    public function comboProbabilities(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $combos = [];
        foreach ($this->resolveCombos($composition, $window) as $combo) {
            $groupA = $window->group($composition, $combo['groupA']);
            $groupB = $window->group($composition, array_diff($combo['groupB'], $combo['groupA']));
            if ($this->isEmptyGroup($groupA) || $this->isEmptyGroup($groupB)) {
                continue;
            }

            $byTurn = [];
            foreach ($window->turns as $turn) {
                $byTurn[$turn] = $window->round($this->comboProbability(
                    $window->mainDeckSize,
                    $groupA,
                    $groupB,
                    $window->cardsSeen($turn),
                ));
            }

            $combos[] = [
                'name' => $combo['name'],
                'groupA' => $groupA,
                'groupB' => $groupB,
                'byTurn' => $byTurn,
            ];
        }

        return $combos;
    }

    /**
     * The declared combos, or the champion/gear pair of rule 103.2.a when none is given.
     *
     * @return list<array{name: string, groupA: list<string>, groupB: list<string>}>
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

        return [['name' => 'champion_gear', 'groupA' => $champions, 'groupB' => $gear]];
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
     * @param array{cards: list<string>, copies: int, guaranteed: bool} $groupA
     * @param array{cards: list<string>, copies: int, guaranteed: bool} $groupB
     */
    private function comboProbability(int $deckSize, array $groupA, array $groupB, int $seen): float
    {
        if ($groupA['guaranteed'] && $groupB['guaranteed']) {
            return 1.0;
        }

        if ($groupA['guaranteed']) {
            return $this->hypergeometric->atLeastOne($deckSize, $groupB['copies'], $seen);
        }

        if ($groupB['guaranteed']) {
            return $this->hypergeometric->atLeastOne($deckSize, $groupA['copies'], $seen);
        }

        return 1
            - $this->hypergeometric->none($deckSize, $groupA['copies'], $seen)
            - $this->hypergeometric->none($deckSize, $groupB['copies'], $seen)
            + $this->hypergeometric->none($deckSize, $groupA['copies'] + $groupB['copies'], $seen);
    }
}
