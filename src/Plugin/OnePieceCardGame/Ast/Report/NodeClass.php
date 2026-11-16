<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Report;

/**
 * **The class of a node `resolved: false`** (one-piece E4/4.2, shared with the ledger of E4/4.3.1): `cause` (its own
 * `unresolved` diagnostic), `unparsed` (it keeps an `_unparsed`), `ancestor` (a node it holds is reported) or `silent`
 * (reported nowhere). One reading, so that {@see UnresolvedReport} and the ledger never class a node two ways.
 */
final class NodeClass
{
    /**
     * @param array<string, mixed> $artifact
     *
     * @return array<string, array<string, true>> node id (`''` for a diagnostic without a node) => its codes
     */
    public static function codes(array $artifact): array
    {
        $codes = [];
        foreach ((array) ($artifact['diagnostics'] ?? []) as $diagnostic) {
            if (\is_array($diagnostic)) {
                $codes[(string) ($diagnostic['node'] ?? '')][(string) $diagnostic['code']] = true;
            }
        }

        return $codes;
    }

    /** @param array<string, array<string, true>> $codes {@see codes()} */
    public static function of(ReportNode $node, array $codes): string
    {
        $own = $codes[(string) $node->node] ?? [];

        return match (true) {
            isset($own['unresolved']) => 'cause',
            isset($own['unparsed']) => 'unparsed',
            self::reportedBelow($node, $codes) => 'ancestor',
            default => 'silent',
        };
    }

    /** @param array<string, array<string, true>> $codes */
    private static function reportedBelow(ReportNode $node, array $codes): bool
    {
        foreach ($node->below as $id) {
            if (isset($codes[$id]['unresolved']) || isset($codes[$id]['unparsed'])) {
                return true;
            }
        }

        return false;
    }
}
