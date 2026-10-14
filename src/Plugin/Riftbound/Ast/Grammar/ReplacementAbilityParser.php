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
    /**
     * Phases nameable in a "Skip your <phase>." instruction, mapped to the
     * EventId marking their start - the same pairing PhaseTriggerParser's
     * PHASE_EVENT_MAP already uses for "At the start of your <phase>".
     */
    private const SKIPPABLE_PHASE_EVENTS = [
        'beginning phase' => 'beginning_phase_started',
        'awaken phase' => 'awaken_phase_started',
        'draw phase' => 'draw_phase_started',
        'main phase' => 'main_phase_started',
    ];

    public function __construct(
        private readonly TargetPhraseParser      $targetParser,
        private readonly InEffectConditionParser $conditionParser,
    ) {
    }

    public function parse(array $tokens): array
    {
        $mayEnter = $this->tryParseMayHaveSelfEnterReady($tokens);
        if ($mayEnter !== null) {
            return $mayEnter;
        }

        $playedTo = $this->tryParsePlayedToControlledBattlefieldsEnter($tokens);
        if ($playedTo !== null) {
            return $playedTo;
        }

        $wouldDieSwap = $this->tryParseBuffedWouldDieCostGatedRecall($tokens);
        if ($wouldDieSwap !== null) {
            return $wouldDieSwap;
        }

        $skipPhase = $this->tryParseSkipOwnPhase($tokens);
        if ($skipPhase !== null) {
            return $skipPhase;
        }

        $wouldEnterTrash = $this->tryParseWouldEnterTrashBanishInstead($tokens);
        if ($wouldEnterTrash !== null) {
            return $wouldEnterTrash;
        }

        $wouldChannel = $this->tryParseWouldChannelThatManyPlusExhaustedInstead($tokens);
        if ($wouldChannel !== null) {
            return $wouldChannel;
        }

        $wouldScoreEarly = $this->tryParseWouldScoreEarlyTurnsDrawInstead($tokens);
        if ($wouldScoreEarly !== null) {
            return $wouldScoreEarly;
        }

        $wouldDisruptSelf = $this->tryParseWouldDisruptSelfBuffInstead($tokens);
        if ($wouldDisruptSelf !== null) {
            return $wouldDisruptSelf;
        }

        $wouldRevealPredict = $this->tryParseWouldRevealFromDeck($tokens);
        if ($wouldRevealPredict !== null) {
            return $wouldRevealPredict;
        }

        $wouldPlayTokenInstead = $this->tryParseWouldPlayTokenNamedTokenInstead($tokens);
        if ($wouldPlayTokenInstead !== null) {
            return $wouldPlayTokenInstead;
        }

        $wouldPlayTokenCopy = $this->tryParseWouldPlayTokenAdditionalCopyInstead($tokens);
        if ($wouldPlayTokenCopy !== null) {
            return $wouldPlayTokenCopy;
        }

        $wouldDieConditionalInstead = $this->tryParseWouldDieConditionalInsteadHealExhaustRecall($tokens);
        if ($wouldDieConditionalInstead !== null) {
            return $wouldDieConditionalInstead;
        }

        $wouldDieDuringCombatCostGated = $this->tryParseWouldDieDuringCombatCostGatedHealExhaustRecall($tokens);
        if ($wouldDieDuringCombatCostGated !== null) {
            return $wouldDieDuringCombatCostGated;
        }

        $wouldDieCostInstead = $this->tryParseWouldDieOptionalCostInstead($tokens);
        if ($wouldDieCostInstead !== null) {
            return $wouldDieCostInstead;
        }

        // "If an opponent controls a battlefield, I enter ready." (Vayne,
        // Hunter, Leona Zealot - 6 corpus cards) - a LEADING While/As/If
        // condition, unlike the already-handled TRAILING "if" case below.
        // ReplacementAbilityNode has no 'condition' field of its own (unlike
        // StaticAbilityNode) - placed into watchedEvent.filters instead,
        // the same slot the trailing case already uses.
        $leadingCondition = null;
        $bodyTokens = $tokens;
        $leadingWords = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        if ($leadingWords !== [] && in_array(mb_strtolower($leadingWords[0]->canonical ?? $leadingWords[0]->raw), ['while', 'as', 'if'], true)) {
            foreach ($tokens as $i => $token) {
                if ($token->type === LexicalTokenType::Punctuation && $token->raw === ',') {
                    $leadingCondition = $this->conditionParser->parse(array_slice($tokens, 1, $i - 1));
                    $bodyTokens = array_slice($tokens, $i + 1);
                    break;
                }
            }
        }

        $words = array_values(array_filter($bodyTokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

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
                'rawText' => implode(' ', array_map(static fn (LexicalToken $t): string => $t->raw, $words)),
                'reason' => 'replacement shape did not match the "enter(s) ready/exhausted" pattern (likely the "would...instead" sub-pattern, not yet parsed)',
            ];
        }
        $pos++;

        $effectId = $canon[$pos] ?? null;
        if (!in_array($effectId, ['ready', 'exhaust'], true)) {
            return [
                'kind' => 'unresolved',
                'rawText' => implode(' ', array_map(static fn (LexicalToken $t): string => $t->raw, $words)),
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
                'subject' => TriggerSubject::fromReference($reference),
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
            'useRestriction' => null,
        ];
    }

    /**
     * Schema 2.192 (task-230) - "<units> YOU PLAY TO BATTLEFIELDS YOU CONTROL enter ready." (The Exile,
     * rad-149-167 / rad-173-167): the generic entry path below reads a subject then expects the verb, and the
     * relative clause between them made it fall through to `unresolved`. The clause carries two facts the
     * subject node can already hold apart from the population:
     *
     * - the DESTINATION, "to battlefields you control" - the `controlled_battlefield` location of schema 2.165,
     *   read relatively to the controller of the ability (740.1.a, rule 355.2's "Location" of a play);
     * - the ORIGIN, "you PLAY" - rule 420's Process of Play, a new restriction kind `entry_origin: played`.
     *
     * "you play" also makes the population friendly (740.1.a: the units the controller of the ability plays are
     * its own), so a subject that names no controller gets `friendly`. Written for X: any population the target
     * parser reads in full in front of "you play", and either entry state.
     *
     * @param array<int, LexicalToken> $tokens
     *
     * @return array<string, mixed>|null
     */
    private function tryParsePlayedToControlledBattlefieldsEnter(array $tokens): ?array
    {
        $words = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        $tail = ['you', 'play', 'to', 'battlefield', 'you', 'control', 'entered_board'];
        $split = count($canon) - count($tail) - 1;

        if ($split < 1 || array_slice($canon, $split, count($tail)) !== $tail
            || !in_array($canon[count($canon) - 1], ['ready', 'exhaust'], true)
        ) {
            return null;
        }

        $subjectWords = array_slice($canon, 0, $split);
        $subjectMatch = $this->targetParser->parse($subjectWords);
        if ($subjectMatch === null || $subjectMatch['consumed'] !== count($subjectWords)) {
            return null;
        }

        $filter = $subjectMatch['target']['filter'];
        if (is_array($filter) && ($filter['controller'] ?? null) === null) {
            $filter['controller'] = 'friendly';
        }

        $reference = ['role' => 'event_param'];

        return [
            'kind' => 'replacement',
            'watchedEvent' => [
                'events' => ['entered_board'],
                'logic' => null,
                'reference' => $reference,
                'subject' => TriggerSubject::fromReference(
                    $reference,
                    TriggerSubject::LOCATION_CONTROLLED_BATTLEFIELD,
                    null,
                    [['kind' => 'entry_origin', 'origin' => 'played']],
                ),
                'filters' => [['kind' => 'matches_filter', 'of' => $reference, 'filter' => $filter]],
            ],
            'replacement' => [
                'kind' => 'action',
                'effectId' => $canon[count($canon) - 1],
                'target' => ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null, 'reference' => $reference],
                'amount' => null, 'source' => null, 'fromZone' => null, 'toZone' => null,
                'resource' => null, 'domain' => null, 'attribute' => null, 'attributeB' => null, 'enterExhausted' => null,
                'ignoresCost' => null, 'costReduction' => null,
            ],
            'useRestriction' => null,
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
                // 383.3.a — « *its controller **may** pay …* » : le « may » est dans le motif de
                // carte que cette branche reconnaît, donc `true` en dur et jamais un défaut.
                'optional' => true,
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
                    // 359.3.f.1 (task-169) - "another unit you control HERE": the word was
                    // matched by the skeleton above and dropped; it bounds the population to
                    // the source's Location, the same named condition every other "here" writes.
                    'controller' => 'friendly', 'namedConditions' => ['is_at_my_battlefield'], 'lacksNamedConditions' => [],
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
     * "If a unit here would die during combat, its controller may pay
     * [Rainbow][Rainbow][Rainbow] to heal it, exhaust it, and recall it
     * instead." (Altar of Blood, unl-206-219, the only corpus card with this
     * shape) - the SAME `would_instead` replacement idea as
     * tryParseWouldDieConditionalInsteadHealExhaustRecall() just above
     * (Soraka, Wanderer), but with TWO differences: no embedded "if
     * <condition>" qualifier (condition stays null, unlike Soraka's Might
     * comparison) and, unlike Soraka's UNCONDITIONAL heal/exhaust/recall,
     * this replacement is COST-GATED ("its controller MAY PAY... to..." -
     * rule 425/426's Cost-based choice, the exact CostGatedEffectNode shape
     * already used everywhere else in this schema) - `replacement` is
     * `EffectNode`-typed precisely so a `cost_gated` wrapper fits here
     * without a schema change. "here" and "during combat" narrow WHICH deaths
     * this watches; since task-187 both are named on the subject filter
     * (`is_at_my_battlefield`, `is_in_combat` - rule 740.2.c's own term), where
     * they used to be matched and dropped. "a unit" (no controller restriction,
     * unlike Soraka's "another unit you control") - either player's unit
     * dying here triggers this, and it is always THAT unit's own controller
     * ("its controller", ReferenceNode role='owner_of_binding'... rule 189's
     * Owner/Controller split, but a dying unit's controller and owner are
     * the same at that point since nothing has changed control - modeled as
     * controller_of_binding rather than a fixed 'controller'/'enemy' since
     * the dying unit isn't restricted to either) who gets the choice, not a
     * fixed player.
     */
    private function tryParseWouldDieDuringCombatCostGatedHealExhaustRecall(array $tokens): ?array
    {
        $words = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if ($canon !== [
            'if', 'a', 'unit', 'here', 'would', 'die', 'during', 'combat',
            'its', 'controller', 'may', 'pay',
            'rune_any', 'rune_any', 'rune_any',
            'to', 'heal', 'it', 'exhaust', 'it', 'and', 'recall', 'it', 'instead',
        ]) {
            return null;
        }

        $subjectBindingId = 'would_die_subject';
        $boundUnit = [
            'bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null,
            'reference' => ['role' => 'target_binding', 'targetBindingId' => $subjectBindingId],
        ];
        $action = static fn (string $effectId) => [
            'kind' => 'action', 'effectId' => $effectId, 'amount' => null,
            'target' => $boundUnit,
            'source' => null, 'fromZone' => null, 'toZone' => null, 'resource' => null, 'domain' => null,
            'attribute' => null, 'attributeB' => null, 'enterExhausted' => null, 'ignoresCost' => null, 'costReduction' => null,
        ];
        $rainbowCost = ['kind' => 'resource', 'resource' => 'power', 'amount' => 1, 'domain' => null];

        return ['kind' => 'static', 'condition' => null, 'modifier' => [
            'kind' => 'would_instead',
            'subject' => [
                'bindingId' => $subjectBindingId, 'determiner' => 'a', 'quantity' => null,
                // task-187 — "a unit HERE would die DURING COMBAT": both words now land on the subject,
                // `is_at_my_battlefield` (359.3.f.1) and `is_in_combat` (740.2.c, the rule's own term),
                // where they were matched and dropped.
                'filter' => [
                    'cardTypeIds' => ['unit'], 'tags' => [], 'lacksTags' => [],
                    'controller' => null, 'namedConditions' => ['is_at_my_battlefield', 'is_in_combat'],
                    'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => null,
                ],
                'zone' => null, 'reference' => null,
            ],
            'event' => 'die',
            'scope' => null,
            'condition' => null,
            'replacement' => [
                'kind' => 'cost_gated',
                // 383.3.a — « *its controller **may** pay …* » : le « may » est dans le motif de
                // carte que cette branche reconnaît, donc `true` en dur et jamais un défaut.
                'optional' => true,
                'cost' => [$rainbowCost, $rainbowCost, $rainbowCost],
                'then' => ['kind' => 'sequence', 'steps' => [
                    $action('heal'),
                    $action('exhaust'),
                    $action('recall'),
                ]],
                'payer' => ['role' => 'controller_of_binding', 'targetBindingId' => $subjectBindingId],
            ],
        ]];
    }

    /**
     * <a id="un-cout-avant-le-corps"></a>
     * **371 / 371.2 / 204.3 — « *[Once each turn,] if <subject> would die, you may <cost> to <body> instead* »**
     * (task-229, `Mordekaiser, Twice Slain` rad-020-167 / rad-020a-167 : « *Once each turn, if I would die, you may
     * kill a friendly unit to heal me, exhaust me, and recall me instead* »). Written for X, not for the printed
     * card: the subject is whatever `TargetPhraseParser` reads between "if" and "would" (a self subject keeps its
     * `self` reference, bound so the body can name it either way), the cost is any segment `CostClauseParser`
     * reads ("kill a friendly unit" is a `KillCostNode`, 204.3 inside 371.2), and the body is a list of
     * "<verb> me|it" whose verbs are the Actions the token stream names.
     *
     * "Once each turn," (371.1) lands on `WouldInsteadEffectNode.useRestriction` (CardAst 2.191), the SAME
     * `UseRestrictionNode` `ReplacementAbilityNode.useRestriction` carries for Zilean (2.104) — emitted only when
     * the text prints it, so the seven earlier `would_instead` nodes keep their bytes. "you may" is 371.2: the
     * replacement's controller chooses, so no `payer` is written (the form of The Boss). The sibling literal
     * branches above match first (Altar of Blood's "its controller may pay", Soraka's embedded "if"), and neither
     * shape can reach this one: both put something other than "you may" right after "would die".
     *
     * @param array<LexicalToken> $tokens
     *
     * @return array<string, mixed>|null
     */
    private function tryParseWouldDieOptionalCostInstead(array $tokens): ?array
    {
        $words = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        $useRestriction = null;
        if (array_slice($canon, 0, 3) === ['once', 'each', 'turn']) {
            $useRestriction = ['kind' => 'use_restriction', 'purposes' => null, 'frequency' => 'once_per_turn', 'condition' => null];
            $words = array_slice($words, 3);
            $canon = array_slice($canon, 3);
        }

        $would = array_search('would', $canon, true);
        if (($canon[0] ?? null) !== 'if' || $would === false || $would < 2
            || array_slice($canon, $would + 1, 3) !== ['die', 'you', 'may']
            || end($canon) !== 'instead'
        ) {
            return null;
        }

        $subjectMatch = $this->targetParser->parse(array_slice($canon, 1, $would - 1));
        if ($subjectMatch === null || $subjectMatch['consumed'] !== $would - 1) {
            return null;
        }

        $to = array_search('to', array_slice($canon, $would + 4), true);
        if ($to === false || $to === 0) {
            return null;
        }
        $to += $would + 4;

        $costTokens = array_slice($words, $would + 4, $to - ($would + 4));
        $cost = (new CostClauseParser($this->targetParser))->parse($costTokens);
        if ($cost === [] || array_filter($cost, static fn (array $node): bool => ($node['kind'] ?? null) === 'unresolved') !== []) {
            return null;
        }

        $bindingId = 'would_die_subject';
        $steps = $this->selfOrBoundBody(array_slice($words, $to + 1, -1), $bindingId);
        if ($steps === null) {
            return null;
        }

        $subject = $subjectMatch['target'];
        $subject['bindingId'] = $bindingId;

        $modifier = [
            'kind' => 'would_instead',
            'subject' => $subject,
            'event' => 'die',
            'scope' => null,
            'condition' => null,
            'replacement' => [
                'kind' => 'cost_gated',
                // 371.2 — « *you **may** <cost> to …* » : le « may » est dans le motif, donc `true` en dur.
                'optional' => true,
                'cost' => $cost,
                'then' => ['kind' => 'sequence', 'steps' => $steps],
            ],
        ];
        if ($useRestriction !== null) {
            $modifier['useRestriction'] = $useRestriction;
        }

        return ['kind' => 'static', 'condition' => null, 'modifier' => $modifier];
    }

    /**
     * The body of {@see self::tryParseWouldDieOptionalCostInstead()}: "<verb> me|it[, <verb> me|it][, and <verb>
     * me|it]". "me" is the source (`self`), "it" the bound subject; any other word refuses the whole branch.
     *
     * @param list<LexicalToken> $words
     *
     * @return list<array<string, mixed>>|null
     */
    private function selfOrBoundBody(array $words, string $bindingId): ?array
    {
        $steps = [];
        $verb = null;

        foreach ($words as $word) {
            $canonical = mb_strtolower($word->canonical ?? $word->raw);

            if ($word->type === LexicalTokenType::Action && $verb === null) {
                $verb = $canonical;
            } elseif ($verb !== null && in_array($canonical, ['me', 'it'], true)) {
                $reference = $canonical === 'me'
                    ? ['role' => 'self']
                    : ['role' => 'target_binding', 'targetBindingId' => $bindingId];
                $steps[] = [
                    'kind' => 'action', 'effectId' => $verb, 'amount' => null,
                    'target' => [
                        'bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [],
                        'zone' => null, 'reference' => $reference,
                    ],
                    'source' => null, 'fromZone' => null, 'toZone' => null, 'resource' => null, 'domain' => null,
                    'attribute' => null, 'attributeB' => null, 'enterExhausted' => null, 'ignoresCost' => null,
                    'costReduction' => null,
                ];
                $verb = null;
            } elseif (!($verb === null && $canonical === 'and')) {
                return null;
            }
        }

        return $steps === [] || $verb !== null ? null : $steps;
    }

    /**
     * "If you would reveal cards from a deck, look at the top card first.
     * You may recycle it. Then reveal those cards." (Void Hatchling,
     * sfd-018-221, the only corpus card with this exact text) - a
     * continuously-active Replacement (rule 425's Reveal-from-deck action is
     * ALWAYS preceded by this Predict-like look/recycle step while this card
     * is in play, not a one-shot ability of its own). Reuses rule 437's
     * Predict process (looking at a card, choosing whether to Recycle it)
     * verbatim rather than inventing a new EffectId, since 437.1's own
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
    /**
     * "Skip your Draw Phase." (Endless Riches, ven-022-166, the only corpus
     * card with this shape).
     *
     * Rule 444.1.a uses this exact sentence as its own worked example, and
     * rule 444.4 states Skip IS a Replacement Effect - so this is modelled
     * with the machinery the rulebook itself names, not as a Static ability
     * with a bespoke "skipped phase" flag. Rule 444.2: "When an event or
     * procedure of the turn is Skipped, it is replaced with NOTHING" - hence
     * the new NoEffectNode (schema 2.130) rather than an empty
     * SequenceEffectNode, whose steps keep minItems 1 so that "the parser
     * built nothing" can never masquerade as "nothing happens".
     *
     * The phase becomes the watched event through PhaseTriggerParser's own
     * phase->event vocabulary rather than a second, parallel one; only
     * 'draw phase' is corpus-evidenced, but restricting the map here to a
     * single phase would just move the same hard-coding one level down.
     *
     * @param list<LexicalToken> $tokens
     * @return array<string, mixed>|null
     */
    private function tryParseSkipOwnPhase(array $tokens): ?array
    {
        $words = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if (count($canon) !== 3 || $canon[0] !== 'skip' || $canon[1] !== 'your') {
            return null;
        }

        $eventId = self::SKIPPABLE_PHASE_EVENTS[$canon[2]] ?? null;
        if ($eventId === null) {
            return null;
        }

        return [
            'kind' => 'replacement',
            'watchedEvent' => ['events' => [$eventId], 'logic' => null, 'reference' => ['role' => 'controller'],
                'subject' => TriggerSubject::any(), 'filters' => []],
            'replacement' => ['kind' => 'no_effect'],
            'useRestriction' => null,
        ];
    }

    /**
     * "If a card would go to your trash from anywhere other than your Main
     * Deck, banish it instead." (Endless Riches, ven-022-166, the only
     * corpus card with this shape).
     *
     * Exact literal skeleton, same discipline as the other tryParseWould*
     * methods here. Two pieces of new vocabulary, both schema 2.130:
     *
     *   - EventId 'entered_trash'. Rule 108.2.b defines the Trash as "where
     *     cards are placed when they are killed or discarded, when they
     *     finish being executed as spells, when they are moved to the trash
     *     as an effect, etc." - a card ARRIVING in a trash is a single
     *     event this card watches regardless of WHICH of those routes
     *     produced it, so none of the existing route-specific ids
     *     ('permanent_killed', 'card_discarded', 'recycle', 'banish') can
     *     stand in for it. Named after 'entered_board'/'left_board'.
     *   - NamedConditionId 'is_coming_from_main_deck', used NEGATED via
     *     lacksNamedConditions to carry "from anywhere other than your Main
     *     Deck". That exception is not decorative: this same card burns 7
     *     off its own Main Deck one paragraph earlier, and those cards must
     *     still reach the trash. Origin-of-the-object-at-event-time is the
     *     same flavour of fact 'was_played_from_hand' already encodes.
     *
     * "your trash" is carried as controller='friendly' on the watched
     * object rather than a zone reference: a card always goes to its
     * OWNER's trash (rule 429.2 / 108.2.a), so "goes to YOUR trash" and
     * "is a card of yours" are the same constraint stated from two ends,
     * and TriggerNode has no destination-zone slot to state it the other
     * way round.
     *
     * @param list<LexicalToken> $tokens
     * @return array<string, mixed>|null
     */
    private function tryParseWouldEnterTrashBanishInstead(array $tokens): ?array
    {
        $words = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if ($canon !== [
            'if', 'a', 'card', 'would', 'go', 'to', 'your', 'trash',
            'from', 'anywhere', 'other', 'than', 'your', 'main deck',
            'banish', 'it', 'instead',
        ]) {
            return null;
        }

        // Hoisted so the watched event's SUBJECT is read off the very same node rather than
        // written out a second time: "a card of yours that is not coming from your Main Deck"
        // is what the event happens TO, and two copies of it would be two chances to drift.
        $watchedCard = [
            'bindingId' => null,
            'determiner' => 'a',
            'quantity' => null,
            'filter' => [
                'cardTypeIds' => [], 'tags' => [], 'lacksTags' => [], 'controller' => 'friendly',
                'namedConditions' => [], 'lacksNamedConditions' => ['is_coming_from_main_deck'],
                'hasKeywordIds' => [], 'excludes' => null, 'statComparisons' => [],
            ],
            'zone' => null,
            'reference' => null,
        ];

        return [
            'kind' => 'replacement',
            'watchedEvent' => [
                'events' => ['entered_trash'],
                'logic' => null,
                'reference' => $watchedCard,
                'subject' => TriggerSubject::fromReference($watchedCard),
                'filters' => [],
            ],
            'replacement' => [
                'kind' => 'action', 'effectId' => 'banish', 'amount' => null,
                'target' => TargetNodeFactory::forReference(['role' => 'event_param', 'eventParam' => 'card']),
                'source' => null, 'fromZone' => null, 'toZone' => null, 'resource' => null, 'domain' => null,
                'attribute' => null, 'attributeB' => null, 'enterExhausted' => null, 'ignoresCost' => null,
                'costReduction' => null,
            ],
            'useRestriction' => null,
        ];
    }

    /**
     * "If a player would score 1 point from conquering or holding during
     * their first or second turn, they draw 1 instead." (Otterpus,
     * ven-053-166, the only corpus card with this shape).
     *
     * Exact literal skeleton, with only the two numbers read from the
     * tokens. Three modelling decisions worth stating:
     *
     *   - "score ... from conquering or holding" becomes the two existing
     *     EventIds 'conquered'/'held' with logic='or', rather than a Score
     *     event of its own: rule 471 defines those as the only two ways a
     *     player scores, and TriggerVerbMap already maps the word "score"
     *     onto exactly that pair.
     *   - "during their first or second turn" reuses DurationNode's
     *     'until_turn' (ordinal 3) on the new optional
     *     ReplacementAbilityNode.duration (schema 2.130) - the same
     *     enumerate-the-covered-turns to name-the-turn-it-lifts-on
     *     conversion already applied to Ol' Poro (ven-029-166), and the same
     *     duration Forgotten Monument (sfd-209-221) already carries for
     *     "until their third turn".
     *   - "they" in both the trigger and the replacement is the same
     *     'any_player' role, so no binding is involved: the player who would
     *     have scored is the one who draws.
     *
     * @param list<LexicalToken> $tokens
     * @return array<string, mixed>|null
     */
    private function tryParseWouldScoreEarlyTurnsDrawInstead(array $tokens): ?array
    {
        $words = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if ($canon !== [
            'if', 'a', 'player', 'would', 'score', '1', 'point', 'from', 'conquering', 'or', 'holding',
            'during', 'their', 'first', 'or', 'second', 'turn', 'they', 'draw', '1', 'instead',
        ]) {
            return null;
        }

        return [
            'kind' => 'replacement',
            'watchedEvent' => [
                'events' => ['conquered', 'held'],
                'logic' => 'or',
                'subject' => TriggerSubject::any(),
                'reference' => ['role' => 'any_player'],
                'filters' => [],
            ],
            'replacement' => [
                'kind' => 'action', 'effectId' => 'draw',
                'amount' => ['kind' => 'constant', 'amount' => 1],
                'target' => null, 'source' => ['role' => 'any_player'],
                'fromZone' => null, 'toZone' => null, 'resource' => null, 'domain' => null,
                'attribute' => null, 'attributeB' => null, 'enterExhausted' => null,
                'ignoresCost' => null, 'costReduction' => null,
            ],
            'useRestriction' => null,
            'duration' => ['kind' => 'until_turn', 'condition' => null, 'ordinal' => 3],
        ];
    }

    /**
     * <a id="channeler-plus"></a>
     * **431 / 370.1.b - "If you would channel runes, channel that many runes plus N exhausted rune(s) instead."**
     * (Seraphic Wyvern rad-092-167, task-232, schema 2.194).
     *
     * A Replacement on the controller's Channel action (431.1) - any Channel: 431.4.a (the Channel Phase) and 431.4.b
     * (a Game Effect) alike, the text naming no phase. Encoded on Otterpus' model (a `replacement` ability whose
     * watchedEvent is the action, 'controller' for "you"), the replacement being the two instructions the card writes,
     * in the order it writes them: "that many runes" - the replaced event's own amount, the new ValueNode
     * `replaced_amount`, in the state the replaced instruction stipulates (431.2) - THEN "plus N exhausted rune(s)"
     * (431.2: a stipulated entry state, `enterExhausted`). The order carries the ⚖️ n°3 of task-232: when 431.3
     * truncates the lot, the exhausted rune is the LAST one channeled.
     *
     * @param array<LexicalToken> $tokens
     * @return array<string, mixed>|null
     */
    private function tryParseWouldChannelThatManyPlusExhaustedInstead(array $tokens): ?array
    {
        $words = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        if (count($canon) !== 14 || !ctype_digit($canon[10]) || (int) $canon[10] < 1
            || array_slice($canon, 0, 10) !== ['if', 'you', 'would', 'channel', 'rune', 'channel', 'that', 'many', 'rune', 'plus']
            || array_slice($canon, 11) !== ['exhaust', 'rune', 'instead']
        ) {
            return null;
        }

        $channel = static fn (array $amount, ?bool $exhausted): array => [
            'kind' => 'action', 'effectId' => 'channel',
            'amount' => $amount,
            'target' => null, 'source' => ['role' => 'controller'],
            'fromZone' => null, 'toZone' => null, 'resource' => null, 'domain' => null,
            'attribute' => null, 'attributeB' => null, 'enterExhausted' => $exhausted,
            'ignoresCost' => null, 'costReduction' => null,
        ];

        return [
            'kind' => 'replacement',
            'watchedEvent' => [
                'events' => ['channel'],
                'logic' => null,
                'subject' => TriggerSubject::any(),
                'reference' => ['role' => 'controller'],
                'filters' => [],
            ],
            'replacement' => ['kind' => 'sequence', 'steps' => [
                $channel(['kind' => 'replaced_amount'], null),
                $channel(['kind' => 'constant', 'amount' => (int) $canon[10]], true),
            ]],
            'useRestriction' => null,
        ];
    }

    /**
     * "If a spell or ability that chooses me would stun me, give me
     * -[Might], or return me to hand, give me +3 [Might] instead."
     * (Gangplank, Naval ven-086-166, the only corpus card with this shape).
     *
     * Three heterogeneous watched events joined by "or", all aimed at self,
     * all replaced by one buff. Encoded as a single TriggerNode with
     * logic='or' over the three EventIds - 'unit_stunned' (rule 424) and
     * 'returned' already existed; 'might_reduced' is new (schema 2.130),
     * because dropping the "-[Might]" leg would have silently narrowed a
     * three-way replacement to a two-way one.
     *
     * "a spell or ability THAT CHOOSES ME" is load-bearing, not decoration:
     * rule 355.10 lets an effect affect an object without choosing it (a
     * board-wide "give enemy units -2 [Might]" would not be replaced here),
     * so it becomes a MatchesFilterConditionNode on the event's source using
     * the existing 'targets_me' NamedConditionId and the includesAbilities
     * flag (schema 2.130) for the half of "spell or ability" that is not a
     * card type.
     *
     * @param list<LexicalToken> $tokens
     * @return array<string, mixed>|null
     */
    private function tryParseWouldDisruptSelfBuffInstead(array $tokens): ?array
    {
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $tokens);
        if ($canon !== [
            'if', 'a', 'spell', 'or', 'ability', 'that', 'choose', 'me', 'would', 'stun', 'me', ',',
            'give', 'me', '-', 'might', ',', 'or', 'return', 'me', 'to', 'hand', ',',
            'give', 'me', '3', 'might', 'instead', '.',
        ]) {
            return null;
        }

        return [
            'kind' => 'replacement',
            'watchedEvent' => [
                'events' => ['unit_stunned', 'might_reduced', 'returned'],
                'logic' => 'or',
                'subject' => TriggerSubject::self(),
                'reference' => ['role' => 'self'],
                'filters' => [[
                    'kind' => 'matches_filter',
                    'of' => ['role' => 'event_param', 'eventParam' => 'source'],
                    'filter' => [
                        'cardTypeIds' => ['spell'], 'tags' => [], 'lacksTags' => [], 'controller' => null,
                        'namedConditions' => ['targets_me'], 'lacksNamedConditions' => [], 'hasKeywordIds' => [],
                        'excludes' => null, 'statComparisons' => [], 'includesAbilities' => true,
                    ],
                ]],
            ],
            'replacement' => [
                'kind' => 'modifier',
                'layer' => 'arithmetic',
                'operation' => 'increase',
                'target' => TargetNodeFactory::forReference(['role' => 'self']),
                'attribute' => 'might',
                'amount' => ['kind' => 'constant', 'amount' => 3],
                'grantedKeywordId' => null,
                'duration' => ['kind' => 'permanent', 'condition' => null],
            ],
            'useRestriction' => null,
        ];
    }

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
        $predictedReference = TargetNodeFactory::forReference(['role' => 'target_binding', 'targetBindingId' => $predictedBindingId]);
        $bareAction = static fn (string $effectId, array $target) => [
            'kind' => 'action', 'effectId' => $effectId, 'amount' => null, 'target' => $target,
            'source' => null, 'fromZone' => null, 'toZone' => null, 'resource' => null, 'domain' => null,
            'attribute' => null, 'attributeB' => null, 'enterExhausted' => null, 'ignoresCost' => null, 'costReduction' => null,
        ];

        return [
            'kind' => 'replacement',
            'watchedEvent' => ['events' => ['reveal'], 'logic' => null, 'reference' => ['role' => 'controller'],
                'subject' => TriggerSubject::any(), 'filters' => []],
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
            'useRestriction' => null,
        ];
    }

    /**
     * "Once each turn, if you would play a token unit while I'm at a
     * battlefield, you may play that token and an additional copy of it
     * instead." (Zilean, Time Mage - unl-086-219, the only corpus card
     * with this shape, and the rulebook's OWN worked example for the
     * mechanic: rule 375's example text is this sentence almost verbatim).
     * Exact literal skeleton, same discipline as the other tryParseWould*
     * methods in this class. Three pieces:
     *
     *   - "Once each turn," -> UseRestrictionNode(frequency='once_per_turn')
     *     on the new ReplacementAbilityNode.useRestriction field (schema
     *     2.104) - the SAME node ActivatedAbilityNode.useRestriction
     *     already carries, just reused here since rule 377.2.b's "using"
     *     condition is not itself Activated-specific.
     *   - "if you would play a token unit while I'm at a battlefield,"
     *     -> watchedEvent (events=['card_played'], reference=event_param
     *     for the token being played) with TWO filters: a matches_filter
     *     on event_param for "a token unit" (delegated to TargetPhraseParser,
     *     which already reads 'token' as the is_token adjective via its own
     *     ADJECTIVE_CONDITIONS map) and the "I'm at a battlefield" condition
     *     (delegated to InEffectConditionParser, already builds
     *     NamedConditionNode('is_at_battlefield') for this exact phrase).
     *   - "you may play that token and an additional copy of it instead."
     *     -> OptionalEffectNode wrapping a sequence of two steps: play the
     *     original (event_param) and a NEW CreateTokenEffectNode with
     *     copySource=event_param instead of a printed TokenSpecNode
     *     (schema 2.104) - rule 375's own example confirms the copy is a
     *     genuine runtime duplicate (it "inherits" whatever modifications
     *     applied to the original), not a fixed spec this offline pass
     *     could ever know.
     *
     * @param list<LexicalToken> $tokens
     */
    private function tryParseWouldPlayTokenAdditionalCopyInstead(array $tokens): ?array
    {
        $words = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if (array_slice($canon, 0, 3) !== ['once', 'each', 'turn']) {
            return null;
        }

        $commaIndexes = [];
        foreach ($tokens as $idx => $token) {
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === ',') {
                $commaIndexes[] = $idx;
            }
        }
        if (count($commaIndexes) !== 2) {
            return null;
        }
        [$firstComma, $secondComma] = $commaIndexes;

        // "Once each turn," is its OWN clause, separate from "if you would
        // play..." (a comma right after "turn", not folded together the
        // way $conditionTokens's naming might suggest at first glance).
        $frequencyTokens = array_slice($tokens, 0, $firstComma);
        $frequencyWords = array_values(array_filter($frequencyTokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $frequencyCanon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $frequencyWords);
        if ($frequencyCanon !== ['once', 'each', 'turn']) {
            return null;
        }

        $middleTokens = array_slice($tokens, $firstComma + 1, $secondComma - $firstComma - 1);
        $middleWords = array_values(array_filter($middleTokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $middleCanon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $middleWords);
        if (array_slice($middleCanon, 0, 7) !== ['if', 'you', 'would', 'play', 'a', 'token', 'unit']
            || ($middleCanon[7] ?? null) !== 'while'
        ) {
            return null;
        }
        $atBattlefieldCondition = $this->conditionParser->parse(array_slice($middleWords, 8));
        if (($atBattlefieldCondition['kind'] ?? null) === 'unresolved') {
            return null;
        }

        $thenTokens = array_slice($tokens, $secondComma + 1);
        $thenWords = array_values(array_filter($thenTokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        // "an"/"a" both canonicalize to the same Determiner token 'a'
        // (verified against real tokenizer output), not 'an' literally.
        $thenCanon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $thenWords);
        if ($thenCanon !== ['you', 'may', 'play', 'that', 'token', 'and', 'a', 'additional', 'copy', 'of', 'it', 'instead']) {
            return null;
        }

        $eventParamReference = ['role' => 'event_param'];
        $eventParamTarget = TargetNodeFactory::forReference($eventParamReference);
        $tokenUnitFilter = [
            'cardTypeIds' => ['unit'], 'tags' => [], 'lacksTags' => [], 'controller' => null,
            'namedConditions' => ['is_token'], 'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => null,
            'statComparisons' => [],
        ];

        $playOriginal = [
            'kind' => 'action', 'effectId' => 'play', 'amount' => null, 'target' => $eventParamTarget,
            'source' => null, 'fromZone' => null, 'toZone' => null, 'resource' => null, 'domain' => null,
            'attribute' => null, 'attributeB' => null, 'enterExhausted' => null, 'ignoresCost' => null, 'costReduction' => null,
        ];
        $playCopy = [
            'kind' => 'create_token', 'bindingId' => null, 'token' => null, 'copySource' => $eventParamTarget, 'destination' => null,
        ];

        return [
            'kind' => 'replacement',
            'watchedEvent' => [
                'events' => ['card_played'],
                'subject' => TriggerSubject::filteredByConditions(),
                'logic' => null,
                'reference' => $eventParamReference,
                'filters' => [
                    ['kind' => 'matches_filter', 'of' => $eventParamReference, 'filter' => $tokenUnitFilter],
                    $atBattlefieldCondition,
                ],
            ],
            'replacement' => ['kind' => 'optional', 'effect' => ['kind' => 'sequence', 'steps' => [$playOriginal, $playCopy]]],
            'useRestriction' => ['kind' => 'use_restriction', 'purposes' => null, 'frequency' => 'once_per_turn', 'condition' => null],
        ];
    }

    /**
     * <a id="un-jeton-nomme-a-la-place"></a>
     * "If you would play a unit token to a location while I'm at a battlefield, you may play a 3 [M] Mech unit token
     * to that same location instead." (Heimerdinger, Academy Instructor rad-132-167, task-213) - rules 369.1 /
     * 370.1.b / 371.2: the replacement of the creation site Zilean's sentence opened (the watched event is the SAME:
     * a token unit played, the source at a battlefield), replaced by ANOTHER token instead of a copy. Written for X:
     * any printed "N [M] <Tag> unit token", an optional "to a location" after the watched token, and an optional
     * "Once each turn," lead (371.1). "to that same location" is the place of the replaced event (370.1.b): the
     * destination is `location_of_event_param`, never a choice.
     *
     * @param array<LexicalToken> $tokens
     *
     * @return array<string, mixed>|null
     */
    private function tryParseWouldPlayTokenNamedTokenInstead(array $tokens): ?array
    {
        $words = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        $useRestriction = null;
        if (array_slice($canon, 0, 3) === ['once', 'each', 'turn']) {
            $useRestriction = ['kind' => 'use_restriction', 'purposes' => null, 'frequency' => 'once_per_turn', 'condition' => null];
            $words = array_slice($words, 3);
            $canon = array_slice($canon, 3);
        }

        $head = ['if', 'you', 'would', 'play', 'a', 'unit', 'token'];
        if (array_slice($canon, 0, 7) !== $head) {
            return null;
        }
        $at = 7;
        if (array_slice($canon, $at, 3) === ['to', 'a', 'location']) {
            $at += 3;
        }
        if (($canon[$at] ?? null) !== 'while') {
            return null;
        }

        $youMay = array_search('may', $canon, true);
        if ($youMay === false || ($canon[$youMay - 1] ?? null) !== 'you' || $youMay < $at + 2) {
            return null;
        }
        $condition = $this->conditionParser->parse(array_slice($words, $at + 1, $youMay - 1 - ($at + 1)));
        if (($condition['kind'] ?? null) === 'unresolved') {
            return null;
        }

        $tail = array_slice($canon, $youMay + 1);
        $tailWords = array_slice($words, $youMay + 1);
        // play a <N> [M] <Tag> unit token to that same location instead
        if (array_slice($tail, 0, 2) !== ['play', 'a'] || ($tailWords[2] ?? null)?->type !== LexicalTokenType::Number
            || ($tail[3] ?? null) !== 'might'
            || array_slice($tail, 5) !== ['unit', 'token', 'to', 'that', 'same', 'location', 'instead']
        ) {
            return null;
        }
        $tag = $tailWords[4]->raw;
        if (preg_match('/^[A-Z][a-z]+$/', $tag) !== 1) {
            return null;
        }

        $eventParamReference = ['role' => 'event_param'];
        $tokenUnitFilter = [
            'cardTypeIds' => ['unit'], 'tags' => [], 'lacksTags' => [], 'controller' => null,
            'namedConditions' => ['is_token'], 'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => null,
            'statComparisons' => [],
        ];
        $insteadToken = [
            'kind' => 'create_token',
            'bindingId' => null,
            'token' => [
                'cardTypeIds' => ['unit'], 'tags' => [$tag], 'might' => (int) $tailWords[2]->raw, 'domains' => [],
                'entersReady' => false, 'grantedKeywordIds' => [],
            ],
            'copySource' => null,
            'destination' => [
                'zoneId' => 'board',
                'owner' => null,
                'location' => TargetNodeFactory::forReference(['role' => 'location_of_event_param', 'eventParam' => 'card']),
            ],
        ];

        return [
            'kind' => 'replacement',
            'watchedEvent' => [
                'events' => ['card_played'],
                'subject' => TriggerSubject::filteredByConditions(),
                'logic' => null,
                'reference' => $eventParamReference,
                'filters' => [
                    ['kind' => 'matches_filter', 'of' => $eventParamReference, 'filter' => $tokenUnitFilter],
                    $condition,
                ],
            ],
            'replacement' => ['kind' => 'optional', 'effect' => $insteadToken],
            'useRestriction' => $useRestriction,
        ];
    }

    /**
     * "You may have me enter ready. If you do, I can't move this turn." (Entrenched Boar rad-026-167,
     * task-210) - rules 369.3 / 371.2: the "I enter ready" replacement of 359.2.c, OPTIONAL ("you may"), so a
     * choice of its controller as the unit enters - the same `optional` wrapper `Zilean, Time Mage` puts around
     * its own replacement. "If you do" reads that choice, so its consequence is the next step of the same
     * optional body: it happens exactly when the replacement is applied. The consequence is read for the one
     * evidenced form only - "I can't move this turn" (421.1 / 447, the restriction on the object itself,
     * permissionId 'move') -; any other tail returns null and keeps the unresolved verdict.
     *
     * @param array<LexicalToken> $tokens
     *
     * @return array<string, mixed>|null
     */
    private function tryParseMayHaveSelfEnterReady(array $tokens): ?array
    {
        $words = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        if ($canon !== ['you', 'may', 'have', 'me', 'entered_board', 'ready', 'if', 'you', 'do', 'i', "can't", 'move', 'this turn']) {
            return null;
        }

        $self = ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null, 'reference' => ['role' => 'self']];

        return [
            'kind' => 'replacement',
            'watchedEvent' => [
                'events' => ['entered_board'],
                'logic' => null,
                'reference' => ['role' => 'self'],
                'subject' => TriggerSubject::fromReference(['role' => 'self']),
                'filters' => [],
            ],
            'replacement' => [
                'kind' => 'optional',
                'effect' => [
                    'kind' => 'sequence',
                    'steps' => [
                        [
                            'kind' => 'action', 'effectId' => 'ready', 'target' => $self,
                            'amount' => null, 'source' => null, 'fromZone' => null, 'toZone' => null,
                            'resource' => null, 'domain' => null, 'attribute' => null, 'attributeB' => null,
                            'enterExhausted' => null, 'ignoresCost' => null, 'costReduction' => null,
                        ],
                        [
                            'kind' => 'modifier', 'layer' => 'ability', 'operation' => 'restrict_permission',
                            'target' => $self,
                            'attribute' => null, 'amount' => null, 'grantedKeywordId' => null, 'permissionId' => 'move',
                            'duration' => ['kind' => 'this_turn', 'condition' => null],
                        ],
                    ],
                ],
            ],
            'useRestriction' => null,
        ];
    }
}
