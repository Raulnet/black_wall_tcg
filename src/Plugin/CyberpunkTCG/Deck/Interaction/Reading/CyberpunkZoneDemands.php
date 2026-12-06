<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Interaction\Reading;

/**
 * What a card takes from a zone filled by others — cyberpunk E5/2.9:
 *
 * - `zone:trash`: an instruction that takes from the trash (`from: trash`, « Play a Program from your trash »), on
 *   its target's side, and a count of the trash (`zone: trash`, « for each Unit in your trash ») (11.10.1, 5.9);
 * - `event:discard`: the discarded card read (`{verb: discard}` outside an instruction — « the discarded card »,
 *   « the card », ADR 0545). Read by a card that discards — in the same ability, or in the paragraph that follows
 *   it (*Shattered Memories*, ADR 0538) — it is a demand on the card itself (ADR 0600); whether a rule feeds it is
 *   the vocabulary's to say.
 */
final class CyberpunkZoneDemands
{
    public static function read(CyberpunkAstSpot $spot, CyberpunkDemandCollector $demands): void
    {
        $node = $spot->node;
        $from = \is_array($node['from'] ?? null) ? $node['from'] : [];
        if ('instruction' === ($node['kind'] ?? null) && \in_array('trash', $from, true)) {
            $target = \is_array($node['target'] ?? null) ? $node['target'] : [];
            $accepts = CyberpunkCharacteristicDemands::accepts($target);
            $demands->add('zone:trash', CyberpunkNodeSide::of($target), 'from_trash', $spot, $accepts);
        }
        if (null === ($node['kind'] ?? null) && 'trash' === ($node['zone'] ?? null)) {
            $accepts = CyberpunkCharacteristicDemands::accepts($node);
            $demands->add('zone:trash', CyberpunkNodeSide::of($node), 'trash_count', $spot, $accepts);
        }
        if (null === ($node['kind'] ?? null) && 'discard' === ($node['verb'] ?? null)) {
            $side = $spot->cardDoes('discard') ? CyberpunkNodeSide::SELF : CyberpunkNodeSide::OWN;
            $demands->add('event:discard', $side, 'discarded_card', $spot);
        }
    }
}
