<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook;

/**
 * One entry of a playbook: **what this deck keeps for, in one situation.**
 *
 * A playbook is not unique per deck, it is *indexed* — an aggro deck does not open the same way on
 * the play as on the draw, nor against a control deck as against another aggro. This class is one
 * cell of that table; `DeckPlaybook` holds the table and resolves it.
 *
 * <a id="hypothese"></a>
 * **`against` is a hypothesis, never a lookup, and that is a rule about information.** In a
 * sanctioned match the opponent registers a list, but their Main Deck stays private: **their plan
 * is not knowable.** So `against` says "when I believe I am facing this", supplied by whoever asks
 * — a player reading the board, or a caller declaring a matchup for a measurement. Nothing here
 * resolves it from the opposing deck's own playbook, and nothing may: that file exists, and
 * reading it during a match would be looking at the opponent's list.
 *
 * This is the same rule `MulliganView` enforces one layer down, for the same reason and by the
 * same means — the API simply does not offer the forbidden move, rather than trusting that nobody
 * makes it. `PROJECT_GUIDELINES.md` puts the opposing archetype behind live inference (a prior via
 * the Legend, refined by cards played); until that layer exists, a declared hypothesis is the
 * honest stand-in, and it is honest precisely because it is named as one.
 *
 * `null` on either axis means "whatever" — an entry that applies to both sides of the turn order,
 * or against any plan. It is the default entry, and a playbook without one has nothing to say
 * about a situation it did not foresee.
 */
final readonly class PlaybookEntry
{
    /**
     * @param string        $name      what this plan is called, for a report to name it
     * @param DeckPlan|null $against   the plan this entry is written for — a **belief** about the
     *                                 opponent, never read from them. Null applies to any
     * @param bool|null     $onThePlay the side of the turn order (115, 485.7); null applies to both
     * @param string        $criterion which `MulliganCriterion` judges a hand here, by name
     * @param list<array{name: string, groups: list<array{cards: list<string>, guaranteed?: bool}>}> $combos
     *                                 the combos this plan assembles, in KPI 6's own group shape so
     *                                 the criterion and the closed form stay one vocabulary. Empty
     *                                 unless `criterion` is the combo one
     * @param list<string>  $chains    the chains this plan runs, **by the key step 12's index
     *                                 writes** (`event:move_completed`). The chain itself is a
     *                                 derived fact about two cards; naming *which* one the deck
     *                                 plays is the declared part, and the split is the whole
     *                                 reason this field holds a key and not a card list — see
     *                                 `ChainDistanceCriterion`. A key the deck's own pairings do
     *                                 not produce is a plan the deck cannot run, and the caller
     *                                 that has the index says so out loud rather than measuring it
     */
    public function __construct(
        public string $name,
        public ?DeckPlan $against,
        public ?bool $onThePlay,
        public string $criterion,
        public array $combos = [],
        public array $chains = [],
    ) {
    }

    /**
     * How specifically this entry matches a situation — higher wins, and a tie cannot happen
     * because two entries with the same pair of axes are refused when the playbook is built.
     *
     * Specificity rather than declaration order, so that reordering a file changes nothing: an
     * entry naming both axes beats one naming a single axis, which beats the catch-all. The
     * alternative — first match wins — makes a playbook's meaning depend on how it was typed.
     */
    public function specificity(): int
    {
        return ($this->against !== null ? 2 : 0) + ($this->onThePlay !== null ? 1 : 0);
    }

    public function matches(?DeckPlan $opponentPlan, bool $onThePlay): bool
    {
        if ($this->onThePlay !== null && $this->onThePlay !== $onThePlay) {
            return false;
        }

        if ($this->against === null) {
            return true;
        }

        return $opponentPlan !== null && $this->against->equals($opponentPlan);
    }
}
