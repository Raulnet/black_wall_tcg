<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Lexing\LexicalToken;
use App\Plugin\Riftbound\Ast\Lexing\LexicalTokenType;

/**
 * Parses Replacement-shape ContentAbility groups (see AbilityShapeClassifier)
 * into a ReplacementAbilityNode. Handles ONE of the two sub-patterns that
 * shape covers, chosen because it is well-defined and by far the more common
 * in the corpus (26 cards for the bare pattern):
 *
 *   "I/This enter(s) ready/exhausted[, if <condition>]" (rule pattern
 *   repl_as_it_enters) - e.g. Arena Kingpin: "I enter ready.", Honeyfruit:
 *   "This enters exhausted.", Breakneck Mech: "I enter ready if you control
 *   another Mech."
 *
 * NOT handled here (still falls through to Unresolved in AstAssembler): "If
 * <event> would occur, instead <effect>" (repl_instead_event_effect, 4 cards) -
 * needs the same embedded-condition parser flagged as missing since
 * SequenceEffectParser was built, plus a "watched event" parser distinct from
 * TriggerClauseParser's (the watched thing is a would-be STATE CHANGE, e.g.
 * dying, not a discrete already-happened event).
 *
 * The trailing "if <condition>" clause (Breakneck Mech) is captured as an
 * UnresolvedConditionNode rather than dropped or fully parsed - embedded
 * condition parsing is the same flagged gap as above.
 */
final class ReplacementAbilityParser
{
    public function parse(array $tokens): array
    {
        $words = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        if (!in_array($canon[0] ?? null, ['i', 'this'], true) || ($canon[1] ?? null) !== 'entered_board') {
            return [
                'kind' => 'unresolved',
                'rawText' => implode(' ', array_map(static fn (LexicalToken $t): string => $t->raw, $words)),
                'reason' => 'replacement shape did not match the "enter(s) ready/exhausted" pattern (likely the "would...instead" sub-pattern, not yet parsed)',
            ];
        }

        $effectId = $canon[2] ?? null;
        if (!in_array($effectId, ['ready', 'exhaust'], true)) {
            return [
                'kind' => 'unresolved',
                'rawText' => implode(' ', array_map(static fn (LexicalToken $t): string => $t->raw, $words)),
                'reason' => "enter-replacement state after \"enter(s)\" was not ready/exhausted (got '{$effectId}')",
            ];
        }

        $filters = [];
        if (($canon[3] ?? null) === 'if') {
            $conditionWords = array_slice($words, 4);
            $filters[] = [
                'kind' => 'unresolved',
                'rawText' => implode(' ', array_map(static fn (LexicalToken $t): string => $t->raw, $conditionWords)),
                'reason' => 'trailing "if" condition on an enter-replacement not yet parsed',
            ];
        }

        return [
            'kind' => 'replacement',
            'watchedEvent' => [
                'events' => ['entered_board'],
                'logic' => null,
                'reference' => ['role' => 'self'],
                'filters' => $filters,
            ],
            'replacement' => [
                'kind' => 'action',
                'effectId' => $effectId,
                'target' => ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => [], 'zone' => null],
                'amount' => null, 'source' => null, 'fromZone' => null, 'toZone' => null,
                'resource' => null, 'domain' => null, 'attribute' => null, 'attributeB' => null, 'enterExhausted' => null,
            ],
        ];
    }
}
