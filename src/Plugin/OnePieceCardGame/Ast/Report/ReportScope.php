<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Report;

use App\Plugin\OnePieceCardGame\Ast\Generation\CardSetIndex;

/**
 * **The Sets a report counts, and their numbers** (one-piece E4/4.2): every Set of the tracked corpus in the order of
 * its `sets[]` (the selector's), or only those `--set` names (a `code` or a `seriesId`). A number belongs to the Set
 * of its BASE card ({@see CardSetIndex}): a number reprinted elsewhere is counted once, as it has one artifact.
 */
final class ReportScope
{
    /** @param array<string, list<string>> $sets label => numbers */
    private function __construct(public readonly array $sets, public readonly bool $full)
    {
    }

    /**
     * @param list<string> $names the `--set` asked; none = every Set
     *
     * @throws \InvalidArgumentException when a name is no Set of the corpus
     */
    public static function of(CardSetIndex $index, array $names): self
    {
        $all = $index->bySet();
        if ($names === []) {
            return new self($all, true);
        }
        $sets = [];
        foreach ($names as $name) {
            $numbers = $index->numbersOf($name);
            if ($numbers === null) {
                throw new \InvalidArgumentException("Aucun Set « {$name} » dans le corpus (un code ou un seriesId).");
            }
            foreach ($all as $label => $members) {
                if ($members === $numbers) {
                    $sets[$label] = $members;
                }
            }
        }
        $ordered = array_intersect_key($all, $sets);

        return new self($ordered, false);
    }

    /** @return list<string> every number of the scope, Set by Set */
    public function numbers(): array
    {
        return array_merge([], ...array_values($this->sets));
    }
}
