<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Selector;

/**
 * **A zone, read as a part of a selector or as a group of its own** (one-piece E4/2.3, `document/ast/selector.md#zone`):
 * an optional direction (`from`, `to`, `at`, `in`, `on`…), an optional position (`the top of`), an optional owner
 * (`your`, `the owner's`), the ZONE — required —, then an optional order (`in any order`). Everything is a form of the
 * lexicon (`zones.json`, `selector.json` owners).
 *
 * A preposition is a zone's only when a zone follows: `to your Leader` is not read, so that the caller gets it back.
 * This is the criterion of the lexicon's ambiguities `Life cards` and `trash` on the zone side — after a direction, a
 * position or an owner, the form is the zone. The definite article (`from the field`) says nothing about who owns the
 * zone: its owner stays null.
 */
final class ZoneReader
{
    /**
     * @return array{zone: array<string, mixed>, direction: ?string, last: int}|null
     */
    public function read(TokenStream $stream, int $index, SelectorGrammar $grammar, bool $needsDirection): ?array
    {
        $forms = $grammar->forms;
        $at = $index;
        $direction = $forms->longest($stream, $at, $grammar->keys('direction'));
        if ($direction === null && $needsDirection) {
            return null;
        }
        $parts = [];
        $either = false;
        foreach (['direction' => $direction, 'position' => null, 'owner' => null] as $part => $known) {
            $match = $known ?? ($at === null ? null : $forms->longest($stream, $at, $grammar->keys($part)));
            if ($match !== null) {
                $parts[$part] = $match;
                $at = $stream->nextWord($match->last + 1);
            }
            if ($match !== null && $part === 'owner' && $at !== null) {
                $resume = $this->either($stream, $at, $grammar);
                $either = $resume !== null;
                $at = $resume ?? $at;
            }
        }
        $zone = $at === null ? null : $forms->longest($stream, $at, $grammar->keys('zone'));
        if ($zone === null) {
            return null;
        }
        $last = $zone->last;
        $next = $stream->nextWord($last + 1);
        $order = $next === null ? null : $forms->longest($stream, $next, $grammar->keys('order'));
        $last = $order === null ? $last : $order->last;
        $owner = isset($parts['owner']) && !$either
            ? SelectorGrammar::id($parts['owner']) : null;

        return [
            'zone' => [
                'zone' => SelectorGrammar::id($zone),
                'owner' => $owner === 'definite' ? null : $owner,
                'position' => isset($parts['position']) ? SelectorGrammar::id($parts['position']) : null,
                'order' => $order === null ? null : SelectorGrammar::id($order),
                'source' => $stream->source($index, $last),
            ],
            'direction' => $direction === null ? null : SelectorGrammar::id($direction),
            'last' => $last,
        ];
    }

    /**
     * Two owners joined by the coordinator (`your or your opponent's Life cards`): the zone of either player, which a
     * Duel's two players exhaust — no owner, as the definite article (E4/2.3.1). Where the zone resumes, or null.
     */
    private function either(TokenStream $stream, int $at, SelectorGrammar $grammar): ?int
    {
        $owner = $stream->nextWord($at + 1);
        $coordinator = $grammar->coordinator;
        if ($coordinator === null || $owner === null || $stream->tokens[$at]->folded !== $coordinator) {
            return null;
        }
        $second = $grammar->forms->longest($stream, $owner, $grammar->keys('owner'));

        return $second === null ? null : $stream->nextWord($second->last + 1);
    }
}
