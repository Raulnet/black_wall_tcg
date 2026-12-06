<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Interaction\Reading;

/**
 * Whose card or player a CardAst node designates, as the node says it — cyberpunk E5/2.9,
 * `document/deck-analyse/interactions.md#lecture`. Nothing is guessed: what the CardAst resolves is read, the rest is
 * named:
 *
 * - `rival`: `allegiance: rival`, `owner: rival`, a `players` list that names the rival, or the `allegianceByRule`
 *   the compiler carries on the target of an attack or a fight (9.3.2.1, 9.16, ADR 0603);
 * - a pronoun the compiler resolved (« that Unit », « it », « its ») has the side of its `antecedent` (ADR 0603);
 * - `self`: `ref: this` — the card itself; `own` when it `designates` the card a Gear equips (4.11.3);
 * - `own`: `ref: you`, `allegiance: friendly`, `owner: you`;
 * - `reference`: any other `ref` without an allegiance nor an antecedent — a pronoun no phrase of its line fits
 *   (`document/ast/README.md#renvois`);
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
        $ruled = \is_array($node['allegianceByRule'] ?? null) ? $node['allegianceByRule']['allegiance'] ?? null : null;
        if ('rival' === ($node['allegiance'] ?? null) || 'rival' === ($node['owner'] ?? null)
            || \in_array('rival', $players, true) || 'rival' === $ruled) {
            return self::RIVAL;
        }
        if (\is_array($node['antecedent'] ?? null)) {
            return self::of($node['antecedent']);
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
