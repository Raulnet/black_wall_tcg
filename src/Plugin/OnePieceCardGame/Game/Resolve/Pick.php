<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\Arrangement;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;

/**
 * What a selector lets the player of the effect choose, at the moment its instruction applies (8.4.4, 4.8.1).
 *
 * <a id="ce-qu-on-choisit"></a>
 * - `candidates` — the identities it may designate, in the state's order;
 * - `sizes` — how many it may designate: one size for an exact number (« autant que possible », 8.4.4.1: the number
 *   asked, or all the candidates when there are fewer), every size from 0 for « jusqu'à » (4.8.1);
 * - `byCount` — the candidates are not told apart, only their number is chosen: the top cards of a deck (taken in
 *   order from the top, hidden) or DON!! cards (interchangeable, 3.9.2, the first ones in identity order);
 * - `ordered` — the ORDER of the designation is the choice (3.1.7: several cards placed at once, their owner decides
 *   the order, « in any order »): every permutation of each size is an option, never the state's order alone;
 * - `bySelection` — the cards chosen are placed in the order they were SELECTED (3.1.7, ADR 0302: cards trashed
 *   together): every permutation of each choice is an option too, but it answers « which cards », with no second
 *   question — a `choose_target`, not a « Placer dans cet ordre »;
 * - `sides` — each card designated goes to the top or the bottom of a deck, in the order chosen (ADR 0277, 0280,
 *   0308): the answer also says how many go to the top (`Request/Arrangement`);
 * - `required` — candidates every designation names: « place this card and 1 card from your hand … in any order »
 *   orders the card itself with the one chosen (ADR 0348, `Cost/CostPart#avec-cette-carte`).
 *
 * **A choice with one possible result poses no request** (`only()`): « piocher 1 », « défausser 1 » from a hand of
 * one, « jusqu'à 1 » with nothing to choose from — « défausser 2 » from a hand of two asks the order of selection, and
 * one card that goes to the top or the bottom asks where.
 *
 * <a id="verifiee"></a>
 * **A choice whose order is part of the answer is offered VERIFIED** (`legal()`, ADR 0301, ADR 0310): one
 * `Arrangement` — its candidates, its sizes, top or bottom — instead of one action per permutation (n! of them), and
 * « Ne rien choisir » beside it when none may be chosen. `allows()` checks a designation without enumerating, so the
 * applier and the offer judge the same answer the same way. The other choices stay enumerated.
 */
