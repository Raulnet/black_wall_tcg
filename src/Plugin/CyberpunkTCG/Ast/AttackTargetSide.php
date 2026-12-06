<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast;

/**
 * **The side of what a Unit attacks or fights, when the text prints none** (cyberpunk E2/2.8, ADR 0603): a target of
 * an `attack` is a rival card — a spent rival Unit or a rival Gig area (9.3.2.1, 9.3.2.2), an effect adding to the
 * valid targets only granting the permission it describes (9.3.2.3.1) — and the Unit a fight opposes is the defending
 * Unit, the attack's target (9.16, 9.4.4). The FAQ reads both so: « attacks a rival Unit with {Blocker} » (Q277),
 * « fights an opposing CORPO Unit » (Q133).
 *
 * The target keeps what it prints; `allegianceByRule` says what the rule adds, with the rule and the FAQ entry. A
 * target that prints a side, a player, an owner or a reference is left as it is.
 */
final class AttackTargetSide
{
    /** The verbs whose target is the attacked or the opposing card, and the rule and FAQ entry that make it rival. */
    private const VERBS = [
        'attack' => ['rule' => '9.3.2.1', 'faq' => 'Q277'],
        'fight' => ['rule' => '9.16', 'faq' => 'Q133'],
        'win_fight' => ['rule' => '9.16', 'faq' => 'Q133'],
        'lose_fight' => ['rule' => '9.16', 'faq' => 'Q133'],
    ];

    private const SIDED = ['allegiance', 'players', 'owner', 'ref', 'allegianceByRule'];

    /**
     * @param list<array<string, mixed>> $lines the compiled lines of the card
     *
     * @return list<array<string, mixed>>
     */
    public static function apply(array $lines): array
    {
        foreach ($lines as $i => $line) {
            if (\is_array($line['ability'] ?? null)) {
                $lines[$i]['ability'] = self::walk($line['ability']);
            }
        }

        return $lines;
    }

    /**
     * @param array<mixed> $node
     *
     * @return array<mixed>
     */
    private static function walk(array $node): array
    {
        $verbs = match ($node['kind'] ?? null) {
            'instruction' => [$node['verb']],
            'event' => $node['verbs'],
            default => [],
        };
        $rule = null;
        foreach ($verbs as $verb) {
            $rule ??= self::VERBS[$verb] ?? null;
        }
        if (null !== $rule && \is_array($node['target'] ?? null) && self::unsided($node['target'])) {
            $ruled = ['allegiance' => 'rival'] + $rule;
            $node['target'] = FaqForms::before($node['target'], ['allegianceByRule' => $ruled]);
        }
        foreach ($node as $key => $child) {
            if (\is_array($child) && 'antecedent' !== $key) {
                $node[$key] = self::walk($child);
            }
        }

        return $node;
    }

    /** @param array<mixed> $target */
    private static function unsided(array $target): bool
    {
        foreach (self::SIDED as $field) {
            if (isset($target[$field])) {
                return false;
            }
        }

        return \in_array('unit', \is_array($target['types'] ?? null) ? $target['types'] : [], true);
    }
}
