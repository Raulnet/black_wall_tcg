<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Ledger;

/**
 * **One remainder of a card** (one-piece E4/4.3.1): what the ledger names, once — the printed text a node did not
 * read, with the node that holds it and the reason it is a remainder (`kind`, a closed list of
 * `Resources/Dictionary/card-ledger.json`):
 *
 * - `fragment` — one `_unparsed` fragment, its node being the object that holds it;
 * - `cause` — a node that carries its own `unresolved` diagnostic (an effect with no category), its text the node's;
 * - `silent` — a node unresolved and reported nowhere, a defect of the diagnostics: counted, never lost;
 * - `anonymous` — a node without an id unresolved under a RESOLVED holder, which nothing else would name;
 * - `no_face` — a card without an English face: no node, no text.
 *
 * An `ancestor` node (unresolved only because a node it holds is) is NOT a remainder: what it holds is, and naming it
 * a second time would count one unread text twice.
 */
final readonly class Remainder
{
    public function __construct(
        public string $section,
        public ?string $node,
        public string $kind,
        public string $text,
    ) {
    }
}
