<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Lexing\LexicalToken;
use App\Plugin\Riftbound\Ast\Lexing\LexicalTokenType;
use App\Plugin\Riftbound\Ast\Segmentation\TermNormalizer;

/**
 * Parses the declarative "<subject> have/has/becomes <grant>" shape that makes
 * up most Static-shape ContentAbility groups (see AbilityShapeClassifier) -
 * the one shape AstAssembler previously always surfaced as Unresolved.
 *
 * Subject parsing tries TargetPhraseParser first (an object description -
 * "Other friendly units", "Units here with [Temporary]", "A unit" - the vast
 * majority of cases), falling back to matchRoleSubject() for the rarer bare
 * plural PLAYER reference ("Opponents can't score points.") - corrected after
 * corpus validation contradicted this class's original assumption that a
 * Static subject is always an object, never a bare player reference.
 *
 * The verb after the subject determines which sub-parser handles the rest:
 * "have"/"has" -> ModifierGrantParser (arithmetic/keyword grants); "cost(s)"
 * -> DynamicCostReductionParser (own_play_cost reductions); anything else ->
 * PermissionModifierParser (the "can"/"can't"/"must"/"don't" family - see its
 * own docblock). "have any number of buffs" is the one case where the verb is
 * "have" but the shape is actually a permission grant, not a normal
 * arithmetic/keyword one - handled by trying PermissionModifierParser as a
 * fallback when ModifierGrantParser can't make sense of what follows "have".
 *
 * A leading "While <condition>," / "As long as <condition>," clause (e.g. "As
 * you play me, ..." or "While I'm at a battlefield, ...") is detected but NOT
 * parsed into a real ConditionNode yet - the in-effect condition parser this
 * would need is the same one flagged as missing since SequenceEffectParser was
 * built (embedded "if"/"otherwise" clauses). Surfaced as a raw prefix on the
 * resulting StaticAbilityNode's condition field via UnresolvedConditionNode
 * rather than dropped.
 */
final class StaticAbilityParser
{
    public function __construct(
        private readonly TargetPhraseParser $subjectParser,
        private readonly ModifierGrantParser $grantParser,
        private readonly PermissionModifierParser $permissionParser,
        private readonly DynamicCostReductionParser $costReductionParser,
        private readonly InEffectConditionParser $conditionParser,
        private readonly CostClauseParser $costParser,
        private readonly SequenceEffectParser $sequenceParser,
        private readonly StatRefValueParser $statRefValueParser,
        private readonly PhaseTriggerParser $phaseTriggerParser,
        private readonly ?\App\Plugin\Riftbound\Ast\Segmentation\KeywordIdLookupInterface $keywordLookup = null,
        private readonly ?PlayCostAbilityParser $playCostParser = null,
    ) {
    }

    /**
     * A Static ability's subject is usually an object description (see class
     * docblock), but a bare plural PLAYER reference does occur ("Opponents
     * can't score points.", "Opponents can only play units to their base." -
     * confirmed by corpus validation, contradicting what this class originally
     * assumed). Tried only as a fallback when TargetPhraseParser's object
     * match fails.
     *
     * @param list<string> $canonicalWords
     * @return array{reference: array, consumed: int}|null
     */
    private function matchRoleSubject(array $canonicalWords): ?array
    {
        if (($canonicalWords[0] ?? null) === 'opponent') {
            // Lexicon canonicalizes "opponents"/"enemies" -> "opponent" (singular).
            return ['reference' => ['role' => 'all_opponents'], 'consumed' => 1];
        }

        return null;
    }

