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
 * **There is no `against` any more, and that is a rule about information** (task E2/1.12). The
 * opponent's Main Deck is private, so their plan is not knowable: the plan faced is a hypothesis of
 * the seat's Knowledge (`Knowledge::opponentPlans()`, guideline §13 : « le plan affronté est une
 * hypothèse de la Connaissance, pas un champ du Playbook »), never a field of a playbook. The field
 * was `null` on all 34 derived playbooks, and the only reader passed `null` for the hypothesis, so
 * removing it changes no resolution. A v1 file still carries `against: null`; `DeckPlaybookLoader`
 * accepts and ignores it, and refuses any other value (the v1 schema allows only `null`).
 *
 * `null` for `onThePlay` means "whatever" — an entry that applies to both sides of the turn order.
 * It is the default entry, and a playbook without one has nothing to say
 * about a situation it did not foresee.
 */
final readonly class PlaybookEntry
{
    /**
     * @param string        $name      what this plan is called, for a report to name it
     * @param bool|null     $onThePlay the side of the turn order (115, 487.7); null applies to both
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
     * entry naming the side of the turn order beats the catch-all. The alternative — first match
     * wins — makes a playbook's meaning depend on how it was typed.
     */
    public function specificity(): int
    {
        return $this->onThePlay !== null ? 1 : 0;
    }

    public function matches(bool $onThePlay): bool
    {
        return $this->onThePlay === null || $this->onThePlay === $onThePlay;
    }
}
