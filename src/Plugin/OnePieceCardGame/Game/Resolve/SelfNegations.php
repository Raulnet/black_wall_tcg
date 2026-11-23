<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * <a id="cet-effet-est-invalide"></a>
 * **« If there is a [X] Character, this effect is negated. »** — the LAST instruction of an effect that invalidates
 * that very effect under a condition (`negate`, predicate `is`, the target `this` `effect`, a « si »): while the
 * condition holds, the effect is invalid and is not applied (8.2.1.1); it does nothing else. It is read where such an
 * effect is: a replacement of a K.O. or of a removal (`KoReplacements`, `KoGuards`) — its action is the instruction
 * before it, its condition one more thing judged before the replacement is offered. Its other keywords stay (the FAQ,
 * `qa_op05`: the [Rush] printed beside it is not negated).
 */
#[Draft]
final class SelfNegations
{
    private const array READ = ['id', 'resolved', 'source', 'link', 'condition', 'verb', 'predicate', 'target'];
    private const array TARGET = ['id', 'resolved', 'source', 'owner', 'categories'];

    public static function is(Node $instruction): bool
    {
        $target = $instruction->node('target');

        return Negations::VERB === $instruction->string('verb') && 'is' === $instruction->string('predicate')
            && null !== $instruction->node('condition')
            && [] === array_diff($instruction->filled(), self::READ)
            && 'this' === $target?->string('owner') && ['effect'] === $target->strings('categories')
            && [] === array_diff($target->filled(), self::TARGET);
    }

    /**
     * The instructions without a last one that invalidates the effect.
     *
     * @param list<Node> $instructions
     *
     * @return list<Node>
     */
    public static function without(array $instructions): array
    {
        return null === self::condition($instructions) ? $instructions : array_slice($instructions, 0, -1);
    }

    /**
     * The condition under which the effect invalidates itself, or null when its last instruction is no such one.
     *
     * @param list<Node> $instructions
     */
    public static function condition(array $instructions): ?Node
    {
        $last = $instructions[count($instructions) - 1] ?? null;

        return null !== $last && count($instructions) > 1 && self::is($last) ? $last->node('condition') : null;
    }
}