#[Draft]
final readonly class Pick
{
    /**
     * @param list<string> $candidates
     * @param list<int>    $sizes
     * @param list<list<string>>|null $choices
     * @param list<string>            $required
     */
    public function __construct(
        public array $candidates,
        public array $sizes,
        public bool $byCount,
        public bool $ordered = false,
        public ?array $choices = null,
        public bool $bySelection = false,
        public bool $sides = false,
        public array $required = [],
    ) {
    }

    /**
     * The designations themselves, when no size describes them: one per distribution of DON!! by origin
     * (`Cost/ReturnChoices`, `DonReturns`) — two DON!! of one origin are interchangeable, two of different ones not.
     *
     * @param list<list<string>> $choices
     */
    public static function among(array $choices): self
    {
        $candidates = array_values(array_unique(array_merge([], ...$choices)));
        $sizes = array_values(array_unique(array_map('count', $choices)));

        return new self($candidates, $sizes, false, false, $choices);
    }

    /**
     * 3.1.7 — all the candidates, in the order the player chooses: one option per permutation (n! of them — 120 for
     * five cards), none asked when there is at most one candidate.
     *
     * @param list<string> $candidates
     */
    public static function inOrder(array $candidates): self
    {
        return new self($candidates, [count($candidates)], false, true);
    }

    /** @param list<string> $candidates */
    public static function exactly(int $count, array $candidates, bool $byCount): self
    {
        return new self($candidates, [min($count, count($candidates))], $byCount);
    }

    /** @param list<string> $candidates */
    public static function upTo(int $count, array $candidates, bool $byCount): self
    {
        return new self($candidates, range(0, min($count, count($candidates))), $byCount);
    }

    /**
     * 3.1.7, ADR 0302 — the same choice, where the ORDER the cards are selected in is the order they are placed in:
     * cards trashed together stack in the order of their selection, with no second question.
     */
    public function inSelectionOrder(): self
    {
        return new self($this->candidates, $this->sizes, $this->byCount, $this->ordered, $this->choices, !$this->byCount);
    }

    /**
     * ADR 0348 — the same choice, every designation naming `$required` (`Cost/CostPart#avec-cette-carte`).
     *
     * @param list<string> $required among the candidates
     */
    public function requiring(array $required): self
    {
        return new self(
            $this->candidates,
            $this->sizes,
            $this->byCount,
            $this->ordered,
            $this->choices,
            $this->bySelection,
            $this->sides,
            $required,
        );
    }

    /** ADR 0277, 0280, 0308 — the same choice, in the order chosen, each card to the top or the bottom of a deck. */
    public function withSides(): self
    {
        return new self($this->candidates, $this->sizes, false, true, null, false, true);
    }

    /** [Above](#verifiee) — whether the answer is a verified one: an order to give, or a top and a bottom. */
    public function arranged(): bool
    {
        return null === $this->choices && !$this->byCount
            && ($this->sides || (($this->ordered || $this->bySelection) && max([0, ...$this->sizes]) >= 2));
    }

    /**
     * [Above](#verifiee) — the answers the player may give: one `Arrangement` (and « Ne rien choisir ») when the order
     * is part of the answer, else one action per designation.
     *
     * @return list<LegalAction|Arrangement>
     */
    public function legal(): array
    {
        $kind = $this->ordered ? ActionKind::PlaceInOrder : ActionKind::ChooseTarget;
        if (!$this->arranged()) {
            return array_map(
                static fn (array $ids): LegalAction => [] === $ids
                    ? new LegalAction(ActionKind::ChooseNothing)
                    : new LegalAction($kind, $ids),
                $this->options(),
            );
        }
        $sizes = array_values(array_filter($this->sizes, static fn (int $size): bool => $size > 0));
        $none = in_array(0, $this->sizes, true) ? [new LegalAction(ActionKind::ChooseNothing)] : [];

        $arrangement = new Arrangement($kind, $this->candidates, $sizes, $this->sides, $this->required);

        return [] === $sizes ? $none : [...$none, $arrangement];
    }

    /** @return list<list<string>> every designation the player may answer, smallest first */
    public function options(): array
    {
        if (null !== $this->choices) {
            return $this->choices;
        }
        $options = [];
        foreach ($this->sizes as $size) {
            if ($this->byCount) {
                $options[] = array_slice($this->candidates, 0, $size);
                continue;
            }
            array_push($options, ...($this->ordered || $this->bySelection
                ? self::permutations($this->candidates, $size)
                : self::combinations($this->candidates, $size)));
        }

        return [] === $this->required ? $options : array_values(array_filter(
            $options,
            fn (array $ids): bool => [] === array_diff($this->required, $ids),
        ));
    }

    /**
     * The one designation possible, or null when the player must choose — counted, never enumerated: one size, and
     * nothing left to choose within it (no card, every card unordered, the one card of an order) — never with `sides`,
     * where one card still goes to the top or the bottom.
     *
     * @return list<string>|null
     */
    public function only(): ?array
    {
        if (null !== $this->choices) {
            return 1 === count($this->choices) ? $this->choices[0] : null;
        }
        if (1 !== count($this->sizes)) {
            return null;
        }
        $size = $this->sizes[0];
        $count = count($this->candidates);
        $single = match (true) {
            0 === $size, $this->byCount => true,
            $this->sides => false,
            $this->ordered || $this->bySelection => 1 === $size && 1 === $count,
            default => $size === $count,
        };

        return $single ? array_slice($this->candidates, 0, $size) : null;
    }

    /**
     * Whether the player may answer the designation `$ids` — checked, never enumerated: a size allowed, the first cards
     * of a choice of number, cards among the candidates and each once, in the candidates' order unless the order is
     * the choice.
     *
     * @param list<string> $ids
     */
    public function allows(array $ids): bool
    {
        if (null !== $this->choices) {
            return in_array($ids, $this->choices, true);
        }
        if (!in_array(count($ids), $this->sizes, true)) {
            return false;
        }
        if ($this->byCount) {
            return $ids === array_slice($this->candidates, 0, count($ids));
        }
        if (count(array_unique($ids)) !== count($ids) || [] !== array_diff($ids, $this->candidates)
            || [] !== array_diff($this->required, $ids)) {
            return false;
        }

        return $this->ordered || $this->bySelection || $ids === array_values(array_intersect($this->candidates, $ids));
    }

    /**
     * @param list<string> $items
     *
     * @return list<list<string>> the subsets of `$size` items, each in the items' order
     */
    private static function combinations(array $items, int $size): array
    {
        if (0 === $size) {
            return [[]];
        }
        $combinations = [];
        foreach ($items as $index => $item) {
            foreach (self::combinations(array_slice($items, $index + 1), $size - 1) as $rest) {
                $combinations[] = [$item, ...$rest];
            }
        }

        return $combinations;
    }

    /**
     * @param list<string> $items
     *
     * @return list<list<string>> the arrangements of `$size` items, in the items' order first
     */
    private static function permutations(array $items, int $size): array
    {
        if (0 === $size) {
            return [[]];
        }
        $permutations = [];
        foreach ($items as $index => $item) {
            $others = $items;
            unset($others[$index]);
            foreach (self::permutations(array_values($others), $size - 1) as $rest) {
                $permutations[] = [$item, ...$rest];
            }
        }

        return $permutations;
    }
}
