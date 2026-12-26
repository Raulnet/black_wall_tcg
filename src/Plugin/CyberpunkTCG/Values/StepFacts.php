<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Values;

/**
 * The facts of an instruction a {@see Mark} can ask for (cyberpunk E16/2.2): a pure reading of the CardAst node.
 *
 * A fact is a list of words; one the instruction does not have reads `['none']`, so a mark can ask for an absence.
 */
final class StepFacts
{
    /** Every fact, and no other: a mark that asks for a name outside this list is refused by its schema. */
    public const array NAMES = [
        'part', 'card', 'sell_tag', 'attack_gigs', 'genre', 'trigger', 'rival_turn', 'verb', 'modality', 'keyword',
        'power', 'cost', 'free', 'fewer', 'from', 'duration', 'while', 'would', 'in_fight',
        'actor.side', 'actor.ref', 'actor.types', 'actor.after',
        'target.side', 'target.ref', 'target.types', 'target.states', 'target.after',
    ];

    /** What leaves its zone only for the time of being looked at: the card is still where it was. */
    private const array LOOKED_AT = ['reveal', 'search', 'look_at', 'add'];

    /**
     * @param array<string, mixed>        $node
     * @param array<string, mixed>        $ability
     * @param array<string, list<string>> $context the facts of the card and of the line
     *
     * @return array<string, list<string>>
     */
    public static function of(array $node, array $ability, array $context): array
    {
        $actor = NounGroup::of($node['actor'] ?? null, $ability);
        $target = NounGroup::of($node['target'] ?? null, $ability);

        return array_filter([
            'verb' => [$node['verb']],
            'modality' => self::word($node['modality'] ?? null),
            'keyword' => self::word($node['keyword'] ?? null),
            'power' => self::word(self::power($node)),
            'cost' => self::word(self::cost($node, $context)),
            'free' => self::word(($node['free'] ?? false) ? 'yes' : null),
            'fewer' => self::word(($node['amount']['fewer'] ?? false) ? 'yes' : null),
            'from' => self::from($node, $ability, $context),
            'duration' => self::word($node['duration'] ?? null),
            'while' => self::word($node['while'] ?? null),
            'would' => ($node['condition']['event']['would'] ?? false) ? $node['condition']['event']['verbs'] : [],
            'in_fight' => self::word(($node['inFight'] ?? false) ? 'yes' : null),
            'actor.side' => $actor->exists() ? [$actor->side()] : [],
            'actor.ref' => $actor->exists() ? [$actor->ref()] : [],
            'actor.types' => $actor->listed('types'),
            'actor.after' => self::word($actor->instruction['verb'] ?? null),
            'target.side' => $target->exists() ? [$target->side($actor->exists() ? $actor->side() : 'any')] : [],
            'target.ref' => $target->exists() ? [$target->ref()] : [],
            'target.types' => $target->listed('types'),
            'target.states' => $target->listed('states'),
            'target.after' => self::word($target->instruction['verb'] ?? null),
        ]) + $context;
    }

    /** @return list<string> */
    private static function word(?string $word): array
    {
        return null === $word ? [] : [$word];
    }

    /** @param array<string, mixed> $node */
    private static function power(array $node): ?string
    {
        return match (true) {
            'gain_power' === $node['verb'] => 'up',
            'lose_power' === $node['verb'] => 'down',
            isset($node['power']) => ($node['power']['value'] ?? 1) < 0 ? 'down' : 'up',
            default => null,
        };
    }

    /**
     * @param array<string, mixed>        $node
     * @param array<string, list<string>> $context
     */
    private static function cost(array $node, array $context): ?string
    {
        return match (true) {
            isset($node['costChange']) => 'changed',
            ['cost_change'] === $context['part'] && isset($node['amount']) => 'replaced',
            default => null,
        };
    }

    /**
     * The zones the card comes from, as far as the CardAst says them.
     *
     * « Trash » as an instruction takes from the top of the deck, and a defeated card is already in the trash when its
     * own {Defeated} effect resolves: `document/values/README.md#conversions` names both rules.
     *
     * @param array<string, mixed>        $node
     * @param array<string, mixed>        $ability
     * @param array<string, list<string>> $context
     *
     * @return list<string>
     */
    private static function from(array $node, array $ability, array $context = []): array
    {
        if (isset($node['from'])) {
            return $node['from'];
        }
        $target = NounGroup::of($node['target'] ?? null, $ability);
        $source = $node['source'] ?? [];
        $zone = $target->zone() ?? $source['zone'] ?? null;
        $before = $target->instruction;

        return match (true) {
            null !== $zone => [$zone],
            'among_them' === ($source['ref'] ?? null) => ['trash'],
            [] !== $before && 'trash' === $before['verb'] => ['trash'],
            [] !== $before && \in_array($before['verb'], self::LOOKED_AT, true) => self::from($before, $ability),
            'trash' === $node['verb'] => ['deck'],
            'this' === $target->ref() && \in_array('defeated', $context['trigger'] ?? [], true) => ['trash'],
            default => [],
        };
    }
}
