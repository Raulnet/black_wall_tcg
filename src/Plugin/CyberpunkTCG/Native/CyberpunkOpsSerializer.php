<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native;

/**
 * Sérialise les opérations compilées (CardAst) d'une carte en JSON d'ops
 * pour l'interpréteur natif C++.
 *
 * Chaque ligne "read" du CardAst devient une op: {"op": <verbe>, "card": <slug>, ...}.
 * Le natif exécutera ces ops telles quelles — même source de vérité que le PHP.
 */
final class CyberpunkOpsSerializer
{
    /**
     * @param array<string, mixed> $cardAst  contenu d'un fichier CardAst JSON
     * @return list<array<string, mixed>>
     */
    public function serializeCard(array $cardAst): array
    {
        $ops = [];
        $slug = $cardAst['card']['slug'] ?? 'unknown';
        foreach ($cardAst['lines'] ?? [] as $line) {
            if (($line['status'] ?? '') !== 'read') {
                continue;
            }
            $ability = $line['ability'] ?? [];
            foreach ($ability['triggers'] ?? [] as $trigger) {
                $ops[] = [
                    'op' => 'trigger',
                    'card' => $slug,
                    'line' => $line['index'] ?? 0,
                    'event' => $trigger['event']['verbs'][0] ?? 'unknown',
                    'rule' => $line['rule'] ?? null,
                ];
            }
            foreach ($ability['actions'] ?? [] as $action) {
                $ops[] = [
                    'op' => $action['verb'] ?? 'unknown',
                    'card' => $slug,
                    'line' => $line['index'] ?? 0,
                    'rule' => $line['rule'] ?? null,
                ];
            }
        }
        return $ops;
    }

    /**
     * @param array<string, array<string, mixed>> $cardAsts  slug => CardAst
     * @return array<string, list<array<string, mixed>>>
     */
    public function serializeDeck(array $cardAsts): array
    {
        $out = [];
        foreach ($cardAsts as $slug => $ast) {
            $out[$slug] = $this->serializeCard($ast);
        }
        return $out;
    }
}
