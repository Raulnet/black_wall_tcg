<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Cost;

use App\Plugin\OnePieceCardGame\Ast\Selector\AnaphoraKind;

/**
 * **What the cost parser read of an activation cost** (one-piece E4/2.5, `document/ast/cost.md`).
 *
 * - `$node` — the `Cost` node in the exact shape of `CardAst.schema.json` 1.1: `id`, `source`, `resolved`,
 *   `_unparsed` when text was left, `optional`, `actions` in printed order;
 * - `$anaphora` — the selectors of its instructions that are anaphoras (`it`), by id, with their kind: their
 *   `refersTo` is `null`, and the schema requires it, so such a node is not yet an artifact node — the caller who
 *   knows the earlier selectors fills it.
 */
final readonly class ParsedCost
{
    public const RESOLVED = 'resolved';
    public const PARTIAL = 'partial';
    public const UNRESOLVED = 'unresolved';

    /**
     * @param array<string, mixed>        $node
     * @param array<string, AnaphoraKind> $anaphora
     */
    public function __construct(
        public array $node,
        public array $anaphora = [],
    ) {
    }

    /** Whether every action was read, resolved, with no text left. */
    public function isFullyResolved(): bool
    {
        return $this->node['resolved'] === true && !isset($this->node['_unparsed']);
    }

    /**
     * `resolved` (everything read), `partial` (at least one action read — a symbol, `DON!! −X`, or a verb —, text
     * or a node left unresolved), or `unresolved` (no action read at all).
     */
    public function status(): string
    {
        if ($this->isFullyResolved()) {
            return self::RESOLVED;
        }
        foreach ($this->actions() as $action) {
            if (!isset($action['instruction']) || $action['instruction']['verb'] !== null
                || $action['instruction']['choices'] !== []) {
                return self::PARTIAL;
            }
        }

        return self::UNRESOLVED;
    }

    /** @return list<array<string, mixed>> */
    public function actions(): array
    {
        return array_values((array) $this->node['actions']);
    }
}
