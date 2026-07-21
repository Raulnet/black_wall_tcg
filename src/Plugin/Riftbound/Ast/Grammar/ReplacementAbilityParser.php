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
 *   "<subject> enter(s) ready/exhausted[, if <condition>]" (rule pattern
 *   repl_as_it_enters) - e.g. Arena Kingpin: "I enter ready.", Honeyfruit:
 *   "This enters exhausted.", Breakneck Mech: "I enter ready if you control
 *   another Mech.", Magma Wurm: "Other friendly units enter ready." (a
 *   continuously-active replacement for ANY qualifying object's entry, not
 *   just this card's own - subject generalized via TargetPhraseParser rather
 *   than the literal "i"/"this" check this class started with).
 *
 * A self subject ("I"/"This") keeps the simple role:'self' reference. Any
 * OTHER subject (a filtered target, e.g. "friendly units" or "another Mech")
 * uses role:'event_param' (the object that triggered the watched event)
 * for both watchedEvent.reference and replacement.target, with the target's
 * own filter (controller/cardTypeIds/excludes/etc.) carried as a
 * MatchesFilterConditionNode in watchedEvent.filters - there is no
 * "any object" ReferenceNode role, so the specificity lives in the filter,
 * not the reference.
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
    public function __construct(
        private readonly TargetPhraseParser      $targetParser,
        private readonly InEffectConditionParser $conditionParser,
    )
    {
    }

    public function parse(array $tokens): array
    {
        $wouldDieSwap = $this->tryParseBuffedWouldDieCostGatedRecall($tokens);
        if ($wouldDieSwap !== null) {
            return $wouldDieSwap;
        }

        // "If an opponent controls a battlefield, I enter ready." (Vayne,
        // Hunter, Leona Zealot - 6 corpus cards) - a LEADING While/As/If
        // condition, unlike the already-handled TRAILING "if" case below.
        // ReplacementAbilityNode has no 'condition' field of its own (unlike
        // StaticAbilityNode) - placed into watchedEvent.filters instead,
        // the same slot the trailing case already uses.
        $leadingCondition = null;
        $bodyTokens = $tokens;
        $leadingWords = array_values(array_filter($tokens, static fn(LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        if ($leadingWords !== [] && in_array(mb_strtolower($leadingWords[0]->canonical ?? $leadingWords[0]->raw), ['while', 'as', 'if'], true)) {
            foreach ($tokens as $i => $token) {
                if ($token->type === LexicalTokenType::Punctuation && $token->raw === ',') {
                    $leadingCondition = $this->conditionParser->parse(array_slice($tokens, 1, $i - 1));
                    $bodyTokens = array_slice($tokens, $i + 1);
                    break;
                }
            }
        }

        $words = array_values(array_filter($bodyTokens, static fn(LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn(LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        $subjectMatch = $this->targetParser->parse($canon);
        $isSelfSubject = $subjectMatch !== null
            && ($subjectMatch['target']['reference']['role'] ?? null) === 'self';

        $pos = $subjectMatch['consumed'] ?? 0;
        $verbOk = $isSelfSubject
            ? (($canon[$pos] ?? null) === 'entered_board')
            : (($canon[$pos] ?? null) === 'entered_board' || ($canon[$pos] ?? null) === 'enter');
        // Self keeps the ORIGINAL narrow check (canon[1] literally
        // 'entered_board', the EVENT-typed token "enters"/"entered" produces)
        // - a non-self plural subject's verb is "enter" (present tense, no
        // -s), which the Lexer may not assign the same EVENT canonical to;
        // accepting the bare word too here is a deliberate widening only for
        // the non-self path, not a behavior change for the already-working
        // self case.
        if ($subjectMatch === null || !$verbOk) {
            return [
                'kind' => 'unresolved',
                'rawText' => implode(' ', array_map(static fn(LexicalToken $t): string => $t->raw, $words)),
                'reason' => 'replacement shape did not match the "enter(s) ready/exhausted" pattern (likely the "would...instead" sub-pattern, not yet parsed)',
            ];
        }
        $pos++;

        $effectId = $canon[$pos] ?? null;
        if (!in_array($effectId, ['ready', 'exhaust'], true)) {
            return [
                'kind' => 'unresolved',
                'rawText' => implode(' ', array_map(static fn(LexicalToken $t): string => $t->raw, $words)),
                'reason' => "enter-replacement state after \"enter(s)\" was not ready/exhausted (got '{$effectId}')",
            ];
        }
        $pos++;

        $filters = [];
        if ($leadingCondition !== null) {
            $filters[] = $leadingCondition;
        }
        if (!$isSelfSubject) {
            $filters[] = [
                'kind' => 'matches_filter',
                'of' => ['role' => 'event_param'],
                'filter' => $subjectMatch['target']['filter'],
            ];
        }
        if (($canon[$pos] ?? null) === 'if') {
            $conditionWords = array_slice($words, $pos + 1);
            $filters[] = [
                'kind' => 'unresolved',
                'rawText' => implode(' ', array_map(static fn(LexicalToken $t): string => $t->raw, $conditionWords)),
                'reason' => 'trailing "if" condition on an enter-replacement not yet parsed',
            ];
        }

        $reference = $isSelfSubject ? ['role' => 'self'] : ['role' => 'event_param'];

        return [
            'kind' => 'replacement',
            'watchedEvent' => [
                'events' => ['entered_board'],
                'logic' => null,
                'reference' => $reference,
                'filters' => $filters,
            ],
            'replacement' => [
                'kind' => 'action',
                'effectId' => $effectId,
                'target' => ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object)[], 'zone' => null, 'reference' => $reference],
                'amount' => null, 'source' => null, 'fromZone' => null, 'toZone' => null,
                'resource' => null, 'domain' => null, 'attribute' => null, 'attributeB' => null, 'enterExhausted' => null,
                'ignoresCost' => null,
            ],
        ];
    }

    /**
     * "When a buffed unit you control would die, you may pay [A] and exhaust
     * me to spend its buff and recall it exhausted instead." (The Boss -
     * ogn-269-298/ogn-310-298/ogn-310-star-298, three identical printings,
     * the only corpus text with this shape) - same exact-skeleton discipline
     * as SequenceEffectParser's Tideturner method: every word is verified in
     * canonical form ('spend' canonicalizes to 'lose', 'buffed'/'buff' both
     * to 'buff', 'exhausted' to 'exhaust' - all verified against real
     * tokenizer output). Reuses the static+would_instead wrapping ogn-077-298
     * already produces for its own would-die replacement, with the
     * replacement gated behind the compound cost (CostGatedEffectNode.cost
     * as array, the same 2.47 widening Mistfall needed): rule 370's
     * replacement family, optional because "you may". The dying unit gets a
     * bindingId on the would_instead SUBJECT so "its"/"it" in the
     * replacement resolve as target_binding references (same trigger-subject
     * binding idea as ogn-177-298).
     *
     * @param list<LexicalToken> $tokens
     */
    private function tryParseBuffedWouldDieCostGatedRecall(array $tokens): ?array
    {
        $words = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if ($canon !== [
            'when', 'a', 'buff', 'unit', 'you', 'control', 'would', 'die',
            'you', 'may', 'pay', 'rune_any', 'and', 'exhaust', 'me', 'to',
            'lose', 'its', 'buff', 'and', 'recall', 'it', 'exhaust', 'instead',
        ]) {
            return null;
        }

        $bindingId = 'would_die_subject';
        $boundUnit = [
            'bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null,
            'reference' => ['role' => 'target_binding', 'targetBindingId' => $bindingId],
        ];
        $action = static fn (string $effectId, ?bool $enterExhausted) => [
            'kind' => 'action', 'effectId' => $effectId, 'amount' => null,
            'target' => $boundUnit,
            'source' => null, 'fromZone' => null, 'toZone' => null, 'resource' => null, 'domain' => null,
            'attribute' => null, 'attributeB' => null, 'enterExhausted' => $enterExhausted, 'ignoresCost' => null,
            '_unparsedContext' => [],
        ];

        return ['kind' => 'static', 'condition' => null, 'modifier' => [
            'kind' => 'would_instead',
            'subject' => [
                'bindingId' => $bindingId, 'determiner' => 'a', 'quantity' => null,
                'filter' => [
                    'cardTypeIds' => ['unit'], 'tags' => [], 'lacksTags' => [],
                    'controller' => 'friendly', 'namedConditions' => ['is_buffed'], 'lacksNamedConditions' => [],
                    'hasKeywordIds' => [], 'excludes' => null,
                ],
                'zone' => null, 'reference' => null,
            ],
            'event' => 'die',
            'scope' => null,
            'replacement' => [
                'kind' => 'cost_gated',
                'cost' => [
                    ['kind' => 'resource', 'resource' => 'power', 'amount' => 1, 'domain' => null],
                    ['kind' => 'exhaust', 'target' => ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null]],
                ],
                'then' => ['kind' => 'sequence', 'steps' => [
                    $action('spend_buff', null),
                    $action('recall', true),
                ]],
            ],
        ]];
    }
}
