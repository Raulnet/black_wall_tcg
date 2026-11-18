<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Draft;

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
 *   the order, « in any order »): every permutation of each size is an option, never the state's order alone.
 *
 * **A choice with one possible result poses no request** (`only()`): « piocher 2 », « défausser 2 » from a hand of
 * two, « jusqu'à 1 » with nothing to choose from.
 */
#[Draft]
final readonly class Pick
{
    /**
     * @param list<string> $candidates
     * @param list<int>    $sizes
     * @param list<list<string>>|null $choices
     */
    public function __construct(
        public array $candidates,
        public array $sizes,
        public bool $byCount,
        public bool $ordered = false,
        public ?array $choices = null,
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
            array_push($options, ...($this->ordered
                ? self::permutations($this->candidates, $size)
                : self::combinations($this->candidates, $size)));
        }

        return $options;
    }

    /** @return list<string>|null the one designation possible, or null when the player must choose */
    public function only(): ?array
    {
        $options = $this->options();

        return 1 === count($options) ? $options[0] : null;
    }

    /** @param list<string> $ids */
    public function allows(array $ids): bool
    {
        return in_array($ids, $this->options(), true);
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
