<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Interaction\Graph;

use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkInteractionVocabulary;

/**
 * The deterministic order of a graph — cyberpunk E5/2.10: keys by the vocabulary's family order then by key, cards
 * (those an edge touches) Legends first then by name and id, rules by number read as numbers (`4.14` before
 * `11.14`), edges by their two ends and their role, the lists outside the drawing by card then key. Two builds of
 * one deck are therefore equal, whatever order the population lists its cards in.
 */
final class CyberpunkGraphOrder
{
    /**
     * @param list<CyberpunkGraphKeyNode>                                                            $keys
     * @param array<string, CyberpunkGraphCardNode>                                                  $cards
     * @param array<string, CyberpunkGraphRuleNode>                                                  $rules
     * @param list<CyberpunkGraphEdge>                                                               $edges
     * @param list<array{card: string, key: string, printed: string}>                                $selfContained
     * @param list<array{card: string, reason: string, key: string, printed: string, need: string}> $unread
     */
    public static function graph(
        CyberpunkInteractionVocabulary $vocabulary,
        array $keys,
        array $cards,
        array $rules,
        array $edges,
        array $selfContained,
        array $unread,
    ): CyberpunkInteractionGraph {
        $families = array_flip($vocabulary->familyOrder());
        usort($keys, static fn (CyberpunkGraphKeyNode $a, CyberpunkGraphKeyNode $b): int
            => [$families[$a->family] ?? 99, $a->key] <=> [$families[$b->family] ?? 99, $b->key]);
        $touched = [];
        foreach ($edges as $edge) {
            $touched[$edge->from] = true;
            $touched[$edge->to] = true;
        }
        $drawn = array_values(array_filter(
            $cards,
            static fn (CyberpunkGraphCardNode $card): bool => isset($touched[$card->id()]),
        ));
        usort($drawn, static fn (CyberpunkGraphCardNode $a, CyberpunkGraphCardNode $b): int
            => [$a->section, $a->name, $a->cardId] <=> [$b->section, $b->name, $b->cardId]);
        $rules = array_values($rules);
        usort($rules, static fn (CyberpunkGraphRuleNode $a, CyberpunkGraphRuleNode $b): int
            => version_compare($a->rule, $b->rule));
        usort($edges, static fn (CyberpunkGraphEdge $a, CyberpunkGraphEdge $b): int => [$a->from, $a->to, $a->role]
            <=> [$b->from, $b->to, $b->role]);
        $byCard = static fn (array $a, array $b): int => [$a['card'], $a['key'], $a['printed']]
            <=> [$b['card'], $b['key'], $b['printed']];
        usort($selfContained, $byCard);
        usort($unread, $byCard);

        return new CyberpunkInteractionGraph($keys, $drawn, $rules, $edges, $selfContained, $unread);
    }
}
