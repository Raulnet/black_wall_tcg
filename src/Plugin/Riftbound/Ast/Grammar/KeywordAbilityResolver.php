<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Lexing\Lexer;
use App\Plugin\Riftbound\Ast\Lexing\LexicalToken;
use App\Plugin\Riftbound\Ast\Lexing\LexicalTokenType;
use App\Plugin\Riftbound\Ast\Segmentation\AbilitySegment;
use App\Plugin\Riftbound\Ast\Segmentation\AbilitySegmentKind;

/**
 * Resolves a KeywordAbility-kind AbilityGroup (see AbilityGrouper) into an
 * AbilityNode-shaped array. This is the one piece of the pipeline that was
 * never built while the Segmenter/Grouper were designed - segmentation only
 * decided THAT a segment is keyword-shaped, never what game meaning it carries.
 *
 * Two AbilitySegment shapes reach this class (both already guaranteed by
 * AbilityGrouper to have a real KeywordDictionary id - see its isRealKeyword()):
 *
 *   - StandaloneReference (e.g. "[Reaction]", "[Assault 2]") -> always a plain
 *     KeywordAbilityNode, trivially.
 *   - KeywordWithTrailer (e.g. "[Deathknell][>] Play two tokens...", "[Equip]
 *     1 rune: Attach...") -> which AbilityNode shape depends on WHICH keyword
 *     it is, per rule 800's Keyword Glossary:
 *
 *     | Keyword                          | Shape                                      |
 *     |----------------------------------|---------------------------------------------|
 *     | deathknell                       | Triggered, event=permanent_killed          |
 *     | weaponmaster, vision, quick_draw | Triggered, event=card_played               |
 *     | hunt                             | Triggered, events=[conquered,held] OR      |
 *     | temporary                        | Triggered, event=beginning_phase_started   |
 *     | legion                           | Static, condition=has_played_card_this_turn; grant dispatches on the |
 *     |                                  | trailer's OWN shape (modifier/cost/permission/replacement/nested When) |
 *     | level                            | Static, condition=XP >= N (comparison); same dispatch as legion       |
 *     | equip                            | Activated, cost=trailer, effect=Attach     |
 *     | repeat, accelerate               | AdditionalCostAbilityNode: optional cost   |
 *     |                                  | at play time, consequence fixed by keyword |
 */
final class KeywordAbilityResolver
{
    public function __construct(
        private readonly Lexer $lexer,
        private readonly SequenceEffectParser $sequenceParser,
        private readonly CostClauseParser $costParser,
        private readonly AbilityShapeClassifier $shapeClassifier,
        private readonly TriggerClauseParser $triggerParser,
        private readonly PhaseTriggerParser $phaseTriggerParser,
        private readonly ReplacementAbilityParser $replacementParser,
        private readonly StaticAbilityParser $staticParser,
    ) {
    }

