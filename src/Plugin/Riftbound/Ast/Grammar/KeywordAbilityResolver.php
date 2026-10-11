<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Lexing\Lexer;
use App\Plugin\Riftbound\Ast\Lexing\LexicalToken;
use App\Plugin\Riftbound\Ast\Lexing\LexicalTokenType;
use App\Plugin\Riftbound\Ast\Segmentation\AbilitySegment;
use App\Plugin\Riftbound\Ast\Segmentation\AbilitySegmentKind;
use App\Plugin\Riftbound\Ast\Segmentation\TermNormalizer;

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
 *     | empower                          | Activated, cost=trailer, effect=Empower    |
 *     |                                  | self, useRestriction=not is_empowered      |
 *     | empowered                        | Static, condition=is_empowered; grant      |
 *     |                                  | dispatches on the trailer's OWN shape,     |
 *     |                                  | exactly like legion/level                  |
 *     | flow                             | AlternatePlayCostAbilityNode: cost=trailer,|
 *     |                                  | fromZone=trash, thenBanish fixed by keyword|
 *     | repeat, accelerate               | AdditionalCostAbilityNode: optional cost   |
 *     |                                  | at play time, consequence fixed by keyword |
 *
 * The last three arrived with the Vendetta set (rules 827-829), the first
 * keywords added to the corpus since this class was written - empower/flow
 * needed new branches, but "empowered" needed nothing beyond its condition:
 * it is grammatically the same dependent-keyword shape as legion/level
 * ("[Empowered][>] <any text>"), so it reuses buildDependentAbility() and
 * inherits every trailer shape that machinery already dispatches on.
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
        private readonly DynamicCostReductionParser $costReductionParser,
        private readonly InEffectConditionParser $conditionParser,
        private readonly SpendRestrictionNormalizer $spendRestrictions = new SpendRestrictionNormalizer(),
    ) {
    }

    public function resolve(AbilitySegment $segment): array
    {
        if ($segment->kind === AbilitySegmentKind::StandaloneReference) {
            return [
                'kind' => 'keyword',
                'keywordId' => TermNormalizer::normalize($segment->term ?? ''),
                'value' => $this->extractValue($segment->term ?? ''),
                'reminderText' => $segment->reminderText,
            ];
        }

        $keywordId = TermNormalizer::normalize($segment->term ?? '');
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
                    'of' => TargetNodeFactory::forReference(['role' => 'controller']),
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
                $segment->trailer,
            ),
            'equip' => $this->buildEquip($segment, $trailerTokens),
            // "[Empower] COSTS OF your units here cost [E]1 or [Rainbow]
            // less." (Risen Altar ven-163-166) - the segmenter reads any line
            // opening with a bracketed keyword as that keyword's own ability,
            // but here "[Empower]" is the SUBJECT of a sentence about other
            // objects' Empower costs, not this card's own Empower ability
            // (a battlefield has none). Detected by the word right after the
            // keyword being "costs", and handed to the ordinary Static
            // grammar, which already has a branch for this shape.
            'empower' => mb_strtolower($trailerTokens[0]->canonical ?? $trailerTokens[0]->raw ?? '') === 'costs'
                ? $this->staticParser->parse($this->lexer->tokenize(trim(($segment->term ?? '') . ' ' . ($segment->trailer ?? ''))))
                : $this->buildEmpower($segment, $trailerTokens),
            'empowered' => $this->buildDependentAbility($this->empoweredCondition(), $trailerTokens, $segment->trailer),
            'flow' => $this->buildFlow($segment, $trailerTokens),
            'repeat', 'accelerate' => $this->buildAdditionalCost($keywordId, $segment->trailer ?? ''),
            'show_off' => $this->buildShowOff($segment),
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
    /**
     * @param string|null $keywordId the permissive keyword this cost:effect
     *     ability is printed under ([Action]/[Reaction]), or null when the
     *     ability is not printed under one at all - a dependent keyword's own
     *     Activated trailer (see buildDependentAbility's Activated arm).
     */
    private function buildActivatedWithPermissiveKeyword(?string $keywordId, array $trailerTokens): ?array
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

        // Schéma 2.161 — la MÊME normalisation qu'`AstAssembler::buildActivatedAbility()` applique,
        // et elle est ici pour la raison que le docblock ci-dessus donne déjà : « *[Reaction][>]
        // [E]: [Add] 1. Spend this Energy only during showdowns* » est assemblée par CE builder et
        // pas par celui-là. `Butcher of the Sands` et `Scorn of the Moon` s'écrivent ainsi, et les
        // oublier aurait normalisé une carte sur six ({@see SpendRestrictionNormalizer}).
        // Schema 2.169 (task-191) — {@see PaidCostBinding}, the same link as `buildActivatedAbility()`.
        [$costs, $effect] = PaidCostBinding::bind(
            $this->costParser->parse($costTokens),
            $this->sequenceParser->parse($effectTokens),
        );

        return $this->spendRestrictions->normalize([
            'kind' => 'activated',
            'costs' => $costs,
            'costModifiers' => [],
            'permissiveKeywordIds' => $keywordId === null ? [] : [$keywordId],
            'effect' => $effect,
        ]);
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
                'subject' => TriggerSubject::self(),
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
    private function buildDependentAbility(array $condition, array $trailerTokens, ?string $rawTrailer = null): array
    {
        // "[Empowered][>][>>][Deathknell][>] Channel 2 runes exhausted."
        // (Baccai Witherclaw ven-078-166, Noxian Emissary ven-128-166) - the
        // "[>>]" marker means the trailer is itself a printed KEYWORD ability
        // rather than plain text, so the outer keyword's condition gates a
        // whole inner ability ("When I die WHILE EMPOWERED, get the effect",
        // per these cards' own reminder). The Lexer strips the bracket
        // markers, leaving the inner keyword's name as a bare word that no
        // shape classifier can recognise - hence the raw trailer string is
        // consulted here, where the marker is still visible.
        $nested = $rawTrailer === null ? null : $this->tryResolveNestedKeyword($rawTrailer);
        if ($nested !== null) {
            return ['kind' => 'static', 'condition' => $condition, 'modifier' => $nested];
        }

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
            // "[Empowered][>] [E]1, [Exhaust]: Ready 2 gear." (Defender of
            // Tomorrow ven-149-166/ven-194-166) - a whole ACTIVATED ability
            // gated by the outer keyword's condition. Previously left
            // unresolved because StaticAbilityNode.modifier had no member
            // that could hold one; it accepts ActivatedAbilityNode since
            // schema 2.130 (added for the [>>] nested-keyword form, which
            // reaches the same place from the other direction).
            AbilityShape::Activated => $this->buildActivatedWithPermissiveKeyword(null, $trailerTokens),
            default => null,
        };
        // Static-shape trailers land here already unwrapped to just the inner
        // 'modifier' value above (via the null-coalesce in the match arm) -
        // StaticAbilityParser itself returns {kind:'unresolved',...} on
        // failure, which has no 'modifier' key, so a failed Static-shape
        // trailer naturally falls through to $grant === null below.

        // "[Level 3][>] I enter ready." (Bandle Soldier unl-151-219) - rule 369.3: a Replacement
        // Effect that applies as a unit ENTERS the Board is a ReplacementAbilityNode, and the
        // keyword's own dependent condition (824.1.b.1) is the condition of THAT replacement. It is
        // written exactly as the compound form already writes it ("I have +1 Might and enter
        // ready", Scorchclaw unl-016-219, buildEntryStateReplacement): the condition joins
        // watchedEvent.filters, so ONE entry-state reader serves both cards instead of a second
        // shape (a static wrapping a replacement) that no reader of rule 369.3 consults.
        if ($shape === AbilityShape::Replacement && ($grant['kind'] ?? null) === 'replacement'
            && is_array($grant['watchedEvent'] ?? null) && ($grant['watchedEvent']['events'] ?? null) === ['entered_board']
        ) {
            $grant['watchedEvent']['filters'] = [...($grant['watchedEvent']['filters'] ?? []), $condition];

            return $grant;
        }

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
                'subject' => $result['triggerNode']['subject'],
                'filters' => [],
            ],
            'condition' => null,
            'effect' => $this->sequenceParser->parse($result['remainderTokens']),
        ];
    }

    /**
     * Rule 828's own wording, verbatim: "While I have the Empowered status."
     * Built once here rather than inlined, because the SAME predicate is used
     * in both directions - asserted for the dependent ability, negated for
     * Empower's own use restriction (rule 827's "Use only if not Empowered").
     */
    private function empoweredCondition(): array
    {
        return [
            'kind' => 'named',
            'conditionId' => 'is_empowered',
            'of' => TargetNodeFactory::forReference(['role' => 'self']),
        ];
    }

    /**
     * "[Empower] [Cost]" (rule 827) is short for "[Cost]: Empower this. Use
     * only if not Empowered." - an Activated ability whose ENTIRE trailer is
     * the cost and whose effect is fixed by the keyword, the same "trailer IS
     * the cost" shape buildEquip already handles for rule 818's Equip. The
     * cost is not always symbolic: 6 of the 51 corpus instances print a text
     * cost after an em-dash ("Empower - Kill a friendly unit", ven-124-166;
     * "- Discard a spell", ven-188-166), which the Segmenter has already
     * stripped down to the bare cost phrase - so CostClauseParser handles both
     * without a branch here.
     *
     * The useRestriction is applied UNCONDITIONALLY from rule 827, even though
     * two printings (Kayle, Justified - ven-134-166/ven-185-166) shorten their
     * reminder text to just "([E]3: Empower me.)" with no "Use only if not
     * Empowered". That is not a counter-example: those cards carry a separate
     * printed ability line, "I can be [Empowered] up to three times", which
     * relaxes the keyword's default at the rules layer the same way any card
     * text overrides a default. Encoding the override by reading reminder text
     * would contradict KeywordAbilityNode.reminderText's own contract ("never
     * parsed for meaning"); the relaxing ability is parsed on its own line, and
     * reconciling the two is the LayersResolver's job, not this stage's.
     *
     * @param list<LexicalToken> $trailerTokens
     */
    private function buildEmpower(AbilitySegment $segment, array $trailerTokens): array
    {
        $rawText = trim(($segment->term ?? '') . ' ' . ($segment->trailer ?? ''));

        // The trailer may carry a SECOND sentence past the cost: a modifier on
        // this very ability's activation cost ("[Empower] [E]5. This ability
        // costs [E]3 less if you control 4 or fewer runes." - Baccai
        // Sandspinner ven-001-166; Frostcoat Mother ven-032-166 and ven-050-166
        // use "for each rune you control" instead of an "if"). Split first, so
        // the cost parse below only ever sees the actual cost - the same
        // first-period split buildEquip already does for rule 818's Equip.
        [$costTokens, $modifierTokens] = $this->splitAtFirstSentenceEnd($trailerTokens);

        $costModifiers = [];
        if ($modifierTokens !== []) {
            $modifier = $this->parseActivationCostModifier($modifierTokens);
            if ($modifier === null) {
                return [
                    'kind' => 'unresolved',
                    'rawText' => $rawText,
                    'reason' => "'empower' trailer's second sentence did not parse as a modifier "
                        . "on this ability's own activation cost",
                ];
            }
            $costModifiers[] = $modifier;
        }
        $trailerTokens = $costTokens;

        // "[Empower] - [E]1 or [Body]" (Legion Marauder, ven-074-166), whose
        // own reminder text says it outright: "Pay EITHER cost". Tried before
        // the limitation guard below, which is what reports any REMAINING
        // "or" shape (e.g. ven-163-166's "[Empower] costs ... cost [E]1 or
        // [Rainbow] less", a cost MODIFIER sentence, not a cost at all).
        $alternatives = $this->tryParseAlternativeCosts($trailerTokens);
        if ($alternatives !== null) {
            return [
                'kind' => 'activated',
                'costs' => [$alternatives],
                'costModifiers' => $costModifiers,
                'permissiveKeywordIds' => [],
                'effect' => $this->empowerSelfEffect(),
                'useRestriction' => $this->notEmpoweredRestriction(),
            ];
        }

        $limitation = $this->empowerCostLimitation($trailerTokens);
        if ($limitation !== null) {
            return ['kind' => 'unresolved', 'rawText' => $rawText, 'reason' => $limitation];
        }

        $costs = $this->costParser->parse($trailerTokens);
        if ($costs === []) {
            return [
                'kind' => 'unresolved',
                'rawText' => $rawText,
                'reason' => "'empower' trailer produced no parseable cost",
            ];
        }

        return [
            'kind' => 'activated',
            'costs' => $costs,
            'costModifiers' => $costModifiers,
            'permissiveKeywordIds' => [],
            'effect' => $this->empowerSelfEffect(),
            'useRestriction' => $this->notEmpoweredRestriction(),
        ];
    }

    /**
     * Rule 827's own effect: the source is not a target - it is named by the
     * keyword itself ("Empower me"/"Empower this"), never chosen - so this is
     * a reference-only self TargetNode, not a binding.
     *
     * @return array<string, mixed>
     */
    private function empowerSelfEffect(): array
    {
        return [
            'kind' => 'action',
            'effectId' => 'empower',
            'amount' => null,
            'target' => TargetNodeFactory::forReference(['role' => 'self']),
            'source' => null, 'fromZone' => null, 'toZone' => null,
            'resource' => null, 'domain' => null, 'attribute' => null,
            'attributeB' => null, 'enterExhausted' => null,
            'ignoresCost' => null, 'costReduction' => null,
        ];
    }

    /** Rule 827's "Use only if not Empowered." @return array<string, mixed> */
    private function notEmpoweredRestriction(): array
    {
        return [
            'kind' => 'use_restriction',
            'purposes' => null,
            'frequency' => null,
            'condition' => [
                'kind' => 'logical',
                'op' => 'not',
                'conditions' => [$this->empoweredCondition()],
            ],
        ];
    }

    /**
     * "[Empower] - [E]1 OR [Body]" (Legion Marauder, ven-074-166, the only
     * corpus card with this shape; its reminder says "Pay EITHER cost").
     *
     * Splits the trailer on a top-level "or" and parses each side as its own
     * cost list, producing the new CostChoiceNode (schema 2.130). Returns
     * null - not an unresolved node - when the trailer has no "or" or when
     * either side fails to parse, so the existing limitation guard still gets
     * to report any other "or"-carrying shape with its own reason.
     *
     * @param list<LexicalToken> $trailerTokens
     * @return array<string, mixed>|null
     */
    private function tryParseAlternativeCosts(array $trailerTokens): ?array
    {
        $options = [[]];
        foreach ($trailerTokens as $token) {
            if ($token->type !== LexicalTokenType::Punctuation
                && mb_strtolower($token->canonical ?? $token->raw) === 'or'
            ) {
                $options[] = [];
                continue;
            }
            $options[array_key_last($options)][] = $token;
        }
        if (count($options) < 2) {
            return null;
        }

        $parsed = [];
        foreach ($options as $optionTokens) {
            $costs = $optionTokens === [] ? [] : $this->costParser->parse($optionTokens);
            if ($costs === [] || ($costs[0]['kind'] ?? null) === 'unresolved') {
                return null;
            }
            $parsed[] = $costs;
        }

        return ['kind' => 'cost_choice', 'options' => $parsed];
    }

    /**
     * Resolves a "[>>][Keyword][>] <text>" nested keyword trailer by rebuilding
     * it as an ordinary KeywordWithTrailer segment and running this class's own
     * resolve() on it - so the inner keyword inherits every mapping in the
     * table above rather than a second, partial copy of it. Returns null unless
     * the trailer really opens with that marker AND the inner term is a known
     * KeywordDictionary id.
     */
    private function tryResolveNestedKeyword(string $rawTrailer): ?array
    {
        if (!preg_match('/^\s*\[>>\]\s*\[(?P<term>[^\]]+)\]\s*\[>\]\s*(?P<rest>.*)$/us', $rawTrailer, $m)) {
            return null;
        }

        $inner = $this->resolve(new AbilitySegment(
            index: 0,
            kind: AbilitySegmentKind::KeywordWithTrailer,
            term: trim($m['term']),
            trailer: trim($m['rest']),
        ));

        return ($inner['kind'] ?? null) === 'unresolved' ? null : $inner;
    }

    /**
     * Splits a trailer at its first sentence-ending period, returning
     * [costTokens, remainderTokens]. The remainder is empty for the ordinary
     * single-sentence trailer (46 of 51 corpus Empower cards).
     *
     * @param list<LexicalToken> $trailerTokens
     * @return array{0: list<LexicalToken>, 1: list<LexicalToken>}
     */
    private function splitAtFirstSentenceEnd(array $trailerTokens): array
    {
        foreach ($trailerTokens as $index => $token) {
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === '.') {
                return [
                    array_slice($trailerTokens, 0, $index),
                    array_values(array_slice($trailerTokens, $index + 1)),
                ];
            }
        }

        return [$trailerTokens, []];
    }

    /**
     * "This ability costs [E]3 less if you control 4 or fewer runes."
     * (ven-001-166) / "This ability costs [E]1 less for each rune you control."
     * (ven-032-166, ven-050-166) - a CostModifierNode targeting the Empower
     * ability's OWN activation cost.
     *
     * Reuses DynamicCostReductionParser rather than re-implementing the
     * "costs <reduction> less [for each <target>][, to a minimum of <X>]"
     * grammar, but has to adapt it on two points, both of which that class
     * documents as deliberate limitations rather than oversights:
     *
     *   - It expects the subject already consumed and fixes
     *     appliesTo='own_play_cost'. Here the subject is literally "This
     *     ability" and the target is the ability's activation cost, so the
     *     subject is stripped here and appliesTo overridden afterwards - the
     *     same 'ability_activation_cost' value buildEquip already constructs
     *     by hand for Hextech Gauntlets.
     *   - It has no notion of a TRAILING "if <condition>" (only a leading one,
     *     which StaticAbilityParser strips before ever calling it). Left
     *     unsplit, the whole "if you control 4 or fewer runes" clause would be
     *     silently dropped - the node would still resolve, just wrong. So the
     *     "if" is split off here and parsed by InEffectConditionParser into
     *     CostModifierNode.condition.
     *
     * @param list<LexicalToken> $tokens
     * @return array<string, mixed>|null
     */
    private function parseActivationCostModifier(array $tokens): ?array
    {
        $words = array_values(array_filter(
            $tokens,
            static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
        ));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        // "This ability" is the only subject evidenced; anything else is a
        // different sentence entirely and must not be force-fitted here.
        if (array_slice($canon, 0, 2) !== ['this', 'ability']) {
            return null;
        }
        $body = array_slice($words, 2);

        $conditionTokens = [];
        foreach ($body as $index => $token) {
            if ($token->type === LexicalTokenType::Condition
                && mb_strtolower($token->canonical ?? $token->raw) === 'if'
            ) {
                $conditionTokens = array_values(array_slice($body, $index + 1));
                $body = array_slice($body, 0, $index);
                break;
            }
        }

        $modifier = $this->costReductionParser->parse(array_values($body));
        // A list (rather than a single node) is DynamicCostReductionParser's
        // two-linked-reductions return, only reachable from its own
        // PlayCostAbilityParser caller - not a shape this sentence can produce.
        if ($modifier === null || !isset($modifier['kind'])) {
            return null;
        }

        $modifier['appliesTo'] = 'ability_activation_cost';
        if ($conditionTokens !== []) {
            $modifier['condition'] = $this->conditionParser->parse($conditionTokens);
        }

        return $modifier;
    }

    /**
     * The two Empower cost shapes this class does NOT build, each surfaced with
     * its own reason rather than the generic "no mapping" one, so they stay
     * countable in report-unresolved instead of hiding inside a bucket:
     *
     *   - Alternative costs ("[Empower] - [E]1 or [Body]", ven-074-166 and 2
     *     others). ActivatedAbilityNode.costs is an implicit AND with no OR
     *     level; the only OR-shaped cost list in the schema belongs to
     *     AdditionalCostAbilityNode, a different node with different play-time
     *     semantics. Representing this needs a schema decision, not a parser one.
     *   - A trailing cost-modifier sentence ("[Empower] [E]12. This ability
     *     costs [E]1 less for each rune you control.", ven-032-166/ven-050-166;
     *     ven-001-166 uses an "if" condition instead of "for each"). Unlike
     *     buildEquip's single hardcoded corpus phrase, this one is productive
     *     and needs DynamicCostReductionParser with appliesTo overridden to
     *     'ability_activation_cost' - which that class explicitly excludes
     *     today (see its own "Deliberately NOT handled" note on exactly this
     *     "This ability costs [1] less" form).
     *
     * @param list<LexicalToken> $trailerTokens
     */
    private function empowerCostLimitation(array $trailerTokens): ?string
    {
        foreach ($trailerTokens as $index => $token) {
            if (mb_strtolower($token->canonical ?? $token->raw) === 'or'
                && $token->type !== LexicalTokenType::Punctuation
            ) {
                return "'empower' cost states alternatives ('or'), which "
                    . 'ActivatedAbilityNode.costs cannot express (implicit AND)';
            }

            if ($token->type === LexicalTokenType::Punctuation
                && $token->raw === '.'
                && isset($trailerTokens[$index + 1])
            ) {
                return "'empower' trailer carries a second sentence modifying this "
                    . "ability's own activation cost, not yet parsed";
            }
        }

        return null;
    }

    /**
     * "[Flow] [Cost]" (rule 829) is short for "You may play this from your
     * trash for its Flow cost. Then banish it." - a passive permission printed
     * as its own ability line, active while the card sits in the trash.
     *
     * The trailer is the Flow cost and nothing else in all 15 corpus cards
     * (always a bare symbol run), so it goes straight to CostClauseParser with
     * none of buildEmpower's sentence/alternative guards - those shapes are
     * simply not evidenced here, and inventing guards for them would be
     * speculation. Three further Vendetta cards mention Flow WITHOUT carrying
     * it ("give a spell in your trash [Flow] equal to its cost" - ven-113-166;
     * "Spells with [Flow] you play from your trash cost [E]2 less" -
     * ven-098-166); those are ordinary effect/filter text and never reach this
     * class, which only ever sees a printed keyword segment.
     *
     * @param list<LexicalToken> $trailerTokens
     */
    private function buildFlow(AbilitySegment $segment, array $trailerTokens): array
    {
        $costs = $this->costParser->parse($trailerTokens);
        if ($costs === []) {
            return [
                'kind' => 'unresolved',
                'rawText' => trim(($segment->term ?? '') . ' ' . ($segment->trailer ?? '')),
                'reason' => "'flow' trailer produced no parseable cost",
            ];
        }

        return [
            'kind' => 'alternate_play_cost',
            'keywordId' => 'flow',
            'costs' => $costs,
            'fromZone' => ['zoneId' => 'trash', 'owner' => ['role' => 'controller']],
            // Rule 829.1.b, fixed by the keyword rather than printed per card.
            'thenBanish' => true,
        ];
    }

    private function buildAdditionalCost(string $keywordId, string $trailerText): array
    {
        // Confirmed by all 23 corpus Repeat cards: the trailer is ALWAYS just a
        // cost (never cost+effect like Equip) - the consequence is fixed by the
        // keyword itself (see AdditionalCostAbilityNode's $comment in the schema).
        // "/" separates the INSTANCES of the keyword (rule 820.1.c.2: "If a spell or
        // ability has more than one instance of Repeat, each Cost may be paid or not
        // paid individually" - Curtain Call's own reminder: "You may pay EACH
        // additional cost") - rare (1/23 cards), but cheap to support since it's a
        // simple split.
        $alternatives = array_map('trim', explode('/', $trailerText));
        $costChoices = [];

        foreach ($alternatives as $alternative) {
            if ($alternative === '') {
                continue;
            }
            $tokens = $this->lexer->tokenize($alternative);
            $parsed = $this->costParser->parseSegment($tokens);
            // Task-206 - one instance can print TWO resources: "[Repeat] [4][Mind]"
            // (Rocket Barrage sfd-077-221), Curtain Call's third instance "[1][A]".
            // Keeping only $parsed[0] dropped the Power in silence; a conjunction is
            // written as a CostNode LIST, the AND-joined form PlayCostAbilityParser
            // already emits inside costChoices.
            $costChoices[] = match (count($parsed)) {
                0 => ['kind' => 'unresolved', 'rawText' => $alternative, 'reason' => 'empty cost alternative'],
                1 => $parsed[0],
                default => $parsed,
            };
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
        // 'consequence' is REQUIRED by AdditionalCostAbilityNode and must be
        // spelled out as null, not omitted - its own schema $comment already
        // says "Null when keywordId is set (Repeat/Accelerate's consequence is
        // implied by the keyword, never restated)", which is exactly this
        // branch. Leaving the key out made every Repeat/Accelerate node in the
        // corpus (20 of them) invalid against its own contract, invisibly:
        // NoopJsonSchemaValidator validates nothing and the node resolved with
        // zero diagnostics either way.
        return [
            'kind' => 'additional_cost',
            'optional' => true,
            'keywordId' => $keywordId,
            'costChoices' => $costChoices,
            'consequence' => null,
        ];
    }

    /**
     * "[Show Off] a unit." (Primordial Roar rad-082-167), "[Show Off] a card with Energy cost [7] or
     * more." (Rousing Display rad-127-167) - rule 832.1.b: "Show Off is formatted as \"[Show Off]
     * [Object].\"", and 832.1.c expands it to "As you play [me/this], you may REVEAL [Object] from
     * your hand and/or pick [Object] from among friendly game objects on the board" (task-224,
     * schema 2.188). The trailer IS the [Object] and nothing else (832.1.b.1), so it is read as the
     * object of the verb the rule itself writes - "reveal [Object]" - by the effect grammar that
     * already reads that phrase with its cost limits ("reveal a card with Energy cost [4] or more",
     * Fate Weaver). The node stays a KeywordAbilityNode - rule 832.1 makes Show Off a Passive
     * Ability keyword, and 832.3 a characteristic of the card - and gains `object`, the only thing
     * the keyword reads from the card. Which zones the object is looked for in (the hand, the
     * board) is fixed by the RULE, never printed per card, so no zone is written here.
     *
     * @return array<string, mixed>
     */
    private function buildShowOff(AbilitySegment $segment): array
    {
        $trailer = trim((string) $segment->trailer);
        $unresolved = [
            'kind' => 'unresolved',
            'rawText' => trim(($segment->term ?? '') . ' ' . $trailer),
            'reason' => "'show_off' trailer did not read as an [Object] (rule 832.1.b)",
        ];

        $parsed = $this->sequenceParser->parse($this->lexer->tokenize('Reveal ' . $trailer));
        $target = ($parsed['kind'] ?? null) === 'action' && ($parsed['effectId'] ?? null) === 'reveal'
            && ($parsed['_unparsedContext'] ?? []) === [] ? ($parsed['target'] ?? null) : null;

        if (!is_array($target)) {
            return $unresolved;
        }

        return [
            'kind' => 'keyword',
            'keywordId' => 'show_off',
            'value' => null,
            'reminderText' => $segment->reminderText,
            'object' => $target,
        ];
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
        // "[Equip] — [C] OR exhaust a friendly unit." (Blade of the Exile rad-150-167, task-214) - the same
        // "pay either cost" split as [Empower]'s (rule 818.1.c.2 makes the trailer the cost), so the "or" is a
        // CostChoiceNode and no longer a token interrupting a symbol run.
        $alternatives = $this->tryParseAlternativeCosts(array_values($costTokens));
        $costs = $alternatives !== null ? [$alternatives] : $this->costParser->parse($costTokens);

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
                    'of' => TargetNodeFactory::forReference(['role' => 'target_binding', 'targetBindingId' => $targetBindingId]),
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
            // Rule 818.5: "whether or not a Gear has Equip ... may be checked or referenced by
            // other Game Effects", and 18 corpus cards do exactly that through [Weaponmaster]
            // ("you may [Equip] one of your Equipment to me for [Rainbow] less"). Until this
            // field existed, `riftbound:kpi:coverage` reported `equip ... 0 ... hors artefacts`:
            // 40 cards print the keyword and not one artifact named it, because 818.1.c.2's
            // expansion ("[Cost]: Attach this gear to a unit you control") had turned it into an
            // anonymous activated ability. The expansion is right; losing which keyword it came
            // from was not.
            'fromKeywordId' => 'equip',
            'effect' => [
                'kind' => 'action',
                'effectId' => 'attach',
                'target' => ['bindingId' => $targetBindingId, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null],
                // The unit the gear goes ON. Rule 818.1.b: Equip "Attaches the card with Equip
                // to a chosen Unit"; 818.1.b.1 makes that choice a **Target**, and 818.1.b.2
                // makes the unit the Top-Most Card of the Attach action. `target` above is the
                // gear (what moves), `attachTo` is the host — the same split `ActionEffectParser`
                // already writes for every card that spells an attach out in prose.
                //
                // The node is written literally rather than parsed, because the destination
                // comes from the RULE and not from the card: 818.1.c.2 fixes it at "a unit you
                // control" whatever the printed reminder says. Its shape is not invented — it is
                // what `TargetPhraseParser` yields for that exact phrase on Grandmaster at Arms
                // (sfd-193-221, "Attach a detached Equipment you control **to a unit you
                // control**"), and `KeywordAbilityResolverEquipTest` asserts the two stay equal
                // so a change to that parser cannot leave this copy behind.
                'attachTo' => [
                    'bindingId' => null, 'determiner' => 'a', 'quantity' => null,
                    'filter' => [
                        'cardTypeIds' => ['unit'], 'tags' => [], 'lacksTags' => [],
                        'controller' => 'friendly', 'namedConditions' => [], 'lacksNamedConditions' => [],
                        'hasKeywordIds' => [], 'excludes' => null, 'statComparisons' => [],
                        'hasNamedTag' => null,
                    ],
                    'zone' => null, 'reference' => null,
                ],
                'amount' => null, 'source' => null, 'fromZone' => null, 'toZone' => null,
                'resource' => null, 'domain' => null, 'attribute' => null, 'attributeB' => null, 'enterExhausted' => null,
                'ignoresCost' => null, 'costReduction' => null,
            ],
        ];
    }

    private function extractValue(string $term): ?int
    {
        return preg_match('/(\d+)\s*$/u', $term, $m) === 1 ? (int) $m[1] : null;
    }
}
