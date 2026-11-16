<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Segmentation;

/**
 * **What links a clause to the previous one** (one-piece E4/2.2) — the values of the schema's `Link`
 * (`Resources/Schema/CardAst.schema.json`); a clause with no connector printed has none (`null`).
 */
enum ClauseLink: string
{
    /** `Then,` does not bind: the clause applies even when the previous one could not (4.10.2). */
    case Then = 'then';
    /** A sentence opened by `If` after another binds to it: if the previous cannot apply, neither can it (4.10.1). */
    case If = 'if';
    /** `and` before a verb, or `;`: two clauses of one sentence; the rulebook does not define it. */
    case And = 'and';
}
