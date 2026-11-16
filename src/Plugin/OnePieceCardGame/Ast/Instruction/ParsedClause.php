<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Selector\AnaphoraKind;

/**
 * **What the instruction parser read of one clause** (one-piece E4/2.4, `document/ast/instruction.md#contrat`):
 *
 * - `$instructions` — the `Instruction` nodes of the clause, in printed order, in the exact shape of
 *   `CardAst.schema.json` 1.1 (every field present; `_unparsed` only when text was left);
 * - `$next` — the context the next clause of the same effect is read in: the rank after these, the scope with their
 *   selectors;
 * - `$anaphora` — the anaphoras no earlier selector could take up (`refersTo: null`), by selector id;
 * - `$references` — every `Reference` read (a name, a type), whose `target` the assembler resolves against the corpus;
 * - `$replaces` — for a clause closed by `instead` whose own condition prints the replaced event (`… would …`), that
 *   event as the instruction `{prefix}.r`; `null` otherwise — a replaced event printed in the effect's header is read
 *   by {@see OnePieceInstructionParser::replaced()}.
 */
final readonly class ParsedClause
{
    public const RESOLVED = 'resolved';
    public const PARTIAL = 'partial';
    public const UNRESOLVED = 'unresolved';

    /**
     * @param list<array<string, mixed>>                     $instructions
     * @param array<string, AnaphoraKind>                    $anaphora
     * @param list<array{node: string, reference: string, text: string}> $references
     * @param array<string, mixed>|null                      $replaces
     */
    public function __construct(
        public array $instructions,
        public InstructionContext $next,
        public array $anaphora = [],
        public array $references = [],
        public ?array $replaces = null,
    ) {
    }

    /**
     * `resolved` when every node under the clause is resolved with no text left, `unresolved` when no instruction
     * read a verb, a predicate or options (an alternative, E4/2.4.2, has no verb of its own), `partial` otherwise.
     */
    public function status(): string
    {
        $read = false;
        foreach ($this->instructions as $instruction) {
            $read = $read || $instruction['verb'] !== null || $instruction['predicate'] !== null
                || $instruction['choices'] !== [];
        }
        if (!$read) {
            return self::UNRESOLVED;
        }
        $nodes = [...$this->instructions, ...($this->replaces === null ? [] : [$this->replaces])];

        return self::clean($nodes) ? self::RESOLVED : self::PARTIAL;
    }

    /** @param array<mixed> $node */
    private static function clean(array $node): bool
    {
        if (isset($node['_unparsed']) || (\array_key_exists('resolved', $node) && $node['resolved'] !== true)) {
            return false;
        }
        foreach ($node as $value) {
            if (\is_array($value) && !self::clean($value)) {
                return false;
            }
        }

        return true;
    }
}
