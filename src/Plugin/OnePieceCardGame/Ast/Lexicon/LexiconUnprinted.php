<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Lexicon;

/**
 * **An entry of a dictionary that has no printed form of its own in this language**, and why (one-piece E4/1.4):
 * the `permanent` category is the absence of a header, the `equal` comparator the absence of `or less` / `or more`,
 * the `state` filter is read through the forms of `card-states`. Listing it is the answer; leaving it out would be
 * a gap the lexicon test refuses.
 */
final readonly class LexiconUnprinted
{
    public function __construct(
        public LexiconEntry $entry,
        public string $reason,
    ) {
    }
}
