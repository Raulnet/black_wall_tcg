<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast\Coverage;

use App\Plugin\CyberpunkTCG\Ast\AstCard;
use App\Plugin\CyberpunkTCG\Ast\CyberpunkCardAstCompiler;

/**
 * **The coverage of the compiler, per Set, and its ledger, per card** (cyberpunk E2/2.1) — the two TRACKED files
 * under `resources/ast-coverage/`, the guard against a grammar change that moves a line in silence: their
 * regeneration produces a diff.
 *
 * A card counts in every Set one of its printings belongs to ; a line is `read`, `unparsed`, or `not_ability` (an
 * ambiance line, a reminder), and « entirely read » counts the first and the last.
 */
final class CyberpunkAstCoverage
{
    public const COVERAGE = 'resources/ast-coverage/cyberpunk_tcg.json';
    public const LEDGER = 'resources/ast-coverage/cyberpunk_tcg.cards.json';

    /**
     * @param list<array{card: AstCard, artifact: array<string, mixed>, errors: list<string>}> $compiled
     *
     * @return array<string, mixed>
     */
    public function coverage(array $compiled): array
    {
        $sets = [];
        $total = self::empty();
        foreach ($compiled as ['card' => $card, 'artifact' => $artifact]) {
            $total = self::add($total, $artifact);
            foreach ($card->sets as $set) {
                $sets[$set] = self::add($sets[$set] ?? self::empty(), $artifact);
            }
        }
        ksort($sets);

        return [
            'game' => 'cyberpunk_tcg',
            'schemaVersion' => CyberpunkCardAstCompiler::SCHEMA_VERSION,
            'corpus' => 'src/Plugin/CyberpunkTCG/Cards/cards.json',
            'total' => $total,
            'sets' => $sets,
        ];
    }

    /**
     * @param list<array{card: AstCard, artifact: array<string, mixed>, errors: list<string>}> $compiled
     *
     * @return array<string, mixed>
     */
    public function ledger(array $compiled): array
    {
        $cards = [];
        foreach ($compiled as ['card' => $card, 'artifact' => $artifact]) {
            $unparsed = self::unparsed($artifact);
            $cards[] = array_filter([
                'slug' => $card->slug,
                'number' => $card->number,
                'name' => $card->name,
                'sets' => $card->sets,
                'status' => $artifact['status'],
                'unparsed' => array_column($unparsed, 'text'),
                'questions' => array_values(array_filter(array_column($unparsed, 'question'))),
            ], static fn (mixed $value): bool => $value !== []);
        }

        return [
            'game' => 'cyberpunk_tcg',
            'schemaVersion' => CyberpunkCardAstCompiler::SCHEMA_VERSION,
            'cards' => $cards,
        ];
    }

    /**
     * Every `unparsed` node of an artifact, in document order.
     *
     * @return list<array<string, mixed>>
     */
    public static function unparsed(mixed $node): array
    {
        if (!\is_array($node)) {
            return [];
        }
        if (($node['kind'] ?? null) === 'unparsed') {
            return [$node];
        }
        $found = [];
        foreach ($node as $child) {
            $found = [...$found, ...self::unparsed($child)];
        }

        return $found;
    }

    /** @return array<string, int> */
    private static function empty(): array
    {
        return [
            'cards' => 0, 'cardsComplete' => 0, 'cardsPartial' => 0, 'cardsUnparsed' => 0, 'cardsEmpty' => 0,
            'lines' => 0, 'linesEntirelyRead' => 0, 'linesNotAbility' => 0, 'linesUnparsed' => 0, 'questions' => 0,
        ];
    }

    /**
     * @param array<string, int>   $counts
     * @param array<string, mixed> $artifact
     *
     * @return array<string, int>
     */
    private static function add(array $counts, array $artifact): array
    {
        ++$counts['cards'];
        ++$counts['cards'.ucfirst((string) $artifact['status'])];
        foreach (\is_array($artifact['lines']) ? $artifact['lines'] : [] as $line) {
            ++$counts['lines'];
            $status = \is_array($line) ? ($line['status'] ?? null) : null;
            $counts['linesEntirelyRead'] += $status === 'unparsed' ? 0 : 1;
            $counts['linesNotAbility'] += $status === 'not_ability' ? 1 : 0;
            $counts['linesUnparsed'] += $status === 'unparsed' ? 1 : 0;
        }
        $counts['questions'] += \count(array_filter(array_column(self::unparsed($artifact), 'question')));

        return $counts;
    }
}
