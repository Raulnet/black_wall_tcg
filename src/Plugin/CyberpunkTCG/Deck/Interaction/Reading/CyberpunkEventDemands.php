<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Interaction\Reading;

/**
 * The events and the triggers a card waits for — cyberpunk E5/2.9:
 *
 * - `event:steal`: an event `steal` (« When a friendly Unit steals », « When this Unit steals a Gig »), on its
 *   actor's side (11.5);
 * - `event:defeated`: a `{Defeated}` trigger — the card itself (11.23), or the card a Gear equips when the line is
 *   inherited (4.11.3) — and an event `defeat` a card undergoes, a `would` replacement excepted: it reacts to a
 *   defeat that does not happen;
 * - `call:legend`: a `{Call}` trigger, the Legend itself (11.22), and a friendly face-up Legend counted, readied or
 *   required (11.14).
 */
final class CyberpunkEventDemands
{
    public static function read(CyberpunkAstSpot $spot, CyberpunkDemandCollector $demands): void
    {
        $node = $spot->node;
        if ('keyword' === ($node['kind'] ?? null) && 'triggers' === $spot->field) {
            self::trigger((string) ($node['keyword'] ?? ''), $spot, $demands);

            return;
        }
        if ('event' === ($node['kind'] ?? null)) {
            self::event($node, $spot, $demands);

            return;
        }
        self::faceUp($spot, $demands);
    }

    private static function trigger(string $keyword, CyberpunkAstSpot $spot, CyberpunkDemandCollector $demands): void
    {
        $inherited = 'equipped_card' === ($spot->line['bearer']['by'] ?? null);
        $side = $inherited ? CyberpunkNodeSide::OWN : CyberpunkNodeSide::SELF;
        match ($keyword) {
            'call' => $demands->add('call:legend', $side, 'trigger', $spot),
            'defeated' => $demands->add('event:defeated', $side, 'trigger', $spot),
            default => null,
        };
    }

    /** @param array<mixed> $event */
    private static function event(array $event, CyberpunkAstSpot $spot, CyberpunkDemandCollector $demands): void
    {
        $verbs = \is_array($event['verbs'] ?? null) ? $event['verbs'] : [];
        if (\in_array('steal', $verbs, true)) {
            $demands->add('event:steal', CyberpunkNodeSide::ofActor($event), 'event', $spot);
        }
        if (\in_array('defeat', $verbs, true) && true !== ($event['would'] ?? null)) {
            $demands->add('event:defeated', CyberpunkNodeSide::ofActor($event), 'event', $spot);
        }
    }

    /** A friendly Legend face up: the node itself, or the subject of an `is` condition whose object is `face_up`. */
    private static function faceUp(CyberpunkAstSpot $spot, CyberpunkDemandCollector $demands): void
    {
        $node = $spot->node;
        if ($spot->isConditionObject()) {
            return;
        }
        $designation = $node;
        $side = CyberpunkNodeSide::of($node);
        if ('condition' === ($node['kind'] ?? null) && 'is' === ($node['test'] ?? null)) {
            $subject = \is_array($node['subject'] ?? null) ? $node['subject'] : [];
            $designation = (\is_array($node['object'] ?? null) ? $node['object'] : []) + $subject;
            $side = CyberpunkNodeSide::of($subject);
        } elseif (null !== ($node['kind'] ?? null)) {
            return;
        }
        $states = \is_array($designation['states'] ?? null) ? $designation['states'] : [];
        $types = \is_array($designation['types'] ?? null) ? $designation['types'] : [];
        if (\in_array('face_up', $states, true) && \in_array('legend', $types, true)) {
            $demands->add('call:legend', $side, 'face_up', $spot);
        }
    }
}
