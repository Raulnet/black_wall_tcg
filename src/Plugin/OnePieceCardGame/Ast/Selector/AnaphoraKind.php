<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Selector;

/**
 * **Which kind of anaphora a selector is** (one-piece E4/2.3): the three readings for which the schema REQUIRES
 * `refersTo`. The parser does not know the earlier selectors, so it leaves `refersTo` null and says which kind it read;
 * the caller, who does, resolves it ({@see ParsedSelector::withReferent()}).
 */
enum AnaphoraKind: string
{
    /** `it`, `them`, `they` — the category `pronoun`. */
    case Pronoun = 'pronoun';
    /** `the rest` — the category `rest_of_cards`: the cards looked at or revealed that have not moved yet. */
    case Rest = 'rest_of_cards';
    /** `that card`, `those cards`, `these` — the owner `demonstrative`. */
    case Demonstrative = 'demonstrative';
}
