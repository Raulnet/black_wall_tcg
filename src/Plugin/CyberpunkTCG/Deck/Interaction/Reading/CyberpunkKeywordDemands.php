<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Interaction\Reading;

/**
 * The keywords a card READS, never those it gives — cyberpunk E5/2.9, key `keyword:{id}` (11.26):
 *
 * - an event `use` of a keyword (« When a friendly Unit uses {Blocker} »), on its actor's side;
 * - a condition `has` (« has {Go Solo} »), on its subject's side;
 * - an instruction `use` (« A friendly Legend may use {Go Solo} », « Rivals must pay +2 €$ to use {Go Solo} »), on
 *   its actor's side;
 * - a `keyword` filter of a target (« Units with {Blocker} »), on the target's side.
 *
 * A `give` or a `have` of a keyword provides it ({@see CyberpunkTextProvisions}).
 */
final class CyberpunkKeywordDemands
{
    public static function read(CyberpunkAstSpot $spot, CyberpunkDemandCollector $demands): void
    {
        $node = $spot->node;
        $keyword = \is_string($node['keyword'] ?? null) ? $node['keyword'] : null;
        $verbs = \is_array($node['verbs'] ?? null) ? $node['verbs'] : [];
        $kind = $node['kind'] ?? null;
        if (null !== $keyword && 'event' === $kind && \in_array('use', $verbs, true)) {
            $demands->add('keyword:'.$keyword, CyberpunkNodeSide::ofActor($node), 'event', $spot);
        }
        if (null !== $keyword && 'condition' === $kind && 'has' === ($node['test'] ?? null)) {
            $subject = \is_array($node['subject'] ?? null) ? $node['subject'] : [];
            $demands->add('keyword:'.$keyword, CyberpunkNodeSide::of($subject), 'condition', $spot);
        }
        if (null !== $keyword && 'instruction' === $kind && 'use' === ($node['verb'] ?? null)) {
            $demands->add('keyword:'.$keyword, CyberpunkNodeSide::ofActor($node), 'instruction', $spot);
        }
        foreach (\is_array($node['filters'] ?? null) ? $node['filters'] : [] as $filter) {
            if (\is_array($filter) && \is_string($filter['keyword'] ?? null)) {
                $demands->add('keyword:'.$filter['keyword'], CyberpunkNodeSide::of($node), 'filter', $spot);
            }
        }
    }
}
