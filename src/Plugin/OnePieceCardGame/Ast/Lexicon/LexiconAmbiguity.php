<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Lexicon;

/**
 * **A form that leads to more than one entry, declared** (one-piece E4/1.4, `document/ast/lexicon.md#ambiguites`).
 * Two relations, closed by the schema:
 *
 * - `choice` — the form is ONE of its candidates, and the parser decides which: `give` is `give_don` or
 *   `give_modifier`, `Life cards` a selector category or a zone. The lexicon never picks: it returns every
 *   candidate, and `$resolution` says in words what the parser decides on;
 * - `compound` — the form is ALL its candidates at once: `with a cost of {n} to {m}` is the `cost` filter and the
 *   `between` comparator.
 *
 * A form listed under two entries without such a declaration is a defect the lexicon test refuses.
 */
final readonly class LexiconAmbiguity
{
    public const RELATIONS = ['choice', 'compound'];

    /**
     * @param list<LexiconEntry> $candidates
     */
    public function __construct(
        public string $form,
        public array $candidates,
        public string $relation,
        public string $resolution,
    ) {
    }
}
