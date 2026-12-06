<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Interaction\Reading;

/**
 * Whose card or player a CardAst node designates, as the node says it — cyberpunk E5/2.9,
 * `document/deck-analyse/interactions.md#lecture`. Nothing is resolved and nothing is guessed:
 *
 * - `rival`: `allegiance: rival`, `owner: rival`, or a `players` list that names the rival;
 * - `self`: `ref: this` — the card itself; `own` when it `designates` the card a Gear equips (4.11.3);
 * - `own`: `ref: you`, `allegiance: friendly`, `owner: you`;
 * - `reference`: any other `ref` (« that Unit », « it », « its ») without an allegiance — the compiler does not
 *   resolve it (`document/ast/README.md#ne-porte-pas`);
 * - `any`: no side at all (« a Unit », « an ARASAKA Unit »), the deck's own cards included.
 */
final class CyberpunkNodeSide
{
    public const string RIVAL = 'rival';
    public const string SELF = 'self';
    public const string OWN = 'own';
    public const string REFERENCE = 'reference';
    public const string ANY = 'any';

    /** @param array<mixed> $node */
    public static function of(array $node): string
    {
        $players = \is_array($node['players'] ?? null) ? $node['players'] : [];
        if ('rival' === ($node['allegiance'] ?? null) || 'rival' === ($node['owner'] ?? null)
            || \in_array('rival', $players, true)) {
            return self::RIVAL;
        }
        $ref = $node['ref'] ?? null;
        if ('this' === $ref) {
            return isset($node['designates']) ? self::OWN : self::SELF;
        }
        if ('you' === $ref || 'friendly' === ($node['allegiance'] ?? null) || 'you' === ($node['owner'] ?? null)) {
            return self::OWN;
        }

        return null === $ref ? self::ANY : self::REFERENCE;
    }

    /**
     * The side of an event or an instruction: its actor's when it names one, its target's otherwise.
     *
     * @param array<mixed> $node
     */
    public static function ofActor(array $node): string
    {
        foreach (['actor', 'target'] as $field) {
            if (\is_array($node[$field] ?? null)) {
                return self::of($node[$field]);
            }
        }

        return self::ANY;
    }
}
