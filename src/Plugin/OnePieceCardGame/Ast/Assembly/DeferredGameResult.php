<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Assembly;

use App\Plugin\OnePieceCardGame\Ast\Instruction\InstructionContext;
use App\Plugin\OnePieceCardGame\Ast\Instruction\InstructionNode;
use App\Plugin\OnePieceCardGame\Ast\Instruction\OnePieceInstructionParser;
use App\Plugin\OnePieceCardGame\Ast\Lexing\Token;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\EffectSegment;

/**
 * **A game result the rules give, replaced by the same result DEFERRED** (one-piece E4/5.1.28, schema 1.9, ADR 0307,
 * 8.1.3.4, 6.6.1.1, `document/ast/assembler.md#resultat-differe`): « Under the rules of this game, you do not lose when
 * your deck has 0 cards. You lose at the end of the turn in which your deck becomes 0 cards. » (`OP15-022`) — the rule
 * that makes the player lose when the deck has 0 cards (1.2.1.1.2) is replaced (`Effect.replaces`: `would`, the
 * predicate the first sentence negates, the event its « when » prints), and what replaces it is the same predicate set
 * aside to the window the second sentence prints (`Instruction.window`). The window's turn is the one in which the
 * replaced event happens, which the second sentence restates (« the turn in which your deck becomes 0 cards »): the
 * loss is acquired then and falls at the end of that turn with no condition read again (ADR 0307) — the restated event
 * is read, to be sure it is one, and kept in the window's source, not written as a condition.
 *
 * Read off the assembled node and the segment's tokens, never off words: an effect `accordingToRules` with no window,
 * cost, condition or category, two sentences, each ONE instruction of the same predicate on the same player and
 * nothing else read — the first leaving the negation of its predicate (`predicate_negation`) and a window `when` with
 * its event, the second a window that reads no event nor phase, then the restated event. Anything else is left as it is.
 */
final class DeferredGameResult
{
    private const WHEN = 'when';
    private const WOULD = 'would';

    /**
     * @param array<string, mixed> $node the `Effect` node as the clauses read it
     *
     * @return array{array<string, mixed>, ?string} the node and its category
     */
    public static function resolve(
        array $node,
        ?string $category,
        EffectSegment $segment,
        AssemblyVocabulary $vocabulary,
        OnePieceInstructionParser $parser,
        InstructionContext $context,
    ): array {
        $read = $category === null && self::shaped($node, $segment)
            ? self::read($node, $segment, $vocabulary, $parser, $context) : null;
        if ($read === null) {
            return [$node, $category];
        }
        [$condition, $window] = $read;
        [$first, $second] = $node['instructions'];
        $prefix = (string) $node['id'];
        $replaces = InstructionNode::ordered([
            ...InstructionNode::blank("{$prefix}.r", $first['source'], null, false),
            'resolved' => true, 'condition' => $condition, 'predicate' => self::WOULD,
            'replacedPredicate' => $first['predicate'],
            'target' => InstructionNode::rehomed((array) $first['target'], (string) $first['id'], "{$prefix}.r"),
        ]);
        unset($second['_unparsed']);
        $deferred = InstructionNode::rehomed($second, (string) $second['id'], "{$prefix}.i0");
        $node['replaces'] = $replaces;
        $node['instructions'] = [InstructionNode::ordered([...$deferred, 'resolved' => true, 'window' => $window])];
        $node['category'] = EffectCategory::REPLACEMENT;

        return [$node, EffectCategory::REPLACEMENT];
    }

    /** @param array<string, mixed> $node */
    private static function shaped(array $node, EffectSegment $segment): bool
    {
        $instructions = (array) $node['instructions'];
        if (($node['accordingToRules'] ?? false) !== true || $node['windows'] !== [] || $node['cost'] !== null
            || $node['condition'] !== null || $node['replaces'] !== null || \count($instructions) !== 2
            || \count($segment->clauses) !== 2) {
            return false;
        }
        [$first, $second] = $instructions;

        return \is_array($first) && \is_array($second) && $first['verb'] === null && $second['verb'] === null
            && $first['predicate'] !== null && $first['predicate'] === $second['predicate']
            && \is_array($first['target']) && \is_array($second['target'])
            && $first['target']['categories'] === $second['target']['categories']
            && \count((array) ($first['_unparsed'] ?? [])) === 2 && \count((array) ($second['_unparsed'] ?? [])) === 1;
    }

    /**
     * The replaced event's condition and the deferred window, or `null` when the fragments are not that.
     *
     * @param array<string, mixed> $node
     *
     * @return array{array<string, mixed>, array<string, mixed>}|null
     */
    private static function read(
        array $node,
        EffectSegment $segment,
        AssemblyVocabulary $vocabulary,
        OnePieceInstructionParser $parser,
        InstructionContext $context,
    ): ?array {
        [$first, $second] = $node['instructions'];
        $prefix = (string) $node['id'];
        [$negation, $when] = $first['_unparsed'];
        $event = self::after($segment->clauses[0]->body(), $when, $vocabulary);
        $restated = self::after($segment->clauses[1]->body(), $second['_unparsed'][0], $vocabulary);
        $denied = self::tokens($segment->clauses[0]->body(), $negation);
        if ($event === null || $restated === null || $event[0] !== self::WHEN || $restated[0] === self::WHEN
            || $vocabulary->windowParameter($restated[0]) !== null || !$parser->negation($denied, $context)) {
            return null;
        }
        $condition = $parser->condition($event[1], "{$prefix}.r.c", $context)[0];
        $again = $parser->condition($restated[1], "{$prefix}.i0.c", $context)[0];
        if ($condition['resolved'] !== true || $again['resolved'] !== true) {
            return null;
        }
        $window = ['window' => $restated[0], 'event' => null, 'phase' => null, 'source' => $second['_unparsed'][0]];

        return [$condition, $window];
    }

    /**
     * The window form that opens a fragment, and the tokens of the fragment after it; `null` when none opens it.
     *
     * @param list<Token>                                $body
     * @param array{text: string, start: int, end: int} $fragment
     *
     * @return array{string, list<Token>}|null
     */
    private static function after(array $body, array $fragment, AssemblyVocabulary $vocabulary): ?array
    {
        $tokens = self::tokens($body, $fragment);
        $match = $tokens === [] ? null : $vocabulary->window($tokens);

        return $match === null ? null : [$match[1], \array_slice($tokens, $match[0])];
    }

    /**
     * The tokens of a body that a fragment spans.
     *
     * @param list<Token>                                $body
     * @param array{text: string, start: int, end: int} $fragment
     *
     * @return list<Token>
     */
    private static function tokens(array $body, array $fragment): array
    {
        return array_values(array_filter($body, static fn (Token $token): bool
            => $token->start >= $fragment['start'] && $token->end <= $fragment['end']));
    }
}
