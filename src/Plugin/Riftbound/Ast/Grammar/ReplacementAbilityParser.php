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
 * "If <subject> would <event>[, if <condition>], instead <effect>."
 * (repl_instead_event_effect) is handled narrowly by
 * tryParseWouldDieConditionalInsteadHealExhaustRecall() below for the one
 * corpus skeleton evidenced (Soraka, Wanderer's "would die" shape, exact
 * literal match, 3 printings) - not generalized to other <event>/<effect>
 * combinations without a second differently-worded example to confirm one.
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

        $wouldRevealPredict = $this->tryParseWouldRevealFromDeck($tokens);
        if ($wouldRevealPredict !== null) {
            return $wouldRevealPredict;
        }

        $wouldDieConditionalInstead = $this->tryParseWouldDieConditionalInsteadHealExhaustRecall($tokens);
        if ($wouldDieConditionalInstead !== null) {
            return $wouldDieConditionalInstead;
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
            // "I enter ready if you control another Mech." (Breakneck Mech,
            // sfd-071-221) - InEffectConditionParser already resolves "you
            // control <target>" into an ExistenceConditionNode (its own
            // generalized existence branch); this trailing "if" clause just
            // never called it before, always falling back to Unresolved
            // regardless of shape.
            $conditionWords = array_slice($words, $pos + 1);
            $filters[] = $this->conditionParser->parse($conditionWords);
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
                'ignoresCost' => null, 'costReduction' => null,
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
            'attribute' => null, 'attributeB' => null, 'enterExhausted' => $enterExhausted, 'ignoresCost' => null, 'costReduction' => null,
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
            'condition' => null,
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

    /**
     * "If <subject> would die[, if <condition>], instead <effect>." (rule
     * pattern repl_instead_event_effect, documented since this class's own
     * docblock as unhandled) - Soraka, Wanderer (sfd-173-221/sfd-239-221/
     * sfd-239-star-221, one text shared by all three printings, the only
     * corpus card using this exact top-level leading-"If" shape): "If
     * another unit you control here would die, if it has less Might than
     * me, instead heal it, exhaust it, and recall it." Distinct from "The
     * next time <subject> would <event>, <replacement> instead."
     * (EffectWrapperParser::parseWouldInsteadEffect) - a ONE-SHOT
     * effect-sequence step reached mid-spell/ability text, not this
     * ability's own top-level shape. Reuses the SAME static+would_instead
     * wrapping as tryParseBuffedWouldDieCostGatedRecall above (a
     * continuously-active replacement modeled as a StaticAbilityNode whose
     * modifier is a WouldInsteadEffectNode, not a ReplacementAbilityNode -
     * TriggerNode's EventId enum has no "would-be" death event, only
     * actually-occurred ones like permanent_killed). New
     * WouldInsteadEffectNode.condition (schema 2.83) carries the embedded
     * "if it has less Might than me" clause, evaluated against the bound
     * dying subject - this node had no slot for a condition at all before
     * (both prior construction sites never needed one). Exact literal
     * skeleton match, same discipline as the sibling method above: only 3
     * printings, all identical text.
     *
     * @param list<LexicalToken> $tokens
     */
    private function tryParseWouldDieConditionalInsteadHealExhaustRecall(array $tokens): ?array
    {
        $words = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if ($canon !== [
            'if', 'another', 'unit', 'you', 'control', 'here', 'would', 'die',
            'if', 'it', 'have', 'less', 'might', 'than', 'me',
            'instead', 'heal', 'it', 'exhaust', 'it', 'and', 'recall', 'it',
        ]) {
            return null;
        }

        $subjectBindingId = 'would_die_subject';
        $boundUnit = [
            'bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null,
            'reference' => ['role' => 'target_binding', 'targetBindingId' => $subjectBindingId],
        ];
        $selfUnit = [
            'bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null,
            'reference' => ['role' => 'self'],
        ];
        $action = static fn (string $effectId) => [
            'kind' => 'action', 'effectId' => $effectId, 'amount' => null,
            'target' => $boundUnit,
            'source' => null, 'fromZone' => null, 'toZone' => null, 'resource' => null, 'domain' => null,
            'attribute' => null, 'attributeB' => null, 'enterExhausted' => null, 'ignoresCost' => null, 'costReduction' => null,
        ];

        return ['kind' => 'static', 'condition' => null, 'modifier' => [
            'kind' => 'would_instead',
            'subject' => [
                'bindingId' => $subjectBindingId, 'determiner' => 'a', 'quantity' => null,
                'filter' => [
                    'cardTypeIds' => ['unit'], 'tags' => [], 'lacksTags' => [],
                    'controller' => 'friendly', 'namedConditions' => [], 'lacksNamedConditions' => [],
                    'hasKeywordIds' => [], 'excludes' => ['role' => 'self'],
                ],
                'zone' => null, 'reference' => null,
            ],
            'event' => 'die',
            'scope' => null,
            'condition' => [
                'kind' => 'comparison', 'operator' => 'less_than',
                'left' => ['kind' => 'stat_ref', 'stat' => 'might', 'of' => $boundUnit, 'aggregation' => null],
                'right' => ['kind' => 'stat_ref', 'stat' => 'might', 'of' => $selfUnit, 'aggregation' => null],
            ],
            'replacement' => ['kind' => 'sequence', 'steps' => [
                $action('heal'),
                $action('exhaust'),
                $action('recall'),
            ]],
        ]];
    }

    /**
     * "If you would reveal cards from a deck, look at the top card first.
     * You may recycle it. Then reveal those cards." (Void Hatchling,
     * sfd-018-221, the only corpus card with this exact text) - a
     * continuously-active Replacement (rule 424's Reveal-from-deck action is
     * ALWAYS preceded by this Predict-like look/recycle step while this card
     * is in play, not a one-shot ability of its own). Reuses rule 436's
     * Predict process (looking at a card, choosing whether to Recycle it)
     * verbatim rather than inventing a new EffectId, since 436.1's own
     * wording ("looking at a single card from the top of the Main Deck and
     * choosing whether or not to Recycle it") is this sentence almost
     * word-for-word.
     *
     * Matched as an exact literal skeleton (same discipline as
     * tryParseBuffedWouldDieCostGatedRecall above), not a general "if you
     * would reveal..." parser - "the top card"/"those cards" is hand-built
     * here rather than routed through TargetPhraseParser/ActionEffectParser,
     * which have no concept of deck POSITION (top/bottom) at all; teaching
     * them that is a real, separate investment affecting 30+ other corpus
     * cards using "look at the top N cards of your Main Deck" (Predict) that
     * already silently lose this same information into _unparsedContext
     * while still counting as "resolved" - flagged as a known gap (see
     * HANDOFF.md §8) rather than fixed here, per explicit user scoping.
     *
     * @param list<LexicalToken> $tokens
     */
    private function tryParseWouldRevealFromDeck(array $tokens): ?array
    {
        $words = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if ($canon !== [
            'if', 'you', 'would', 'reveal', 'card', 'from', 'a', 'main deck',
            'predict', 'at', 'the', 'top', 'card', 'first',
            'you', 'may', 'recycle', 'it',
            'then', 'reveal', 'those', 'card',
        ]) {
            return null;
        }

        $predictedBindingId = 'predicted_card';
        $emptyFilter = ['cardTypeIds' => [], 'tags' => [], 'lacksTags' => [], 'controller' => null,
            'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => null];
        $predictedReference = ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null,
            'reference' => ['role' => 'target_binding', 'targetBindingId' => $predictedBindingId]];
        $bareAction = static fn (string $effectId, array $target) => [
            'kind' => 'action', 'effectId' => $effectId, 'amount' => null, 'target' => $target,
            'source' => null, 'fromZone' => null, 'toZone' => null, 'resource' => null, 'domain' => null,
            'attribute' => null, 'attributeB' => null, 'enterExhausted' => null, 'ignoresCost' => null, 'costReduction' => null,
        ];

        return [
            'kind' => 'replacement',
            'watchedEvent' => ['events' => ['reveal'], 'logic' => null, 'reference' => ['role' => 'controller'], 'filters' => []],
            'replacement' => ['kind' => 'sequence', 'steps' => [
                $bareAction('predict', [
                    'bindingId' => $predictedBindingId, 'determiner' => 'exactly',
                    'quantity' => ['kind' => 'constant', 'amount' => 1],
                    'filter' => $emptyFilter,
                    'zone' => ['zoneId' => 'main_deck', 'owner' => ['role' => 'controller'], 'position' => 'top'],
                    'reference' => null,
                ]),
                ['kind' => 'optional', 'effect' => $bareAction('recycle', $predictedReference)],
                $bareAction('reveal', $predictedReference),
            ]],
        ];
    }
}
