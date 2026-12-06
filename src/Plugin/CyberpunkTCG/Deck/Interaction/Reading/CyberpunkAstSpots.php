<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Interaction\Reading;

/**
 * Every object node of a CardAst's lines, in document order — cyberpunk E5/2.9. A line is a spot of its own (a
 * `keyword` line holds its keywords there); below it, each associative array is a spot that knows its field, its
 * parent and the verb of the instruction it belongs to. Lists are walked through, never spots themselves. A pronoun's
 * `antecedent` and a target's `allegianceByRule` are read on the node that carries them ({@see CyberpunkNodeSide}),
 * never as spots: the phrase an antecedent copies is already a spot where it is printed.
 */
final class CyberpunkAstSpots
{
    private const array NOT_SPOTS = ['antecedent', 'allegianceByRule'];

    /**
     * @param array<string, mixed> $ast
     *
     * @return list<CyberpunkAstSpot>
     */
    public static function of(array $ast): array
    {
        $spots = [];
        $lines = \is_array($ast['lines'] ?? null) ? $ast['lines'] : [];
        foreach ($lines as $line) {
            if (!\is_array($line)) {
                continue;
            }
            $spots[] = new CyberpunkAstSpot($line, 'line', null, null, $line, $lines);
            self::children($line, null, $line, $lines, $spots);
        }

        return $spots;
    }

    /**
     * @param array<mixed>           $node
     * @param array<mixed>           $line
     * @param array<mixed>           $lines
     * @param list<CyberpunkAstSpot> $spots
     */
    private static function children(array $node, ?string $verb, array $line, array $lines, array &$spots): void
    {
        if ('instruction' === ($node['kind'] ?? null) && \is_string($node['verb'] ?? null)) {
            $verb = $node['verb'];
        }
        foreach ($node as $field => $child) {
            if (\in_array($field, self::NOT_SPOTS, true)) {
                continue;
            }
            self::visit($child, \is_string($field) ? $field : null, [$node, $verb], $line, $lines, $spots);
        }
    }

    /**
     * @param array{0: array<mixed>, 1: string|null} $context the parent node and the instruction's verb
     * @param array<mixed>                          $line
     * @param array<mixed>                          $lines
     * @param list<CyberpunkAstSpot>                $spots
     */
    private static function visit(
        mixed $child,
        ?string $field,
        array $context,
        array $line,
        array $lines,
        array &$spots,
    ): void {
        if (!\is_array($child)) {
            return;
        }
        if (array_is_list($child)) {
            foreach ($child as $item) {
                self::visit($item, $field, $context, $line, $lines, $spots);
            }

            return;
        }
        $spots[] = new CyberpunkAstSpot($child, $field, $context[0], $context[1], $line, $lines);
        self::children($child, $context[1], $line, $lines, $spots);
    }
}
