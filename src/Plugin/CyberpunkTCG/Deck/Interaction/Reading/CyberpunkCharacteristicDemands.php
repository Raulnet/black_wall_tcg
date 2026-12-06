<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Interaction\Reading;

/**
 * The printed characteristics a card asks for — cyberpunk E5/2.9, ADR 0598:
 *
 * - `tag:{TAG}`: a node that carries `tags` (3.13.1.1);
 * - `color:{color}`: a node that carries `colors` (3.20);
 * - `type:gear_equipped`: a node in the state `equipped` (11.9.2);
 * - `type:{unit|gear|program}_played`: an event `play` of that type (11.7).
 *
 * The object of an `is` condition (« If that Unit is an AI ») is read on the condition's SUBJECT, whose side it
 * describes; the card types a node names are the demand's `accepts`.
 */
final class CyberpunkCharacteristicDemands
{
    public const array CARD_TYPES = ['unit', 'legend', 'gear', 'program'];
    private const array PLAYED = ['unit', 'gear', 'program'];

    public static function read(CyberpunkAstSpot $spot, CyberpunkDemandCollector $demands): void
    {
        $node = $spot->node;
        if ($spot->isConditionObject()) {
            return;
        }
        if ('condition' === ($node['kind'] ?? null) && \in_array($node['test'] ?? null, ['is', 'becomes'], true)) {
            $subject = \is_array($node['subject'] ?? null) ? $node['subject'] : [];
            $object = \is_array($node['object'] ?? null) ? $node['object'] : [];
            self::designation($object + $subject, CyberpunkNodeSide::of($subject), $spot, $demands);

            return;
        }
        if ('event' === ($node['kind'] ?? null)) {
            self::played($node, $spot, $demands);
        }
        if (null === ($node['kind'] ?? null)) {
            self::designation($node, CyberpunkNodeSide::of($node), $spot, $demands);
        }
    }

    /**
     * @param array<mixed> $node the designation: types, tags, colors, states
     */
    private static function designation(
        array $node,
        string $side,
        CyberpunkAstSpot $spot,
        CyberpunkDemandCollector $demands,
    ): void {
        $accepts = self::accepts($node);
        foreach (\is_array($node['tags'] ?? null) ? $node['tags'] : [] as $tag) {
            $demands->add('tag:'.mb_strtoupper((string) $tag), $side, 'tag', $spot, $accepts);
        }
        foreach (\is_array($node['colors'] ?? null) ? $node['colors'] : [] as $color) {
            $demands->add('color:'.mb_strtolower((string) $color), $side, 'color', $spot, $accepts);
        }
        if (\in_array('equipped', \is_array($node['states'] ?? null) ? $node['states'] : [], true)) {
            $demands->add('type:gear_equipped', $side, 'equipped', $spot);
        }
    }

    /** @param array<mixed> $event */
    private static function played(array $event, CyberpunkAstSpot $spot, CyberpunkDemandCollector $demands): void
    {
        $verbs = \is_array($event['verbs'] ?? null) ? $event['verbs'] : [];
        $target = \is_array($event['target'] ?? null) ? $event['target'] : [];
        if (!\in_array('play', $verbs, true)) {
            return;
        }
        foreach (array_intersect(self::PLAYED, self::accepts($target)) as $type) {
            $demands->add('type:'.$type.'_played', CyberpunkNodeSide::ofActor($event), 'event', $spot);
        }
    }

    /**
     * @param array<mixed> $node
     *
     * @return list<string>
     */
    public static function accepts(array $node): array
    {
        $types = \is_array($node['types'] ?? null) ? $node['types'] : [];

        return array_values(array_intersect(self::CARD_TYPES, $types));
    }
}