    public function resolve(AbilitySegment $segment): array
    {
        if ($segment->kind === AbilitySegmentKind::StandaloneReference) {
            return [
                'kind' => 'keyword',
                'keywordId' => $this->normalizeTerm($segment->term ?? ''),
                'value' => $this->extractValue($segment->term ?? ''),
                'reminderText' => $segment->reminderText,
            ];
        }

        $keywordId = $this->normalizeTerm($segment->term ?? '');
        $value = $this->extractValue($segment->term ?? '');
        $trailerTokens = $this->lexer->tokenize($segment->trailer ?? '');

        return match ($keywordId) {
            'deathknell' => $this->buildTriggered(['permanent_killed'], null, $trailerTokens),
            'weaponmaster', 'vision', 'quick_draw' => $this->buildTriggered(['card_played'], null, $trailerTokens),
            'hunt' => $this->buildTriggered(['conquered', 'held'], 'or', $trailerTokens),
            'temporary' => $this->buildTriggered(['beginning_phase_started'], null, $trailerTokens),
            'legion' => $this->buildDependentAbility(
                [
                    'kind' => 'named',
                    'conditionId' => 'has_played_card_this_turn',
                    // NamedConditionNode.of is a TargetNode, not a bare
                    // ReferenceNode - found while building a validation example
                    // for this exact card (Dangerous Duo) and noticing the
                    // condition's 'of' had no bindingId/determiner/filter/zone
                    // at all, just {role:'controller'}, which is not valid
                    // against the schema. Same wrapping pattern used everywhere
                    // else a bare reference needs to sit in a TargetNode-typed slot.
                    'of' => ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null, 'reference' => ['role' => 'controller']],
                ],
                $trailerTokens,
            ),
            'level' => $this->buildDependentAbility(
                [
                    'kind' => 'comparison',
                    'operator' => 'greater_than_or_equal',
                    'left' => ['kind' => 'stat_ref', 'stat' => 'xp', 'of' => ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null]],
                    'right' => ['kind' => 'constant', 'amount' => $value ?? 1],
                ],
                $trailerTokens,
            ),
            'equip' => $this->buildEquip($segment, $trailerTokens),
            'repeat', 'accelerate' => $this->buildAdditionalCost($keywordId, $segment->trailer ?? ''),
            'reaction', 'action' => $this->buildActivatedWithPermissiveKeyword($keywordId, $trailerTokens)
                ?? [
                    'kind' => 'unresolved',
                    'rawText' => trim(($segment->term ?? '') . ' ' . ($segment->trailer ?? '')),
                    'reason' => "keyword '{$keywordId}' with trailer has no KeywordAbilityResolver mapping",
                ],
            default => [
                'kind' => 'unresolved',
                'rawText' => trim(($segment->term ?? '') . ' ' . ($segment->trailer ?? '')),
                'reason' => "keyword '{$keywordId}' with trailer has no KeywordAbilityResolver mapping",
            ],
        };
    }

    /**
     * "Reaction :rb_exhaust:: [Add] Energy1." / "Reaction Kill this, :rb_exhaust::
     * Add Fury." - "Reaction"/"Action" here is NOT a standalone permissive
     * keyword applied to an ALREADY-colon-prefixed Activated ability (that
     * case is handled by AstAssembler's own extractPermissiveKeywords,
     * within an Activated ability's own effect text) - it is itself the
     * KeywordWithTrailer segment, whose trailer IS the whole cost:effect
     * structure. Found via corpus validation: 4 cards fell to the default
     * "no mapping" case because no branch had ever been written for this.
     * Reuses this class's own costParser/sequenceParser rather than
     * depending on AstAssembler's buildActivatedAbility (which itself
     * depends on this class - a dependency the other way would cycle).
     *
     * @param list<LexicalToken> $trailerTokens
     */
    private function buildActivatedWithPermissiveKeyword(string $keywordId, array $trailerTokens): ?array
    {
        $colonIndex = null;
        foreach ($trailerTokens as $i => $token) {
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === ':') {
                $colonIndex = $i;
                break;
            }
        }
        if ($colonIndex === null) {
            return null;
        }

        $costTokens = array_slice($trailerTokens, 0, $colonIndex);
        $effectTokens = array_slice($trailerTokens, $colonIndex + 1);

        return [
            'kind' => 'activated',
            'costs' => $this->costParser->parse($costTokens),
            'costModifiers' => [],
            'permissiveKeywordIds' => [$keywordId],
            'effect' => $this->sequenceParser->parse($effectTokens),
        ];
    }

    private function buildTriggered(array $eventIds, ?string $logic, array $trailerTokens): array
    {
        return [
            'kind' => 'triggered',
            'permissiveKeywordIds' => [],
            'trigger' => [
                'events' => $eventIds,
                'logic' => $logic,
                'reference' => ['role' => 'self'],
                'filters' => [],
            ],
            'condition' => null,
            'effect' => $this->sequenceParser->parse($trailerTokens),
        ];
    }

    /**
     * "[Level 6][>] [Reaction] :rb_exhaust:: [Add] [E]1[Rainbow]. (Use this
     * ability only while you have 6+ XP.)" (Honeyfruit, unl-049-219, the
     * only corpus card with this shape) - the "one odd corpus outlier"
     * buildDependentStatic's own docblock already flagged as unhandled:
     * an ACTIVATED-shape Level/Legion trailer, which cannot be wrapped as
     * a StaticAbilityNode.modifier at all (that union has no Activated
     * variant) unlike every other dependent-keyword trailer shape. The
     * reminder text spells out the RIGHT representation itself, almost
     * word for word: rule 377.2.b's own canonical example is literally
     * "Use this ability only while I'm at a battlefield" -
     * UseRestrictionNode.condition (schema 2.86, built for Emperor of the
     * Sands's "if" form) already accepts an arbitrary ConditionNode, so
     * Level/Legion's condition slots in directly - a top-level
     * ActivatedAbilityNode with useRestriction=condition, NOT a Static
     * wrapper. Tried FIRST, before buildDependentStatic's classifier
     * dispatch, since an Activated-shaped trailer would otherwise fall
     * into that method's own unhandled default case.
     *
     * @param list<LexicalToken> $trailerTokens
     */
    private function buildDependentAbility(array $condition, array $trailerTokens): array
    {
        $activated = $this->tryBuildActivatedFromDependentTrailer($trailerTokens);
        if ($activated !== null) {
            $activated['useRestriction'] = ['kind' => 'use_restriction', 'purposes' => null, 'frequency' => null, 'condition' => $condition];

            return $activated;
        }

        return $this->buildDependentStatic($condition, $trailerTokens);
    }

    /**
     * Detects a leading "Reaction"/"Action" permissive-keyword word inside
     * an otherwise-unsplit Legion/Level trailer (unlike the top-level
     * 'reaction'/'action' dispatch in resolve(), where the Segmenter has
     * already split term from trailer, this trailer text is ONE run with
     * the permissive keyword embedded in it) and delegates to the SAME
     * buildActivatedWithPermissiveKeyword() that case already uses.
     *
     * @param list<LexicalToken> $trailerTokens
     */
    private function tryBuildActivatedFromDependentTrailer(array $trailerTokens): ?array
    {
        $nonPunct = array_values(array_filter($trailerTokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        if ($nonPunct === []) {
            return null;
        }
        $firstWord = mb_strtolower($nonPunct[0]->canonical ?? $nonPunct[0]->raw);
        if (!in_array($firstWord, ['reaction', 'action'], true)) {
            return null;
        }
        $firstIndex = null;
        foreach ($trailerTokens as $i => $token) {
            if ($token === $nonPunct[0]) {
                $firstIndex = $i;
                break;
            }
        }

        return $this->buildActivatedWithPermissiveKeyword($firstWord, array_slice($trailerTokens, $firstIndex + 1));
    }

    private function buildDependentStatic(array $condition, array $trailerTokens): array
    {
        // Rule 812.1.b.1: "ANY text" may follow Legion/Level, not just a
        // passive modifier - confirmed by corpus validation, which found
        // replacement trailers ("I enter ready"), full nested triggered
        // abilities ("When you play me, draw 1"), cost reductions ("This
        // costs [1] less"), permission modifiers ("I can't be chosen..."),
        // and bare actions ("Kill it now instead") alongside the originally-
        // handled modifier grants. Dispatches on shape the same way
        // AstAssembler does for TOP-LEVEL abilities, reusing the same
        // classifier and parsers rather than only ever trying SequenceEffectParser
        // (which cannot produce a CostModifierNode, ReplacementAbilityNode, or
        // TriggeredAbilityNode - those are different classes' territory).
        // KeywordAbilityResolver cannot depend on AstAssembler itself to reuse
        // its dispatch method directly (AstAssembler already depends on this
        // class, for StandaloneReference/KeywordWithTrailer resolution - a
        // dependency the other way would cycle), so the classifier and each
        // shape-specific parser are injected here independently instead.
        $shape = $this->shapeClassifier->classify($trailerTokens, false);

        // Kept as its own variable (rather than folded into the match arm
        // directly) so a '_companionReplacement' marker StaticAbilityParser
        // may have attached (see its own $comment - "I have +1 Might and
        // enter ready", Scorchclaw unl-016-219) survives past the
        // null-coalesce below, which only ever unwraps 'modifier'.
        $staticResult = $shape === AbilityShape::Static ? $this->staticParser->parse($trailerTokens) : null;

        $grant = match ($shape) {
            AbilityShape::Replacement => $this->replacementParser->parse($trailerTokens),
            AbilityShape::Static => $staticResult['modifier'] ?? null,
            AbilityShape::Triggered => $this->buildNestedTriggered($trailerTokens),
            default => null, // Activated trailers are not evidenced clearly enough to build a path for (one odd corpus outlier); left unresolved below.
        };
        // Static-shape trailers land here already unwrapped to just the inner
        // 'modifier' value above (via the null-coalesce in the match arm) -
        // StaticAbilityParser itself returns {kind:'unresolved',...} on
        // failure, which has no 'modifier' key, so a failed Static-shape
        // trailer naturally falls through to $grant === null below.

        if ($grant === null) {
            // Fall back to the original path: a plain action or a modifier
            // grant sequence via SequenceEffectParser, for shapes the
            // classifier calls "static" but that are neither a have/can/cost
            // sentence NOR a bare action (rare; e.g. malformed corpus text).
            $effect = $this->sequenceParser->parse($trailerTokens);
            $isUsableEffect = in_array($effect['kind'] ?? null, ['modifier', 'action', 'sequence', 'conditional', 'for_each', 'optional', 'cost_gated'], true);
            $grant = $isUsableEffect ? $effect : null;
        }

        if ($grant === null) {
            return [
                'kind' => 'unresolved',
                'rawText' => implode(' ', array_map(static fn ($t) => $t->raw, $trailerTokens)),
                'reason' => 'dependent keyword trailer did not resolve to any recognized ability/modifier shape',
            ];
        }

        $result = ['kind' => 'static', 'condition' => $condition, 'modifier' => $grant];
        $companion = $staticResult['_companionReplacement'] ?? null;
        if ($companion !== null) {
            // Level/Legion's own dependent $condition (not any leading "If"
            // inside the trailer text itself, which is what
            // '_companionReplacement' would otherwise assume) is the right
            // condition for the companion ReplacementAbilityNode too - "I
            // have +1 Might and enter ready" only enters ready WHILE the XP
            // threshold is met, same as the Might grant.
            $result['_companionReplacement'] = $companion;
        }

        return $result;
    }

    /**
     * "When you play me, draw 1." as a Legion/Level trailer - the SAME "When
     * <subject> <verb>, <effect>" grammar TriggerClauseParser already handles
     * for top-level abilities, just reached from a different caller. Also
     * dispatches to PhaseTriggerParser for the "At the start/end of..." sub-
     * shape, mirroring AstAssembler's own buildTriggeredAbility exactly
     * (same reason: AbilityShapeClassifier's Triggered shape covers both, see
     * PhaseTriggerParser's docblock), without depending on AstAssembler itself.
     *
     * @param list<LexicalToken> $trailerTokens
     */
    private function buildNestedTriggered(array $trailerTokens): ?array
    {
        $nonPunctuation = array_values(array_filter($trailerTokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        if ($nonPunctuation !== [] && $nonPunctuation[0]->type === LexicalTokenType::Duration) {
            $result = $this->phaseTriggerParser->parse($trailerTokens);

            return ($result['kind'] ?? null) === 'triggered' ? $result : null;
        }

        $result = $this->triggerParser->parse($trailerTokens);
        if (isset($result['failureReason'])) {
            return null;
        }

        return [
            'kind' => 'triggered',
            'permissiveKeywordIds' => [],
            'trigger' => [
                'events' => $result['triggerNode']['events'],
                'logic' => $result['triggerNode']['logic'],
                'reference' => $result['triggerNode']['reference'],
                'filters' => [],
            ],
            'condition' => null,
            'effect' => $this->sequenceParser->parse($result['remainderTokens']),
        ];
    }

    private function buildAdditionalCost(string $keywordId, string $trailerText): array
    {
        // Confirmed by all 23 corpus Repeat cards: the trailer is ALWAYS just a
        // cost (never cost+effect like Equip) - the consequence is fixed by the
        // keyword itself (see AdditionalCostAbilityNode's $comment in the schema).
        // "/" separates ALTERNATIVE costs (pay any ONE) - rare (1/23 cards,
        // Curtain Call), but cheap to support since it's a simple split.
        $alternatives = array_map('trim', explode('/', $trailerText));
        $costChoices = [];

        foreach ($alternatives as $alternative) {
            if ($alternative === '') {
                continue;
            }
            $tokens = $this->lexer->tokenize($alternative);
            $parsed = $this->costParser->parseSegment($tokens);
            // Each alternative is expected to be a single cost (no corpus
            // example combines multiple AND-joined costs within one "/" branch).
            $costChoices[] = $parsed[0] ?? ['kind' => 'unresolved', 'rawText' => $alternative, 'reason' => 'empty cost alternative'];
        }

        if ($costChoices === []) {
            return [
                'kind' => 'unresolved',
                'rawText' => $trailerText,
                'reason' => "'{$keywordId}' trailer produced no parseable cost",
            ];
        }

        // Repeat (rule 820) and Accelerate (rule 805) are both OPTIONAL
        // additional costs ("you may" pay them, per rule 356.2's family) - the
        // 'optional' flag distinguishes rule 356's optional vs mandatory costs
        // uniformly for every AdditionalCostAbilityNode.
        return ['kind' => 'additional_cost', 'optional' => true, 'keywordId' => $keywordId, 'costChoices' => $costChoices];
    }

    private function buildEquip(AbilitySegment $segment, array $trailerTokens): array
    {
        // "[Equip] [E3][Rainbow]. This ability's Energy cost is reduced by
        // the Might of the unit you choose." (Hextech Gauntlets, unl-188-219,
        // the only corpus card with this shape) - the trailer can carry a
        // SECOND sentence past the cost itself, a cost modifier on THIS
        // ability's own activation cost (appliesTo='ability_activation_cost',
        // designed in the schema but never constructed anywhere before this).
        // Previously the whole trailer (cost symbols + trailing sentence) was
        // handed to CostClauseParser as one run, producing "non-symbol token
        // interrupting a symbol cost run" - split at the first sentence
        // boundary so the cost parse only ever sees the actual cost.
        $periodIndex = null;
        foreach ($trailerTokens as $i => $t) {
            if ($t->type === LexicalTokenType::Punctuation && $t->raw === '.') {
                $periodIndex = $i;
                break;
            }
        }
        $costTokens = $periodIndex !== null ? array_slice($trailerTokens, 0, $periodIndex) : $trailerTokens;
        $remainderTokens = $periodIndex !== null ? array_slice($trailerTokens, $periodIndex + 1) : [];

        // The trailer for Equip IS the cost (rule 818.1.c.2: "[Cost]: Attach this
        // gear to a unit you control.") - reuse CostClauseParser's own segment
        // classification rather than a third copy of it.
        $costs = $this->costParser->parse($costTokens);

        $targetBindingId = null;

        $costModifiers = [];
        $remainderWords = array_values(array_filter($remainderTokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $remainderCanon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $remainderWords);
        if ($remainderCanon === ["this", "ability's", 'energy', 'cost', 'is', 'reduced', 'by', 'the', 'might', 'of', 'the', 'unit', 'you', 'chosen']) {
            // "the unit you choose" IS the attach target itself (rule
            // 818.1.c.2's own "a unit you control" - Equip's cost/effect
            // structure resolves the destination as part of activating this
            // ability, the same object the effect below attaches to) - bound
            // via the SAME bindingId given to the effect's own target below,
            // rather than a fresh unbound reference. bindingId only assigned
            // when actually needed (this one card), so every other Equip
            // card's effect.target stays byte-for-byte unchanged.
            $targetBindingId = 'equip_target_1';
            $costModifiers[] = [
                'kind' => 'cost_modifier',
                'appliesTo' => 'ability_activation_cost',
                'appliesToFilter' => null,
                'appliesToKeywordId' => null,
                'appliesToOrdinal' => null,
                'reductionPerMatch' => [
                    'kind' => 'stat_ref', 'stat' => 'might',
                    'of' => ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null, 'reference' => ['role' => 'target_binding', 'targetBindingId' => $targetBindingId]],
                ],
                'reductionIsChoice' => null,
                'countedBy' => null,
                'minimumCost' => null,
                'linkedCostBinding' => null,
                'direction' => 'decrease',
            ];
        }

        return [
            'kind' => 'activated',
            'costs' => $costs,
            'costModifiers' => $costModifiers,
            'permissiveKeywordIds' => [],
            'effect' => [
                'kind' => 'action',
                'effectId' => 'attach',
                'target' => ['bindingId' => $targetBindingId, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null],
                'amount' => null, 'source' => null, 'fromZone' => null, 'toZone' => null,
                'resource' => null, 'domain' => null, 'attribute' => null, 'attributeB' => null, 'enterExhausted' => null,
                'ignoresCost' => null, 'costReduction' => null,
            ],
        ];
    }

    /** "Quick-Draw" -> quick_draw ; "Level 3" -> level ; "Assault 2" -> assault */
    private function normalizeTerm(string $term): string
    {
        $base = preg_replace('/\s*\d+\s*$/u', '', $term) ?? $term;
        $base = preg_replace('/[\s\-]+/u', '_', trim($base)) ?? $base;

        return mb_strtolower($base);
    }

    private function extractValue(string $term): ?int
    {
        return preg_match('/(\d+)\s*$/u', $term, $m) === 1 ? (int) $m[1] : null;
    }
}