    /**
     * "ONCE EACH TURN, while I'm at a battlefield, YOU MAY PAY [1][C] LESS TO PLAY A GEAR." (Orianna,
     * Mechanical Marvel rad-068-167/rad-068a-167, task-211) - a conditional passive (364.3.a, the
     * "while") that applies a discount (356.4.a: "by any other card"; 356.4.b: "cost [amount] less") to
     * the matching play, at most once each turn (383.3.e's frequency, said here of a passive) and only
     * if its controller wants it.
     *
     * The node is Eager Apprentice's `matching_play_cost` reduction, plus two optional keys (schema
     * 2.180): `useRestriction` - the SAME UseRestrictionNode Pyke's "Once each turn, when …" carries on a
     * triggered ability (frequency `once_per_turn`) - and `optional: true` for the "you may". Both are
     * omitted on every other cost modifier, so their artifacts stay byte for byte unchanged. Exact
     * skeleton, verified against the tokenizer: "Once"/"turn" are plain words, "pay" an Action, the
     * symbols a run of Symbol tokens, the type word an Object.
     *
     * @param list<LexicalToken> $tokens the whole Static-shape group's tokens
     *
     * @return array<string, mixed>|null
     */
    private function tryParseOncePerTurnOptionalDiscount(array $tokens): ?array
    {
        $lead = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $leadCanon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), array_slice($lead, 0, 3));

        if ($leadCanon !== ['once', 'each', 'turn']) {
            return null;
        }

        $cut = 0;
        foreach ($tokens as $ti => $t) {
            if ($t === $lead[2]) {
                $cut = $ti + 1;
                break;
            }
        }
        while (isset($tokens[$cut]) && $tokens[$cut]->type === LexicalTokenType::Punctuation) {
            $cut++;
        }

        [$conditionTokens, $bodyTokens] = $this->splitLeadingCondition(array_slice($tokens, $cut));
        $words = array_values(array_filter($bodyTokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        if (array_slice($canon, 0, 3) !== ['you', 'may', 'pay']) {
            return null;
        }

        $symbols = [];
        $i = 3;
        while (isset($words[$i]) && $words[$i]->type === LexicalTokenType::Symbol) {
            $symbols[] = $this->costReductionParser->symbolToResourceCost($words[$i]);
            $i++;
        }

        $type = $canon[$i + 4] ?? null;

        if ($symbols === [] || array_slice($canon, $i, 3) !== ['less', 'to', 'play']
            || !in_array($canon[$i + 3] ?? null, ['a', 'an'], true)
            || !in_array($type, ['unit', 'gear', 'spell'], true) || isset($canon[$i + 5])
        ) {
            return null;
        }

        return [
            'kind' => 'static',
            'condition' => $conditionTokens === [] ? null : $this->conditionParser->parse(array_slice($conditionTokens, 1)),
            'modifier' => [
                'kind' => 'cost_modifier', 'appliesTo' => 'matching_play_cost',
                'appliesToFilter' => ['cardTypeIds' => [$type], 'tags' => [], 'lacksTags' => [], 'controller' => 'friendly',
                    'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => null],
                'reductionPerMatch' => count($symbols) === 1 ? $symbols[0] : $symbols,
                'reductionIsChoice' => null, 'countedBy' => null, 'minimumCost' => null, 'linkedCostBinding' => null,
                'direction' => 'decrease',
                'useRestriction' => ['kind' => 'use_restriction', 'purposes' => null, 'frequency' => 'once_per_turn', 'condition' => null],
                'optional' => true,
            ],
        ];
    }

    /**
     * "friendly spells cost X less to a minimum of Y, and enemy spells cost
     * X more." (Vex, Cheerless sfd-146-221) - see the call site's own
     * docblock for why this is a narrow literal walk rather than a reuse of
     * DynamicCostReductionParser.
     *
     * @param list<LexicalToken> $words tokens starting at "you"/"friendly" (index 0)
     * @param list<string> $canonicalWords same length/positions as $words
     * @return array a SequenceEffectNode of two CostModifierNodes, or null if the tail doesn't match
     */
    private function tryParseFriendlyEnemyCostSplit(array $words, array $canonicalWords): ?array
    {
        $count = count($words);
        $i = 3;
        $decreaseSymbols = [];
        while ($i < $count && $words[$i]->type === LexicalTokenType::Symbol) {
            $decreaseSymbols[] = $this->costReductionParser->symbolToResourceCost($words[$i]);
            $i++;
        }
        if ($decreaseSymbols === [] || ($canonicalWords[$i] ?? null) !== 'less') {
            return null;
        }
        $i++;

        $minimumCost = null;
        if (array_slice($canonicalWords, $i, 4) === ['to', 'a', 'minimum', 'of']
            && isset($words[$i + 4]) && $words[$i + 4]->type === LexicalTokenType::Symbol
        ) {
            $minimumCost = $this->costReductionParser->symbolToResourceCost($words[$i + 4]);
            $i += 5;
        }

        if (($canonicalWords[$i] ?? null) !== 'and' || ($canonicalWords[$i + 1] ?? null) !== 'opponent'
            || ($canonicalWords[$i + 2] ?? null) !== 'spell' || ($canonicalWords[$i + 3] ?? null) !== 'cost'
        ) {
            return null;
        }
        $i += 4;

        $increaseSymbols = [];
        while ($i < $count && $words[$i]->type === LexicalTokenType::Symbol) {
            $increaseSymbols[] = $this->costReductionParser->symbolToResourceCost($words[$i]);
            $i++;
        }
        if ($increaseSymbols === [] || ($canonicalWords[$i] ?? null) !== 'more' || isset($canonicalWords[$i + 1])) {
            return null;
        }

        $spellFilter = static fn (string $controller): array => [
            'cardTypeIds' => ['spell'], 'tags' => [], 'lacksTags' => [], 'controller' => $controller,
            'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => null,
        ];

        return [
            'kind' => 'sequence',
            'steps' => [
                [
                    'kind' => 'cost_modifier', 'appliesTo' => 'matching_play_cost', 'appliesToFilter' => $spellFilter('friendly'),
                    'reductionPerMatch' => count($decreaseSymbols) === 1 ? $decreaseSymbols[0] : $decreaseSymbols,
                    'reductionIsChoice' => false, 'countedBy' => null, 'minimumCost' => $minimumCost, 'linkedCostBinding' => null,
                    'direction' => 'decrease',
                ],
                [
                    'kind' => 'cost_modifier', 'appliesTo' => 'matching_play_cost', 'appliesToFilter' => $spellFilter('enemy'),
                    'reductionPerMatch' => count($increaseSymbols) === 1 ? $increaseSymbols[0] : $increaseSymbols,
                    'reductionIsChoice' => false, 'countedBy' => null, 'minimumCost' => null, 'linkedCostBinding' => null,
                    'direction' => 'increase',
                ],
            ],
        ];
    }

    /**
     * <a id="ce-joueur-est-le-controleur"></a>
     * « *While you or an ally control this battlefield, THAT PLAYER may hide an additional card here.* » (`Bushwhack
     * Trap` rad-108-167, task-227) — « *that player* » is the player the condition names, the one who controls the
     * source's Battlefield (`controls_my_battlefield`, 190.4.a). Its `of` says who that may be (`self_or_teammate`), and
     * the body is read as the card that prints « *You may …* » (`Bandle Tree` ogn-278-298) is: the permission goes to the
     * controller, the condition's own `you` token standing in for the anaphora. Any other condition leaves the body
     * untouched.
     *
     * @param list<LexicalToken>        $bodyTokens
     * @param array<string, mixed>|null $condition
     * @param list<LexicalToken>        $conditionTokens
     *
     * @return list<LexicalToken>
     */
    private static function thatPlayerIsTheController(array $bodyTokens, ?array $condition, array $conditionTokens): array
    {
        if (($condition['conditionId'] ?? null) !== 'controls_my_battlefield') {
            return $bodyTokens;
        }

        $words = array_values(array_filter($bodyTokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), array_slice($words, 0, 2));
        $you = array_values(array_filter(
            $conditionTokens,
            static fn (LexicalToken $t): bool => mb_strtolower($t->canonical ?? $t->raw) === 'you',
        ))[0] ?? null;

        if ($canon !== ['that', 'player'] || $you === null) {
            return $bodyTokens;
        }

        $at = array_search($words[1], $bodyTokens, true);

        return is_int($at) ? [$you, ...array_slice($bodyTokens, $at + 1)] : $bodyTokens;
    }

    /**
     * @param list<LexicalToken> $tokens the whole Static-shape group's tokens
     * @return array a StaticAbilityNode-shaped array, or an unresolved array
     */
    public function parse(array $tokens): array
    {
        $skeleton = $this->tryParseSubjectlessSkeleton($tokens);
        if ($skeleton !== null) {
            return $skeleton;
        }

        $optionalDiscount = $this->tryParseOncePerTurnOptionalDiscount($tokens);
        if ($optionalDiscount !== null) {
            return $optionalDiscount;
        }

        [$conditionTokens, $bodyTokens] = $this->splitLeadingCondition($tokens);

        $conditionPhaseTrigger = $this->tryParsePhaseTriggerInsideCondition($conditionTokens, $bodyTokens);
        if ($conditionPhaseTrigger !== null) {
            return $conditionPhaseTrigger;
        }

        $condition = null;
        if ($conditionTokens === []) {
            [$bodyTokens, $condition] = $this->splitTrailingCondition($bodyTokens);
        }
        if ($conditionTokens !== []) {
            // The leading word (While/As/If) is not part of the condition's
            // own content - InEffectConditionParser expects tokens AFTER it,
            // same shape as an embedded "if" clause within an effect sentence
            // (this is the ability-level counterpart of that same grammar).
            $condition = $this->conditionParser->parse(array_slice($conditionTokens, 1));
            $bodyTokens = self::thatPlayerIsTheController($bodyTokens, $condition, $conditionTokens);
        }

        // 107.3.b.1 (task-227) — `#ce-joueur-est-le-controleur` : la permission de `Bandle Tree`, sous sa condition.
        $bodyCanon = array_map(
            static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw),
            array_values(array_filter($bodyTokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation)),
        );
        if ($condition !== null && $bodyCanon === EffectWrapperParser::HIDE_ADDITIONAL_CARD_HERE) {
            return ['kind' => 'static', 'condition' => $condition, 'modifier' => EffectWrapperParser::hideAdditionalCardHere()];
        }

        $conditionedPlayCost = $this->tryParseConditionedPlayCost($bodyTokens, $condition);
        if ($conditionedPlayCost !== null) {
            return $conditionedPlayCost;
        }

        // Everything below reads the body as ONE declarative sentence, and
        // none of it checks that it consumed the whole thing - so a body
        // spanning several sentences would resolve to a description of only
        // its FIRST one, with zero diagnostics. Found on Mel, Newly Awakened
        // (ven-069-166/ven-069a-166): "Your spells and abilities can't be
        // countered. If a spell or ability you control would give -[Might]
        // to a unit it chooses, it gives an additional -1 [Might]." matched
        // the permission grammar on sentence one and silently dropped
        // sentence two entirely. Both callers (AstAssembler::
        // buildStaticAbility and KeywordAbilityResolver::
        // buildDependentAbility) already fall back to SequenceEffectParser
        // on an unresolved result, which handles a sentence run properly, so
        // bailing out here routes multi-sentence bodies to the parser that
        // can actually represent all of them.
        if ($this->hasSeveralContentSentences($bodyTokens)) {
            return UnresolvedNodeFactory::fromTokens($bodyTokens, 'static ability body spans several sentences');
        }

        // Keeps the '-' debuff sign (see ModifierGrantParser::
        // stripPunctuationKeepSigns - stripping it here silently inverted
        // "have -8 Might" static grants into 'increase').
        $words = ModifierGrantParser::stripPunctuationKeepSigns($bodyTokens);
        $canonicalWords = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        $shape = $this->tryParseNonObjectSubjectShape($words, $canonicalWords, $condition);
        if ($shape !== null) {
            return $shape;
        }

        $subjectMatch = $this->resolveSubject($canonicalWords);
        if ($subjectMatch === null) {
            return UnresolvedNodeFactory::fromTokens($bodyTokens, 'static ability subject did not match a recognized target phrase');
        }

        $pos = $subjectMatch['consumed'];
        if (($canonicalWords[$pos] ?? null) === 'each') {
            // "Your Equipment EACH give Assault." - redundant emphasis (the
            // subject's determiner is already plural/each-implied from "Your
            // X"), not a second determiner or a verb. Skipped so the real
            // verb ("give"/"have") is found right after.
            $pos++;
        }
        $verb = $canonicalWords[$pos] ?? null;

        $resourceBonus = $this->tryParseResourceBonusModifier($words, $canonicalWords, $subjectMatch, $pos, $condition);
        if ($resourceBonus !== null) {
            return $resourceBonus;
        }

        if ($verb !== 'have' && $verb !== 'give') {
            return $this->parseNonGrantVerb($words, $canonicalWords, $bodyTokens, $subjectMatch, $pos, $condition);
        }

        return $this->parseKeywordOrStatGrant($words, $canonicalWords, $bodyTokens, $subjectMatch, $pos, $condition);
    }

    /**
     * "If you've played a spell this turn, you may pay [Chaos] as an additional
     * cost to play me. If you do, I enter ready." (Crescent Guardian,
     * unl-122-219, the only corpus card combining a leading ability-level
     * condition with PlayCostAbilityParser's own "you may <cost> as an
     * additional cost" shape) - that parser requires its OWN first two words to
     * be literally "you"/"may" and has no notion of a leading condition at all
     * (every other corpus card with its shape starts directly with "You
     * may..."). Tried here, AFTER the condition has already been stripped off
     * by parse(), rather than teaching PlayCostAbilityParser about conditions
     * itself - this class already owns leading-condition extraction,
     * PlayCostAbilityParser's job stays "parse this exact cost shape" only.
     * StaticAbilityNode.modifier widened (schema 2.107) to accept an
     * AdditionalCostAbilityNode directly, the same "reuse the existing
     * condition slot rather than add one to the nested node" approach already
     * used for ReplacementAbilityNode/TriggeredAbilityNode there.
     *
     * @param list<LexicalToken> $bodyTokens the group's tokens after the leading condition
     */
    private function tryParseConditionedPlayCost(array $bodyTokens, ?array $condition): ?array
    {
        if ($condition === null || $this->playCostParser === null) {
            return null;
        }

        $additionalCost = $this->playCostParser->parse($bodyTokens);
        if ($additionalCost === null) {
            return null;
        }

        return ['kind' => 'static', 'condition' => $condition, 'modifier' => $additionalCost];
    }

    /**
     * TargetPhraseParser's object match first, then matchRoleSubject()'s bare
     * plural PLAYER reference. A matched role is wrapped as a TargetNode
     * carrying a reference, the same trick TargetPhraseParser's own pronoun
     * handling uses, so the rest of this class's machinery (grant/permission/
     * cost-reduction parsers) keeps working with a single $target shape
     * regardless of which of the two matched.
     *
     * @param list<string> $canonicalWords
     * @return array{target: array, consumed: int}|null
     */
    private function resolveSubject(array $canonicalWords): ?array
    {
        $subjectMatch = $this->subjectParser->parse($canonicalWords);
        if ($subjectMatch !== null) {
            return $subjectMatch;
        }

        $roleMatch = $this->matchRoleSubject($canonicalWords);
        if ($roleMatch === null) {
            return null;
        }

        return [
            'target' => [
                'bindingId' => null, 'determiner' => 'self', 'quantity' => null,
                'filter' => (object) [], 'zone' => null, 'reference' => $roleMatch['reference'],
            ],
            'consumed' => $roleMatch['consumed'],
        ];
    }

    // "your Gold [ADD] an additional [E]1." (Chem-Baroness,
    // sfd-201-221/sfd-249-221, the only corpus card with this
    // shape) - a continuous grant amplifying the AMOUNT an
    // add_resource action performed by a filtered category of
    // objects produces, not a stat/keyword on the subject itself -
    // modeled on BonusDamageModifierNode's own precedent (schema
    // 2.98's new ResourceBonusModifierNode, see its own $comment
    // for why this is an ANALOGY rather than a cited rule number -
    // rule 712-715's Bonus Damage is explicitly Deal-action-only).
    /**
     * @param list<LexicalToken> $words body tokens, punctuation stripped but signs kept
     * @param list<string> $canonicalWords same length/positions as $words
     * @param int $pos index of the verb following the already-parsed subject
     */
    private function tryParseResourceBonusModifier(array $words, array $canonicalWords, array $subjectMatch, int $pos, ?array $condition): ?array
    {
        if (($canonicalWords[$pos] ?? null) === 'add' && ($canonicalWords[$pos + 1] ?? null) === 'a'
            && ($canonicalWords[$pos + 2] ?? null) === 'additional'
            && isset($words[$pos + 3]) && $words[$pos + 3]->type === LexicalTokenType::Symbol
            && !isset($canonicalWords[$pos + 4])
        ) {
            $symbol = $words[$pos + 3];
            $isEnergy = str_starts_with($symbol->raw, ':rb_energy_');
            $modifier = [
                'kind' => 'resource_bonus_modifier',
                'sourceFilter' => $subjectMatch['target'],
                'resource' => $isEnergy ? 'energy' : 'power',
                'domain' => ($isEnergy || $symbol->canonical === null || $symbol->canonical === 'rune_any')
                    ? null
                    : (str_starts_with($symbol->canonical, 'rune_') ? substr($symbol->canonical, 5) : null),
                'amount' => ['kind' => 'constant', 'amount' => $symbol->numericValue ?? 1],
            ];

            return ['kind' => 'static', 'condition' => $condition, 'modifier' => $modifier];
        }

        return null;
    }

    /**
     * The verb after the subject is neither "have"/"has" nor "give"/"gives":
     * an applied cost (rule 204.4), a "costs are reduced by" cost modifier, the
     * "cost(s) X less" cost-reduction family, or the can/can't/must/don't
     * permission family - in that order, each narrower than the next.
     *
     * @param list<LexicalToken> $words body tokens, punctuation stripped but signs kept
     * @param list<string> $canonicalWords same length/positions as $words
     * @param int $pos index of the verb following the already-parsed subject
     * @return array a StaticAbilityNode-shaped array, or an unresolved array
     */
    private function parseNonGrantVerb(array $words, array $canonicalWords, array $bodyTokens, array $subjectMatch, int $pos, ?array $condition): array
    {
        $chained = $this->tryParseAppliedMoveCost($words, $canonicalWords, $subjectMatch, $pos, $condition)
            ?? $this->tryParseSubjectCostsReducedBy($words, $canonicalWords, $subjectMatch, $pos, $condition)
            ?? $this->tryParseSubjectCostReduction($words, $canonicalWords, $subjectMatch, $pos, $condition);
        if ($chained !== null) {
            return $chained;
        }

        // Not "have"/cost-reduction - try the "can"/"can't"/"must"/"don't"
        // permission family (PermissionModifierParser) before giving up.
        //
        // "I can't be chosen by enemy spells and abilities UNLESS I'M IN
        // COMBAT." (Akali, Silent ven-038-166/ven-038a-166) and "I don't deal
        // combat damage UNLESS I'M AT A BATTLEFIELD WITH EXACTLY ONE OTHER
        // UNIT YOU CONTROL." (Sacred Protector ven-129-166) - the EXCEPTION to
        // a permission restriction, which PermissionModifierParser dropped
        // silently as an unrecognized trailer (its $trailing walk knows
        // 'here', durations and counts, nothing else). The resulting node was
        // indistinguishable from Ruin Runner's unconditional "I can't be
        // chosen by enemy spells and abilities", so a reader applied the
        // restriction PERMANENTLY - strictly MORE than the card says.
        //
        // "unless X" is "while NOT X": the same clause "While X," already
        // carries at the head of a Static ability (splitLeadingCondition
        // above), negated. Both forms therefore land in the SAME condition
        // slot with the same grammar (InEffectConditionParser), and rule
        // 364.3.a's Conditional Passive Ability reads identically either way.
        //
        // Kept on the PERMISSION path only, and deliberately: the same word
        // trails a coordinated grant on Ambessa, The Wolf ("I have +3 [M] and
        // can't be dealt damage unless I'm in combat"), where the exception
        // qualifies the SECOND half alone - attaching it to the whole ability
        // would make the +3 [M] conditional, a second falsehood in the other
        // direction. That card's second half is already priced by
        // ModifierGrantParser::trailingClause.
        $permissionTokens = array_slice($words, $pos);
        [$restrictedTokens, $unlessTokens] = $this->splitTrailingUnless($permissionTokens);
        if ($unlessTokens !== []) {
            $permission = $this->permissionParser->parse($restrictedTokens, $subjectMatch['target']);
            if ($permission !== null) {
                return [
                    'kind' => 'static',
                    'condition' => $this->negatedUnless($condition, $unlessTokens),
                    'modifier' => $permission,
                ];
            }
        }

        $permission = $this->permissionParser->parse($permissionTokens, $subjectMatch['target']);
        if ($permission !== null) {
            return ['kind' => 'static', 'condition' => $condition, 'modifier' => $permission];
        }

        return UnresolvedNodeFactory::fromTokens(
            $bodyTokens,
            'static ability verb after subject was not have/has, and did not match the cost-reduction'
            . ' or can/can\'t/must/don\'t permission catalogs either',
        );
    }

    // "Opponents must pay [A] for each unit beyond the first to move
    // multiple units to my battlefield at the same time." (Mageseeker
    // Investigator, unl-163-219) - rule 204.4's own verbatim example of
    // an APPLIED COST: a passive ability that taxes a specific Game
    // Action (moving 2+ units to this unit's battlefield at once)
    // rather than reducing/increasing a play/activation/keyword cost.
    // Not a CostModifierNode (rule 204.1/204.2/820, keyed on an
    // object's COST); this attaches to a Game Action itself (rule
    // 204.4.a). Single corpus card, built on explicit user instruction.
    /**
     * @param list<LexicalToken> $words body tokens, punctuation stripped but signs kept
     * @param list<string> $canonicalWords same length/positions as $words
     * @param int $pos index of the verb following the already-parsed subject
     */
    private function tryParseAppliedMoveCost(array $words, array $canonicalWords, array $subjectMatch, int $pos, ?array $condition): ?array
    {
        if (($canonicalWords[$pos] ?? null) !== 'must' || ($canonicalWords[$pos + 1] ?? null) !== 'pay') {
            return null;
        }

        $costs = [];
        $at = $pos + 2;
        while (isset($words[$at]) && $words[$at]->type === LexicalTokenType::Symbol) {
            $costs[] = $this->appliedResourceCost($words[$at]);
            $at++;
        }

        if ($costs === []) {
            return null;
        }

        $tail = array_slice($canonicalWords, $at);
        $mageseeker = [
            'for', 'each', 'unit', 'beyond', 'the', 'first',
            'to', 'move', 'multiple', 'unit', 'to', 'my', 'battlefield zone',
            'at', 'the', 'same', 'time',
        ];

        // task-229 (CardAst 2.191) — « *must pay <symbols> to move one or more units to this battlefield* »
        // (`Gravity Field` rad-062-167) : a flat tax on EACH Move to the source's battlefield, whatever the number
        // of units it carries (204.4.a, the linked Game Action) — `perUnitBeyondFirst: false`, `simultaneous:
        // false`. "this battlefield" (a gear at a battlefield, 830.1.b.1) and "my battlefield" (a unit's) both
        // name the source's Location.
        $flat = count($tail) === 9
            && array_slice($tail, 0, 6) === ['to', 'move', 'one', 'or', 'more', 'unit']
            && $tail[6] === 'to' && in_array($tail[7], ['this', 'my'], true)
            && $tail[8] === 'battlefield zone';

        if ($tail !== $mageseeker && !$flat) {
            return null;
        }

        $selfLocation = TargetNodeFactory::forReference(['role' => 'self']);
        $modifier = [
            'kind' => 'applied_cost',
            'payer' => ['role' => 'all_opponents'],
            // 2.191 — a LIST: « *[1][A]* » is two resources, Mageseeker's « *[A]* » a list of one.
            'costs' => $costs,
            'perUnitBeyondFirst' => !$flat,
            'action' => [
                'kind' => 'move',
                'objectFilter' => (object) ['cardTypeIds' => ['unit']],
                'destination' => ['zoneId' => 'battlefield', 'owner' => null, 'location' => $selfLocation],
                'simultaneous' => !$flat,
            ],
        ];

        return ['kind' => 'static', 'condition' => $condition, 'modifier' => $modifier];
    }

    /**
     * One printed symbol of an applied cost as a `ResourceCostNode`: `[N]` is N Energy, `[A]` one power of any
     * domain, a domain rune one power of that domain.
     *
     * @return array<string, mixed>
     */
    private function appliedResourceCost(LexicalToken $symbol): array
    {
        $isEnergy = str_starts_with($symbol->raw, ':rb_energy_');

        return [
            'kind' => 'resource',
            'resource' => $isEnergy ? 'energy' : 'power',
            'amount' => $isEnergy ? ($symbol->numericValue ?? 1) : 1,
            'domain' => ($isEnergy || $symbol->canonical === null || $symbol->canonical === 'rune_any')
                ? null
                : (str_starts_with($symbol->canonical, 'rune_') ? substr($symbol->canonical, 5) : null),
        ];
    }

    // "Your Dragons' Energy costs are reduced by [2], to a minimum
    // of [1]." (Herald of Scales) - the SAME concept the "the
    // Energy costs FOR X is reduced by..." shape above already
    // covers (appliesTo='matching_play_cost', Eager Apprentice),
    // just with the SUBJECT phrase FIRST ("Your Dragons'") instead
    // of wrapped after "for" - reuses $subjectMatch (the generic
    // TargetPhraseParser subject already parsed above, already
    // correctly resolving the "Dragon" tag) directly as
    // appliesToFilter rather than re-parsing the subject a second
    // time the way the "for X" shape has to.
    /**
     * @param list<LexicalToken> $words body tokens, punctuation stripped but signs kept
     * @param list<string> $canonicalWords same length/positions as $words
     * @param int $pos index of the verb following the already-parsed subject
     */
    private function tryParseSubjectCostsReducedBy(array $words, array $canonicalWords, array $subjectMatch, int $pos, ?array $condition): ?array
    {
        $verb = $canonicalWords[$pos] ?? null;

        if (in_array($verb, ['energy', 'power'], true) && ($canonicalWords[$pos + 1] ?? null) === 'costs'
            && array_slice($canonicalWords, $pos + 2, 3) === ['are', 'reduced', 'by']
            && isset($words[$pos + 5]) && $words[$pos + 5]->type === LexicalTokenType::Symbol
        ) {
            $sym = $words[$pos + 5];
            $reduction = ['kind' => 'resource', 'resource' => $verb, 'amount' => $sym->numericValue, 'domain' => null];
            $restWords = array_slice($words, $pos + 6);
            $restCanon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $restWords);
            $minCost = null;
            if (array_slice($restCanon, 0, 4) === ['to', 'a', 'minimum', 'of']
                && isset($restWords[4]) && $restWords[4]->type === LexicalTokenType::Symbol
            ) {
                $minSym = $restWords[4];
                $minCost = ['kind' => 'resource', 'resource' => $verb, 'amount' => $minSym->numericValue, 'domain' => null];
            }
            $modifier = [
                'kind' => 'cost_modifier', 'appliesTo' => 'matching_play_cost', 'appliesToFilter' => $subjectMatch['target']['filter'],
                'reductionPerMatch' => $reduction, 'reductionIsChoice' => null, 'countedBy' => null, 'minimumCost' => $minCost, 'linkedCostBinding' => null,
                'direction' => 'decrease',
            ];

            return ['kind' => 'static', 'condition' => $condition, 'modifier' => $modifier];
        }

        return null;
    }

    // The cost-reduction family ("I/This cost(s) X less..."), rerouted to
    // matching_play_cost when the subject is a real filtered target rather than
    // a pronoun - see the inline comments for the two corpus cards involved.
    /**
     * @param list<LexicalToken> $words body tokens, punctuation stripped but signs kept
     * @param list<string> $canonicalWords same length/positions as $words
     * @param int $pos index of the verb following the already-parsed subject
     */
    private function tryParseSubjectCostReduction(array $words, array $canonicalWords, array $subjectMatch, int $pos, ?array $condition): ?array
    {
        $costModifier = $this->costReductionParser->parse(array_slice($words, $pos));
        if ($costModifier !== null) {
            // "Your spells that choose me cost [Energy]1 or [Rainbow]
            // less." (Irelia, Graceful) - DynamicCostReductionParser
            // always builds 'own_play_cost' (its usual subject is "I"/
            // "This"), but here the subject is a real FILTERED target
            // ($subjectMatch['target']['reference'] === null, unlike a
            // pronoun's role='self') - the SAME "matching_play_cost"
            // reroute the "X costs are reduced by Y" shape above already
            // does, just reached via the "cost(s) X less" grammar
            // instead.
            if (($subjectMatch['target']['reference'] ?? null) === null) {
                $costModifier['appliesTo'] = 'matching_play_cost';
                $costModifier['appliesToFilter'] = $subjectMatch['target']['filter'];

                // "Spells with [Flow] you play FROM YOUR TRASH cost [E]2 less" (Stargazer,
                // ven-098-166, schema 2.176) - the relative clause TargetPhraseParser already
                // read into the subject's zone (rule 420.1.a: where the card is played FROM).
                // Copying only the filter dropped it, and the artifact then discounted a [Flow]
                // spell played from the hand too - WIDER than the card. Absent otherwise.
                if (($subjectMatch['target']['zone'] ?? null) !== null) {
                    $costModifier['appliesToZone'] = $subjectMatch['target']['zone'];
                }
            }

            // "I cost [E]2 less AND ENTER READY." (Monch, unl-035-219) -
            // DynamicCostReductionParser flags the trailing entry-state
            // clause via this internal marker (see its own $comment);
            // stripped here and surfaced as '_companionReplacement' so
            // AstAssembler's ability-list loop can build a companion
            // top-level ReplacementAbilityNode alongside this one.
            $companionEffectId = $costModifier['_companionEntryStateEffectId'] ?? null;
            unset($costModifier['_companionEntryStateEffectId']);

            $result = ['kind' => 'static', 'condition' => $condition, 'modifier' => $costModifier];
            if ($companionEffectId !== null) {
                $result['_companionReplacement'] = ['effectId' => $companionEffectId, 'target' => $subjectMatch['target']];
            }

            return $result;
        }

        return null;
    }

    /**
     * The verb after the subject is "have"/"has" or "give"/"gives": a dynamic
     * ability-pool grant, a whole quoted Activated ability (recognised by the
     * colon in the granted text), or the ordinary keyword/stat grants
     * ModifierGrantParser handles.
     *
     * @param list<LexicalToken> $words body tokens, punctuation stripped but signs kept
     * @param list<string> $canonicalWords same length/positions as $words
     * @param int $pos index of the "have"/"give" verb itself
     * @return array a StaticAbilityNode-shaped array, or an unresolved array
     */
    private function parseKeywordOrStatGrant(array $words, array $canonicalWords, array $bodyTokens, array $subjectMatch, int $pos, ?array $condition): array
    {
        $pos++;

        $grantTokens = array_slice($words, $pos);

        $granted = $this->tryParseAbilityPoolGrant($words, $canonicalWords, $subjectMatch, $pos, $condition)
            ?? $this->tryParseQuotedActivatedAbilityGrant($bodyTokens, $subjectMatch, $pos, $condition);
        if ($granted !== null) {
            return $granted;
        }

        $grants = $this->grantParser->parse($grantTokens, $subjectMatch['target']);

        // "I have +1 Might AND ENTER READY." (Scorchclaw unl-016-219) -
        // ModifierGrantParser appends a trailing 'entry_state' marker entry
        // (instead of a second 'modifier' grant) when it strips this
        // compound's second half; pulled out here before the normal
        // single/multi-grant checks below, which only ever expect 'modifier'
        // entries.
        $entryState = null;
        if ($grants !== [] && ($grants[count($grants) - 1]['kind'] ?? null) === 'entry_state') {
            $entryState = array_pop($grants);
        }

        if (count($grants) === 1 && ($grants[0]['kind'] ?? null) === 'modifier') {
            $result = ['kind' => 'static', 'condition' => $condition, 'modifier' => $grants[0]];
            if ($entryState !== null) {
                $result['_companionReplacement'] = ['effectId' => $entryState['effectId'], 'target' => $subjectMatch['target']];
            }

            return $result;
        }

        if (count($grants) > 1 && array_reduce($grants, static fn (bool $ok, array $g): bool => $ok && ($g['kind'] ?? null) === 'modifier', true)) {
            // Multi-keyword grant ("have Shield and Tank") - StaticAbilityNode.modifier
            // accepts an EffectNode, so a Sequence of ModifierEffectNode steps is
            // valid (rule 803: even simultaneous grants have an execution order).
            return ['kind' => 'static', 'condition' => $condition, 'modifier' => ['kind' => 'sequence', 'steps' => $grants]];
        }

        // "have" followed by something the normal grant parser could not
        // resolve - try the permission catalog's special case ("have any
        // number of buffs") before giving up.
        $permission = $this->permissionParser->parse(array_slice($words, $pos - 1), $subjectMatch['target']);
        if ($permission !== null) {
            return ['kind' => 'static', 'condition' => $condition, 'modifier' => $permission];
        }

        return UnresolvedNodeFactory::fromTokens($bodyTokens, 'grant after have/has did not resolve to (a sequence of) ModifierEffectNode');
    }

    // "I have all [Exhaust] abilities of all friendly legends, units,
    // and gear." (Heimerdinger, Inventor) - a DYNAMIC pool grant (rule
    // 479.3.a: "grant, remove, or replace the abilities or rules text
    // of Game Objects"), distinct from BOTH the FIXED quoted-ability colon
    // shape just below (no colon in this sentence at all) and the
    // ordinary keyword/stat grant further down (grantParser has no
    // notion of "abilities belonging to OTHER objects"). Checked first
    // since "all SYMBOL abilities of" is its own unambiguous marker -
    // the SYMBOL type check (not just the canonical string 'exhaust')
    // matters because the bare WORD "exhaust"/"exhausted" also
    // canonicalizes to 'exhaust' as an ADJECTIVE_CONDITIONS entry
    // elsewhere in this pipeline (a different concept: "is exhausted",
    // not the [Exhaust] cost symbol).
    /**
     * @param list<LexicalToken> $words body tokens, punctuation stripped but signs kept
     * @param list<string> $canonicalWords same length/positions as $words
     * @param int $pos index of the first token AFTER the have/give verb
     */
    private function tryParseAbilityPoolGrant(array $words, array $canonicalWords, array $subjectMatch, int $pos, ?array $condition): ?array
    {
        $grantCanon = array_slice($canonicalWords, $pos);
        if (($grantCanon[0] ?? null) === 'all'
            && ($words[$pos + 1]->type ?? null) === LexicalTokenType::Symbol
            && $words[$pos + 1]->canonical === 'exhaust'
            && ($grantCanon[2] ?? null) === 'ability'
            && ($grantCanon[3] ?? null) === 'of'
        ) {
            $ofMatch = $this->subjectParser->parse(array_slice($grantCanon, 4));
            if ($ofMatch !== null) {
                return ['kind' => 'static', 'condition' => $condition, 'modifier' => [
                    'kind' => 'modifier',
                    'layer' => 'ability',
                    'operation' => 'grant_ability_pool',
                    'target' => $subjectMatch['target'],
                    'attribute' => null,
                    'amount' => null,
                    'grantedKeywordId' => null,
                    'grantedAbility' => null,
                    'grantedAbilityPool' => ['costFilter' => 'exhaust', 'of' => $ofMatch['target']],
                    'duration' => ['kind' => 'permanent', 'condition' => null],
                ]];
            }
        }

        return null;
    }

    // "friendly legends have "[Exhaust]: Attach an Equipment..."" - a
    // whole quoted Activated ability being granted, not a stat/named
    // keyword. The quote marks themselves carry no token (silently
    // dropped by the Lexer); what actually distinguishes this from an
    // ordinary keyword grant is a COLON appearing in the grant content,
    // since the granted text is itself a cost:effect structure. Checked
    // BEFORE the normal grant parser, which would otherwise see a bare
    // SYMBOL/keyword-shaped run and misread or reject it. Uses
    // $bodyTokens (still has punctuation) rather than $words/$grantTokens
    // (already punctuation-filtered, so a colon could never be found
    // there at all - found only by testing this exact sentence and
    // seeing $colonIndex always come back null, not by re-reading the
    // slicing logic a second time).
    /**
     * @param list<LexicalToken> $bodyTokens the group's tokens after the leading condition, punctuation INCLUDED
     * @param int $pos index of the first token AFTER the have/give verb
     */
    private function tryParseQuotedActivatedAbilityGrant(array $bodyTokens, array $subjectMatch, int $pos, ?array $condition): ?array
    {
        $nonPunctSeen = 0;
        $bodyGrantStart = null;
        foreach ($bodyTokens as $bi => $bt) {
            if ($bt->type !== LexicalTokenType::Punctuation) {
                if ($nonPunctSeen === $pos) {
                    $bodyGrantStart = $bi;
                    break;
                }
                $nonPunctSeen++;
            }
        }
        $bodyGrantTokens = $bodyGrantStart !== null ? array_slice($bodyTokens, $bodyGrantStart) : [];
        $colonIndex = null;
        foreach ($bodyGrantTokens as $i => $token) {
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === ':') {
                $colonIndex = $i;
                break;
            }
        }
        if ($colonIndex !== null) {
            $grantedAbility = [
                'kind' => 'activated',
                'costs' => $this->costParser->parse(array_slice($bodyGrantTokens, 0, $colonIndex)),
                'costModifiers' => [],
                'permissiveKeywordIds' => [],
                'effect' => $this->sequenceParser->parse(array_slice($bodyGrantTokens, $colonIndex + 1)),
            ];

            return ['kind' => 'static', 'condition' => $condition, 'modifier' => [
                'kind' => 'modifier',
                'layer' => 'ability',
                'operation' => 'grant_ability',
                'target' => $subjectMatch['target'],
                'attribute' => null,
                'amount' => null,
                'grantedKeywordId' => null,
                'grantedAbility' => $grantedAbility,
                'duration' => ['kind' => 'permanent', 'condition' => null],
            ]];
        }

        return null;
    }

    /**
     * Shapes whose subject is not an object TargetPhraseParser could bind a
     * reference to (a keyword name used as a noun, an abstract source category,
     * a bare stat, a cost category), tried once the leading condition has already
     * been split off. Same significance-of-order caveat as
     * tryParseSubjectlessSkeleton(): this is a short-circuiting chain, and each
     * entry is narrow enough that widening the shared subject grammar for it was
     * explicitly rejected - see each method's own comment for which single corpus
     * card justifies it.
     *
     * @param list<LexicalToken> $words body tokens, punctuation stripped but signs kept
     * @param list<string> $canonicalWords same length/positions as $words
     * @return array|null a StaticAbilityNode-shaped array, or null if no shape matched
     */
    /**
     * Does this body contain more than one sentence of real CONTENT?
     *
     * Parenthesised reminder text does not count. A dependent-keyword trailer
     * carries its own reminder inline ("I have +1 [Might]. (While you have 6+
     * XP, get the effect.)" - Gemhand Hunter unl-094-219), which a plain
     * sentence count reads as two sentences and would send down the sequence
     * path, where the reminder becomes two Unresolved steps. Only text
     * OUTSIDE parentheses states rules the AST is meant to encode.
     *
     * @param list<LexicalToken> $bodyTokens
     */
    private function hasSeveralContentSentences(array $bodyTokens): bool
    {
        $depth = 0;
        $outside = [];
        foreach ($bodyTokens as $token) {
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === '(') {
                $depth++;
                continue;
            }
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === ')') {
                $depth = max(0, $depth - 1);
                continue;
            }
            if ($depth === 0) {
                $outside[] = $token;
            }
        }

        $statements = array_filter(
            SentenceSplitter::split($outside),
            // A declarative sentence needs at least a subject and a verb, so
            // a one-token run is never a second statement - it is stray text.
            // Gemhand Hunter (unl-094-219) ends with a bare "ambush" outside
            // its reminder's closing paren, a source-data defect that would
            // otherwise trip this guard on a perfectly ordinary single-
            // sentence ability.
            static fn (array $sentence): bool => count(array_filter(
                $sentence,
                static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
            )) > 1,
        );

        return count($statements) > 1;
    }

    private function tryParseNonObjectSubjectShape(array $words, array $canonicalWords, ?array $condition): ?array
    {
        return $this->tryParseKeywordAdditionalCostReduction($words, $canonicalWords, $condition)
            ?? $this->tryParseSymmetricSpellCostSplit($words, $canonicalWords, $condition)
            ?? $this->tryParseMatchingPlayCostReduction($words, $canonicalWords, $condition)
            ?? $this->tryParseFirstPlayEachTurnCostReduction($words, $canonicalWords, $condition)
            ?? $this->tryParseSourceCategoryPermissionRestriction($words, $canonicalWords, $condition)
            ?? $this->tryParseOwnStatArithmetic($words, $canonicalWords, $condition)
            ?? $this->tryParseTrailingPhaseTrigger($words, $canonicalWords, $condition)
            ?? $this->tryParseIgnoreKeyword($words, $canonicalWords, $condition)
            ?? $this->tryParsePreventCategorisedDamageToSelf($canonicalWords, $condition)
            ?? $this->tryParseChannelPhaseAmountReplacement($words, $canonicalWords, $condition)
            ?? $this->tryParseDeckCopyLimitWaiver($canonicalWords, $condition)
            ?? $this->tryParseKeywordAbilityActivationCostReduction($words, $canonicalWords, $condition)
            ?? $this->tryParseFirstAbilityActivationCostReduction($words, $canonicalWords, $condition)
            ?? $this->tryParseEffectCategoryTriggerModifier($words, $canonicalWords, $condition);
    }

    /**
     * "You ignore [Tank] while assigning combat damage here." (Dune Surfer,
     * ven-004-166) / "Players ignore [Deflect] while paying for spells and
     * abilities choosing something here." (Heisho, ven-158-166).
     *
     * A PLAYER subject, so it belongs with the other "subject is not really an
     * object" shapes here rather than in the ordinary subject+verb dispatch.
     *
     * Ignoring is not removing (see ModifierEffectNode.grantedKeywordId's own
     * $comment): remove_keyword would strip Tank from the unit for everyone,
     * while this suppresses it only for the named player.
     *
     * The trailing "while <...>" clause is deliberately NOT encoded. Each
     * card's clause merely restates the domain the rules already give that
     * keyword - rule 815.1.c: "[Tank] alters how players can elect to assign
     * combat damage during combat"; rule 809.1.c: Deflect charges Power "as an
     * additional cost" when choosing. A consumer that knows the keyword knows
     * the context, so a parallel scope vocabulary would be redundant data to
     * keep in sync with the rulebook.
     *
     * KNOWN LIMITATION, stated rather than hidden: the location qualifier
     * "here" in both corpus cards is therefore lost too, and it is NOT
     * redundant - it restricts the effect to the source's own battlefield.
     * ModifierEffectNode has no location scope to carry it, and adding one was
     * explicitly deferred. Revisit if a third card makes the scope question
     * concrete.
     *
     * @param list<LexicalToken>   $words
     * @param list<string>         $canonicalWords
     * @return array<string, mixed>|null
     */
    private function tryParseIgnoreKeyword(array $words, array $canonicalWords, ?array $condition): ?array
    {
        // "ignore" has no Lexicon entry at all and stays a raw Word token
        // (verified by running the Lexer on both cards' real text), so the raw
        // word IS the canonical here - same situation as 'win' in EffectVerbMap.
        $subject = match ($canonicalWords[0] ?? null) {
            'you' => ['role' => 'controller'],
            'players', 'player' => ['role' => 'each_player'],
            default => null,
        };
        if ($subject === null || ($canonicalWords[1] ?? null) !== 'ignore') {
            return null;
        }

        // KeywordIdLookupInterface only answers "is this a known id" (its whole
        // point - see its docblock), so normalize the bare word the same way
        // AbilitySegmenter does and use the normalized term AS the id.
        $keywordId = TermNormalizer::normalize($canonicalWords[2] ?? '');
        if ($keywordId === '' || $this->keywordLookup?->isKnownKeywordId($keywordId) !== true) {
            return null;
        }

        $modifier = [
            'kind' => 'modifier',
            'layer' => 'ability',
            'operation' => 'ignore_keyword',
            'target' => TargetNodeFactory::forReference($subject),
            'attribute' => null,
            'amount' => null,
            'grantedKeywordId' => $keywordId,
            'duration' => ['kind' => 'permanent', 'condition' => null],
        ];

        // Schema 2.172 (task-194): the "here" the KNOWN LIMITATION above named is recorded now that
        // a third reader makes the scope concrete - Dune Surfer (ven-004-166) "You ignore [Tank]
        // while assigning combat damage HERE" is engine-executed, and reading it everywhere would
        // be wider than the card. Emitted only when the clause says it, so every other modifier
        // node stays byte-for-byte unchanged; the same closed value TriggerAmplifierNode uses.
        if (in_array('here', $canonicalWords, true)) {
            $modifier['locationScope'] = 'here';
        }

        return ['kind' => 'static', 'condition' => $condition, 'modifier' => $modifier];
    }

    /**
     * "While I'm at a battlefield, PLAYERS ONLY CHANNEL 1 RUNE AT THE START
     * OF THEIR CHANNEL PHASE." (Sandstone Chimera, ven-036-166, the only
     * corpus card with this shape).
     *
     * Rule 431.4.a fixes the default outright - "A player Channels two Runes
     * during the Channel Phase on their turn" - so "only channel 1" is not a
     * modifier of anything continuous: it REPLACES that routine with a
     * smaller one, which is rule 370's Replacement Effect, and
     * StaticAbilityNode.modifier already accepts a ReplacementAbilityNode
     * for exactly this "continuously-active replacement" case. Structurally
     * the same shape as "Skip your Draw Phase" (Endless Riches, ven-022-166,
     * in ReplacementAbilityParser): a phase-start routine replaced by
     * something else - nothing at all there, a reduced channel here.
     *
     * The subject is the bare plural "players", which the ordinary subject
     * grammar has no object to bind, and the verb is preceded by "only",
     * which only PermissionModifierParser knows how to strip (and only after
     * a modal) - hence its own skeleton here rather than a widening of
     * either.
     *
     * @param list<LexicalToken> $words
     * @param list<string> $canonicalWords
     * @return array<string, mixed>|null
     */
    /**
     * "Your deck can have any number of cards named Spiderling."
     * (ven-097-166, the only corpus card with this shape).
     *
     * A DECK-BUILDING permission, not a play one: it lifts rule 103.3.b's
     * limit ("Your Main Deck can include up to 3 copies of the same named
     * card"), and is the exact opposite of what the [Unique] keyword's own
     * reminder states. The subject is a ZONE ("Your deck"), which the object
     * subject grammar has nothing to bind, so it belongs with the other
     * "subject is not an object" shapes here.
     *
     * The permitted name is always this card's own - a card can only say
     * this about itself - so the trailing name is checked for presence and
     * not stored: recording it would duplicate the card record's own name
     * field, which cardId already cross-references.
     *
     * @param list<string> $canonicalWords
     * @return array<string, mixed>|null
     */
    /**
     * "[Empower] COSTS OF YOUR UNITS HERE cost [E]1 or [Rainbow] less."
     * (Risen Altar, ven-163-166, the only corpus card with this shape).
     *
     * Empower is an ACTIVATED ability (rule 827), so what is discounted is an
     * activation cost, not an additional cost - which is why this is not the
     * 'matching_keyword_additional_cost' Marai Spire uses for [Repeat]. The
     * keyword must still be named, or the modifier would read as "every
     * activated ability those units have costs less"; appliesToKeywordId
     * carries it (schema 2.130 widened its use to this appliesTo).
     *
     * The subject opens with a KEYWORD NAME used as a noun, which the object
     * subject grammar has no reading for - the same reason Marai Spire's own
     * shape is matched as an exact skeleton here rather than parsed.
     *
     * @param list<LexicalToken> $words
     * @param list<string> $canonicalWords
     * @return array<string, mixed>|null
     */
    private function tryParseKeywordAbilityActivationCostReduction(array $words, array $canonicalWords, ?array $condition): ?array
    {
        if ($this->keywordLookup === null || !isset($words[0]) || $words[0]->type !== LexicalTokenType::Action) {
            return null;
        }
        $keywordId = TermNormalizer::normalize(mb_strtolower($words[0]->raw));
        if (!$this->keywordLookup->isKnownKeywordId($keywordId)
            || array_slice($canonicalWords, 1, 2) !== ['costs', 'of']
        ) {
            return null;
        }

        $subjectWords = [];
        $pos = 3;
        while (isset($canonicalWords[$pos]) && $canonicalWords[$pos] !== 'cost') {
            $subjectWords[] = $canonicalWords[$pos];
            $pos++;
        }
        $subjectMatch = $subjectWords === [] ? null : $this->subjectParser->parse($subjectWords);
        if ($subjectMatch === null || !is_array($subjectMatch['target']['filter'] ?? null)) {
            return null;
        }

        $modifier = $this->costReductionParser->parse(array_slice($words, $pos));
        if ($modifier === null || !isset($modifier['kind'])) {
            return null;
        }
        $modifier['appliesTo'] = 'ability_activation_cost';
        $modifier['appliesToFilter'] = $subjectMatch['target']['filter'];
        $modifier['appliesToKeywordId'] = $keywordId;

        return ['kind' => 'static', 'condition' => $condition, 'modifier' => $modifier];
    }

    /**
     * "While you control this battlefield, THE FIRST FRIENDLY GEAR ACTIVATED
     * ABILITY PLAYED EACH TURN costs [E]1 less." (Piltovan Forge,
     * ven-161-166, the only corpus card with this shape).
     *
     * The activation-cost sibling of Ornn's Forge (sfd-213-221, "the first
     * friendly non-token gear played each turn costs [E]1 less"), reusing the
     * same appliesToOrdinal field - only the cost being discounted differs,
     * so eventId is 'ability_activated' rather than 'card_played'. "played"
     * in the printed text is loose wording for activating; rule 377 calls it
     * Using an ability, and this card's own subject says "activated ability".
     *
     * @param list<LexicalToken> $words
     * @param list<string> $canonicalWords
     * @return array<string, mixed>|null
     */
    private function tryParseFirstAbilityActivationCostReduction(array $words, array $canonicalWords, ?array $condition): ?array
    {
        if (array_slice($canonicalWords, 0, 2) !== ['the', 'first']) {
            return null;
        }
        $abilityAt = null;
        foreach ($canonicalWords as $index => $word) {
            if ($word === 'ability' && ($canonicalWords[$index - 1] ?? null) === 'activate') {
                $abilityAt = $index;
                break;
            }
        }
        if ($abilityAt === null
            || array_slice($canonicalWords, $abilityAt + 1, 3) !== ['play', 'each', 'turn']
        ) {
            return null;
        }

        // Between "the first" and "activated ability" sits the object class
        // whose abilities are discounted ("friendly gear").
        $ownerWords = array_slice($canonicalWords, 2, $abilityAt - 3);
        $ownerMatch = $ownerWords === [] ? null : $this->subjectParser->parse($ownerWords);
        if ($ownerMatch === null || !is_array($ownerMatch['target']['filter'] ?? null)) {
            return null;
        }

        $modifier = $this->costReductionParser->parse(array_slice($words, $abilityAt + 4));
        if ($modifier === null || !isset($modifier['kind'])) {
            return null;
        }
        $modifier['appliesTo'] = 'ability_activation_cost';
        $modifier['appliesToFilter'] = $ownerMatch['target']['filter'];
        $modifier['appliesToOrdinal'] = [
            'kind' => 'ordinal_occurrence', 'ordinal' => 1, 'scope' => 'this_turn',
            'eventId' => 'ability_activated', 'phase' => null,
        ];

        return ['kind' => 'static', 'condition' => $condition, 'modifier' => $modifier];
    }

    private function tryParseDeckCopyLimitWaiver(array $canonicalWords, ?array $condition): ?array
    {
        if (array_slice($canonicalWords, 0, 9) !== [
            'your', 'main deck', 'can', 'have', 'any', 'number', 'of', 'card', 'named',
        ] || !isset($canonicalWords[9]) || isset($canonicalWords[10])) {
            return null;
        }

        return ['kind' => 'static', 'condition' => $condition, 'modifier' => [
            'kind' => 'modifier',
            'layer' => 'ability',
            'operation' => 'grant_permission',
            'target' => TargetNodeFactory::forReference(['role' => 'controller']),
            'attribute' => null,
            'amount' => null,
            'grantedKeywordId' => null,
            'permissionId' => 'any_number_of_copies_in_deck',
            'duration' => ['kind' => 'permanent', 'condition' => null],
        ]];
    }

    private function tryParseChannelPhaseAmountReplacement(array $words, array $canonicalWords, ?array $condition): ?array
    {
        if (count($canonicalWords) !== 8
            || array_slice($canonicalWords, 0, 3) !== ['players', 'only', 'channel']
            || $words[3]->type !== LexicalTokenType::Number
            || array_slice($canonicalWords, 4) !== ['rune', 'at the start of', 'their', 'channel phase']
        ) {
            return null;
        }

        return ['kind' => 'static', 'condition' => $condition, 'modifier' => [
            'kind' => 'replacement',
            'watchedEvent' => [
                'events' => ['channel_phase_started'],
                'logic' => null,
                'reference' => ['role' => 'each_player'],
                'subject' => TriggerSubject::any(),
                'filters' => [],
            ],
            'replacement' => [
                'kind' => 'action',
                'effectId' => 'channel',
                'amount' => ['kind' => 'constant', 'amount' => (int) $words[3]->raw],
                'target' => null,
                'source' => ['role' => 'each_player'],
                'fromZone' => null,
                'toZone' => null,
                'resource' => null,
                'domain' => null,
                'attribute' => null,
                'attributeB' => null,
                'enterExhausted' => null,
                'ignoresCost' => null,
                'costReduction' => null,
            ],
            'useRestriction' => null,
        ]];
    }

    /**
     * "While you control 7 or more runes, PREVENT ALL DAMAGE THAT ENEMY
     * SPELLS AND ABILITIES WOULD DEAL TO ME." (Esteemed Hierophant,
     * ven-025-166, the only corpus card with this shape).
     *
     * A verb-first imperative with no subject at all, so it belongs with the
     * other "the subject is not an object" shapes here - the subject grammar
     * reported "did not match a recognized target phrase" because there was
     * nothing there to match.
     *
     * "all damage" (no number) is amount=null, the same "no limit stated"
     * convention every other unquantified action here uses; "to me" is the
     * recipient and goes in target, which is what target means on every
     * other ActionEffectNode. The "enemy spells and abilities" restriction
     * goes in the new ActionEffectNode.damageSource (schema 2.130) - an
     * ordinary SelectorFilterNode, whose 'includesAbilities' flag carries
     * the half of that phrase which is not a card type (rule 418.6.b
     * enumerates unit/spell/ability as the complete set of damage sources,
     * and an Ability is not a card).
     *
     * @param list<string> $canonicalWords
     * @return array<string, mixed>|null
     */
    private function tryParsePreventCategorisedDamageToSelf(array $canonicalWords, ?array $condition): ?array
    {
        if ($canonicalWords !== [
            'prevent', 'all', 'damage', 'that', 'opponent', 'spell', 'and', 'ability', 'would', 'deal', 'to', 'me',
        ]) {
            return null;
        }

        return ['kind' => 'static', 'condition' => $condition, 'modifier' => [
            'kind' => 'action',
            'effectId' => 'prevent_damage',
            'amount' => null,
            'target' => TargetNodeFactory::forReference(['role' => 'self']),
            'source' => null,
            'fromZone' => null,
            'toZone' => null,
            'resource' => null,
            'domain' => null,
            'attribute' => null,
            'attributeB' => null,
            'enterExhausted' => null,
            'ignoresCost' => null,
            'costReduction' => null,
            'damageSource' => [
                'cardTypeIds' => ['spell'], 'tags' => [], 'lacksTags' => [], 'controller' => 'enemy',
                'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [],
                'excludes' => null, 'statComparisons' => [], 'includesAbilities' => true,
            ],
        ]];
    }

    // "friendly [Repeat] costs cost [E]1 less." (Marai Spire,
    // sfd-211-221, the only corpus card with this shape) - "Repeat"
    // isn't a card type/tag TargetPhraseParser's subject grammar has
    // any notion of (keyword names live in KeywordDictionary, not
    // Lexicon.json, so "Repeat" arrives as a bare, canonical-less
    // WORD) - checked here as its own exact skeleton, entirely before
    // subject parsing is even attempted, rather than teaching the
    // shared subject grammar a "keyword name as noun" reading with
    // only one corpus example to justify it. New CostModifierNode.
    // appliesTo='matching_keyword_additional_cost' + appliesToKeywordId
    // (schema 2.99) - reduces the Repeat/Accelerate keyword's OWN
    // additional cost across every matching (friendly) object, not a
    // play cost.
    private function tryParseKeywordAdditionalCostReduction(array $words, array $canonicalWords, ?array $condition): ?array
    {
        if ($this->keywordLookup !== null && isset($words[1]) && $words[1]->type === LexicalTokenType::Word
            && $this->keywordLookup->isKnownKeywordId(mb_strtolower($words[1]->raw))
            && in_array($canonicalWords[2] ?? null, ['cost', 'costs'], true)
            && in_array($canonicalWords[3] ?? null, ['cost', 'costs'], true)
            && isset($words[4]) && $words[4]->type === LexicalTokenType::Symbol
            && ($canonicalWords[5] ?? null) === 'less' && !isset($canonicalWords[6])
        ) {
            $controllerWord = $canonicalWords[0] ?? null;
            $controller = in_array($controllerWord, ['friendly', 'your'], true) || $controllerWord === 'you' ? 'friendly'
                : ($controllerWord === 'enemy' ? 'enemy' : null);
            if ($controller !== null) {
                $keywordId = mb_strtolower($words[1]->raw);
                $symbol = $words[4];
                $isEnergy = str_starts_with($symbol->raw, ':rb_energy_');
                $modifier = [
                    'kind' => 'cost_modifier',
                    'appliesTo' => 'matching_keyword_additional_cost',
                    'appliesToFilter' => ['cardTypeIds' => [], 'tags' => [], 'lacksTags' => [], 'controller' => $controller, 'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => null, 'statComparisons' => []],
                    'appliesToKeywordId' => $keywordId,
                    'reductionPerMatch' => ['kind' => 'resource', 'resource' => $isEnergy ? 'energy' : 'power', 'amount' => $symbol->numericValue ?? 1,
                        'domain' => ($isEnergy || $symbol->canonical === null || $symbol->canonical === 'rune_any') ? null : (str_starts_with($symbol->canonical, 'rune_') ? substr($symbol->canonical, 5) : null)],
                    'reductionIsChoice' => null, 'countedBy' => null, 'minimumCost' => null, 'linkedCostBinding' => null,
                    'direction' => 'decrease',
                ];

                return ['kind' => 'static', 'condition' => $condition, 'modifier' => $modifier];
            }
        }

        return null;
    }

    // "While I'm in combat, friendly spells cost [Energy]1[Rainbow] less
    // to a minimum of [Energy]1, and enemy spells cost [Energy]1
    // [Rainbow] more." (Vex, Cheerless sfd-146-221, the only corpus card
    // with this symmetric friendly-decrease/enemy-increase shape) - TWO
    // CostModifierNodes under the SAME condition, wrapped in a
    // SequenceEffectNode (EffectNode's oneOf already includes
    // CostModifierNode directly, so a Sequence of two needs no schema
    // change beyond the modifier node itself). Parsed with a dedicated
    // literal walk rather than reusing DynamicCostReductionParser (which
    // only ever recognizes a trailing "less" and has no notion of a
    // second "and"-joined clause) - narrow to this one exact skeleton
    // rather than generalizing from a single example. "friendly"/"enemy"
    // canonicalize to Player tokens 'you'/'opponent' (verified against
    // the real tokenizer, not assumed).
    private function tryParseSymmetricSpellCostSplit(array $words, array $canonicalWords, ?array $condition): ?array
    {
        if (($canonicalWords[0] ?? null) === 'you' && ($canonicalWords[1] ?? null) === 'spell' && ($canonicalWords[2] ?? null) === 'cost') {
            $split = $this->tryParseFriendlyEnemyCostSplit($words, $canonicalWords);
            if ($split !== null) {
                return ['kind' => 'static', 'condition' => $condition, 'modifier' => $split];
            }
        }

        return null;
    }

    // "the Energy costs for spells you play is reduced by [1], to a
    // minimum of [1]." (Eager Apprentice, the only corpus card with
    // this shape) - a cost reduction applying to OTHER matching objects
    // when THEY are played (appliesTo='matching_play_cost'), not this
    // card's own cost. Reuses minimumCost (already built for Battering
    // Ram's "to a minimum of X").
    private function tryParseMatchingPlayCostReduction(array $words, array $canonicalWords, ?array $condition): ?array
    {
        if (($canonicalWords[0] ?? null) === 'the' && in_array($canonicalWords[1] ?? null, ['energy', 'power'], true)
            && ($canonicalWords[2] ?? null) === 'costs' && ($canonicalWords[3] ?? null) === 'for'
        ) {
            $resource = $canonicalWords[1];
            $filterMatch = $this->subjectParser->parse(array_slice($canonicalWords, 4));
            if ($filterMatch !== null) {
                $pos = 4 + $filterMatch['consumed'];
                $filter = $filterMatch['target']['filter'];
                if (array_slice($canonicalWords, $pos, 2) === ['you', 'play']) {
                    $filter['controller'] = 'friendly';
                    $pos += 2;
                }
                if (array_slice($canonicalWords, $pos, 3) === ['is', 'reduced', 'by']
                    && isset($words[$pos + 3]) && $words[$pos + 3]->type === LexicalTokenType::Symbol
                ) {
                    $sym = $words[$pos + 3];
                    $reduction = ['kind' => 'resource', 'resource' => $resource, 'amount' => $sym->numericValue, 'domain' => null];
                    $pos += 4;
                    $minCost = null;
                    $restWords = array_slice($words, $pos);
                    $restCanon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $restWords);
                    if (array_slice($restCanon, 0, 4) === ['to', 'a', 'minimum', 'of']
                        && isset($restWords[4]) && $restWords[4]->type === LexicalTokenType::Symbol
                    ) {
                        $minSym = $restWords[4];
                        $minCost = ['kind' => 'resource', 'resource' => $resource, 'amount' => $minSym->numericValue, 'domain' => null];
                    }
                    $modifier = [
                        'kind' => 'cost_modifier', 'appliesTo' => 'matching_play_cost', 'appliesToFilter' => $filter,
                        'reductionPerMatch' => $reduction, 'reductionIsChoice' => null, 'countedBy' => null, 'minimumCost' => $minCost, 'linkedCostBinding' => null,
                        'direction' => 'decrease',
                    ];

                    return ['kind' => 'static', 'condition' => $condition, 'modifier' => $modifier];
                }
            }
        }

        return null;
    }

    // "the first friendly non-token gear played each turn costs [E]1
    // less." (Ornn's Forge, sfd-213-221, the only corpus card with this
    // shape) - unlike Eager Apprentice's matching_play_cost (discounts
    // EVERY matching play), "the first ... each turn" restricts the
    // reduction to only the FIRST otherwise-matching play per turn.
    // New CostModifierNode.appliesToOrdinal (schema 2.100) reuses
    // OrdinalOccurrenceConditionNode (ordinal=1, scope='this_turn',
    // eventId='card_played') rather than a new node type - the same
    // shape TriggerNode.filters already uses for "the first time X
    // each turn" (rule 383.1), just attached to a cost modifier instead
    // of a trigger. Checked as its own exact skeleton before subject
    // parsing: "non-token" sits between the controller word and the
    // card type word, which the shared bare-controller-prefix subject
    // grammar (controller word immediately followed by a type/adjective
    // word) doesn't account for.
    private function tryParseFirstPlayEachTurnCostReduction(array $words, array $canonicalWords, ?array $condition): ?array
    {
        if (($canonicalWords[0] ?? null) === 'the' && ($canonicalWords[1] ?? null) === 'first') {
            $controllerWord = $canonicalWords[2] ?? null;
            $controller = in_array($controllerWord, ['friendly', 'your'], true) || $controllerWord === 'you' ? 'friendly'
                : ($controllerWord === 'enemy' ? 'enemy' : null);
            if ($controller !== null && ($canonicalWords[3] ?? null) === 'non' && isset($canonicalWords[4])) {
                // Only 'non-token' is grounded by corpus evidence here;
                // TargetPhraseParser::ADJECTIVE_CONDITIONS (private, not
                // reused across parsers) has the full adjective set, but
                // this exact skeleton has exactly one example.
                $negatedCondition = $canonicalWords[4] === 'token' ? 'is_token' : null;
                $cardType = $canonicalWords[5] ?? null;
                if ($negatedCondition !== null && $cardType !== null && in_array($cardType, ['unit', 'gear', 'spell', 'rune', 'battlefield', 'legend'], true)
                    && array_slice($canonicalWords, 6, 4) === ['play', 'each', 'turn', 'costs']
                    && isset($words[10]) && $words[10]->type === LexicalTokenType::Symbol
                    && ($canonicalWords[11] ?? null) === 'less' && !isset($canonicalWords[12])
                ) {
                    $symbol = $words[10];
                    $isEnergy = str_starts_with($symbol->raw, ':rb_energy_');
                    $modifier = [
                        'kind' => 'cost_modifier',
                        'appliesTo' => 'matching_play_cost',
                        'appliesToFilter' => ['cardTypeIds' => [$cardType], 'tags' => [], 'lacksTags' => [], 'controller' => $controller,
                            'namedConditions' => [], 'lacksNamedConditions' => [$negatedCondition], 'hasKeywordIds' => [], 'excludes' => null, 'statComparisons' => []],
                        'appliesToKeywordId' => null,
                        'appliesToOrdinal' => ['kind' => 'ordinal_occurrence', 'ordinal' => 1, 'scope' => 'this_turn', 'eventId' => 'card_played', 'phase' => null],
                        'reductionPerMatch' => ['kind' => 'resource', 'resource' => $isEnergy ? 'energy' : 'power', 'amount' => $symbol->numericValue ?? 1,
                            'domain' => ($isEnergy || $symbol->canonical === null || $symbol->canonical === 'rune_any') ? null : (str_starts_with($symbol->canonical, 'rune_') ? substr($symbol->canonical, 5) : null)],
                        'reductionIsChoice' => null, 'countedBy' => null, 'minimumCost' => null, 'linkedCostBinding' => null,
                        'direction' => 'decrease',
                    ];

                    return ['kind' => 'static', 'condition' => $condition, 'modifier' => $modifier];
                }
            }
        }

        return null;
    }

    // "spells and abilities can't ready enemy units and gear." (Mageseeker
    // Warden, the only corpus card with this exact shape) - the subject
    // is an abstract SOURCE TYPE ("by any spell or ability effect"), not
    // a player or object TargetPhraseParser can bind a reference to (it
    // would otherwise partially match "spells" alone as a bare
    // cardTypeId, then fail on "and" as the verb - found by testing and
    // seeing THAT specific failure message, not the one this pattern was
    // expected to hit). Reframed as the passive-voice restriction it
    // amounts to ("enemy units and gear can't BE READIED, regardless of
    // source") - "spells and abilities" itself carries no meaningful
    // filter value once reframed this way, so it is simply dropped
    // rather than represented.
    private function tryParseSourceCategoryPermissionRestriction(array $words, array $canonicalWords, ?array $condition): ?array
    {
        if (array_slice($canonicalWords, 0, 3) === ['spell', 'and', 'ability']
            && in_array($canonicalWords[3] ?? null, ["can't", 'can'], true)
        ) {
            $verbIndex = ($canonicalWords[4] ?? null) !== 'only' ? 4 : 5;
            $verbWord = $canonicalWords[$verbIndex] ?? null;
            $verbToPermission = ['ready' => 'be_readied'];
            if ($verbWord !== null && isset($verbToPermission[$verbWord])) {
                $targetMatch = $this->subjectParser->parse(array_slice($canonicalWords, $verbIndex + 1));
                if ($targetMatch !== null) {
                    $modifier = [
                        'kind' => 'modifier', 'layer' => 'ability', 'operation' => 'restrict_permission',
                        'target' => $targetMatch['target'], 'attribute' => null, 'amount' => null, 'grantedKeywordId' => null,
                        'permissionId' => $verbToPermission[$verbWord], 'duration' => ['kind' => 'permanent', 'condition' => null],
                    ];

                    return ['kind' => 'static', 'condition' => $condition, 'modifier' => $modifier];
                }
            }
        }

        return null;
    }

    // "My Might is increased by your points." (Draven, Showboat) / "...by
    // the number of cards in your trash." (Dr. Mundo, Expert) - "My STAT"
    // is not a valid TargetPhraseParser subject (a STAT isn't an
    // object), so this whole shape is checked before the normal
    // subject+verb path rather than folded into it. "increased"/
    // "decreased"/"points" all canonicalize to nothing (bare WORD, stay
    // as-is) - verified against real tokenizer output before writing
    // these literal string checks, not assumed.
    private function tryParseOwnStatArithmetic(array $words, array $canonicalWords, ?array $condition): ?array
    {
        $statsForMy = ['might' => 'might', 'xp' => 'xp'];
        if (($canonicalWords[0] ?? null) === 'my' && isset($statsForMy[$canonicalWords[1] ?? ''])
            && ($canonicalWords[2] ?? null) === 'is' && in_array($canonicalWords[3] ?? null, ['increased', 'decreased'], true)
        ) {
            $op = $canonicalWords[3] === 'increased' ? 'increase' : 'decrease';
            $value = null;
            if (($canonicalWords[4] ?? null) === 'by') {
                $valueWords = array_slice($words, 5);
                $valueCanon = array_slice($canonicalWords, 5);
                if (array_slice($valueCanon, 0, 2) === ['your', 'points']) {
                    $value = ['kind' => 'stat_ref', 'stat' => 'points', 'of' => TargetNodeFactory::forReference(['role' => 'controller']), 'aggregation' => null];
                } elseif (array_slice($valueCanon, 0, 3) === ['the', 'number', 'of']) {
                    $countMatch = $this->subjectParser->parse(array_slice($valueCanon, 3));
                    if ($countMatch !== null) {
                        $value = ['kind' => 'count', 'of' => $countMatch['target']];
                    }
                } else {
                    // "the highest/lowest STAT among X" / "the STAT of X" -
                    // not evidenced by any corpus card for THIS "My STAT is
                    // increased by..." shape specifically (Draven/Dr. Mundo
                    // both hit the branches above), but the same value
                    // grammar Sky Splitter already needed for a cost
                    // reduction - kept available here too rather than
                    // narrowing this parser to only the 2 cases currently
                    // seen.
                    $value = $this->statRefValueParser->parse($valueWords);
                }
            }
            if ($value !== null) {
                $modifier = [
                    'kind' => 'modifier', 'layer' => 'arithmetic', 'operation' => $op,
                    'target' => TargetNodeFactory::forReference(['role' => 'self']),
                    'attribute' => $statsForMy[$canonicalWords[1]], 'amount' => $value, 'grantedKeywordId' => null,
                    'duration' => ['kind' => 'permanent', 'condition' => null],
                ];

                return ['kind' => 'static', 'condition' => $condition, 'modifier' => $modifier];
            }
        }

        return null;
    }

    /**
     * "If you control fewer runes than an opponent AT THE START OF YOUR
     * BEGINNING PHASE, give me +1 [Might] this turn." (Forsaken Baccai
     * ven-005-166, Oasis Raider ven-006-166).
     *
     * Sibling of tryParseTrailingPhaseTrigger just below, for the third place
     * a phase marker can hide. That method finds it trailing the ability BODY;
     * this one finds it trailing the leading CONDITION clause, where it means
     * something different: the phase is the ability's TRIGGER and the rest of
     * the clause is the trigger's condition, i.e. the card states them in the
     * reverse of the order the AST wants. Read as a Static ability instead,
     * "at the start of your Beginning Phase" ends up inside the condition,
     * where InEffectConditionParser cannot make sense of it - and the ability
     * would claim to be always-on rather than once per Beginning Phase.
     *
     * Reordering into "marker, comma, body" is exactly what
     * tryParseTrailingPhaseTrigger already does; the only difference is where
     * the pieces come from. PhaseTriggerParser has no notion of a condition,
     * so it is attached afterwards, same as there.
     *
     * @param list<LexicalToken> $conditionTokens including the leading While/As/If token
     * @param list<LexicalToken> $bodyTokens
     * @return array<string, mixed>|null
     */
    private function tryParsePhaseTriggerInsideCondition(array $conditionTokens, array $bodyTokens): ?array
    {
        if ($conditionTokens === [] || $bodyTokens === []) {
            return null;
        }

        $markerIndex = null;
        foreach ($conditionTokens as $index => $token) {
            if ($token->type === LexicalTokenType::Duration
                && in_array($token->canonical, ['at the start of', 'at the end of'], true)
            ) {
                $markerIndex = $index;
                break;
            }
        }
        // Index 0 is the While/As/If word itself; a marker there would mean
        // the clause never was a condition, which splitLeadingCondition
        // already rules out.
        if ($markerIndex === null || $markerIndex < 2) {
            return null;
        }

        $phaseResult = $this->phaseTriggerParser->parse(array_merge(
            array_slice($conditionTokens, $markerIndex),
            [new LexicalToken(',', LexicalTokenType::Punctuation)],
            $bodyTokens,
        ));
        if (($phaseResult['kind'] ?? null) !== 'triggered') {
            return null;
        }

        // Slice from 1, dropping the leading While/As/If, exactly as the
        // ordinary condition path below does.
        $phaseResult['condition'] = $this->conditionParser->parse(
            array_slice($conditionTokens, 1, $markerIndex - 1),
        );

        return $phaseResult;
    }

    // "While I'm at a battlefield, ready 4 friendly runes AT THE END OF
    // YOUR TURN." (Sona, Harmonious, the only corpus card phrasing a
    // phase trigger with the "at the start/end of..." marker TRAILING
    // instead of leading - every other corpus card with this marker
    // puts it first, which already routes straight to
    // PhaseTriggerParser). Detected here (Static-shape dispatch, since a
    // leading "While" makes AbilityShapeClassifier commit to Static) by
    // reordering into what PhaseTriggerParser already expects - marker
    // first, comma, clause - then attaching the leading condition this
    // method already extracted, since PhaseTriggerParser has no notion
    // of one itself.
    private function tryParseTrailingPhaseTrigger(array $words, array $canonicalWords, ?array $condition): ?array
    {
        $markerIndex = null;
        foreach ($words as $bi => $bt) {
            if ($bt->type === LexicalTokenType::Duration && in_array($bt->canonical, ['at the start of', 'at the end of'], true)) {
                $markerIndex = $bi;
                break;
            }
        }
        if ($markerIndex !== null) {
            $reordered = array_merge(
                array_slice($words, $markerIndex),
                [new LexicalToken(',', LexicalTokenType::Punctuation)],
                array_slice($words, 0, $markerIndex),
            );
            $phaseResult = $this->phaseTriggerParser->parse($reordered);
            if (($phaseResult['kind'] ?? null) === 'triggered') {
                $phaseResult['condition'] = $condition;

                return $phaseResult;
            }
        }

        return null;
    }

    // "Your [Deathknell] effects trigger an additional time." (Karthus,
    // Eternal) / "Your hold effects for holding here trigger an
    // additional time." (Blue Sentinel) / "Your conquer effects for
    // conquering here trigger an additional time." (Red Brambleback) -
    // "X effects" is not an object TargetPhraseParser can match (rule
    // 383.4 names these CATEGORIES of Triggered Ability by their shared
    // Condition - Conquer Effects, Hold Effects; rule 808.1.b.1 names
    // Deathknell the same way), so checked before the normal
    // subject+verb dispatch below, same as the other "subject is not
    // really an object" special cases above. Category word maps
    // directly to the EventId already used by matching
    // TriggeredAbilityNode.trigger.events (KeywordAbilityResolver:
    // deathknell->permanent_killed) - no new dictionary needed.
    private function tryParseEffectCategoryTriggerModifier(array $words, array $canonicalWords, ?array $condition): ?array
    {
        // "FRIENDLY [Deathknell] effects HERE trigger an additional time." (Detonation Amplifier, rad-017-167,
        // task-222) - rule 740.1.a makes "friendly" the same side as "your" (the lexer canonicalises it to 'you'),
        // and a bare 'here' right after "effects" is the same location scope as the "for X-ing here" trailers.
        if (in_array($canonicalWords[0] ?? null, ['your', 'you'], true) && ($canonicalWords[2] ?? null) === 'effects') {
            // 'temporary' added for "Your [Temporary] effects at my
            // battlefield don't trigger." (LeBlanc, Everywhere at Once -
            // unl-090-219/unl-090a-219) - same category-by-EventId
            // convention, reusing the SAME eventId
            // KeywordAbilityResolver::buildTriggered() already gives the
            // Temporary keyword's own triggered ability.
            $categoryToEvent = ['deathknell' => 'permanent_killed', 'hold' => 'held', 'conquer' => 'conquered', 'temporary' => 'beginning_phase_started'];
            $category = $canonicalWords[1] ?? null;
            if ($category !== null && isset($categoryToEvent[$category])) {
                $locationScope = null;
                $pos = 3;
                if (array_slice($canonicalWords, 3, 3) === ['for', $category === 'hold' ? 'holding' : 'conquering', 'here']) {
                    $locationScope = 'here';
                    $pos = 6;
                } elseif (($canonicalWords[3] ?? null) === 'here') {
                    $locationScope = 'here';
                    $pos = 4;
                } elseif (array_slice($canonicalWords, 3, 3) === ['at', 'my', 'battlefield zone']) {
                    // "at my battlefield" (LeBlanc) - a differently-worded
                    // trailer for the SAME "tied to this ability's own
                    // location" restriction the amplifier cards' "for
                    // X-ing here" already expresses.
                    $locationScope = 'here';
                    $pos = 6;
                }
                if (array_slice($canonicalWords, $pos, 4) === ['trigger', 'a', 'additional', 'time']
                    && count($canonicalWords) === $pos + 4
                ) {
                    $modifier = [
                        'kind' => 'trigger_amplifier', 'eventId' => $categoryToEvent[$category],
                        'locationScope' => $locationScope, 'additionalTimes' => 1,
                    ];

                    return ['kind' => 'static', 'condition' => $condition, 'modifier' => $modifier];
                }
                // "...don't trigger." (LeBlanc) - the negative sibling,
                // schema 2.105's TriggerSuppressorNode.
                if (array_slice($canonicalWords, $pos, 2) === ["don't", 'trigger']
                    && count($canonicalWords) === $pos + 2
                ) {
                    $modifier = [
                        'kind' => 'trigger_suppressor', 'eventId' => $categoryToEvent[$category],
                        'locationScope' => $locationScope,
                    ];

                    return ['kind' => 'static', 'condition' => $condition, 'modifier' => $modifier];
                }
            }
        }

        return null;
    }

    /**
     * The verb-first / non-object-subject sentences: each is an exact skeleton
     * matched BEFORE any subject or leading-condition parsing is attempted,
     * because its "subject" is not something TargetPhraseParser could ever bind
     * a reference to (a game-level rule, an abstract source category, or no
     * subject at all). Order is significant - earlier skeletons shadow later,
     * more generic ones - so these stay a short-circuiting chain, not a table.
     *
     * @param list<LexicalToken> $tokens the whole Static-shape group's tokens
     * @return array|null a StaticAbilityNode-shaped array, or null if no skeleton matched
     */
    private function tryParseSubjectlessSkeleton(array $tokens): ?array
    {
        $words = array_values(array_filter(
            $tokens,
            static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
        ));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        return $this->tryParseVictoryScoreModifier($canon)
            ?? $this->tryParseBonusDamageModifier($canon)
            ?? $this->tryParseTagCoverageCostReduction($canon, $words)
            ?? $this->tryParseLethalDamageOverride($canon)
            ?? $this->tryParseOptionalAdditionalCostReduction($canon, $words)
            ?? $this->tryParseAbilityUseLocationRestriction($canon)
            ?? $this->tryParseAttachedTextCopy($canon)
            ?? $this->tryParseAttachedCopyOfChosenUnit($canon)
            ?? $this->tryParseAttachedEquipmentMightDoubling($canon)
            ?? $this->tryParseSingleBuffRestriction($canon)
            ?? $this->tryParseReminderOnlyText($canon)
            ?? $this->tryParseDefendingAloneGrant($canon)
            ?? $this->tryParseDefendingAloneHereGrant($canon, $tokens);
    }

    // "Increase the points needed to win the game by N." (Aspirant's
    // Climb ogn-276-298, the only corpus card with this shape) - a
    // game-level Victory Score modifier (rule 478.3), checked before
    // subject parsing because the sentence is verb-first imperative with
    // no subject at all. Exact skeleton, only the number varies.
    private function tryParseVictoryScoreModifier(array $canon): ?array
    {
        if (count($canon) === 10
            && array_slice($canon, 0, 9) === ['increase', 'the', 'points', 'needed', 'to', 'win', 'the', 'game', 'by']
            && ctype_digit($canon[9])
        ) {
            return ['kind' => 'static', 'condition' => null, 'modifier' => [
                'kind' => 'victory_score_modifier',
                'operation' => 'increase',
                'amount' => ['kind' => 'constant', 'amount' => (int) $canon[9]],
            ]];
        }

        return null;
    }

    // "Your spells and abilities deal 1 Bonus Damage." (Annie, Fiery
    // ogs-001-024) / "Spells and abilities affecting units here each
    // deal 1 Bonus Damage." (Void Gate ogn-296-298 - rule 418.1.e.1's
    // own worked example) - see BonusDamageModifierNode's $comment.
    // Exact skeletons, only the number varies; 'here' becomes
    // is_at_my_battlefield (the source IS the battlefield).
    private function tryParseBonusDamageModifier(array $canon): ?array
    {
        $bonusDamage = null;
        // 136.2.b / 718.3 (task-170) — « *(while this is attached)* » (`Rabadon's Deathcrown`,
        // sfd-191-221) ne fait que redire la règle de l'Effect Text : la section n'est active que
        // sous attachement. La parenthèse tombe AVANT le point, donc le segmenteur ne la retire pas
        // comme un rappel ; elle est consommée ici parce que la section la porte déjà — aucune
        // information n'est perdue, l'artefact la range dans `effectTextAbilities`.
        if (count($canon) === 12 && array_slice($canon, 8, 4) === ['while', 'this', 'is', 'attach']) {
            $canon = array_slice($canon, 0, 8);
        }
        if (count($canon) === 8
            && array_slice($canon, 0, 4) === ['your', 'spell', 'and', 'ability']
            && ($canon[4] ?? null) === 'deal' && ctype_digit($canon[5])
            && array_slice($canon, 6, 2) === ['bonus', 'damage']
        ) {
            $bonusDamage = ['controller' => 'friendly', 'amount' => (int) $canon[5], 'affecting' => null];
        } elseif (count($canon) === 11
            && array_slice($canon, 0, 7) === ['spell', 'and', 'ability', 'affecting', 'unit', 'here', 'each']
            && ($canon[7] ?? null) === 'deal' && ctype_digit($canon[8])
            && array_slice($canon, 9, 2) === ['bonus', 'damage']
        ) {
            $bonusDamage = ['controller' => null, 'amount' => (int) $canon[8], 'affecting' => [
                'bindingId' => null, 'determiner' => 'each', 'quantity' => null,
                'filter' => [
                    'cardTypeIds' => ['unit'], 'tags' => [], 'lacksTags' => [],
                    'controller' => null, 'namedConditions' => ['is_at_my_battlefield'], 'lacksNamedConditions' => [],
                    'hasKeywordIds' => [], 'excludes' => null,
                ],
                'zone' => null, 'reference' => null,
            ]];
        }
        if ($bonusDamage !== null) {
            return ['kind' => 'static', 'condition' => null, 'modifier' => [
                'kind' => 'bonus_damage_modifier',
                'sources' => 'spells_and_abilities',
                'sourceController' => $bonusDamage['controller'],
                'amount' => ['kind' => 'constant', 'amount' => $bonusDamage['amount']],
                'affecting' => $bonusDamage['affecting'],
            ]];
        }

        // 713 / 740.1.a (task-228) — "Abilities of friendly gear deal N Bonus Damage." (Ziggs,
        // Short-Fused rad-023-167): ABILITIES only, never spells, and the clause qualifies the
        // ability's SOURCE object (a gear its controller's side controls), not the item's controller -
        // hence `sourceFilter` (schema 2.190) rather than `sourceController`. "friendly" lexes as the
        // Player token `you`; the card type is any single Object token the type map knows.
        if (count($canon) === 8 && array_slice($canon, 0, 3) === ['ability', 'of', 'you']
            && in_array($canon[3], ['gear', 'unit'], true)
            && $canon[4] === 'deal' && ctype_digit($canon[5]) && array_slice($canon, 6, 2) === ['bonus', 'damage']
        ) {
            return ['kind' => 'static', 'condition' => null, 'modifier' => [
                'kind' => 'bonus_damage_modifier',
                'sources' => 'abilities',
                'sourceController' => null,
                'amount' => ['kind' => 'constant', 'amount' => (int) $canon[5]],
                'affecting' => null,
                'sourceFilter' => ['cardTypeIds' => [$canon[3]], 'controller' => 'friendly'],
            ]];
        }

        return null;
    }

    // "Reduce my cost by [E]1 for each of the following tags among your
    // units - Bird, Cat, Dog, and Poro." (Daisy!, unl-196-219, the only
    // corpus card with this shape) - a BARE imperative cost reduction
    // with no "I"/"This" subject at all (unlike
    // DynamicCostReductionParser's own "I/This cost(s) X less..."
    // grammar, which requires one), checked here for the same reason as
    // the Victory Score/Bonus Damage skeletons above. "for each of the
    // following tags among Y - TAG1, TAG2, ..." is a NEW counting
    // concept (TagCoverageCountValueNode, schema 2.124): how many of the
    // NAMED tags are covered by at least one object matching Y, not a
    // count of objects matching a single filter (CountValueNode's own
    // territory) - the same "collective coverage" idea Ivern (unl-177-219)
    // already established as a boolean AND-of-existence, here as a COUNT
    // instead.
    private function tryParseTagCoverageCostReduction(array $canon, array $words): ?array
    {
        if (count($canon) >= 15 && array_slice($canon, 0, 4) === ['reduce', 'my', 'cost', 'by']
            && isset($words[4]) && $words[4]->type === LexicalTokenType::Symbol
            && array_slice($canon, 5, 9) === ['for', 'each', 'of', 'the', 'following', 'tags', 'among', 'your', 'unit']
        ) {
            $tags = [];
            foreach (array_slice($words, 14) as $idx => $w) {
                if ($canon[14 + $idx] === 'and') {
                    continue;
                }
                $tags[] = $w->raw;
            }
            if (count($tags) >= 2) {
                return ['kind' => 'static', 'condition' => null, 'modifier' => [
                    'kind' => 'cost_modifier',
                    'appliesTo' => 'own_play_cost',
                    'appliesToFilter' => null, 'appliesToKeywordId' => null, 'appliesToOrdinal' => null,
                    'reductionPerMatch' => $this->costReductionParser->symbolToResourceCost($words[4]),
                    'reductionIsChoice' => null,
                    'countedBy' => [
                        'kind' => 'tag_coverage_count',
                        'tags' => $tags,
                        'among' => [
                            'bindingId' => null, 'determiner' => 'each', 'quantity' => null,
                            'filter' => [
                                'cardTypeIds' => ['unit'], 'tags' => [], 'lacksTags' => [],
                                'controller' => 'friendly', 'namedConditions' => [], 'lacksNamedConditions' => [],
                                'hasKeywordIds' => [], 'excludes' => null, 'statComparisons' => [], 'hasNamedTag' => null,
                            ],
                            'zone' => null, 'reference' => null,
                        ],
                    ],
                    'minimumCost' => null,
                    'linkedCostBinding' => null,
                    'direction' => 'decrease',
                ]];
            }
        }

        return null;
    }

    // "Any amount of your damage is enough to kill enemy units." (Elder
    // Dragon - unl-118-219/unl-118a-219, the only corpus card with this
    // shape) - overrides rule 460.2.c.2's Lethal Damage threshold for a
    // source/target category (see LethalDamageOverrideNode's own
    // $comment). Exact skeleton, checked early like the other
    // game-level-rule-modifier cases above ("Any amount of" is not an
    // object subject TargetPhraseParser could ever bind).
    private function tryParseLethalDamageOverride(array $canon): ?array
    {
        if ($canon === ['any', 'amount', 'of', 'your', 'damage', 'is', 'enough', 'to', 'kill', 'opponent', 'unit']) {
            return ['kind' => 'static', 'condition' => null, 'modifier' => [
                'kind' => 'lethal_damage_override',
                'sourceController' => 'friendly',
                'affecting' => [
                    'bindingId' => null, 'determiner' => 'each', 'quantity' => null,
                    'filter' => [
                        'cardTypeIds' => ['unit'], 'tags' => [], 'lacksTags' => [],
                        'controller' => 'enemy', 'namedConditions' => [], 'lacksNamedConditions' => [],
                        'hasKeywordIds' => [], 'excludes' => null, 'statComparisons' => [],
                    ],
                    'zone' => null, 'reference' => null,
                ],
            ]];
        }

        return null;
    }

    // "Optional additional costs you pay cost [Energy]1 or [Rainbow]
    // less." (Ezreal, Prodigy - sfd-149-221/sfd-149a-221, the only
    // corpus cards with this shape) - rule 356.2.b's Optional Costs,
    // reduced universally (no card-type/tag scoping at all, unlike
    // Eager Apprentice's matching_play_cost) - checked early since
    // "Optional additional costs" is not an object TargetPhraseParser
    // could ever bind a subject to. Delegates the trailing "cost X or Y
    // less" straight to costReductionParser (the same grammar "I/This
    // cost(s) X less" already uses), then overrides its default
    // 'own_play_cost' appliesTo.
    private function tryParseOptionalAdditionalCostReduction(array $canon, array $words): ?array
    {
        if (array_slice($canon, 0, 5) === ['optional', 'additional', 'costs', 'you', 'pay']) {
            $optionalCostModifier = $this->costReductionParser->parse(array_slice($words, 5));
            if ($optionalCostModifier !== null) {
                $optionalCostModifier['appliesTo'] = 'optional_additional_costs_paid';

                return ['kind' => 'static', 'condition' => null, 'modifier' => $optionalCostModifier];
            }
        }

        return null;
    }

    // "Use my abilities only while I'm at a battlefield." (Renata
    // Glasc, Mastermind - sfd-088-221/sfd-088a-221, the only corpus
    // cards with this shape) - the SAME rule 377.2.b restriction as
    // "Use this ability only while..." (already wired inside
    // EffectWrapperParser as a TRAILING step within one specific
    // ActivatedAbilityNode's own effect), but here it's its OWN
    // standalone sentence/paragraph restricting ALL of this card's
    // activated abilities at once (plural "abilities") - new
    // `activate_my_abilities` PermissionId (schema 2.76) rather than
    // reusing `activate_this_ability`, which specifically means ONE
    // ability's own activation.
    private function tryParseAbilityUseLocationRestriction(array $canon): ?array
    {
        if ($canon === ['use', 'my', 'ability', 'only', 'while', "i'm", 'at', 'a', 'battlefield zone']) {
            $selfTarget = TargetNodeFactory::forReference(['role' => 'self']);

            return ['kind' => 'static', 'condition' => null, 'modifier' => [
                'kind' => 'modifier', 'layer' => 'ability', 'operation' => 'restrict_permission',
                'target' => $selfTarget, 'attribute' => null, 'amount' => null, 'grantedKeywordId' => null,
                'permissionId' => 'activate_my_abilities',
                'duration' => ['kind' => 'while_condition', 'condition' => ['kind' => 'named', 'conditionId' => 'is_at_battlefield', 'of' => $selfTarget]],
            ]];
        }

        return null;
    }

    // "As this is attached to a unit, copy that unit's text to this
    // Equipment's effect text for as long as this is attached to it."
    // (Svellsongur, sfd-059-221, the only corpus card with this shape) -
    // no ordinary subject at all (an "As <condition>," leading clause
    // followed by a verb-first "copy..." body), checked early for the
    // same reason as the "increase the points"/"bonus damage" skeletons
    // above. Rule 719's Top-Most Card is what an Attached card attaches
    // TO - modeled as ReferenceNode.role='attached_to' (schema 2.72), a
    // LIVE reference like 'self', not a stored Choose binding (nothing
    // is ever chosen; "that unit" is just whichever unit this happens to
    // be Attached to). copyScope='text_only' (schema 2.72) distinguishes
    // this from Deceiver/Mirror Image's full become_copy_of (this
    // Equipment keeps its own Might/cost/type, copying only the
    // attached unit's rules text onto its own Effect Text - the REVERSE
    // of rule 719.1's default direction, which already appends an
    // Attached card's OWN Effect Text to its Top-Most Card).
    private function tryParseAttachedTextCopy(array $canon): ?array
    {
        if ($canon === [
            'as', 'this', 'is', 'attach', 'to', 'a', 'unit', 'copy', 'that', "unit's", 'text',
            'to', 'this', "equipment's", 'effect', 'text', 'for', 'as', 'this', 'is', 'attach', 'to', 'it',
        ]) {
            $selfTarget = TargetNodeFactory::forReference(['role' => 'self']);

            return ['kind' => 'static',
                'condition' => ['kind' => 'named', 'conditionId' => 'is_attached', 'of' => $selfTarget],
                'modifier' => [
                    'kind' => 'modifier', 'layer' => 'trait', 'operation' => 'become_copy_of',
                    'target' => $selfTarget, 'attribute' => null, 'amount' => null, 'grantedKeywordId' => null,
                    'copySource' => TargetNodeFactory::forReference(['role' => 'attached_to']),
                    'copyScope' => 'text_only',
                    'duration' => ['kind' => 'while_attached', 'condition' => null],
                ],
            ];
        }

        return null;
    }

    // "As this is attached to a unit, choose another friendly unit. The
    // equipped unit becomes a copy of that unit for as long as this is
    // attached to it." (Shady Spectacles, ven-137-166, the only corpus card
    // with this shape) - the sister card of Svellsongur just above: same
    // leading "As this is attached to a unit," clause, same "for as long as
    // this is attached to it" trailer, matched the same exact-skeleton way
    // and for the same reason (no subject TargetPhraseParser could bind).
    //
    // Three things differ from Svellsongur and are what this node has to get
    // right, since the generic path silently gets all three wrong:
    //  - the thing that BECOMES the copy is the equipped unit
    //    (role='attached_to', rule 719's Top-Most Card), not this Equipment.
    //    Consequently this is a FULL rule 472.1.b copy, so no copyScope -
    //    Svellsongur's 'text_only' exists precisely because THAT card copies
    //    onto a Gear, which keeps its own type/cost/Might.
    //  - the copy SOURCE is a genuinely chosen unit, so unlike Svellsongur's
    //    live 'attached_to' reference it needs a real Choose step and a
    //    binding for "that unit" to point back at.
    //  - "another" excludes the EQUIPPED unit, not this Equipment: a Gear is
    //    not a unit, so the usual excludes role='self' would be a vacuous
    //    exclusion here and would let the card copy a unit onto itself.
    private function tryParseAttachedCopyOfChosenUnit(array $canon): ?array
    {
        if ($canon !== [
            'as', 'this', 'is', 'attach', 'to', 'a', 'unit', 'chosen', 'another', 'you', 'unit',
            'the', 'attach', 'unit', 'become', 'a', 'copy', 'of', 'that', 'unit',
            'for', 'as', 'this', 'is', 'attach', 'to', 'it',
        ]) {
            return null;
        }

        $selfTarget = TargetNodeFactory::forReference(['role' => 'self']);
        $equippedUnit = TargetNodeFactory::forReference(['role' => 'attached_to']);
        $chosenUnit = [
            'bindingId' => 'copied_unit_1',
            'determiner' => 'a',
            'quantity' => null,
            'filter' => [
                'cardTypeIds' => ['unit'], 'tags' => [], 'lacksTags' => [], 'controller' => 'friendly',
                'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [],
                'excludes' => ['role' => 'attached_to'], 'statComparisons' => [], 'hasNamedTag' => null,
            ],
            'zone' => null,
            'reference' => null,
        ];

        return ['kind' => 'static',
            'condition' => ['kind' => 'named', 'conditionId' => 'is_attached', 'of' => $selfTarget],
            'modifier' => ['kind' => 'sequence', 'steps' => [
                ['kind' => 'choose', 'target' => $chosenUnit],
                [
                    'kind' => 'modifier', 'layer' => 'trait', 'operation' => 'become_copy_of',
                    'target' => $equippedUnit, 'attribute' => null, 'amount' => null, 'grantedKeywordId' => null,
                    'copySource' => TargetNodeFactory::forReference(
                        ['role' => 'target_binding', 'targetBindingId' => 'copied_unit_1'],
                    ),
                    'duration' => ['kind' => 'while_attached', 'condition' => null],
                ],
            ]],
        ];
    }

    // "Each Equipment attached to me gives double its base Might
    // bonus." (Gearhead, sfd-068-221, the only corpus card with this
    // shape) - TargetPhraseParser's subject scan only ever consumes
    // "each equipment" (2 words), with no concept of an "attached to
    // <specific object>" filter qualifier to consume "attached to me"
    // afterward, so this is matched here as one exact skeleton instead
    // rather than widening that generic subject scan for a single-card
    // qualifier. is_attached_to_me (schema 2.73) - the mirror-image
    // direction of 'attached_to' (added for Svellsongur, sfd-059-221):
    // this filters candidate objects by whether THEY point at self, not
    // the other way around. 'gives double its base Might bonus' is a
    // MULTIPLICATIVE (x2) continuous modifier on rule 137's Might
    // Bonus value (see ModifierEffectNode.operation='double_attribute'
    // and .attribute='might_bonus' own $comments) - distinct from a
    // unit's live Might, which this sentence never touches directly.
    private function tryParseAttachedEquipmentMightDoubling(array $canon): ?array
    {
        if ($canon === ['each', 'equipment', 'attach', 'to', 'me', 'give', 'double', 'its', 'base', 'might', 'bonus']) {
            return ['kind' => 'static', 'condition' => null, 'modifier' => [
                'kind' => 'modifier', 'layer' => 'arithmetic', 'operation' => 'double_attribute',
                'target' => [
                    'bindingId' => null, 'determiner' => 'each', 'quantity' => null,
                    'filter' => [
                        'cardTypeIds' => [], 'tags' => ['Equipment'], 'lacksTags' => [], 'controller' => null,
                        'namedConditions' => ['is_attached_to_me'], 'lacksNamedConditions' => [],
                        'hasKeywordIds' => [], 'excludes' => null,
                    ],
                    'zone' => null, 'reference' => null,
                ],
                'attribute' => 'might_bonus', 'amount' => null, 'grantedKeywordId' => null,
                'duration' => ['kind' => 'permanent', 'condition' => null],
            ]];
        }

        return null;
    }

    // "A unit may have no more than one buff at a time." (Buff token,
    // unl-t04-219, the only corpus card with this shape) - rule 702.3's
    // default one-Buff-per-unit restriction, verbatim the same sentence
    // PermissionModifierParser's own class docblock already cites as
    // the base rule its 'multiple_buffs' PermissionId lifts (Lee Sin,
    // Ascetic's "I can have any number of buffs" grants an EXCEPTION to
    // exactly this restriction). "may" fronts the sentence like a
    // PermissionModifierParser grant, but the sentence itself states a
    // LIMIT, not a permission - modeled as the mirror-image
    // restrict_permission on the same 'multiple_buffs' id, checked here
    // as its own exact skeleton rather than teaching
    // PermissionModifierParser to invert "may" for this one phrase.
    // "no more than" canonicalizes to the Operator token 'at most'
    // (verified against the real tokenizer, not assumed).
    private function tryParseSingleBuffRestriction(array $canon): ?array
    {
        if ($canon === ['a', 'unit', 'may', 'have', 'at most', 'one', 'buff', 'at', 'a', 'time']) {
            return ['kind' => 'static', 'condition' => null, 'modifier' => [
                'kind' => 'modifier', 'layer' => 'ability', 'operation' => 'restrict_permission',
                'target' => [
                    'bindingId' => null, 'determiner' => 'a', 'quantity' => null,
                    'filter' => [
                        'cardTypeIds' => ['unit'], 'tags' => [], 'lacksTags' => [], 'controller' => null,
                        'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [],
                        'excludes' => null, 'statComparisons' => [], 'hasNamedTag' => null,
                    ],
                    'zone' => null, 'reference' => null,
                ],
                'attribute' => null, 'amount' => null, 'grantedKeywordId' => null,
                'permissionId' => 'multiple_buffs',
                'duration' => ['kind' => 'permanent', 'condition' => null],
            ]];
        }

        return null;
    }

    // "Track gained XP here." / "Some cards get bonuses based on your
    // [Level]." / "Some cards can spend XP for powerful effects." (XP
    // Tracker token, unl-t08-219, the only corpus card with these 3
    // shapes) - all three are pure reminder/flavor text describing
    // already-modeled game concepts in GENERAL terms (rule 729.1.a: XP
    // "can be tracked by counters, dice, cards, or any method"; rule
    // 824's Level keyword; rule 730.2's Spend XP) rather than granting
    // this token itself any effect, modifier, or permission - no
    // specific bonus amount, target, or cost is ever named. Same
    // "reminder-only sentence, zero new mechanic" category as the empty
    // sequence[] AbilityGrouper/StaticAbilityParser already produce for
    // a fully-parenthetical line (Baron Pit's "(You can't start the game
    // with a token battlefield.)", Reflection's whole text) - these 3
    // lines just aren't wrapped in parentheses, so each needs its own
    // exact-skeleton match here instead of falling out naturally via an
    // empty token list.
    private function tryParseReminderOnlyText(array $canon): ?array
    {
        if ($canon === ['track', 'gain', 'xp', 'here']
            || $canon === ['some', 'card', 'have', 'bonuses', 'based', 'on', 'your', 'level']
            || $canon === ['some', 'card', 'can', 'lose', 'xp', 'for', 'powerful', 'effects']
        ) {
            return ['kind' => 'static', 'condition' => null, 'modifier' => ['kind' => 'sequence', 'steps' => []]];
        }

        return null;
    }

    // "While a friendly unit defends alone, it gets +2 [M]." (Wuju
    // Bladesman - Starter, ogs-019-024, the only corpus card with this
    // shape) - the non-self counterpart of Wielder of Water's "While I'm
    // attacking or defending alone" (rule 364.3.a conditional passive,
    // rule 741.1 for 'alone': no other friendly units - the 'at the same
    // location' part stays unmodeled, the same documented simplification
    // as Wielder's). The condition's unit gets a bindingId so the body's
    // "it" resolves as a target_binding instead of dangling.
    private function tryParseDefendingAloneGrant(array $canon): ?array
    {
        if (count($canon) === 10
            && array_slice($canon, 0, 6) === ['while', 'a', 'you', 'unit', 'defend', 'alone']
            && array_slice($canon, 6, 2) === ['it', 'have']
            && ctype_digit($canon[8]) && ($canon[9] ?? null) === 'might'
        ) {
            $bindingId = 'defending_unit';
            $emptyRef = static fn (array $reference): array => [
                'bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null,
                'reference' => $reference,
            ];

            return ['kind' => 'static', 'condition' => [
                'kind' => 'logical', 'op' => 'and', 'conditions' => [
                    ['kind' => 'named', 'conditionId' => 'is_defender', 'of' => [
                        'bindingId' => $bindingId, 'determiner' => 'a', 'quantity' => null,
                        'filter' => [
                            'cardTypeIds' => ['unit'], 'tags' => [], 'lacksTags' => [],
                            'controller' => 'friendly', 'namedConditions' => [], 'lacksNamedConditions' => [],
                            'hasKeywordIds' => [], 'excludes' => null,
                        ],
                        'zone' => null, 'reference' => null,
                    ]],
                    ['kind' => 'existence', 'negated' => true, 'target' => [
                        'bindingId' => null, 'determiner' => 'each', 'quantity' => null,
                        'filter' => [
                            'cardTypeIds' => ['unit'], 'tags' => [], 'lacksTags' => [],
                            'controller' => 'friendly', 'namedConditions' => [], 'lacksNamedConditions' => [],
                            'hasKeywordIds' => [], 'excludes' => ['role' => 'target_binding', 'targetBindingId' => $bindingId],
                        ],
                        'zone' => null,
                    ]],
                ],
            ], 'modifier' => [
                'kind' => 'modifier',
                'layer' => 'arithmetic',
                'operation' => 'increase',
                'target' => $emptyRef(['role' => 'target_binding', 'targetBindingId' => $bindingId]),
                'attribute' => 'might',
                'amount' => ['kind' => 'constant', 'amount' => (int) $canon[8]],
                'grantedKeywordId' => null,
                'duration' => ['kind' => 'permanent', 'condition' => null],
            ]];
        }

        return null;
    }

    // "While a unit here is defending alone, it has -2 Might. (It's
    // alone if there are no other friendly units here.)" (Forbidding
    // Waste, unl-210-219, the only corpus card with this shape) - the
    // SAME "defending alone" bindingId pattern as Wuju Bladesman just
    // above, but THREE differences: no controller restriction ("a unit",
    // not "a friendly unit" - either player's unit dying here alone
    // qualifies), "here" on the subject itself (this class's own filter
    // gains namedConditions=['is_at_my_battlefield'], the established
    // reading for "AT MY BATTLEFIELD" qualifiers - Lee Sin/Kog'Maw), and
    // a DECREASE instead of an increase ("-2 Might" - the sign is a
    // separate PUNCT('-') token the Lexer keeps, checked against the
    // RAW $tokens directly since $earlyCanon strips ALL punctuation
    // unconditionally, unlike ModifierGrantParser's own sign-preserving
    // stripPunctuationKeepSigns).
    private function tryParseDefendingAloneHereGrant(array $canon, array $tokens): ?array
    {
        if (count($canon) === 11
            && array_slice($canon, 0, 7) === ['while', 'a', 'unit', 'here', 'is', 'defend', 'alone']
            && array_slice($canon, 7, 2) === ['it', 'have']
            && ctype_digit($canon[9]) && ($canon[10] ?? null) === 'might'
        ) {
            $isDecrease = false;
            foreach ($tokens as $i => $token) {
                if ($token->type === LexicalTokenType::Number && $token->raw === $canon[9]
                    && $i > 0 && $tokens[$i - 1]->type === LexicalTokenType::Punctuation && $tokens[$i - 1]->raw === '-'
                ) {
                    $isDecrease = true;
                    break;
                }
            }

            $bindingId = 'defending_unit';
            $emptyRef = static fn (array $reference): array => [
                'bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null,
                'reference' => $reference,
            ];

            return ['kind' => 'static', 'condition' => [
                'kind' => 'logical', 'op' => 'and', 'conditions' => [
                    ['kind' => 'named', 'conditionId' => 'is_defender', 'of' => [
                        'bindingId' => $bindingId, 'determiner' => 'a', 'quantity' => null,
                        'filter' => [
                            'cardTypeIds' => ['unit'], 'tags' => [], 'lacksTags' => [],
                            'controller' => null, 'namedConditions' => ['is_at_my_battlefield'], 'lacksNamedConditions' => [],
                            'hasKeywordIds' => [], 'excludes' => null,
                        ],
                        'zone' => null, 'reference' => null,
                    ]],
                    ['kind' => 'existence', 'negated' => true, 'target' => [
                        'bindingId' => null, 'determiner' => 'each', 'quantity' => null,
                        'filter' => [
                            'cardTypeIds' => ['unit'], 'tags' => [], 'lacksTags' => [],
                            // "no other FRIENDLY units here" (reminder text)
                            // means friendly RELATIVE TO THE DYING UNIT, not
                            // this ability's own controller - unlike Wuju
                            // Bladesman above (subject fixed to 'friendly',
                            // so the two readings coincide), this subject is
                            // unrestricted ('a unit', either player's), so a
                            // fixed 'controller' enum value would be wrong for
                            // an enemy subject - the SAME controllerRef
                            // (schema 2.115) pattern Safety Inspector's own
                            // "each player must kill one of THEIR units"
                            // needed for the identical reason.
                            'controller' => null, 'namedConditions' => [], 'lacksNamedConditions' => [],
                            'hasKeywordIds' => [], 'excludes' => ['role' => 'target_binding', 'targetBindingId' => $bindingId],
                            'controllerRef' => ['role' => 'controller_of_binding', 'targetBindingId' => $bindingId],
                        ],
                        'zone' => null,
                    ]],
                ],
            ], 'modifier' => [
                'kind' => 'modifier',
                'layer' => 'arithmetic',
                'operation' => $isDecrease ? 'decrease' : 'increase',
                'target' => $emptyRef(['role' => 'target_binding', 'targetBindingId' => $bindingId]),
                'attribute' => 'might',
                'amount' => ['kind' => 'constant', 'amount' => (int) $canon[9]],
                'grantedKeywordId' => null,
                'duration' => ['kind' => 'permanent', 'condition' => null],
            ]];
        }

        return null;
    }

    /**
     * Cuts a permission body at a trailing "unless", the mirror image of
     * splitLeadingCondition's "While/As/If/During" head. Returns the body
     * BEFORE the word and the clause AFTER it; the second half is `[]` when
     * the word is absent, which is the caller's signal to take its ordinary
     * path unchanged.
     *
     * The word must not be first: "unless" opening a body would be a clause
     * with nothing to except, and there is no such corpus text.
     *
     * @param list<LexicalToken> $words body tokens after the subject, punctuation already stripped
     * @return array{0: list<LexicalToken>, 1: list<LexicalToken>}
     */
    private function splitTrailingUnless(array $words): array
    {
        foreach ($words as $i => $token) {
            if ($i > 0 && mb_strtolower($token->canonical ?? $token->raw) === 'unless') {
                return [array_slice($words, 0, $i), array_slice($words, $i + 1)];
            }
        }

        return [$words, []];
    }

    /**
     * "unless X" is "while NOT X", so the clause is parsed by the SAME
     * InEffectConditionParser the leading "While X," path uses and wrapped in
     * the LogicalConditionNode `not` the schema already declares (no
     * vocabulary is added here - `logical`/`op: not` is what
     * KeywordAbilityResolver already writes for "Use only if not
     * [Empowered]").
     *
     * A clause the condition grammar cannot place comes back as an
     * UnresolvedConditionNode, which is kept AS the condition rather than
     * dropped: an avowal in the artifact is what lets a reader refuse the
     * ability by name, where a `null` would read "this restriction has no
     * exception" - the exact falsehood this whole branch exists to remove.
     *
     * A leading condition AND a trailing "unless" on one ability would be
     * both clauses at once (`and`); no corpus card writes it, and the shape
     * is written rather than refused because refusing would silently drop one
     * of the two.
     *
     * @param array<string, mixed>|null $leading the leading "While X," condition, when there is one
     * @param list<LexicalToken> $unlessTokens the clause AFTER the word
     *
     * @return array<string, mixed> a LogicalConditionNode-shaped array
     */
    private function negatedUnless(?array $leading, array $unlessTokens): array
    {
        $negated = ['kind' => 'logical', 'op' => 'not', 'conditions' => [$this->conditionParser->parse($unlessTokens)]];

        return $leading === null ? $negated : ['kind' => 'logical', 'op' => 'and', 'conditions' => [$leading, $negated]];
    }

    /**
     * "I have +2 [M] WHILE I'm attacking with another unit." (Crimson Pigeons unl-154-219) - rule
     * 364.3.a: a Conditional Passive Ability is recognised by "if" or "while" ANYWHERE in its
     * statement, and its own example puts the clause first. The trailing form was consumed by
     * ModifierGrantParser::trailingClause without being represented, so the grant read as
     * permanent - MORE than the card. The tail is claimed only when the condition grammar
     * RECOGNISES it: an unresolved condition leaves the tokens where they were, so no artifact
     * trades a tarified tail for an unresolved node.
     *
     * @param list<LexicalToken> $tokens
     * @return array{0: list<LexicalToken>, 1: array<string, mixed>|null}
     */
    private function splitTrailingCondition(array $tokens): array
    {
        foreach ($tokens as $i => $token) {
            if ($i === 0 || $token->type === LexicalTokenType::Punctuation
                || mb_strtolower($token->canonical ?? $token->raw) !== 'while'
            ) {
                continue;
            }

            $condition = $this->conditionParser->parse(array_slice($tokens, $i + 1));

            if (($condition['kind'] ?? 'unresolved') === 'unresolved') {
                return [$tokens, null];
            }

            return [array_slice($tokens, 0, $i), $condition];
        }

        return [$tokens, null];
    }

    /**
     * @param list<LexicalToken> $tokens
     * @return array{0: list<LexicalToken>, 1: list<LexicalToken>}
     */
    private function splitLeadingCondition(array $tokens): array
    {
        $words = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        if ($words === []) {
            return [[], $tokens];
        }
        // "DURING SHOWDOWNS HERE, cards with [Reaction] cost [Rainbow] more
        // to play." (Mystic Vortex ven-160-166) - "during" introduces the
        // same kind of leading conditional clause as "while"/"as"/"if", it
        // just names a game-state window instead of a predicate. Without it
        // the whole sentence, condition included, went to the subject
        // grammar, which has nothing to bind "During" to.
        $first = mb_strtolower($words[0]->canonical ?? $words[0]->raw);
        if (!in_array($first, ['while', 'as', 'if', 'during'], true)) {
            return [[], $tokens];
        }

        foreach ($tokens as $i => $token) {
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === ',') {
                return [array_slice($tokens, 0, $i), array_slice($tokens, $i + 1)];
            }
        }

        return [[], $tokens];
    }
}
