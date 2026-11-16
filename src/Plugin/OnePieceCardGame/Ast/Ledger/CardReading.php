<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Ledger;

use App\Plugin\OnePieceCardGame\Ast\Report\ArtifactNodes;
use App\Plugin\OnePieceCardGame\Ast\Report\NodeClass;
use App\Plugin\OnePieceCardGame\Ast\Report\ReportNode;

/**
 * **What one artifact says of its card, for the ledger** (one-piece E4/4.3.1): its effects, how many are resolved, its
 * nodes `resolved: false`, its remainders ({@see Remainder}) and its state. Read by the classes of `Ast/Report/`
 * ({@see ArtifactNodes}, {@see NodeClass}) — the classes `report-unresolved` and `report-unparsed` count with —, never
 * recounted another way.
 *
 * The state, a closed list of `Resources/Dictionary/card-ledger.json`:
 *
 * - `refused` — no artifact (the validator refused it, or no run wrote it);
 * - `no_text` — no effect and no remainder: nothing to compile;
 * - `treated` — no remainder, every effect resolved;
 * - `unread` — not one effect resolved (a card without an English face is one: it has a remainder and no effect);
 * - `partial` — the rest: one effect resolved at least, and an effect unresolved or a remainder.
 */
final readonly class CardReading
{
    public const STATES = ['no_text', 'treated', 'partial', 'unread', 'refused'];
    public const KINDS = ['fragment', 'cause', 'silent', 'anonymous', 'no_face'];
    private const SECTIONS = ['text' => 0, 'trigger' => 1];

    /** @param list<Remainder> $remainders */
    private function __construct(
        public int $effects,
        public int $resolvedEffects,
        public int $unresolved,
        public array $remainders,
    ) {
    }

    public static function refused(): self
    {
        return new self(-1, 0, 0, []);
    }

    /** @param array<string, mixed> $artifact */
    public static function of(array $artifact): self
    {
        $codes = NodeClass::codes($artifact);
        $tree = new ArtifactNodes($artifact);
        $failed = array_values(array_filter($tree->nodes, static fn (ReportNode $n): bool => !$n->resolved));
        $failedIds = [];
        foreach ($failed as $node) {
            if (!$node->anonymous) {
                $failedIds[(string) $node->node] = true;
            }
        }
        $found = array_map(static fn (ReportNode $f): array => [$f, 'fragment'], $tree->fragments);
        foreach ($failed as $node) {
            $kind = $node->anonymous
                ? (isset($failedIds[(string) $node->node]) ? null : 'anonymous')
                : NodeClass::of($node, $codes);
            if (\in_array($kind, ['cause', 'silent', 'anonymous'], true)) {
                $found[] = [$node, $kind];
            }
        }
        $effects = array_filter($tree->nodes, static fn (ReportNode $n): bool => $n->kind === 'effect');

        return new self(
            \count($effects),
            \count(array_filter($effects, static fn (ReportNode $n): bool => $n->resolved)),
            \count($failed),
            [...self::withoutFace($artifact), ...self::ordered($found)],
        );
    }

    public function state(): string
    {
        return match (true) {
            $this->effects < 0 => 'refused',
            $this->effects === 0 && $this->remainders === [] => 'no_text',
            $this->remainders === [] && $this->resolvedEffects === $this->effects => 'treated',
            $this->resolvedEffects === 0 => 'unread',
            default => 'partial',
        };
    }

    /**
     * @param array<string, mixed> $artifact
     *
     * @return list<Remainder>
     */
    private static function withoutFace(array $artifact): array
    {
        $remainders = [];
        foreach ((array) ($artifact['diagnostics'] ?? []) as $diagnostic) {
            $faceless = \is_array($diagnostic) && ($diagnostic['node'] ?? null) === null;
            if ($faceless && $diagnostic['code'] === 'unresolved') {
                $remainders[] = new Remainder((string) $diagnostic['section'], null, 'no_face', '');
            }
        }

        return $remainders;
    }

    /**
     * In the order the card prints them: by section, then by where the text starts, then by kind.
     *
     * @param list<array{ReportNode, string}> $found
     *
     * @return list<Remainder>
     */
    private static function ordered(array $found): array
    {
        usort($found, static fn (array $a, array $b): int => [self::SECTIONS[$a[0]->section] ?? 2, $a[0]->start(),
            array_search($a[1], self::KINDS, true)] <=> [self::SECTIONS[$b[0]->section] ?? 2, $b[0]->start(),
            array_search($b[1], self::KINDS, true)]);

        return array_map(
            static fn (array $f): Remainder => new Remainder($f[0]->section, $f[0]->node, $f[1], $f[0]->text()),
            $found,
        );
    }
}
