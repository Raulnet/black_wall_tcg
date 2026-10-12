<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Lexing\LexicalToken;
use App\Plugin\Riftbound\Ast\Lexing\LexicalTokenType;

/**
 * Stage 3e of the CardAst generation pipeline: wraps ActionEffectParser's leaf
 * output with OptionalEffectNode and CostGatedEffectNode where the clause calls
 * for it, reusing CostClauseParser.parseSegment() for the cost side rather than
 * a second cost vocabulary.
 *
 * Handles a SINGLE sentence only. Two surface forms of "optional cost gating an
 * effect" exist in the corpus (see CostGatedEffectNode's $comment in
 * CardAst.schema.json):
 *
 *   - Compact, single-sentence: "<cost> to <effect>" (e.g. "exhaust me to draw
 *     1", "pay 1 Energy to gain 1 XP") - fully handled here.
 *   - Two-sentence: "you may <cost>. If you do, <effect>." (e.g. Adaptatron:
 *     "you may kill a gear. If you do, buff me.") - NOT handled here, since it
 *     requires seeing both sentences together; that is SequenceEffectNode's
 *     job (not yet built) calling into this class per-sentence and wiring the
 *     "if you do" back-reference itself.
 *
 * The key disambiguation problem this class solves: "to" is NOT always a
 * cost/effect separator. "Deal 3 to all enemy units here" and "Move a unit... to
 * its base" both contain "to" as an ordinary targeting/destination preposition,
 * not a cost gate. The rule used: only treat "to" as a cost gate if the text
 * BEFORE it actually parses as a resolved (non-Unresolved) CostNode via
 * CostClauseParser.parseSegment() - "deal 3" and "move a unit... its base" both
 * fail that parse (no such cost verb), so they correctly fall through to a
 * plain ActionEffectNode where "to" is left as part of the leaf parser's own
 * target-preposition handling. Validated against representative "to"-clauses
 * spanning both readings in the corpus; PHP itself not executed in the
 * authoring environment, as with every prior stage - see this class's Python
 * counterpart used to confirm the disambiguation rule before transcription.
 */
final class EffectWrapperParser
{
    /** bindingId AstAssembler assigns to a Triggered ability's own trigger-
     *  clause subject (e.g. "a friendly unit" in "When a friendly unit
     *  moves...") when that subject is a filtered object rather than a fixed
     *  role - needed so "with it" in the EFFECT (Stealthy Pursuer: "I may be
     *  moved with it") can reference the exact object that fired the trigger.
     *  No other corpus card currently needs a trigger-subject binding, so a
     *  single fixed name (not a per-ability counter) is enough - see
     *  tryParsePassiveMoveWith() below and AstAssembler::buildTriggeredAbility(). */
    public const TRIGGER_SUBJECT_BINDING_ID = 'trigger_subject';

    /** "You may hide an additional card here." (Bandle Tree ogn-278-298), canonical words — `hideAdditionalCardHere()`. */
    public const HIDE_ADDITIONAL_CARD_HERE = ['you', 'may', 'hide', 'a', 'additional', 'card', 'here'];

    /**
     * The `hide_additional_card_here` permission (107.3.b.1) granted to the controller - Bandle Tree's sentence, and the
     * body of Bushwhack Trap's "While you or an ally control this battlefield, that player may …" (task-227), which
     * StaticAbilityParser reads under its condition. One node for both, so the two cards cannot drift apart.
     *
     * @return array<string, mixed>
     */
    public static function hideAdditionalCardHere(): array
    {
        return [
            'kind' => 'modifier',
            'layer' => 'ability',
            'operation' => 'grant_permission',
            'target' => TargetNodeFactory::forReference(['role' => 'controller']),
            'attribute' => null,
            'amount' => null,
            'grantedKeywordId' => null,
            'permissionId' => 'hide_additional_card_here',
            'duration' => ['kind' => 'permanent', 'condition' => null],
        ];
    }

    public function __construct(
        private readonly ActionEffectParser $actionParser,
        private readonly CostClauseParser $costParser,
        private readonly TargetPhraseParser $targetParser,
        private readonly ModifierGrantParser $grantParser,
        private readonly DynamicCostReductionParser $costReductionParser,
        private readonly StatRefValueParser $statRefValueParser,
        private readonly InEffectConditionParser $conditionParser,
        private readonly EffectSubjectParser $subjectParser,
        private readonly TriggerClauseParser $triggerParser,
        private readonly PermissionModifierParser $permissionParser,
    ) {
    }

    /**
     * @param list<LexicalToken> $clauseTokens a single sentence's tokens
     * @return array an EffectNode-shaped array (action, optional, or cost_gated)
     */
    public function parse(array $clauseTokens): array
    {
        // "SUBJECT has "When <trigger>, <effect>."" - a full TRIGGERED
        // ability being GRANTED mid-effect (Relentless Pursuit,
        // sfd-184-221, the only corpus card with this shape: "This turn,
        // that unit has "When I conquer, you may move me to my base.""),
        // the mid-sequence sibling of StaticAbilityParser's colon-based
        // Activated-ability grant (that one requires a COST:EFFECT colon;
        // this one has none, since a Triggered ability is TRIGGER,EFFECT
        // instead). Checked first, on the ORIGINAL punctuated tokens
        // (before stripPunctuationKeepSigns below destroys the comma this
        // needs to split the granted ability's own trigger clause) - "have"
        // never otherwise appears as a leaf-effect leading word once the
        // caller has already stripped the sentence's own subject, so this
        // cannot collide with any other branch. target is a placeholder
        // self-reference: SequenceEffectParser's pronoun-subject caller
        // (parseWithPossiblePronounSubject) always overwrites a 'modifier'
        // result's target.reference with whatever pronoun subject it
        // stripped before calling here, the same convention every other
        // 'modifier' branch in this class already relies on.
        $firstNonPunctIndex = null;
        foreach ($clauseTokens as $ci => $ct) {
            if ($ct->type !== LexicalTokenType::Punctuation) {
                $firstNonPunctIndex = $ci;
                break;
            }
        }
        if ($firstNonPunctIndex !== null
            && mb_strtolower($clauseTokens[$firstNonPunctIndex]->canonical ?? $clauseTokens[$firstNonPunctIndex]->raw) === 'have'
        ) {
            $grantedAbility = $this->tryParseGrantedTriggeredAbility(array_slice($clauseTokens, $firstNonPunctIndex + 1));
            if ($grantedAbility !== null) {
                return [
                    'kind' => 'modifier', 'layer' => 'ability', 'operation' => 'grant_ability',
                    'target' => TargetNodeFactory::forReference(['role' => 'self']),
                    'attribute' => null, 'amount' => null, 'grantedKeywordId' => null,
                    'grantedAbility' => $grantedAbility, 'grantedAbilityPool' => null,
                    'duration' => ['kind' => 'permanent', 'condition' => null],
                ];
            }
        }

        // "This turn, double a unit's Might AND GIVE IT \":rb_rune_rainbow::rb_rune_rainbow::
        // Ready me.\"" (Dominus ven-142-166) - an Activated ability handed to another object
        // by an EFFECT clause. StaticAbilityParser already builds exactly this node for the
        // static spelling ("Units here have '[Exhaust]: Gain 1 XP.'"), and the branch above
        // does it for a granted TRIGGERED ability; the "give <target> '<cost>: <effect>'"
        // spelling had no reader at all, so the card doubled a unit's Might and said nothing
        // about the ability that is the other half of what it does.
        //
        // Read BEFORE punctuation is stripped, for the same reason the `have` branch is: the
        // COLON is what separates cost from effect, and it is punctuation. The first Symbol
        // token is where the target phrase ends and the cost begins - a cost is symbols, a
        // target phrase is not.
        // "You may HIDE AN ADDITIONAL CARD HERE." (Bandle Tree ogn-278-298) - reads like an
        // instruction and is a permission: hiding is capped per player, and this battlefield
        // raises the cap by one at its own location. Read as an effect it became an `optional`
        // hide with no object and the whole predicate in _unparsedContext.
        //
        // Matched against the ENTIRE clause, not as a phrase-table prefix, and that is the
        // point. Routing subjectless "you may …" sentences to PermissionModifierParser in
        // general was tried first and reverted: its catalogue matches by PREFIX, so "You may
        // play cards FROM YOUR TRASH" (Blade of the Ruined King ven-022-166) matched
        // `play_cards` and silently dropped the zone that is the whole point of the ability -
        // a permission node carries no `_unparsedContext`, so the loss would have been
        // invisible to every report. An exact match cannot do that.
        $wholeClause = array_map(
            static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw),
            array_values(array_filter(
                $clauseTokens,
                static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
            )),
        );
        if ($wholeClause === self::HIDE_ADDITIONAL_CARD_HERE) {
            return self::hideAdditionalCardHere();
        }

        // "PLAY ME ONLY TO A BATTLEFIELD YOU CONQUERED THIS TURN." (Perched Grimwyrm
        // sfd-015-221) - an imperative sentence that is a play restriction, which the
        // permission grammar cannot reach because that one keys on a modal ("can't", "may")
        // and this has none. Read as an effect it became a `play` action targeting the source,
        // i.e. "play me" as an instruction the card gives itself, with the entire restriction
        // in _unparsedContext.
        //
        // Inverted to the restriction the card's own reminder text states - "(You can't play
        // me anywhere else.)" - because "only to X" has no positive form in the permission
        // catalogue. Exact whole-clause match, same discipline as the entry above and for the
        // same reason: a permission node carries no _unparsedContext, so a partial match here
        // would lose the qualifier invisibly.
        // "…return your Chosen Champion from your trash to your Champion Zone IF IT IS EMPTY."
        // (Hallowed Tomb ogn-281-298) - a trailing condition on the DESTINATION: the return
        // only happens while that zone holds nothing. Left unread the card returned the
        // Champion unconditionally, which is the difference between a recursion engine and a
        // one-shot.
        //
        // "it" is the zone the same clause just named, so the condition is built from the
        // parsed action's own `toZone` rather than from an antecedent search - there is
        // nothing to search for, the referent is one field away. Written as a negated
        // existence over that zone, which is what "empty" means and what
        // ExistenceConditionNode already says for every other zone question.
        $tailAt = count($clauseTokens);
        while ($tailAt > 0 && $clauseTokens[$tailAt - 1]->type === LexicalTokenType::Punctuation) {
            $tailAt--;
        }
        if (array_slice($wholeClause, -4) === ['if', 'it', 'is', 'empty'] && count($wholeClause) > 4) {
            $head = array_slice($clauseTokens, 0, $tailAt - 4);
            $inner = $this->parse($head);
            $zone = $inner['toZone'] ?? ($inner['effect']['toZone'] ?? null);
            if (is_array($zone) && ($inner['kind'] ?? null) !== 'unresolved') {
                return [
                    'kind' => 'conditional',
                    'condition' => [
                        'kind' => 'existence',
                        'negated' => true,
                        'target' => [
                            'bindingId' => null,
                            'determiner' => 'a',
                            'quantity' => null,
                            'filter' => (object) [],
                            'zone' => $zone,
                            'reference' => null,
                        ],
                    ],
                    'then' => $inner,
                    'else' => null,
                ];
            }
        }

        // "REVEAL CARDS FROM THE TOP OF YOUR MAIN DECK UNTIL YOU REVEAL A UNIT." (Dazzling
        // Aurora ogn-160-298) - a repetition bounded by a condition rather than a count, which
        // `RepeatEffectNode.until` (schema 2.146) now carries. Read as a plain reveal it kept
        // only the verb: a card revealing an unspecified number of unspecified cards, with the
        // stopping rule - the whole point - in _unparsedContext.
        //
        // The condition is checked AFTER each iteration, which is what makes the unit that
        // stops the loop a REVEALED one: the next sentence ("Play it") depends on that. The
        // revealed card carries ActionEffectParser's own fixed `reveal_target_1` binding so
        // both this condition and that sentence name the same object.
        if ($wholeClause === ['reveal', 'card', 'from', 'the', 'top', 'of', 'your', 'main deck', 'until', 'you', 'reveal', 'a', 'unit']) {
            $revealed = [
                'bindingId' => 'reveal_target_1',
                'determiner' => 'exactly',
                'quantity' => ['kind' => 'constant', 'amount' => 1],
                'filter' => [
                    'cardTypeIds' => [], 'tags' => [], 'lacksTags' => [], 'controller' => null,
                    'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [],
                    'excludes' => null,
                ],
                'zone' => ['zoneId' => 'main_deck', 'owner' => ['role' => 'controller'], 'position' => 'top'],
                'reference' => null,
            ];

            return [
                'kind' => 'repeat',
                'times' => null,
                'until' => [
                    'kind' => 'matches_filter',
                    'of' => ['role' => 'target_binding', 'targetBindingId' => 'reveal_target_1'],
                    'filter' => [
                        'cardTypeIds' => ['unit'], 'tags' => [], 'lacksTags' => [], 'controller' => null,
                        'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [],
                        'excludes' => null, 'statComparisons' => [], 'hasNamedTag' => null,
                    ],
                ],
                'effect' => [
                    'kind' => 'action', 'effectId' => 'reveal', 'amount' => null,
                    'target' => $revealed, 'source' => null, 'fromZone' => null, 'toZone' => null,
                    'resource' => null, 'domain' => null, 'attribute' => null, 'attributeB' => null,
                    'enterExhausted' => null, 'ignoresCost' => null, 'costReduction' => null,
                    '_unparsedContext' => [],
                ],
            ];
        }

        // "Each player looks at the top 5 cards of their Main Deck, CHOOSES ONE, then recycles
        // the rest." (Promising Future ogn-115-298) - a bare selection from the pool the same
        // sentence just established. Two things hid it: the third-person "chooses"
        // canonicalises to the Action `choose`, not to the `chosen` every imperative "Choose
        // a unit" produces, and the clause has no object of its own - "one" is the whole
        // object phrase, and no target parser claims it.
        //
        // Built as the Choose it is, with `fromAmong` left dangling for the pool pass that
        // already fills the "recycles the rest" step beside it - so both halves of the
        // sentence end up pointing at the same five cards.
        if ($wholeClause === ['choose', 'one'] || $wholeClause === ['chosen', 'one']) {
            return [
                'kind' => 'choose',
                'target' => [
                    'bindingId' => null,
                    'determiner' => 'a',
                    'quantity' => null,
                    'filter' => (object) [],
                    'zone' => null,
                    'reference' => null,
                    'fromAmong' => ['role' => 'target_binding', 'targetBindingId' => null],
                ],
            ];
        }

        // "BUFFS GIVE AN ADDITIONAL +1 [M] TO FRIENDLY UNITS THIS TURN." (Stand United
        // ogn-053-298) - the sentence's SUBJECT is the word "Buffs", which lexes as the Action
        // `buff`, so the clause became a second buff action and dropped everything after it:
        // the card buffed a unit and said nothing about the effect it is named for.
        //
        // Rule 701 caps a unit at one Buff, so "buffs give an additional +1 to friendly units"
        // is exactly "friendly units that are buffed get +1 more Might" - one modifier over
        // the `is_buffed` predicate, with no need for a notion of modifying a Buff itself.
        // The equivalence is what makes this expressible; without the cap it would not be.
        if ($wholeClause === ['buff', 'give', 'a', 'additional', '1', 'might', 'to', 'you', 'unit', 'this turn']) {
            return [
                'kind' => 'modifier',
                'layer' => 'arithmetic',
                'operation' => 'increase',
                'target' => [
                    'bindingId' => null,
                    'determiner' => 'each',
                    'quantity' => null,
                    'filter' => [
                        'cardTypeIds' => ['unit'], 'tags' => [], 'lacksTags' => [],
                        'controller' => 'friendly', 'namedConditions' => ['is_buffed'],
                        'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => null,
                        'statComparisons' => [], 'hasNamedTag' => null,
                    ],
                    'zone' => null,
                    'reference' => null,
                ],
                'attribute' => 'might',
                'amount' => ['kind' => 'constant', 'amount' => 1],
                'grantedKeywordId' => null,
                'duration' => ['kind' => 'this_turn', 'condition' => null],
            ];
        }

        if ($wholeClause === ['play', 'me', 'only', 'to', 'a', 'battlefield zone', 'you', 'conquer', 'this turn']) {
            return [
                'kind' => 'modifier',
                'layer' => 'ability',
                'operation' => 'restrict_permission',
                'target' => TargetNodeFactory::forReference(['role' => 'self']),
                'attribute' => null,
                'amount' => null,
                'grantedKeywordId' => null,
                'permissionId' => 'play_to_battlefield_not_conquered_this_turn',
                'duration' => ['kind' => 'permanent', 'condition' => null],
            ];
        }

        if ($firstNonPunctIndex !== null
            && mb_strtolower($clauseTokens[$firstNonPunctIndex]->canonical ?? $clauseTokens[$firstNonPunctIndex]->raw) === 'give'
        ) {
            $granted = $this->tryParseGrantedActivatedAbility(array_slice($clauseTokens, $firstNonPunctIndex + 1));
            if ($granted !== null) {
                return $granted;
            }
        }

        // Punctuation is stripped as always EXCEPT the '-' debuff sign (see
        // ModifierGrantParser::stripPunctuationKeepSigns's docblock - losing
        // it here silently inverted every "-N <stat>" grant into 'increase').
        $words = ModifierGrantParser::stripPunctuationKeepSigns($clauseTokens);

        $matchingPlayCostModifier = $this->tryParseMatchingPlayCostModifier($words);
        if ($matchingPlayCostModifier !== null) {
            return $matchingPlayCostModifier;
        }

        $isOptional = false;
        if (count($words) >= 2
            && mb_strtolower($words[0]->canonical ?? $words[0]->raw) === 'you'
            && mb_strtolower($words[1]->canonical ?? $words[1]->raw) === 'may'
        ) {
            $isOptional = true;
            $words = array_slice($words, 2);
        } elseif (count($words) >= 1 && mb_strtolower($words[0]->canonical ?? $words[0]->raw) === 'may') {
            // "each player MAY return a unit..." (Whirlwind) - the subject
            // ("each player") was already stripped by the caller
            // (EffectSubjectParser), leaving a BARE "may" here rather than
            // "you may". Same optional-wrapper meaning, just missing "you".
            $isOptional = true;
            $words = array_slice($words, 1);
        }

        // "This spell's Energy cost is reduced by the highest Might among
        // units you control." (Sky Splitter) - a passive-voice cost
        // reduction with a DYNAMICALLY COMPUTED amount, unlike
        // DynamicCostReductionParser's "I/This cost(s) [symbol] less" (a
        // fixed printed amount). Checked before the cost-gate "to" scan
        // below since the example sentence contains no "to".
        $canonAll = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        $baseMightBecomes = $this->tryParseHaveBaseMightBecome($canonAll, $words);
        if ($baseMightBecomes !== null) {
            return $isOptional ? ['kind' => 'optional', 'effect' => $baseMightBecomes] : $baseMightBecomes;
        }

        $reducedByIndex = null;
        for ($i = 0; $i < count($canonAll) - 2; $i++) {
            if ($canonAll[$i] === 'cost' && $canonAll[$i + 1] === 'is' && $canonAll[$i + 2] === 'reduced'
                && (($canonAll[$i + 3] ?? null) === 'by')
            ) {
                $reducedByIndex = $i;
                break;
            }
        }
        if ($reducedByIndex !== null) {
            $resourceWord = $reducedByIndex > 0 ? $canonAll[$reducedByIndex - 1] : null;
            $resource = in_array($resourceWord, ['energy', 'power'], true) ? $resourceWord : null;
            $valueWords = array_slice($words, $reducedByIndex + 4);
            $value = $this->parseStatRefValue($valueWords);
            if ($resource !== null && $value !== null) {
                $effect = [
                    'kind' => 'cost_modifier',
                    'appliesTo' => 'own_play_cost',
                    'appliesToFilter' => null,
                    'reductionPerMatch' => ['kind' => 'resource', 'resource' => $resource, 'amount' => $value, 'domain' => null],
                    'reductionIsChoice' => null,
                    'countedBy' => null,
                    'minimumCost' => null,
                    'linkedCostBinding' => null,
                    'direction' => 'decrease',
                ];

                return $isOptional ? ['kind' => 'optional', 'effect' => $effect] : $effect;
            }
        }

        $playForCost = $this->tryParsePlayForCost($words);
        if ($playForCost !== null) {
            // Already inherently optional (see tryParsePlayForCost's own
            // docblock) - returned directly, bypassing the $isOptional wrap
            // below, same as every other cost_gated branch in this method.
            return $playForCost;
        }

        $toIndex = null;
        foreach ($words as $i => $token) {
            if (mb_strtolower($token->canonical ?? $token->raw) === 'to') {
                $toIndex = $i;
                break;
            }
        }

        // "Banish a friendly unit, THEN play it TO base, ignoring its cost."
        // (Portal Rescue) - a SECOND "to" belonging to the EFFECT's own
        // destination phrase ("play it to base") sits after an explicit
        // "then" cost/effect boundary. Scanning for the first "to" alone
        // (below) would wrongly grab that inner "to" instead, slicing "then
        // play it" into the cost side and leaving only "base, ignoring its
        // cost" - missing its own verb - as the effect. "then" is an
        // unambiguous cost/effect separator (never part of a destination
        // phrase the way "to" is), so prefer it whenever it appears BEFORE
        // any "to" in the sentence. When "to" comes first instead (Altar of
        // Memories: "exhaust me TO draw 1, THEN put a card..."), the
        // existing "to" handling below is already correct and untouched -
        // "then" there is mid-EFFECT, handled by the recursive parse() call,
        // not a cost/effect boundary itself.
        $thenIndex = null;
        foreach ($words as $i => $token) {
            if (mb_strtolower($token->canonical ?? $token->raw) === 'then') {
                $thenIndex = $i;
                break;
            }
        }
        $separatorIndex = $toIndex;
        if ($thenIndex !== null && ($toIndex === null || $thenIndex < $toIndex)) {
            $separatorIndex = $thenIndex;
        }

        if ($separatorIndex !== null) {
            $beforeTokens = array_slice($words, 0, $separatorIndex);
            $costResult = $this->costParser->parseSegment($beforeTokens);
            $costIsResolved = $costResult !== [] && $costResult[0]['kind'] !== 'unresolved';

            // "recycle ALL YOUR RUNES, then channel 4 runes exhausted." (Coalesced Energy rad-016-167,
            // task-210) - rule 204.3 writes a cost as "[do X] TO [do Y]"; a "then" separates two
            // INSTRUCTIONS (359.2.b), and the reading of "then" as a cost/effect boundary above only holds
            // for a "then" that sits on a cost the card's own play designates (Portal Rescue's "Banish A
            // friendly unit, then play it"). A first half on a whole GROUP ("all your runes", determiner
            // 'each') designates nothing and pays nothing: it is the first step of a sequence.
            if ($costIsResolved && $separatorIndex === $thenIndex && $this->costActsOnAWholeGroup($costResult)) {
                $first = $this->parse($beforeTokens);
                $second = $this->parse(array_slice($words, $separatorIndex + 1));

                if (($first['kind'] ?? null) === 'action' && ($first['_unparsedContext'] ?? []) === []
                    && ($second['kind'] ?? null) !== 'unresolved'
                ) {
                    $sequence = ['kind' => 'sequence', 'steps' => [$first, $second]];

                    return $isOptional ? ['kind' => 'optional', 'effect' => $sequence] : $sequence;
                }
            }

            if ($costIsResolved) {
                $afterTokens = array_slice($words, $separatorIndex + 1);

                // "Kill a friendly unit to give +[Might] equal to its Might
                // to another friendly unit this turn." (Deathgrip
                // sfd-163-221, the only corpus card with this shape) - "its"
                // refers back to the just-killed unit (the cost's OWN
                // target), the one case in the corpus where a pronoun in the
                // effect clause has a concrete, LOCALLY KNOWN antecedent
                // (the general pronoun->binding resolution mechanism is
                // deliberately not built - see TargetNode.bindingId's own
                // notes - but here the binding source is a single object
                // this same method already parsed a few lines up). Checked
                // before the generic recursive parse() below, which has no
                // way to thread that antecedent through.
                if (count($costResult) === 1 && ($costResult[0]['kind'] ?? null) === 'kill') {
                    $reversedGive = $this->tryParseKillToGiveEqualToItsStat($costResult[0]['target'], $afterTokens);
                    if ($reversedGive !== null) {
                        $costResult[0]['target'] = $reversedGive['killTarget'];

                        return ['kind' => 'cost_gated', 'cost' => $costResult[0], 'then' => $reversedGive['effect'], 'optional' => $isOptional];
                    }
                }

                // Was $this->actionParser->parse() only - too narrow, missed
                // "give"/"become a copy of" if either appeared as the cost-
                // gated consequence (Icevale Archer: "exhaust me to GIVE a
                // unit here 1 Might this turn"). Recursing into this same
                // parse() method is safe (each call operates on a strictly
                // smaller token list) and is a strict capability superset -
                // parse() already falls back to actionParser internally when
                // nothing more specific matches, so already-working cases are
                // unaffected.
                //
                // "...then ITS OWNER plays it to any battlefield, ignoring
                // its cost." (Thrill of the Hunt) - unlike Portal Rescue's
                // bare imperative ("play it to base..."), this "then" clause
                // has its own explicit subject. This recursive parse() call
                // sits below SequenceEffectParser's subject-stripping layer
                // (parseWithPossiblePronounSubject), so without stripping it
                // here too, "its" would reach ActionEffectParser as a
                // meaningless leading word and fail to match any verb.
                // Mirrors parseWithPossiblePronounSubject's own handling.
                $subjectMatch = $this->subjectParser->parse($afterTokens);
                $source = null;
                if ($subjectMatch !== null) {
                    $source = $subjectMatch['reference'];
                    $afterTokens = array_slice($afterTokens, $subjectMatch['consumed']);
                }
                $effect = $this->parse($afterTokens);
                if ($source !== null && ($effect['kind'] ?? null) === 'action') {
                    $effect['source'] = $source;
                }

                // "you may" is consumed above and RECORDED here (schema 2.152), no longer
                // dropped. It used to be dropped on the reasoning that "a cost-gated effect is
                // inherently optional (paying the cost is the may)" - true of a Play cost and of
                // an Activated ability, where declining to act is always available, and FALSE of
                // a Triggered ability: rule 383.3.b makes a leading cost the ability's BASE COST
                // and 383.3.b.1 makes paying it mandatory to finalize, unless 383.3.a's "you may"
                // says otherwise. Grand Duelist ("you may exhaust me to channel 1") and Traveling
                // Merchant ("discard 1, then draw 1") produced the SAME node until this field.
                return ['kind' => 'cost_gated', 'cost' => count($costResult) === 1 ? $costResult[0] : $costResult, 'then' => $effect, 'optional' => $isOptional];
            }
        }

        // "This turn, increase its Might to the Might of another friendly
        // unit." (Convergent Mutation) - rule 472.1.a.1: assigning Might is
        // an ASSIGNMENT resolved in the TRAIT layer, not an arithmetic
        // delta, despite the "increase"/"decrease" verb ("A unit's Might
        // becomes 4 this turn" is the rule's own example) - matches the
        // schema's 'set_trait' operation, defined but never constructed by
        // any parser until now. Scoped to Might only: the rule's own
        // example and the only stat evidenced doing this in the corpus. A
        // leading "This turn," is stripped by the caller
        // (SequenceEffectParser), which reapplies 'duration' onto this node
        // afterward - unknowable from inside this single-sentence method.
        if (count($words) >= 4
            && in_array($canonAll[0] ?? null, ['increase', 'decrease'], true)
            && in_array($canonAll[1] ?? null, ['its', 'my', 'their'], true)
            && ($canonAll[2] ?? null) === 'might'
            && ($canonAll[3] ?? null) === 'to'
        ) {
            $possessiveRef = [
                'my' => ['role' => 'self'],
                'its' => ['role' => 'target_binding', 'targetBindingId' => null],
                'their' => ['role' => 'target_binding', 'targetBindingId' => null],
            ];
            // "Increase my Might to its Might THIS TURN, THEN give me +1
            // [Might] this turn." (Dame the Despoiler, ven-079-166) - unlike
            // Convergent Mutation, this card states its own duration inline
            // rather than as a leading "This turn," the caller strips, and
            // continues into a second effect after a comma. SentenceSplitter
            // only breaks on '.', so both would otherwise be swallowed into
            // the stat-ref phrase and fail the whole match.
            $statRefWords = array_slice($words, 4);
            $continuation = [];
            foreach ($statRefWords as $index => $token) {
                if ($token->type === LexicalTokenType::Connector && mb_strtolower($token->raw) === 'then') {
                    $continuation = array_slice($statRefWords, $index + 1);
                    $statRefWords = array_slice($statRefWords, 0, $index);
                    break;
                }
            }
            $duration = ['kind' => 'permanent', 'condition' => null];
            $last = $statRefWords === [] ? null : $statRefWords[array_key_last($statRefWords)];
            if ($last?->type === LexicalTokenType::Duration && $last->canonical === 'this turn') {
                $duration = ['kind' => 'this_turn', 'condition' => null];
                array_pop($statRefWords);
            }

            $amount = $this->parseStatRefValue($statRefWords);
            if ($amount !== null) {
                $effect = [
                    'kind' => 'modifier',
                    'layer' => 'trait',
                    'operation' => 'set_trait',
                    'target' => ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null, 'reference' => $possessiveRef[$canonAll[1]]],
                    'attribute' => 'might',
                    'amount' => $amount,
                    'grantedKeywordId' => null,
                    'grantedAbility' => null,
                    'copySource' => null,
                    'permissionId' => null,
                    'duration' => $duration,
                ];
                if ($continuation !== []) {
                    $effect = ['kind' => 'sequence', 'steps' => [$effect, $this->parse($continuation)]];
                }

                return $isOptional ? ['kind' => 'optional', 'effect' => $effect] : $effect;
            }
        }

        // "Choose a unit. ITS BASE MIGHT BECOMES 5 THIS TURN." (Dragon Form,
        // ven-116-166, the only corpus card with this shape) - rule
        // 472.1.a.1's own worked example is literally "A unit's Might becomes
        // 4 this turn", the assignment this schema calls 'set_trait'. Same
        // node as the "increase its Might to <statref>" branch just above,
        // just phrased as "becomes N" with a constant. The word "base" is
        // consumed without a field of its own: an assignment in the trait
        // layer IS the base value every later arithmetic modifier applies on
        // top of, which is what the layer system already says.
        if (count($canonAll) >= 5
            && in_array($canonAll[0] ?? null, ['its', 'my', 'their'], true)
            && ($canonAll[1] ?? null) === 'base' && ($canonAll[2] ?? null) === 'might'
            && ($canonAll[3] ?? null) === 'become'
            && ($words[4] ?? null)?->type === LexicalTokenType::Number
            && (!isset($canonAll[5]) || $canonAll[5] === 'this turn') && !isset($canonAll[6])
        ) {
            $effect = [
                'kind' => 'modifier',
                'layer' => 'trait',
                'operation' => 'set_trait',
                'target' => ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null, 'reference' => $canonAll[0] === 'my'
                    ? ['role' => 'self']
                    : ['role' => 'target_binding', 'targetBindingId' => null]],
                'attribute' => 'might',
                'amount' => ['kind' => 'constant', 'amount' => (int) $words[4]->raw],
                'grantedKeywordId' => null,
                'grantedAbility' => null,
                'copySource' => null,
                'permissionId' => null,
                'duration' => ($canonAll[5] ?? null) === 'this turn'
                    ? ['kind' => 'this_turn', 'condition' => null]
                    : ['kind' => 'permanent', 'condition' => null],
            ];

            return $isOptional ? ['kind' => 'optional', 'effect' => $effect] : $effect;
        }

        // "activate the conquer effects of units here." (Reckoner's Arena
        // ogn-286-298, the only corpus card with this shape) - exact
        // skeleton, verified against real tokenizer output ('conquer' is an
        // EVENT token whose canonical stays 'conquer'; the category is named
        // by the same 'conquered' EventId TriggerAmplifierNode uses). The
        // trailing 'here' is the same silently-skipped LocationQualifier gap
        // as everywhere else ('units here' on a battlefield source means
        // units AT self's battlefield).
        $canonAllWords = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if ($canonAllWords === ['activate', 'the', 'conquer', 'effects', 'of', 'unit', 'here']) {
            $effect = [
                'kind' => 'activate_triggers',
                'eventId' => 'conquered',
                'of' => [
                    'bindingId' => null, 'determiner' => 'each', 'quantity' => null,
                    'filter' => [
                        'cardTypeIds' => ['unit'], 'tags' => [], 'lacksTags' => [],
                        // 359.3.f.1 (task-159) — « *here* » RECORDED, the predicate every other
                        // postnominal "here" writes: dropped, the activation reached every unit
                        // on the board instead of the units at this battlefield (383.4.g.1).
                        'controller' => null, 'namedConditions' => ['is_at_my_battlefield'], 'lacksNamedConditions' => [],
                        'hasKeywordIds' => [], 'excludes' => null,
                    ],
                    'zone' => null, 'reference' => null,
                ],
            ];

            return $isOptional ? ['kind' => 'optional', 'effect' => $effect] : $effect;
        }

        // "Repeat this gear's play effect." (Sprite Fountain, unl-078-219,
        // the only corpus card with this shape) - rule 383.4.a names "Play
        // Effect" as a formally recognized Triggered Ability category (a
        // Triggered Ability with the Condition that the Permanent having it
        // is the one just played), the SAME rule-named-category mechanism
        // ActivateTriggersEffectNode already represents for 'conquered'
        // just above. This card's own "When you play this, ..." ability
        // (ability index 1) is built with events=['card_played'] - reusing
        // that exact EventId here means "force THIS card's own Play Effect
        // to fire again", not a category spanning multiple objects, hence
        // 'of' targets self rather than a filtered group.
        if (count($words) === 5
            && mb_strtolower($words[0]->canonical ?? $words[0]->raw) === 'repeat'
            && mb_strtolower($words[1]->canonical ?? $words[1]->raw) === 'this'
            && mb_strtolower($words[2]->raw) === "gear's"
            && mb_strtolower($words[3]->canonical ?? $words[3]->raw) === 'play'
            && mb_strtolower($words[4]->raw) === 'effect'
        ) {
            $effect = [
                'kind' => 'activate_triggers',
                'eventId' => 'card_played',
                'of' => TargetNodeFactory::forReference(['role' => 'self']),
            ];

            return $isOptional ? ['kind' => 'optional', 'effect' => $effect] : $effect;
        }

        // "Give <target> <grant>" - imperative, verb-first modifier grant. Not
        // an EffectDictionary action (see ActionEffectParser's docblock), so
        // handled here rather than via EffectVerbMap.
        if ($words !== [] && mb_strtolower($words[0]->canonical ?? $words[0]->raw) === 'give') {
            $afterGive = array_slice($words, 1);
            $canonicalAfterGive = array_map(
                static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw),
                $afterGive,
            );
            $targetMatch = $this->targetParser->parse($canonicalAfterGive);
            if ($targetMatch !== null) {
                $grantTokens = array_slice($afterGive, $targetMatch['consumed']);

                // "Give a unit +2 Might this turn AND ANOTHER UNIT -2 Might
                // this turn." (sfd-196-221; ogn-266-298 carries the same
                // shape with battlefield-scoped targets) - a SECOND
                // target+grant pair after "and", distinct from
                // ModifierGrantParser's own "and"-continuation (which adds a
                // second KEYWORD to the SAME target - "Shield 3 and Tank").
                // Previously the whole second half silently vanished with
                // zero diagnostics: grantParser stopped consuming at "and
                // another..." and nobody checked for a remainder. Detected
                // by attempting a real target-parse right after each "and" -
                // the split only happens when BOTH halves fully parse as
                // target+grant, otherwise the old single-grant path runs
                // unchanged.
                foreach ($grantTokens as $andIdx => $andToken) {
                    if (mb_strtolower($andToken->canonical ?? $andToken->raw) !== 'and') {
                        continue;
                    }
                    $secondTokens = array_slice($grantTokens, $andIdx + 1);
                    $secondCanon = array_map(
                        static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw),
                        $secondTokens,
                    );
                    $secondMatch = $this->targetParser->parse($secondCanon);
                    if ($secondMatch === null) {
                        // "give me +2 Might this turn AND gain 2 XP."
                        // (Kha'Zix, Mutating Horror unl-143-219/unl-143a-219)
                        // / "...AND ready me." (ogn-027-298/ogn-027a-298) -
                        // the clause after "and" is a standalone ACTION
                        // effect, not a second target+grant pair, so the
                        // target-parse above found nothing. Parse it directly
                        // as an action and, if the first half is a clean
                        // grant, emit a sequence [grant, action]. Restricted
                        // to a real 'action' result so ModifierGrantParser's
                        // OWN "and"-continuations - a second keyword ("Shield
                        // 3 and Tank") or "and enter ready/exhausted", neither
                        // of which ActionEffectParser recognizes - keep
                        // falling through to the single-grant path below
                        // unchanged. Previously the whole "and <effect>" half
                        // vanished silently (zero diagnostics), the same
                        // 0-diagnostic-but-wrong loss the compound-target case
                        // just above was itself added to fix.
                        $secondEffect = $this->actionParser->parse($secondTokens);
                        if (($secondEffect['kind'] ?? null) !== 'action') {
                            continue;
                        }
                        $firstGrants = $this->grantParser->parse(array_slice($grantTokens, 0, $andIdx), $targetMatch['target']);
                        if ($firstGrants === [] || ($firstGrants[0]['kind'] ?? null) === 'unresolved') {
                            continue;
                        }
                        $effect = ['kind' => 'sequence', 'steps' => array_merge($firstGrants, [$secondEffect])];

                        return $isOptional ? ['kind' => 'optional', 'effect' => $effect] : $effect;
                    }
                    // "ANOTHER unit" in this compound position excludes the
                    // FIRST pair's target, not the ability's own source
                    // (TargetPhraseParser's default 'another'->role:self
                    // reading; here the sentence names its own antecedent).
                    $firstTarget = $targetMatch['target'];
                    $secondExcludes = $secondMatch['target']['filter']['excludes'] ?? null;
                    if (is_array($secondExcludes) && ($secondExcludes['role'] ?? null) === 'self') {
                        $firstTarget['bindingId'] ??= 'compound_grant_first';
                        $secondMatch['target']['filter']['excludes'] = ['role' => 'target_binding', 'targetBindingId' => $firstTarget['bindingId']];
                    }
                    $secondGrants = $this->grantParser->parse(array_slice($secondTokens, $secondMatch['consumed']), $secondMatch['target']);
                    if ($secondGrants === [] || ($secondGrants[0]['kind'] ?? null) === 'unresolved') {
                        continue;
                    }
                    $firstGrants = $this->grantParser->parse(array_slice($grantTokens, 0, $andIdx), $firstTarget);
                    if ($firstGrants === [] || ($firstGrants[0]['kind'] ?? null) === 'unresolved') {
                        continue;
                    }
                    $effect = ['kind' => 'sequence', 'steps' => array_merge($firstGrants, $secondGrants)];

                    return $isOptional ? ['kind' => 'optional', 'effect' => $effect] : $effect;
                }

                $burnedCardGrant = $this->tryParseGrantEqualToBurnedCardStat($grantTokens, $targetMatch['target']);
                if ($burnedCardGrant !== null) {
                    return $isOptional ? ['kind' => 'optional', 'effect' => $burnedCardGrant] : $burnedCardGrant;
                }

                $grants = $this->grantParser->parse($grantTokens, $targetMatch['target']);
                $effect = count($grants) === 1 ? $grants[0] : ['kind' => 'sequence', 'steps' => $grants];

                return $isOptional ? ['kind' => 'optional', 'effect' => $effect] : $effect;
            }
        }

        // "It gains [Shield 2] this combat." (Fortified Position) - unlike
        // "give X a keyword" (an explicit target follows the verb), the
        // SUBJECT ("It", already stripped before this method is reached) IS
        // the thing gaining the keyword - no separate target phrase to
        // consume here. Uses a self-placeholder target that
        // SequenceEffectParser's parseWithPossiblePronounSubject overwrites
        // with the real pronoun reference, the SAME mechanism "become a copy
        // of" relies on.
        if ($words !== [] && mb_strtolower($words[0]->canonical ?? $words[0]->raw) === 'gain') {
            // EXCLUDES "gain [N] XP" specifically - ActionEffectParser
            // ALREADY correctly handles that as effectId='gain_xp', and
            // ModifierGrantParser's arithmetic branch would ALSO match "N
            // XP" (XP is a valid STAT), silently producing a DIFFERENT but
            // still schema-valid representation for a case that was already
            // working correctly - found by testing "I gain 1 XP." after
            // adding this branch and seeing the node shape change.
            $restCanon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), array_slice($words, 1));
            $isGainXp = ($restCanon[0] ?? null) === 'xp' || (ctype_digit($restCanon[0] ?? '') && ($restCanon[1] ?? null) === 'xp');
            if (!$isGainXp) {
                $selfPlaceholder = TargetNodeFactory::forReference(['role' => 'self']);
                $grants = $this->grantParser->parse(array_slice($words, 1), $selfPlaceholder);
                if (($grants[0]['kind'] ?? null) !== 'unresolved') {
                    $effect = count($grants) === 1 ? $grants[0] : ['kind' => 'sequence', 'steps' => $grants];

                    return $isOptional ? ['kind' => 'optional', 'effect' => $effect] : $effect;
                }
            }
        }

        // "becomes a copy of <target>" (rule 472.1.b) - the pronoun subject
        // ("It") stripped by SequenceEffectParser IS the thing becoming the
        // copy; a placeholder target is left for that caller to fill in with
        // the real reference (see its parseWithPossiblePronounSubject).
        if (count($words) >= 4
            && mb_strtolower($words[0]->canonical ?? $words[0]->raw) === 'become'
            && mb_strtolower($words[1]->canonical ?? $words[1]->raw) === 'a'
            && mb_strtolower($words[2]->raw) === 'copy'
            && mb_strtolower($words[3]->raw) === 'of'
        ) {
            $sourceCanonical = array_map(
                static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw),
                array_slice($words, 4),
            );
            $copySourceMatch = $this->targetParser->parse($sourceCanonical);
            if ($copySourceMatch !== null) {
                $effect = [
                    'kind' => 'modifier',
                    'layer' => 'trait',
                    'operation' => 'become_copy_of',
                    // 'self' is a safe, schema-valid default target if this
                    // is ever reached WITHOUT a pronoun subject having been
                    // stripped first (e.g. from a cost-gate's "then" clause) -
                    // SequenceEffectParser's parseWithPossiblePronounSubject
                    // overwrites this with the real reference whenever a
                    // pronoun WAS stripped, which is the corpus-evidenced case.
                    'target' => TargetNodeFactory::forReference(['role' => 'self']),
                    'attribute' => null,
                    'amount' => null,
                    'grantedKeywordId' => null,
                    'copySource' => $copySourceMatch['target'],
                    'duration' => ['kind' => 'permanent', 'condition' => null],
                ];

                return $isOptional ? ['kind' => 'optional', 'effect' => $effect] : $effect;
            }
        }

        // "It BECOMES A UNIT GEAR WITH MIGHT EQUAL TO ITS ENERGY COST until you choose another gear with
        // me." (Lady of Clockwork rad-145-167 / rad-171-167, task-220, schema 2.186).
        $becomesType = $this->tryParseBecomesType($words);
        if ($becomesType !== null) {
            return $isOptional ? ['kind' => 'optional', 'effect' => $becomesType] : $becomesType;
        }

        // "If <condition>, this costs [Energy]2 less." (Find Your Center) -
        // the SAME "I/This cost(s) X less" grammar DynamicCostReductionParser
        // already handles for a Static ability's OWN declarative body, just
        // reached here as one step in a SPELL's effect sequence instead (a
        // context that class was never wired into before). Checked before
        // the bare-action fallback below.
        if (count($words) >= 1 && in_array(mb_strtolower($words[0]->canonical ?? $words[0]->raw), ['this', 'it'], true)) {
            $costModifier = $this->costReductionParser->parse(array_slice($words, 1));
            if ($costModifier !== null) {
                return $isOptional ? ['kind' => 'optional', 'effect' => $costModifier] : $costModifier;
            }
        }

        // "I cost [Energy]2 less to play from anywhere other than your
        // hand." (Drag Under sfd-164-221) - reached here with the "I"
        // subject ALREADY stripped (SequenceEffectParser's
        // parseWithPossiblePronounSubject consumes it before ever calling
        // this method), unlike the "this"/"it" case just above where the
        // subject is still present - DynamicCostReductionParser itself
        // always expects tokens starting at "cost"/"costs" directly.
        if (count($words) >= 1 && in_array(mb_strtolower($words[0]->canonical ?? $words[0]->raw), ['cost', 'costs'], true)) {
            $costModifier = $this->costReductionParser->parse($words);
            if ($costModifier !== null) {
                return $isOptional ? ['kind' => 'optional', 'effect' => $costModifier] : $costModifier;
            }
        }

        // "Use this ability only while I'm at a battlefield." (Caitlyn,
        // Patrolling, 4 corpus cards for "use this ability only") - a NEW
        // permission concept restricting WHEN an activated ability can be
        // used, reusing DurationNode's existing 'while_condition' kind
        // (built for this exact "gated by a condition, not a fixed timer"
        // shape already) rather than inventing a parallel condition-
        // carrying mechanism.
        $wordsUse = array_values(array_filter($clauseTokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canonUse = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $wordsUse);
        // "Use only if you've chosen an enemy unit this turn AND ONLY ONCE
        // EACH TURN." (Hungry Wolf, ven-125-166, the only corpus card
        // combining both limits in one sentence) - the same rule 377.2.b
        // restriction as the "Use this ability only while <cond>" branch just
        // below, with two differences: the shorter "Use only if" wording, and
        // a frequency cap joined by "and". Built as a restrict_permission on
        // 'activate_this_ability' like its sibling, with the frequency
        // carried in 'amount' (once each turn = 1), which is the same place
        // PermissionModifierParser puts a "up to N times" cap.
        if (array_slice($canonUse, 0, 3) === ['use', 'only', 'if']) {
            $tail = array_slice($canonUse, 3);
            $onceEachTurn = false;
            $conditionWords = array_slice($wordsUse, 3);
            $andIndex = array_search('and', $tail, true);
            if ($andIndex !== false && array_slice($tail, $andIndex + 1) === ['only', 'once', 'each', 'turn']) {
                $onceEachTurn = true;
                $conditionWords = array_slice($wordsUse, 3, $andIndex);
            }
            $condition = $this->conditionParser->parse($conditionWords);
            if (($condition['kind'] ?? null) !== 'unresolved') {
                $modifier = [
                    'kind' => 'modifier', 'layer' => 'ability', 'operation' => 'restrict_permission',
                    'target' => TargetNodeFactory::forReference(['role' => 'self']),
                    'attribute' => null,
                    'amount' => $onceEachTurn ? ['kind' => 'constant', 'amount' => 1] : null,
                    'grantedKeywordId' => null, 'permissionId' => 'activate_this_ability',
                    'duration' => ['kind' => 'while_condition', 'condition' => $condition],
                ];

                return $isOptional ? ['kind' => 'optional', 'effect' => $modifier] : $modifier;
            }
        }

        if (array_slice($canonUse, 0, 4) === ['use', 'this', 'ability', 'only'] && ($canonUse[4] ?? null) === 'while') {
            $condition = $this->conditionParser->parse(array_slice($wordsUse, 5));
            $modifier = [
                'kind' => 'modifier', 'layer' => 'ability', 'operation' => 'restrict_permission',
                'target' => TargetNodeFactory::forReference(['role' => 'self']),
                'attribute' => null, 'amount' => null, 'grantedKeywordId' => null, 'permissionId' => 'activate_this_ability',
                'duration' => ['kind' => 'while_condition', 'condition' => $condition],
            ];

            return $isOptional ? ['kind' => 'optional', 'effect' => $modifier] : $modifier;
        }

        // "You may make new choices for it." (Mystic Reversal, the only
        // corpus card with this shape) - rule 355 area (Finalization:
        // targets/modes chosen when added to the Chain) re-run for an
        // object already on the Chain. Uses $words (already stripped of a
        // leading "you may" above), not $clauseTokens directly - found by
        // testing and seeing "You may" still present, the same "wrong
        // variable" mistake already made once tonight for "opponents
        // can't...". "for" is a THIRD target preposition alongside the
        // existing "to"/"of" handling, checked narrowly here since no
        // other corpus verb needs it.
        $wordsMnc = $words;
        $canonMnc = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $wordsMnc);
        if (array_slice($canonMnc, 0, 3) === ['make', 'new', 'choices'] && ($canonMnc[3] ?? null) === 'for') {
            $ofMatch = $this->targetParser->parse(array_slice($canonMnc, 4));
            if ($ofMatch !== null) {
                $effect = ['kind' => 'make_new_choices', 'of' => $ofMatch['target']];

                return $isOptional ? ['kind' => 'optional', 'effect' => $effect] : $effect;
            }
        }

        $wouldInstead = $this->parseWouldInsteadEffect($clauseTokens);
        if ($wouldInstead !== null) {
            return $isOptional ? ['kind' => 'optional', 'effect' => $wouldInstead] : $wouldInstead;
        }

        $delayed = $this->parseDelayedEffect($clauseTokens);
        if ($delayed !== null) {
            return $isOptional ? ['kind' => 'optional', 'effect' => $delayed] : $delayed;
        }

        $passiveMoveWith = $this->tryParsePassiveMoveWith($words);
        if ($passiveMoveWith !== null) {
            return $isOptional ? ['kind' => 'optional', 'effect' => $passiveMoveWith] : $passiveMoveWith;
        }

        $dealsAdditionalBonusDamage = $this->tryParseDealsAdditionalBonusDamageForEachTime($words)
            ?? $this->tryParseDealsBonusDamageForEachNamedCardInTrash($words);
        if ($dealsAdditionalBonusDamage !== null) {
            return $isOptional ? ['kind' => 'optional', 'effect' => $dealsAdditionalBonusDamage] : $dealsAdditionalBonusDamage;
        }

        // "pay 2 XP to choose a card from their hand." (Insightful
        // Investigator, unl-135-219, the only corpus card with this shape)
        // - "choose" as a cost_gated LEAF EFFECT rather than its own
        // whole-sentence "Choose X." construct (isChoose(), which lives on
        // SequenceEffectParser only - this class has no visibility into
        // that method and can't call it without a circular dependency,
        // since SequenceEffectParser already depends on THIS class). Fixed
        // literal bindingId (no shared counter available at this layer,
        // same "single occurrence, no counter" precedent as
        // 'reveal_target_1'/'discarded_card_1') - resolved by
        // SequenceEffectParser's own "if you/they do" cost_gated merge
        // locally afterward (see that merge site's own comment on filling
        // "that card" from this exact binding).
        if ($words !== [] && mb_strtolower($words[0]->canonical ?? $words[0]->raw) === 'chosen') {
            $chooseTargetWords = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), array_slice($words, 1));
            $chooseMatch = $this->targetParser->parse($chooseTargetWords);
            if ($chooseMatch !== null && $chooseMatch['consumed'] === count($chooseTargetWords)) {
                $chooseTarget = $chooseMatch['target'];
                $chooseTarget['bindingId'] ??= 'cost_gated_choice_1';
                $effect = ['kind' => 'choose', 'target' => $chooseTarget];

                return $isOptional ? ['kind' => 'optional', 'effect' => $effect] : $effect;
            }
        }

        // "As you play this, name a tag." (The List, unl-138-219, the only
        // corpus card with this shape) - see NameTagEffectNode's own
        // $comment for why this has no rule citation. Exact literal match:
        // "name" is not a recognized effect verb anywhere else in the
        // corpus, so no generalization risk from matching it narrowly here.
        $namedWordsCanon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if ($namedWordsCanon === ['name', 'a', 'tag']) {
            $effect = ['kind' => 'name_tag'];

            return $isOptional ? ['kind' => 'optional', 'effect' => $effect] : $effect;
        }

        // "When you play me, name a spell." (Fallen Feline, ven-132-166, the
        // only corpus card with this shape) - the card-NAME twin of "name a
        // tag" just above: rule 759-762 covers naming a CARD as well as a
        // tag, and the card's own second ability ("spells with that name")
        // is what pins the named value to a card name rather than a type.
        // "spell" here is the TYPE the named card must be, not the value
        // itself - the value stays unknowable at parse time, exactly like
        // The List's tag, so only 'names' distinguishes the two nodes.
        if ($namedWordsCanon === ['name', 'a', 'spell']) {
            $effect = ['kind' => 'name_tag', 'names' => 'card_name'];

            return $isOptional ? ['kind' => 'optional', 'effect' => $effect] : $effect;
        }

        // "Choose an opponent. They GUESS A CARD TYPE." (Scrutinizing Scope rad-064-167, task-228) - rule 760: "Some
        // Game Effects may instruct a player to name or guess a card, type, or tag" - the TYPE twin of the two above,
        // its value unknowable at parse time; the player who guesses is the subject the sequence attaches ("They").
        if (in_array($namedWordsCanon, [['guess', 'a', 'card', 'type'], ['name', 'a', 'card', 'type']], true)) {
            $effect = ['kind' => 'name_tag', 'names' => 'card_type'];

            return $isOptional ? ['kind' => 'optional', 'effect' => $effect] : $effect;
        }

        $effect = $this->actionParser->parse($words)
            ?? $this->tryObjectSubjectPermission($words)
            ?? $this->tryNextOwnCardCostReduction($words)
            ?? $this->tryParseReflexiveTriggerDoThis($words)
            ?? $this->tryParseChooseWithCostLimits($words)
            ?? $this->tryObjectSubjectGrant($words)
            ?? UnresolvedNodeFactory::fromTokens($words, 'unrecognized leaf effect');

        return $isOptional ? ['kind' => 'optional', 'effect' => $effect] : $effect;
    }

    /**
     * "This can't be countered." (Decree of Rage, ven-015-166) and "Your spells
     * and abilities can't be countered." (Mel, Newly Awakened, ven-069-166/
     * ven-069a-166) - a permission RESTRICTION sitting in effect position.
     *
     * The permission family already has two routes into the parser, and this
     * sentence fits neither: StaticAbilityParser reaches it for a whole Static
     * ability, and SequenceEffectParser reaches it for a sequence step whose
     * subject EffectSubjectParser resolved to a PLAYER ("They can't move it",
     * "opponents can't play cards"). An OBJECT subject in effect position -
     * the card itself, or a class of cards the controller owns - had no route
     * at all, so it fell straight through to "unrecognized leaf effect".
     *
     * Placed AFTER ActionEffectParser deliberately, not before: this can only
     * ever convert a node that was about to be Unresolved, so it cannot change
     * the output of any card that already resolved. That property is what
     * makes it safe to add to the single most-shared leaf path in the pipeline.
     *
     * @param list<LexicalToken> $words
     * @return array<string, mixed>|null
     */
    /**
     * "When you play your first card each turn, if I'm at a battlefield,
     * YOUR NEXT CARD COSTS [E2][Rainbow][Rainbow] LESS." (Astral Heron,
     * ven-044-166, the only corpus card with this shape).
     *
     * DynamicCostReductionParser deliberately fixes appliesTo to
     * 'own_play_cost' and only accepts an "I"/"This" subject (see its own
     * docblock), so a reduction aimed at a FUTURE card the controller will
     * play has no route through it - hence its own branch here, in the same
     * only-ever-rescues-an-Unresolved-node position as
     * tryObjectSubjectPermission above.
     *
     * Built as the DelayedEffectNode the corpus already uses for this exact
     * "the next <filter> you play" family - Raging Firebrand (ogn-031-298),
     * "the next spell you play this turn costs [E]5 less", is the same
     * sentence with a type and a turn limit added - rather than as a
     * standing CostModifierNode. Rule 392 is explicit that the quantifier
     * itself names the window ("The next spell is a specific time"), so this
     * is a one-shot delayed application, not a continuous modifier: 'scope'
     * stays null because this card, unlike every other member of the family,
     * prints no "this turn".
     *
     * @param list<LexicalToken> $words
     * @return array<string, mixed>|null
     */
    private function tryNextOwnCardCostReduction(array $words): ?array
    {
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if (array_slice($canon, 0, 4) !== ['your', 'next', 'card', 'costs']) {
            return null;
        }

        $symbols = [];
        $i = 4;
        while (isset($words[$i]) && $words[$i]->type === LexicalTokenType::Symbol) {
            $symbols[] = $this->costReductionParser->symbolToResourceCost($words[$i]);
            $i++;
        }
        if ($symbols === [] || ($canon[$i] ?? null) !== 'less' || isset($canon[$i + 1])) {
            return null;
        }

        return [
            'kind' => 'delayed',
            'filter' => [
                'cardTypeIds' => [], 'tags' => [], 'lacksTags' => [], 'controller' => 'friendly',
                'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [],
                'excludes' => null,
            ],
            'boundTo' => null,
            'scope' => null,
            'quantifier' => 'first',
            'eventId' => 'card_played',
            'replacesEvent' => false,
            'appliedEffect' => [
                'kind' => 'cost_modifier',
                'appliesTo' => 'own_play_cost',
                'appliesToFilter' => null,
                'reductionPerMatch' => count($symbols) === 1 ? $symbols[0] : $symbols,
                'reductionIsChoice' => false,
                'countedBy' => null,
                'minimumCost' => null,
                'linkedCostBinding' => null,
                'direction' => 'decrease',
            ],
        ];
    }

    /**
     * "YOUR UNITS HAVE +1 [MIGHT]." as one sentence of a multi-sentence
     * Static body (Rage Amplifier, ven-018-166: "Your units have +1 [Might].
     * If I'm [Empowered], they have +2 [Might] instead.").
     *
     * The declarative "<subject> have <grant>" shape is StaticAbilityParser's
     * own territory, and that parser only ever reads a body as ONE sentence -
     * so as soon as a body has two, the whole thing is routed here instead
     * and this sentence had no leaf path at all. Delegates to the same
     * ModifierGrantParser that parser would have used, so both routes
     * produce the identical node.
     *
     * Same only-ever-rescues-an-Unresolved-node position as
     * tryObjectSubjectPermission below: it runs after ActionEffectParser, so
     * it cannot change any card that already resolved.
     *
     * @param list<LexicalToken> $words
     * @return array<string, mixed>|null
     */
    /**
     * "choose a unit in your trash WITH ENERGY COST NO MORE THAN [E]3 AND
     * POWER COST NO MORE THAN [Rainbow]" (Tail-Cloaked Matriarch,
     * ven-104-166).
     *
     * A cost limit on the candidates. SelectorFilterNode.statComparisons and
     * the energy_cost/power_cost stats have existed since schema 2.97, but
     * nothing ever built this shape: TargetPhraseParser takes CANONICAL
     * STRINGS, and a symbol's amount ([E]3 -> 3) only exists on the token,
     * so the comparison cannot be assembled there at all. Built here, where
     * the tokens are still available, as a post-pass on the target that
     * parser did resolve.
     *
     * Scoped to the Choose sentence that motivated it. The same clause is a
     * known silent loss elsewhere ("a unit costing no more than [E]3 and no
     * more than [Rainbow]" - Spectral Matron ogn-226-298 and ~8 others drop
     * it into _unparsedContext with zero diagnostics); those use a different
     * wording and are deliberately left alone here rather than guessed at.
     *
     * @param list<LexicalToken> $words
     * @return array<string, mixed>|null
     */
    /**
     * "[Burn 1]. WHEN YOU BURN A UNIT THIS WAY, DO THIS: Give a friendly
     * unit +[Might] equal to the burned card's Might this turn." (Forgotten
     * Relic, ven-108-166, the only corpus card with this shape).
     *
     * A reflexive trigger: the ability's OWN preceding step performs the
     * action, and "this way" ties the trigger to that instance rather than
     * to any Burn anywhere (rule 391.2's Delayed Trigger family - a trigger
     * set up by another ability's resolution). Wrapped in the existing
     * DelayedAbilityEffectNode, which is exactly what that node was added
     * for; a bare TriggeredAbilityNode is not a member of EffectNode.
     *
     * "a unit" after the verb is the TYPE the burned card must have for the
     * trigger to fire at all - built as a MatchesFilterConditionNode on the
     * event's card, the same way AstAssembler already handles "when you play
     * a SPELL". Dropping it would turn "when you burn A UNIT" into "whenever
     * you burn anything".
     *
     * @param list<LexicalToken> $words
     * @return array<string, mixed>|null
     */
    /**
     * "Give a friendly unit +[Might] EQUAL TO THE BURNED CARD'S MIGHT this
     * turn." (Forgotten Relic, ven-108-166).
     *
     * A grant whose amount is a stat of the object the ENCLOSING trigger's
     * event acted on. ModifierGrantParser reads a bare "+[Might]" as a
     * malformed arithmetic grant (no number follows), and neither it nor
     * StatRefValueParser can resolve "the burned card's Might": it is a
     * possessive on an anaphoric noun phrase, not the "the <stat> of
     * <target>" shape that class parses. Resolved to the trigger's own
     * event_param, which is the same object the trigger's matches_filter
     * already constrains to a unit.
     *
     * @param list<LexicalToken> $grantTokens tokens after "give <target>"
     * @param array $target the already-parsed grant recipient
     * @return array<string, mixed>|null
     */
    private function tryParseGrantEqualToBurnedCardStat(array $grantTokens, array $target): ?array
    {
        $words = array_values(array_filter($grantTokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if (($words[0] ?? null)?->type !== LexicalTokenType::Symbol || ($canon[0] ?? null) !== 'might'
            || array_slice($canon, 1, 6) !== ['equal', 'to', 'the', 'burn', "card's", 'might']
        ) {
            return null;
        }

        $duration = ($canon[7] ?? null) === 'this turn'
            ? ['kind' => 'this_turn', 'condition' => null]
            : ['kind' => 'permanent', 'condition' => null];
        if (isset($canon[7]) && $canon[7] !== 'this turn') {
            return null;
        }

        return [
            'kind' => 'modifier',
            'layer' => 'arithmetic',
            'operation' => 'increase',
            'target' => $target,
            'attribute' => 'might',
            'amount' => [
                'kind' => 'stat_ref', 'stat' => 'might',
                'of' => TargetNodeFactory::forReference(['role' => 'event_param', 'eventParam' => 'card']),
                'aggregation' => null,
            ],
            'grantedKeywordId' => null,
            'duration' => $duration,
        ];
    }

    private function tryParseReflexiveTriggerDoThis(array $words): ?array
    {
        $nonPunct = array_values(array_filter($words, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        if ($nonPunct === [] || mb_strtolower($nonPunct[0]->canonical ?? $nonPunct[0]->raw) !== 'when') {
            return null;
        }

        $result = $this->triggerParser->parseInline($nonPunct);
        if (isset($result['failureReason'])) {
            return null;
        }

        $remainder = $result['remainderTokens'];
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $remainder);
        if (array_slice($canon, 0, 1) !== ['a'] || !isset($canon[1])
            || array_slice($canon, 2, 4) !== ['this', 'way', 'do', 'this']
        ) {
            return null;
        }

        $typeWord = rtrim($canon[1], 's');
        $body = array_slice($remainder, 6);
        if ($body === []) {
            return null;
        }

        return ['kind' => 'delayed_ability', 'ability' => [
            'kind' => 'triggered',
            'permissiveKeywordIds' => [],
            'trigger' => [
                'events' => $result['triggerNode']['events'],
                'logic' => $result['triggerNode']['logic'],
                'reference' => $result['triggerNode']['reference'],
                'subject' => $result['triggerNode']['subject'],
                'filters' => [[
                    'kind' => 'matches_filter',
                    'of' => ['role' => 'event_param', 'eventParam' => 'card'],
                    'filter' => [
                        'cardTypeIds' => [$typeWord], 'tags' => [], 'lacksTags' => [], 'controller' => null,
                        'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [],
                        'excludes' => null, 'statComparisons' => [], 'hasNamedTag' => null,
                    ],
                ]],
            ],
            'condition' => null,
            'effect' => $this->parse($body),
        ]];
    }

    private function tryParseChooseWithCostLimits(array $words): ?array
    {
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if (($canon[0] ?? null) !== 'chosen') {
            return null;
        }

        $withIndex = array_search('with', $canon, true);
        if ($withIndex === false || $withIndex < 2) {
            return null;
        }

        $targetMatch = $this->targetParser->parse(array_slice($canon, 1, $withIndex - 1));
        if ($targetMatch === null || $targetMatch['consumed'] !== $withIndex - 1
            || !is_array($targetMatch['target']['filter'] ?? null)
        ) {
            return null;
        }

        $statByResource = ['energy' => 'energy_cost', 'power' => 'power_cost'];
        $comparisons = [];
        $pos = $withIndex + 1;
        while (isset($canon[$pos])) {
            if ($comparisons !== [] && $canon[$pos] === 'and') {
                $pos++;
                continue;
            }
            $stat = $statByResource[$canon[$pos] ?? ''] ?? null;
            $operator = match ($canon[$pos + 2] ?? null) {
                'at most' => 'less_than_or_equal',
                'at least' => 'greater_than_or_equal',
                default => null,
            };
            if ($stat === null || ($canon[$pos + 1] ?? null) !== 'cost' || $operator === null
                || ($words[$pos + 3] ?? null)?->type !== LexicalTokenType::Symbol
            ) {
                return null;
            }
            $cost = $this->costReductionParser->symbolToResourceCost($words[$pos + 3]);
            $comparisons[] = [
                'kind' => 'comparison',
                'operator' => $operator,
                'left' => [
                    'kind' => 'stat_ref', 'stat' => $stat,
                    'of' => TargetNodeFactory::forReference(['role' => 'filtered_object']),
                    'aggregation' => null,
                ],
                'right' => ['kind' => 'constant', 'amount' => $cost['amount']],
            ];
            $pos += 4;
        }
        if ($comparisons === []) {
            return null;
        }

        $target = $targetMatch['target'];
        $target['filter']['statComparisons'] = [...($target['filter']['statComparisons'] ?? []), ...$comparisons];

        return ['kind' => 'choose', 'target' => $target];
    }

    private function tryObjectSubjectGrant(array $words): ?array
    {
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        // "...they EACH GET +1 [Might] this turn." (Shadow Dash ven-148-166)
        // - the plural subject "they" has already been consumed by
        // SequenceEffectParser's pronoun handling, leaving a bare "each"
        // distributive marker in front of the verb ("get" canonicalizes to
        // 'have'). The recipients are whatever that pronoun referred to, so
        // this is a dangling target_binding for the antecedent pass, exactly
        // like any other cross-sentence pronoun.
        if (($canon[0] ?? null) === 'each' && in_array($canon[1] ?? null, ['have', 'has'], true)) {
            $grants = $this->grantParser->parse(
                array_slice($words, 2),
                TargetNodeFactory::forReference(['role' => 'target_binding', 'targetBindingId' => null]),
            );
            if ($grants === [] || ($grants[0]['kind'] ?? null) === 'unresolved') {
                return null;
            }

            return count($grants) === 1 ? $grants[0] : ['kind' => 'sequence', 'steps' => $grants];
        }

        $subjectMatch = $this->targetParser->parse($canon);
        if ($subjectMatch === null || !is_array($subjectMatch['target']['filter'] ?? null)) {
            return null;
        }

        $pos = $subjectMatch['consumed'];
        if (!in_array($canon[$pos] ?? null, ['have', 'has'], true)) {
            return null;
        }

        $grants = $this->grantParser->parse(array_slice($words, $pos + 1), $subjectMatch['target']);
        if ($grants === [] || ($grants[0]['kind'] ?? null) === 'unresolved') {
            return null;
        }

        return count($grants) === 1 ? $grants[0] : ['kind' => 'sequence', 'steps' => $grants];
    }

    private function tryObjectSubjectPermission(array $words): ?array
    {
        $canonical = array_map(
            static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw),
            $words,
        );

        $negationPos = null;
        foreach ($canonical as $index => $word) {
            if (in_array($word, ["can't", 'cannot'], true)) {
                $negationPos = $index;
                break;
            }
        }
        // No subject at all before the negation means the sentence is one of
        // the player-subject forms SequenceEffectParser already stripped and
        // handled - nothing for this fallback to add.
        if ($negationPos === null || $negationPos === 0) {
            return null;
        }

        $subjectMatch = $this->targetParser->parse(array_slice($canonical, 0, $negationPos));
        if ($subjectMatch === null || $subjectMatch['consumed'] !== $negationPos) {
            return null;
        }

        return $this->permissionParser->parse(
            array_slice($words, $negationPos),
            $subjectMatch['target'],
        );
    }

    /**
     * "be moved with it" (Stealthy Pursuer, the only corpus card with this
     * shape - EffectSubjectParser has already stripped the leading "I", and
     * the "may" branch above has already stripped "may") - passive voice for
     * "move me to it's [sic - "its"] current location" (rule 421, an
     * ordinary Move whose destination is wherever a REFERENCED object
     * already is). "it" resolves to the trigger clause's OWN subject (the
     * friendly unit whose move fired this ability) via
     * TRIGGER_SUBJECT_BINDING_ID, which AstAssembler assigns specifically
     * because this card needs it - see that constant's own docblock.
     * ActionEffectParser's leaf grammar only recognizes ACTIVE-voice <VERB>
     * <object> shapes (see its own class docblock), so this passive
     * construction is handled here instead rather than widened into a
     * general passive-voice mechanism with no other corpus evidence to
     * ground it against.
     *
     * @param list<LexicalToken> $words already past any leading "I"/"may"
     */
    private function tryParsePassiveMoveWith(array $words): ?array
    {
        if (count($words) !== 4) {
            return null;
        }
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if (array_slice($canon, 0, 3) !== ['be', 'move', 'with'] || !in_array($canon[3], ['it', 'them'], true)) {
            return null;
        }

        return [
            'kind' => 'action',
            'effectId' => 'move',
            'amount' => null,
            'target' => TargetNodeFactory::forReference(['role' => 'self']),
            'source' => null,
            'fromZone' => null,
            'toZone' => [
                'zoneId' => 'battlefield',
                'owner' => null,
                'location' => [
                    'bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null,
                    'reference' => ['role' => 'target_binding', 'targetBindingId' => self::TRIGGER_SUBJECT_BINDING_ID],
                ],
            ],
            'resource' => null,
            'domain' => null,
            'attribute' => null,
            'attributeB' => null,
            'enterExhausted' => null,
            'ignoresCost' => null, 'costReduction' => null,
            '_unparsedContext' => [],
        ];
    }

    /**
     * "your non-token units cost [Energy]1 more to play this turn." (Vaults
     * of Helia, unl-219-219, the only corpus card with this shape) - a
     * "SUBJECT cost(s) X more/less to play" cost modifier on OTHER matching
     * objects (appliesTo='matching_play_cost'), NOT this card's own play
     * cost - DynamicCostReductionParser's identical-looking "I/This cost(s)
     * X less" grammar is deliberately fixed to appliesTo='own_play_cost'
     * and direction='decrease' only (see that class's own docblock), so
     * this is a separate, narrower skeleton rather than a widening of that
     * one - the filtered SUBJECT (via TargetPhraseParser, the same "your"/
     * "non-token"/plural-noun vocabulary already used everywhere else in
     * this pipeline) becomes appliesToFilter, 'more' is a direction this
     * class has never needed before (every prior matching_play_cost card is
     * a permanent decrease), and the trailing "this turn" needs
     * CostModifierNode.duration (schema 2.128, optional - every other
     * matching_play_cost card is PERMANENT and omits it, matching this
     * project's "add optional shared-node fields conditionally" rule).
     *
     * @param list<LexicalToken> $words already past punctuation-stripping,
     *     NOT yet past any subject (this class's caller has not stripped
     *     one - a filtered plural subject like "your non-token units" is
     *     not a bare pronoun EffectSubjectParser recognizes)
     */
    private function tryParseMatchingPlayCostModifier(array $words): ?array
    {
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        $targetMatch = $this->targetParser->parse($canon);
        if ($targetMatch === null) {
            return null;
        }
        // The subject must be a real filtered CLASS of objects ("your
        // non-token units", "Opponents' spells"), never a pronoun standing
        // for this card itself. Without this guard, relaxing the "to play"
        // requirement just below would let "I cost [E]2 less" match here and
        // become a matching_play_cost modifier aimed at a filter, when it is
        // an own_play_cost modifier DynamicCostReductionParser already
        // handles correctly.
        if (($targetMatch['target']['reference'] ?? null) !== null || ($targetMatch['target']['filter'] ?? []) === []) {
            return null;
        }
        $pos = $targetMatch['consumed'];
        if (!in_array(mb_strtolower($words[$pos]->raw ?? ''), ['cost', 'costs'], true)) {
            return null;
        }
        $pos++;
        // A RUN of symbols, not just one - "Opponents' spells cost [E]1 more.
        // If this is [Empowered], they cost [E]1[Rainbow] more instead."
        // (Helm of Suppression, ven-045-166) - same widening
        // DynamicCostReductionParser already applies on the 'less' side for
        // Master Yi, Unstoppable.
        $symbols = [];
        while (isset($words[$pos]) && $words[$pos]->type === LexicalTokenType::Symbol) {
            $symbols[] = $this->costReductionParser->symbolToResourceCost($words[$pos]);
            $pos++;
        }
        if ($symbols === []) {
            return null;
        }
        $reduction = count($symbols) === 1 ? $symbols[0] : $symbols;
        if (!in_array($canon[$pos] ?? null, ['more', 'less'], true)) {
            return null;
        }
        $direction = $canon[$pos] === 'more' ? 'increase' : 'decrease';
        $pos++;
        // "to play" is OPTIONAL: Vaults of Helia (unl-219-219) spells it out
        // ("cost [E]1 more TO PLAY this turn"), Helm of Suppression leaves it
        // implicit ("Opponents' spells cost [E]1 more."). Rule 356 gives a
        // card only one cost that a bare "costs X more/less" could refer to,
        // so the two phrasings say the same thing.
        if (($canon[$pos] ?? null) === 'to' && ($canon[$pos + 1] ?? null) === 'play') {
            $pos += 2;
        }

        $duration = null;
        if (($words[$pos] ?? null)?->type === LexicalTokenType::Duration && $words[$pos]->canonical === 'this turn') {
            $duration = ['kind' => 'this_turn', 'condition' => null];
            $pos++;
        }
        if (isset($canon[$pos])) {
            return null; // leftover trailing words not evidenced in the corpus - surface as unrecognized rather than silently drop.
        }

        $modifier = [
            'kind' => 'cost_modifier', 'appliesTo' => 'matching_play_cost', 'appliesToFilter' => $targetMatch['target']['filter'],
            'reductionPerMatch' => $reduction, 'reductionIsChoice' => null, 'countedBy' => null, 'minimumCost' => null,
            'linkedCostBinding' => null, 'direction' => $direction,
        ];
        if ($duration !== null) {
            $modifier['duration'] = $duration;
        }

        return $modifier;
    }

    /**
     * "you may play me for Rainbow" (Nocturne, Horrifying) - an alternate
     * Play cost REPLACING this card's own printed cost, the only corpus
     * card phrasing this via a bare "for SYMBOL" trailer rather than the
     * printed [Flow] keyword (which already has its own reminder-text
     * mechanism for the same underlying rule 355.2 idea: pay a stated cost
     * to play this from a zone it wouldn't normally be played from).
     * Word order is REVERSED from the usual cost-gate shape this class
     * already handles ("exhaust me TO draw 1" = cost-then-effect) - here
     * the effect ("play me") comes FIRST and the cost ("for Rainbow")
     * comes after, so this can't reuse the existing "to"/"then"-scanning
     * split at all. Reuses CostClauseParser's own energy-vs-power/domain
     * symbol reading rather than a third copy of that logic.
     *
     * "Its controller may PLAY THIS SPELL AGAIN FOR [Rainbow]." (Dancing
     * Grenade, unl-020-219) - the SAME alternate-cost replay shape, just
     * "this spell again" instead of the bare pronoun "me" (a self-
     * reference regardless of which words spell it out - "this spell" IS
     * self here, "again" carries no meaning of its own beyond confirming
     * it's a REPLAY, already implicit in re-triggering a spell's own
     * effect). Checked as a second exact word-count/shape alternative
     * rather than generalizing "me"/"this spell again" into one flexible
     * pattern with no second real-world variant to justify the
     * generalization.
     *
     * @param list<LexicalToken> $words already past any leading "you may"/"may"
     */
    private function tryParsePlayForCost(array $words): ?array
    {
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if (count($words) === 6
            && $canon[0] === 'play' && $canon[1] === 'this' && $canon[2] === 'spell'
            && $canon[3] === 'again' && $canon[4] === 'for' && $words[5]->type === LexicalTokenType::Symbol
        ) {
            return $this->buildPlayForCostResult($words[5]);
        }

        if (count($words) !== 4) {
            return null;
        }
        if ($canon[0] !== 'play' || $canon[1] !== 'me' || $canon[2] !== 'for' || $words[3]->type !== LexicalTokenType::Symbol) {
            return null;
        }

        return $this->buildPlayForCostResult($words[3]);
    }

    private function buildPlayForCostResult(LexicalToken $symbol): array
    {
        $isEnergy = str_starts_with($symbol->raw, ':rb_energy_');
        $cost = [
            'kind' => 'resource',
            'resource' => $isEnergy ? 'energy' : 'power',
            'amount' => $isEnergy ? ($symbol->numericValue ?? 1) : 1,
            'domain' => ($isEnergy || $symbol->canonical === null || $symbol->canonical === 'rune_any')
                ? null
                : (str_starts_with($symbol->canonical, 'rune_') ? substr($symbol->canonical, 5) : null),
        ];

        return [
            'kind' => 'cost_gated',
            'cost' => $cost,
            // 383.3.a — cette forme est celle de « *you may play me for [E]1* » : le « may » est
            // dans la grammaire même du motif (voir `tryParsePlayForCost`), donc `true` en dur
            // plutôt que lu, et jamais un défaut.
            'optional' => true,
            'then' => [
                'kind' => 'action', 'effectId' => 'play', 'amount' => null,
                'target' => TargetNodeFactory::forReference(['role' => 'self']),
                'source' => null, 'fromZone' => null, 'toZone' => null, 'resource' => null, 'domain' => null,
                'attribute' => null, 'attributeB' => null, 'enterExhausted' => null, 'ignoresCost' => null, 'costReduction' => null,
                '_unparsedContext' => [],
            ],
        ];
    }

    /**
     * "This deals 1 Bonus Damage for each card with this name in your trash."
     * (Consuming Curse, ven-010-166, the only corpus card with this shape).
     *
     * Sibling of tryParseDealsAdditionalBonusDamageForEachTime just below, and
     * deliberately a SEPARATE method rather than a generalization of it: the
     * two differ on the part that matters, what is being counted. That one
     * counts EVENTS (how many times this spell has dealt damage), this one
     * counts OBJECTS (how many same-named cards sit in the trash), so they
     * produce EventCountValueNode and CountValueNode respectively. Keeping
     * them apart leaves the working card untouched.
     *
     * The object phrase is matched exactly rather than handed to
     * TargetPhraseParser: "with this name" is not a filter that parser knows,
     * and teaching it a name-identity qualifier off one card would be
     * generalizing from a single example. The filter field itself
     * (sharesNameWithSource) is new; see its schema $comment for the rule
     * grounding (rule 132 Name, rule 103.3.b same-named card).
     *
     * @param list<LexicalToken> $words the full clause, leading "this" included
     * @return array<string, mixed>|null
     */
    private function tryParseDealsBonusDamageForEachNamedCardInTrash(array $words): ?array
    {
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if (($canon[0] ?? null) !== 'this' || ($canon[1] ?? null) !== 'deal' || !ctype_digit($canon[2] ?? '')
            || ($canon[3] ?? null) !== 'bonus' || ($canon[4] ?? null) !== 'damage'
        ) {
            return null;
        }
        if (array_slice($canon, 5) !== ['for', 'each', 'card', 'with', 'this', 'name', 'in', 'your', 'trash']) {
            return null;
        }

        return [
            'kind' => 'modifier', 'layer' => 'arithmetic', 'operation' => 'increase',
            'target' => TargetNodeFactory::forReference(['role' => 'self']),
            'attribute' => 'bonus_damage',
            'amount' => [
                'kind' => 'binary', 'op' => 'multiply',
                'left' => ['kind' => 'constant', 'amount' => (int) $canon[2]],
                'right' => ['kind' => 'count', 'of' => [
                    'bindingId' => null,
                    'determiner' => 'each',
                    'quantity' => null,
                    // No cardTypeIds: "card" is not a CardTypeId, it means any
                    // card at all - the name identity is the whole restriction.
                    'filter' => [
                        'cardTypeIds' => [], 'tags' => [], 'lacksTags' => [],
                        'controller' => null, 'namedConditions' => [], 'lacksNamedConditions' => [],
                        'hasKeywordIds' => [], 'excludes' => null, 'statComparisons' => [],
                        'sharesNameWithSource' => true, 'hasNamedTag' => null,
                    ],
                    'zone' => ['zoneId' => 'trash', 'owner' => ['role' => 'controller']],
                ]],
            ],
            'grantedKeywordId' => null,
            'duration' => ['kind' => 'permanent', 'condition' => null],
        ];
    }

    /**
     * "this deals 1 additional Bonus Damage for each time this spell has
     * dealt damage this turn." (Dancing Grenade, unl-020-219, the only
     * corpus card with this shape) - a ONE-SHOT grant of Bonus Damage (rule
     * 712-715) to a SPECIFIC object, via ModifierEffectNode.attribute=
     * 'bonus_damage' - the SAME mechanism the Ravenborn Tome delayed effect
     * above already uses ("the next spell...deals N Bonus Damage"), just
     * applied directly here instead of to a future object, with a DYNAMIC
     * amount instead of a printed constant: "for each time X has dealt
     * damage this turn" is an EVENT count (EventCountValueNode,
     * eventId='deal_damage'), not an OBJECT count (TargetPhraseParser's
     * usual "for each" territory - checked and ruled out by isLeadingForEach's
     * own docblock in SequenceEffectParser, which anticipated this exact
     * card). The inner "this spell" is the SAME self-reference the caller
     * already stripped as this effect's own subject (Dancing Grenade counts
     * its OWN past deal_damage events, not another object's), so
     * EventCountValueNode.of is hardcoded role='self' rather than
     * re-parsed - 'of' is already documented as "the actor/source of the
     * event" (Needlessly Large Yordle's player-sourced 'held' event,
     * role='controller'); an OBJECT-sourced event like deal_damage uses the
     * exact same field with role='self' instead, no schema widening needed
     * since ReferenceNode.role already includes 'self' generically.
     *
     * @param list<LexicalToken> $words the full clause, leading "this"
     *     included - EffectSubjectParser (the caller's pronoun-subject
     *     stripper) has no notion of bare "this" as a subject (only
     *     "it"/"them"/"they"/"its X"/"their X" - see its own docblock), so
     *     unlike most other branches in this class, this one sees "this"
     *     still attached and strips it itself.
     */
    private function tryParseDealsAdditionalBonusDamageForEachTime(array $words): ?array
    {
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if (($canon[0] ?? null) !== 'this' || ($canon[1] ?? null) !== 'deal' || !ctype_digit($canon[2] ?? '')
            || ($canon[3] ?? null) !== 'additional' || ($canon[4] ?? null) !== 'bonus' || ($canon[5] ?? null) !== 'damage'
        ) {
            return null;
        }
        if (array_slice($canon, 6, 3) !== ['for', 'each', 'time']) {
            return null;
        }
        if (array_slice($canon, 9, 6) !== ['this', 'spell', 'have', 'deal', 'damage', 'this turn'] || isset($canon[15])) {
            return null;
        }

        return [
            'kind' => 'modifier', 'layer' => 'arithmetic', 'operation' => 'increase',
            'target' => TargetNodeFactory::forReference(['role' => 'self']),
            'attribute' => 'bonus_damage',
            'amount' => [
                'kind' => 'binary', 'op' => 'multiply',
                'left' => ['kind' => 'constant', 'amount' => (int) $canon[2]],
                'right' => ['kind' => 'event_count', 'eventId' => 'deal_damage', 'of' => ['role' => 'self'], 'scope' => 'this_turn'],
            ],
            'grantedKeywordId' => null,
            'duration' => ['kind' => 'permanent', 'condition' => null],
        ];
    }

    /**
     * @param list<LexicalToken> $tokens
     */
    /**
     * "the highest/lowest <stat> among <target>" or "the <stat> of <target>" -
     * @param list<LexicalToken> $words
     */
    /**
     * "The next <filter> you play this turn, <effect>." (rule 392, Delayed
     * Passive Ability - Ravenborn Tome is the RULES' OWN canonical example)
     * / "...enters ready" (rule 391.3, Delayed Replacement - Sun Disc). A
     * one-shot effect bound to the FIRST future object matching filter, not
     * TargetPhraseParser's usual job (present objects). Parsed narrowly here
     * rather than through TargetPhraseParser, which has no notion of "next".
     *
     * ALSO handles the bare-plural sibling shape with no "the next" at all -
     * "<Filter>s you play this turn, <effect>." (Confront: "Units you play
     * this turn enter ready.") - applies to EVERY matching future object
     * this turn, not just the first; DelayedEffectNode.quantifier
     * distinguishes the two ('first' vs 'each').
     *
     * @param list<LexicalToken> $tokens
     */
    /**
     * "The next time <subject> would <event>[, this turn], <replacement>
     * instead." (rule 391.3 Delayed Replacement, prevention/substitution
     * sub-shape - Zhonya's Hourglass, Tactical Retreat, Counter Strike,
     * Smite - 4 corpus cards). <subject> can be a filter ("a friendly
     * unit") or a pronoun bound earlier ("it"/"that unit") -
     * TargetPhraseParser already handles both the same way.
     *
     * @param list<LexicalToken> $tokens
     */
    private function parseWouldInsteadEffect(array $tokens): ?array
    {
        $words = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if (array_slice($canon, 0, 3) !== ['the', 'next', 'time']) {
            return null;
        }
        $subjectMatch = $this->targetParser->parse(array_slice($canon, 3));
        if ($subjectMatch === null) {
            return null;
        }
        $pos = 3 + $subjectMatch['consumed'];
        $event = null;
        if (array_slice($canon, $pos, 2) === ['would', 'die']) {
            $event = 'die';
            $pos += 2;
        } elseif (array_slice($canon, $pos, 4) === ['would', 'be', 'deal', 'damage']) {
            $event = 'be_dealt_damage';
            $pos += 4;
        }
        if ($event === null) {
            return null;
        }
        $scope = null;
        if (($canon[$pos] ?? null) === 'this turn') {
            $scope = 'this_turn';
            $pos++;
        }

        $nonPunctSeen = 0;
        $commaTokenIdx = null;
        foreach ($tokens as $ti => $t) {
            if ($t->type === LexicalTokenType::Punctuation) {
                if ($t->raw === ',' && $nonPunctSeen === $pos) {
                    $commaTokenIdx = $ti;
                    break;
                }
                continue;
            }
            $nonPunctSeen++;
        }
        if ($commaTokenIdx === null) {
            return null;
        }
        $replacementTokens = array_slice($tokens, $commaTokenIdx + 1);
        $replacementWords = array_values(array_filter($replacementTokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        if ($replacementWords !== [] && mb_strtolower(end($replacementWords)->canonical ?? end($replacementWords)->raw) === 'instead') {
            $lastWordIdx = null;
            foreach ($replacementTokens as $ti => $t) {
                if ($t === end($replacementWords)) {
                    $lastWordIdx = $ti;
                    break;
                }
            }
            if ($lastWordIdx !== null) {
                $replacementTokens = array_slice($replacementTokens, 0, $lastWordIdx);
            }
        }

        $replacement = $this->parse($replacementTokens);

        return ['kind' => 'would_instead', 'subject' => $subjectMatch['target'], 'event' => $event, 'scope' => $scope, 'condition' => null, 'replacement' => $replacement];
    }

    private function parseDelayedEffect(array $tokens): ?array
    {
        $objectTypeWords = ['unit', 'gear', 'spell', 'rune', 'battlefield', 'legend'];
        $words = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        // "Give the next spell you play this turn [Repeat] equal to its
        // cost." (Temporal Portal, sfd-078-221) - a leading "Give" is
        // stripped here rather than at the "Give <target> <grant>" branch
        // above (which already tried and failed: TargetPhraseParser has no
        // "the next X you play this turn" grammar at all, only this
        // DelayedEffectNode path does). Everything below already builds the
        // exact same shape either way; "Give" is just the imperative framing
        // verb, not a different meaning.
        if (($canon[0] ?? null) === 'give') {
            $words = array_slice($words, 1);
            $canon = array_slice($canon, 1);
            // $tokens (still punctuation-inclusive) is re-sliced too - the
            // token-position mapping loop further down counts non-
            // punctuation tokens against the ORIGINAL $tokens, which must
            // stay in sync with $canon or every position computed below
            // would be off by one for any card with a leading "Give".
            foreach ($tokens as $ti => $t) {
                if ($t->type !== LexicalTokenType::Punctuation) {
                    $tokens = array_slice($tokens, $ti + 1);
                    break;
                }
            }
        }

        // "REDUCE THE COST OF the next unit you play this turn BY [2][A] ..." (Boy Who Shattered Time
        // rad-139-167 / rad-168-167, task-218) - the imperative spelling of Raging Firebrand's "the next
        // spell you play this turn costs [5] LESS" (rule 356.4): the same Delayed Passive Ability
        // (391.4), the verb in front instead of behind. The four leading words are dropped here and
        // the reduction is read at "by" below, through the SAME DynamicCostReductionParser the
        // "costs X less" spelling reaches - one reading for both phrasings.
        $reducesTheCostOf = array_slice($canon, 0, 4) === ['reduce', 'the', 'cost', 'of'];
        if ($reducesTheCostOf) {
            $words = array_slice($words, 4);
            $canon = array_slice($canon, 4);
            $tokens = self::withoutLeadingWords($tokens, 4);
        }

        if (($canon[0] ?? null) === 'when') {
            $whenBoundDies = $this->parseWhenBoundDiesDelayedEffect($tokens, $canon);
            if ($whenBoundDies !== null) {
                return $whenBoundDies;
            }

            $whenBoundWinsCombat = $this->parseWhenBoundWinsCombatDelayedEffect($tokens, $canon);
            if ($whenBoundWinsCombat !== null) {
                return $whenBoundWinsCombat;
            }

            $whenDamage = $this->parseWhenTakesDamageDelayedEffect($tokens, $canon, $objectTypeWords);
            if ($whenDamage !== null) {
                return $whenDamage;
            }

            $whenPlayed = $this->parseWhenPlayedDelayedEffect($tokens, $canon, $objectTypeWords);
            if ($whenPlayed !== null) {
                return $whenPlayed;
            }

            return null;
        }

        // "Friendly units enter ready this turn." (Bushwhack, sfd-004-221,
        // the only corpus card with this exact shape) - the SAME meaning as
        // the bare-plural "Units you play this turn enter ready" branch
        // below (Confront: every friendly object entering the board this
        // turn enters ready instead of its type's usual default, rule
        // 182.1.d), just phrased with "enter ready" directly after the
        // subject and "this turn" trailing at the very end, no "you play"
        // relative clause in the middle at all. "Friendly" canonicalizes to
        // the SAME token as "you" (EffectSubjectParser bails on this exact
        // collision now - see its own docblock - leaving the adjective in
        // place here), so it is matched positionally by canon token 'you'
        // rather than assumed consumed already.
        $friendlyPos = (($canon[0] ?? null) === 'you' && isset($canon[1]) && in_array(rtrim($canon[1], 's'), $objectTypeWords, true)) ? 1 : 0;
        if (
            isset($canon[$friendlyPos]) && in_array(rtrim($canon[$friendlyPos], 's'), $objectTypeWords, true)
            && array_slice($canon, $friendlyPos + 1, 2) === ['entered_board', 'ready']
            && ($canon[$friendlyPos + 3] ?? null) === 'this turn'
            && !isset($canon[$friendlyPos + 4])
        ) {
            $filter = ['cardTypeIds' => [rtrim($canon[$friendlyPos], 's')], 'tags' => [], 'lacksTags' => [], 'controller' => 'friendly',
                'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => null];
            $appliedEffect = [
                'kind' => 'action', 'effectId' => 'ready', 'amount' => null,
                'target' => TargetNodeFactory::forReference(['role' => 'event_param']),
                'source' => null, 'fromZone' => null, 'toZone' => null, 'resource' => null, 'domain' => null,
                'attribute' => null, 'attributeB' => null, 'enterExhausted' => null, 'ignoresCost' => null, 'costReduction' => null,
            ];

            return ['kind' => 'delayed', 'filter' => $filter, 'boundTo' => null, 'scope' => 'this_turn', 'quantifier' => 'each', 'eventId' => 'card_played', 'replacesEvent' => false, 'appliedEffect' => $appliedEffect];
        }

        if (($canon[0] ?? null) === 'the' && ($canon[1] ?? null) === 'next' && ($canon[2] ?? null) === 'time'
            && array_slice($canon, 3, 2) === ['you', 'play']
            && in_array($canon[5] ?? null, ['a', 'an'], true) && isset($canon[6]) && in_array($canon[6], $objectTypeWords, true)
        ) {
            // "the next time you play a unit this turn, ready it and [Buff]
            // it." (Nami, Headstrong unl-052-219, the only corpus card with
            // this surface form) - the SAME DelayedEffectNode meaning as
            // "the next TYPE you play this turn" below, just phrased as "the
            // next TIME you play a TYPE" instead of naming the type right
            // after "next" - pos lands right after the type word, past the
            // "you play" the branch below would otherwise look for
            // separately (harmless: quantifier is already 'first' here, the
            // ONLY condition that check's own elseif would bail on).
            $quantifier = 'first';
            $cardType = $canon[6];
            $pos = 7;
        } elseif (($canon[0] ?? null) === 'the' && ($canon[1] ?? null) === 'next'
            && isset(self::OCCURRENCE_WORDS[$canon[2] ?? '']) && ($canon[3] ?? null) === 'times'
            && array_slice($canon, 4, 2) === ['you', 'play']
            && in_array($canon[6] ?? null, ['a', 'an'], true) && isset($canon[7]) && in_array($canon[7], $objectTypeWords, true)
        ) {
            // "THE NEXT THREE TIMES you play a unit this turn, draw 1." (Fanfare rad-047-167,
            // task-211) - the Nami form above, counted: rule 391.2 frames the trigger in the turn, and
            // the printed number bounds how many times it applies before it is spent. Recorded as
            // `times` (schema 2.180) on the 'first' quantifier - "the next" still means a FUTURE
            // match, only the number of matches it lasts for changes.
            $quantifier = 'first';
            $times = self::OCCURRENCE_WORDS[$canon[2]];
            $cardType = $canon[7];
            $pos = 8;
        } elseif (in_array($canon[0] ?? null, ['the', 'your'], true) && ($canon[1] ?? null) === 'next'
            && isset($canon[2]) && in_array($canon[2], $objectTypeWords, true)
        ) {
            // "your next spell" (unl-216-219) means the same "friendly" +
            // "first future match" as "the next spell" - the filter below
            // already hardcodes controller='friendly' regardless of which
            // word introduced it, so no other change is needed for "your".
            $quantifier = 'first';
            $cardType = $canon[2];
            $pos = 3;
        } elseif (isset($canon[0]) && in_array(rtrim($canon[0], 's'), $objectTypeWords, true)) {
            // "Units you play this turn enter ready." (Confront) - a BARE
            // plural subject, no "the next" at all - applies to EVERY
            // future matching object this turn, not just the first (the
            // rule text simply states the type directly, the SAME bare-
            // plural-implies-"every" reading TargetPhraseParser's own
            // object-type loop already uses for Static subjects like
            // "Units can't move to base").
            $quantifier = 'each';
            $cardType = rtrim($canon[0], 's');
            $pos = 1;
        } else {
            return null;
        }

        if (array_slice($canon, $pos, 2) === ['you', 'play']) {
            $pos += 2;
        } elseif ($quantifier !== 'first') {
            // "you play" is only ever OMITTED alongside "the/your next"
            // (unl-216-219: "give your next spell this turn [Repeat]..." -
            // no relative clause at all); the bare-plural 'each' shape
            // (Confront: "Units you play this turn...") always states it.
            return null;
        }
        if (($canon[$pos] ?? null) !== 'this turn') {
            return null;
        }
        $pos++;

        // No comma required - "The next spell you play this turn DEALS 1
        // Bonus Damage." has none at all. Map the computed word position
        // back to the matching TOKEN position (tokens still have
        // punctuation, words does not).
        $nonPunctSeen = 0;
        $appliedTokenIdx = null;
        foreach ($tokens as $ti => $t) {
            if ($t->type !== LexicalTokenType::Punctuation) {
                if ($nonPunctSeen === $pos) {
                    $appliedTokenIdx = $ti;
                    break;
                }
                $nonPunctSeen++;
            }
        }
        if ($appliedTokenIdx === null) {
            return null;
        }
        $appliedTokens = array_slice($tokens, $appliedTokenIdx);
        $appliedWords = array_values(array_filter($appliedTokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $appliedCanon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $appliedWords);

        $filter = ['cardTypeIds' => [$cardType], 'tags' => [], 'lacksTags' => [], 'controller' => 'friendly',
            'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => null];

        $eventParamRef = ['role' => 'event_param'];
        $appliedEffect = null;
        $grantTail = null;
        $evenFromFacedown = false;
        if ($reducesTheCostOf) {
            // "... BY [2][A] AND GIVE IT "Kill me at end of turn."" (task-218) - the reduction is the
            // symbol run after "by", rebuilt as the "costs X less" body the cost-reduction parser
            // reads; what follows "and give it" is a SECOND delayed instruction on the same object.
            if (($appliedCanon[0] ?? null) !== 'by') {
                return null;
            }
            $giveAt = null;
            foreach ($appliedCanon as $ci => $word) {
                if ($word === 'and' && ($appliedCanon[$ci + 1] ?? null) === 'give' && ($appliedCanon[$ci + 2] ?? null) === 'it') {
                    $giveAt = $ci;
                    break;
                }
            }
            $reductionWords = array_slice($appliedWords, 1, $giveAt === null ? null : $giveAt - 1);
            $grantTail = $giveAt === null ? null : array_slice($appliedWords, $giveAt + 3);
            $appliedWords = [
                new LexicalToken('costs', LexicalTokenType::Word),
                ...$reductionWords,
                new LexicalToken('less', LexicalTokenType::Word),
            ];
            $appliedCanon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $appliedWords);
        } elseif (array_slice($appliedCanon, 0, 3) === ['even', 'from', 'facedown zone']) {
            // "The next unit you play this turn (EVEN FROM FACE DOWN) can be played to any
            // battlefield." (Last Caress rad-154-167, task-218) - the parenthetical says the
            // permission reaches a card played from a Facedown Zone too, whose Location rule
            // 811.1.d.1 otherwise forces. Recorded on the permission (`evenFromFacedown`) rather
            // than dropped: without it the same permission would leave 811.1.d.1 standing.
            $evenFromFacedown = true;
            $appliedWords = array_slice($appliedWords, 3);
            $appliedCanon = array_slice($appliedCanon, 3);
        }

        if ($appliedCanon === ['can', 'be', 'play', 'to', 'any', 'battlefield zone']) {
            // "... can be played to any battlefield." (Last Caress, task-218) - rule 355.2.b: a game
            // effect granting permission to play a unit to a location that is not normally valid,
            // here every Battlefield. A grant_permission on the played card (event_param), read
            // where the unit's Location is chosen.
            $appliedEffect = [
                'kind' => 'modifier', 'layer' => 'ability', 'operation' => 'grant_permission',
                'target' => TargetNodeFactory::forReference($eventParamRef),
                'attribute' => null, 'amount' => null, 'grantedKeywordId' => null,
                'permissionId' => 'play_to_any_battlefield',
                'duration' => ['kind' => 'permanent', 'condition' => null],
            ];
            if ($evenFromFacedown) {
                $appliedEffect['evenFromFacedown'] = true;
            }
        } elseif ($evenFromFacedown) {
            return null;
        } elseif (($appliedCanon[0] ?? null) === 'deal' && ($appliedCanon[2] ?? null) === 'bonus' && ctype_digit($appliedCanon[1] ?? '')) {
            $appliedEffect = [
                'kind' => 'modifier', 'layer' => 'arithmetic', 'operation' => 'increase',
                'target' => TargetNodeFactory::forReference($eventParamRef),
                'attribute' => 'bonus_damage', 'amount' => ['kind' => 'constant', 'amount' => (int) $appliedCanon[1]],
                'grantedKeywordId' => null, 'duration' => ['kind' => 'permanent', 'condition' => null],
            ];
        } elseif (array_slice($appliedCanon, 0, 2) === ['entered_board', 'ready']) {
            $appliedEffect = [
                'kind' => 'action', 'effectId' => 'ready', 'amount' => null,
                'target' => TargetNodeFactory::forReference($eventParamRef),
                'source' => null, 'fromZone' => null, 'toZone' => null, 'resource' => null, 'domain' => null,
                'attribute' => null, 'attributeB' => null, 'enterExhausted' => null, 'ignoresCost' => null, 'costReduction' => null,
            ];
        } elseif (in_array($appliedCanon[0] ?? null, ['cost', 'costs'], true)) {
            $appliedEffect = $this->costReductionParser->parse($appliedWords);
        } else {
            // "ready it and [Buff] it" (Nami, Headstrong unl-052-219, the
            // only corpus card with this "the next time you play a TYPE
            // this turn" surface form) - one or two BARE action verbs
            // ("ready"/"buff", not the "enters ready" replacement shape
            // the branch above handles) applied to the delayed object,
            // joined by "and" when there are two. Delegates each half to
            // ActionEffectParser directly (already resolves a pronoun
            // target like "it" via TargetPhraseParser's own PRONOUNS
            // table, and returns null itself for anything it doesn't
            // recognize as a verb - no separate "is this a known verb"
            // pre-check needed) rather than hand-building every verb
            // combination, then overwrites the resolved target's
            // reference with event_param - the SAME override the
            // 'ready'/"enters ready" branch above already does explicitly.
            $andIndex = null;
            foreach ($appliedWords as $wi => $w) {
                if ($wi > 0 && mb_strtolower($w->canonical ?? $w->raw) === 'and') {
                    $andIndex = $wi;
                    break;
                }
            }
            $firstClause = $andIndex !== null ? array_slice($appliedWords, 0, $andIndex) : $appliedWords;
            $firstAction = $this->actionParser->parse($firstClause);
            if (($firstAction['kind'] ?? null) === 'action' && $firstAction['target'] === null && $andIndex === null) {
                // "…, draw 1." (Fanfare rad-047-167) - an action that names no object at all: it is the
                // CONTROLLER's, never the played card's, so no event_param is pinned on it.
                $appliedEffect = $firstAction;
            } elseif (($firstAction['kind'] ?? null) === 'action') {
                $firstAction['target']['reference'] = $eventParamRef;
                if ($andIndex !== null) {
                    $secondAction = $this->actionParser->parse(array_slice($appliedWords, $andIndex + 1));
                    if (($secondAction['kind'] ?? null) === 'action') {
                        $secondAction['target']['reference'] = $eventParamRef;
                        $appliedEffect = ['kind' => 'sequence', 'steps' => [$firstAction, $secondAction]];
                    }
                } else {
                    $appliedEffect = $firstAction;
                }
            }
        }
        if ($appliedEffect === null) {
            $selfPlaceholder = TargetNodeFactory::forReference($eventParamRef);
            // "When you conquer here, the next unit you play this turn HAS [Accelerate]." (Firelights' Hideout
            // rad-162-167, task-215) - the applied effect is a grant whose subject is the played card, its verb
            // "has" the "have" a Static grant opens on (rule 479.3.b): the grant parser reads what FOLLOWS the
            // verb, as StaticAbilityParser hands it.
            $grants = $this->grantParser->parse(
                ($appliedCanon[0] ?? null) === 'have' ? array_slice($appliedWords, 1) : $appliedWords,
                $selfPlaceholder,
            );
            $appliedEffect = ($grants[0]['kind'] ?? null) !== 'unresolved' ? ($grants[0] ?? null) : null;
        }
        if ($appliedEffect === null) {
            return null;
        }

        $delayed = ['kind' => 'delayed', 'filter' => $filter, 'boundTo' => null, 'scope' => 'this_turn', 'quantifier' => $quantifier, 'eventId' => 'card_played', 'replacesEvent' => false, 'appliedEffect' => $appliedEffect];

        // Optional-key discipline of ActionEffectNode.replacesPrevious: only "the next N times" carries
        // it, so every other delayed node stays byte for byte unchanged.
        if (isset($times)) {
            $delayed['times'] = $times;
        }

        if ($grantTail === null) {
            return $delayed;
        }

        // "... and give it "Kill me at end of turn."" (Boy Who Shattered Time, task-218) - rule 391.2:
        // the object exists only once it is played, so the grant is itself delayed - a Delayed
        // Triggered Ability on the SAME "the next unit you play this turn" (quantifier first), whose
        // effect gives the played card (event_param) the quoted triggered ability (479.3.a).
        $granted = $this->tryParseGrantedEndOfTurnAbility($grantTail);
        if ($granted === null) {
            return null;
        }

        return ['kind' => 'sequence', 'steps' => [$delayed, [
            'kind' => 'delayed', 'filter' => $filter, 'boundTo' => null, 'scope' => 'this_turn', 'quantifier' => 'first',
            'eventId' => 'card_played', 'replacesEvent' => false,
            'appliedEffect' => [
                'kind' => 'modifier', 'layer' => 'ability', 'operation' => 'grant_ability',
                'target' => TargetNodeFactory::forReference($eventParamRef),
                'attribute' => null, 'amount' => null, 'grantedKeywordId' => null,
                'grantedAbility' => $granted, 'grantedAbilityPool' => null,
                'duration' => ['kind' => 'permanent', 'condition' => null],
            ],
        ]]];
    }

    /**
     * "Kill me at end of turn." - a quoted granted ability whose trigger TRAILS its effect (task-218,
     * Boy Who Shattered Time). Rule 317.1 makes "at (the) end of turn" the start of the Ending Step,
     * the event PhaseTriggerParser maps the leading "At the end of each player's turn" to; with no
     * owner named it is EVERY turn's, hence `each_player`. The quote marks carry no token, so the
     * phrase is recognised by its sentence-final position, as SequenceEffectParser's trailer is.
     *
     * @param list<LexicalToken> $words non-punctuation tokens of the quoted text
     *
     * @return array<string, mixed>|null a TriggeredAbilityNode, or null if this is not that shape
     */
    private function tryParseGrantedEndOfTurnAbility(array $words): ?array
    {
        $count = count($words);
        if ($count < 3 || $words[$count - 2]->type !== LexicalTokenType::Duration
            || $words[$count - 2]->canonical !== 'at the end of'
            || mb_strtolower($words[$count - 1]->raw) !== 'turn'
        ) {
            return null;
        }

        $effect = $this->actionParser->parse(array_slice($words, 0, $count - 2));
        if (($effect['kind'] ?? null) !== 'action') {
            return null;
        }

        return [
            'kind' => 'triggered',
            'permissiveKeywordIds' => [],
            'trigger' => [
                'events' => ['ending_step_started'],
                'logic' => null,
                'reference' => ['role' => 'each_player'],
                'subject' => TriggerSubject::any(),
                'filters' => [],
            ],
            'condition' => null,
            'effect' => $effect,
        ];
    }

    /**
     * The token list without its first N words (punctuation before them dropped with them).
     *
     * @param array<int, LexicalToken> $tokens
     *
     * @return list<LexicalToken>
     */
    private static function withoutLeadingWords(array $tokens, int $count): array
    {
        $seen = 0;
        foreach ($tokens as $ti => $t) {
            if ($t->type === LexicalTokenType::Punctuation) {
                continue;
            }
            if ($seen === $count) {
                return array_slice($tokens, $ti);
            }
            $seen++;
        }

        return [];
    }

    /**
     * "When any unit takes damage this turn, kill it." (Imperial Decree,
     * the only corpus card with this shape) - a Delayed Passive Ability
     * (rule 391.4/392) watching a DAMAGE event rather than the PLAY event
     * every other DelayedEffectNode above watches, hence needing an explicit
     * eventId (see the schema $comment on DelayedEffectNode.eventId) instead
     * of the implicit "card_played" the "the next X you play"/bare-plural
     * shapes above always mean. "any unit" carries no controller
     * restriction at all - distinct from the bare-plural-implies-'friendly'
     * default the sibling branches above use for "Units you play...", since
     * here the card says "any" explicitly, not just a bare plural.
     *
     * @param list<LexicalToken> $tokens the full clause, punctuation included
     * @param list<string> $canon canonical words only, no punctuation
     * @param list<string> $objectTypeWords
     */
    /**
     * "Deal 3 to an enemy unit. When IT dies this turn, play a Gold gear
     * token exhausted." (Deadly Flourish, unl-073-219, the only corpus card
     * with this shape) - unlike the sibling branches below (which watch a
     * FILTERED CATEGORY of future objects, since none exists yet at
     * resolution time - "the next spell you play this turn"), "it" here
     * refers to the SAME object already targeted by an earlier step in this
     * same effect (the unit just dealt damage), not a category - a filter
     * would be semantically wrong (would also fire on an unrelated enemy
     * unit dying this turn, which the card's own "it" rules out). New
     * DelayedEffectNode.boundTo (schema 2.101) instead of 'filter', set to
     * a dangling target_binding reference - SequenceEffectParser's own
     * antecedent-binding post-processing pass (fillDanglingTargetBindings)
     * already walks the WHOLE built tree recursively looking for exactly
     * this shape, so no new wiring is needed there; it fills this reference
     * in the same pass that already resolves "it"/"its" elsewhere. Checked
     * before parseWhenTakesDamageDelayedEffect/parseWhenPlayedDelayedEffect
     * so "it"/"that" as the bare pronoun subject (not a filtered type word)
     * doesn't fall through to those and fail there instead. Narrowed to
     * "dies" only (die -> permanent_killed) - the sole event evidenced for
     * this bound-pronoun shape.
     *
     * @param list<LexicalToken> $tokens the full clause, punctuation included
     * @param list<string> $canon canonical words only, no punctuation
     */
    private function parseWhenBoundDiesDelayedEffect(array $tokens, array $canon): ?array
    {
        if (!in_array($canon[1] ?? null, ['it', 'that'], true)
            || ($canon[2] ?? null) !== 'die' || ($canon[3] ?? null) !== 'this turn'
        ) {
            return null;
        }

        $afterPos = 4;
        $nonPunctSeen = 0;
        $appliedTokenIdx = null;
        foreach ($tokens as $ti => $t) {
            if ($t->type !== LexicalTokenType::Punctuation) {
                if ($nonPunctSeen === $afterPos) {
                    $appliedTokenIdx = $ti;
                    break;
                }
                $nonPunctSeen++;
            }
        }
        if ($appliedTokenIdx === null) {
            return null;
        }
        $appliedTokens = array_slice($tokens, $appliedTokenIdx);
        while (($appliedTokens[0]->type ?? null) === LexicalTokenType::Punctuation) {
            array_shift($appliedTokens);
        }

        $appliedEffect = $this->actionParser->parse($appliedTokens);
        if ($appliedEffect === null) {
            return null;
        }

        return [
            'kind' => 'delayed', 'filter' => null,
            'boundTo' => ['role' => 'target_binding', 'targetBindingId' => null],
            'scope' => 'this_turn', 'quantifier' => 'first', 'eventId' => 'permanent_killed',
            'replacesEvent' => false,
            'appliedEffect' => $appliedEffect,
        ];
    }

    /**
     * "When it wins a combat this turn, gain 2 XP." - the second sentence of
     * Grim Resolve (unl-095-219), the sole corpus card with this shape. Exact
     * sibling of parseWhenBoundDiesDelayedEffect above: a bare-pronoun subject
     * ("it") referring to an object ALREADY bound by an earlier step in the
     * same effect (here the "Give a friendly unit +3 Might this turn" modifier
     * one sentence earlier), so DelayedEffectNode.boundTo carries a dangling
     * target_binding that SequenceEffectParser's antecedent-binding pass fills
     * - not a 'filter' (which would also fire on some unrelated friendly unit
     * winning combat). Event is combat_won (rule 462's Combat resolution; the
     * enum already carried it, only this grammatical entry point was missing).
     * "gain 2 XP" builds an action with target === null, the CONSISTENT corpus
     * convention for gain_xp (15+ cards: unl-092/127/129/... all have target
     * null): XP is a PLAYER resource (rule 729/730.1 - "increase the value of
     * XP marked on the Player gaining it"), never a unit's (rule 731: XP can't
     * be targeted/put on an object), so null here reads as "the controller
     * gains", exactly the Hunt shorthand of rule 823.1.c.1 ("my controller
     * gains X XP"). It is NOT rewritten to point at the winning unit - that
     * would be a rule-731 violation, and unlike parseWhenTakesDamage's "kill
     * it" (a real object target), "gain XP" has no object to bind.
     *
     * @param list<LexicalToken> $tokens the full clause, punctuation included
     * @param list<string> $canon canonical words only, no punctuation
     */
    private function parseWhenBoundWinsCombatDelayedEffect(array $tokens, array $canon): ?array
    {
        if (!in_array($canon[1] ?? null, ['it', 'that'], true)
            || ($canon[2] ?? null) !== 'wins' || ($canon[3] ?? null) !== 'a'
            || ($canon[4] ?? null) !== 'combat' || ($canon[5] ?? null) !== 'this turn'
        ) {
            return null;
        }

        $afterPos = 6;
        $nonPunctSeen = 0;
        $appliedTokenIdx = null;
        foreach ($tokens as $ti => $t) {
            if ($t->type !== LexicalTokenType::Punctuation) {
                if ($nonPunctSeen === $afterPos) {
                    $appliedTokenIdx = $ti;
                    break;
                }
                $nonPunctSeen++;
            }
        }
        if ($appliedTokenIdx === null) {
            return null;
        }
        $appliedTokens = array_slice($tokens, $appliedTokenIdx);
        while (($appliedTokens[0]->type ?? null) === LexicalTokenType::Punctuation) {
            array_shift($appliedTokens);
        }

        $appliedEffect = $this->actionParser->parse($appliedTokens);
        if ($appliedEffect === null) {
            return null;
        }

        return [
            'kind' => 'delayed', 'filter' => null,
            'boundTo' => ['role' => 'target_binding', 'targetBindingId' => null],
            'scope' => 'this_turn', 'quantifier' => 'first', 'eventId' => 'combat_won',
            'replacesEvent' => false,
            'appliedEffect' => $appliedEffect,
        ];
    }

    private function parseWhenTakesDamageDelayedEffect(array $tokens, array $canon, array $objectTypeWords): ?array
    {
        $verbPos = null;
        for ($i = 1, $n = count($canon); $i < $n - 1; $i++) {
            if ($canon[$i] === 'takes' && ($canon[$i + 1] ?? null) === 'damage' && ($canon[$i + 2] ?? null) === 'this turn') {
                $verbPos = $i;
                break;
            }
        }
        if ($verbPos === null) {
            return null;
        }

        $subjectCanon = array_slice($canon, 1, $verbPos - 1);
        $subjPos = 0;
        if (in_array($subjectCanon[0] ?? null, ['any', 'a', 'each', 'every'], true)) {
            $subjPos = 1;
        }
        $controller = null;
        if (($subjectCanon[$subjPos] ?? null) === 'friendly') {
            $controller = 'friendly';
            $subjPos++;
        } elseif (($subjectCanon[$subjPos] ?? null) === 'enemy') {
            $controller = 'enemy';
            $subjPos++;
        }
        $typeWord = $subjectCanon[$subjPos] ?? null;
        if ($typeWord === null || !in_array(rtrim($typeWord, 's'), $objectTypeWords, true) || isset($subjectCanon[$subjPos + 1])) {
            return null;
        }

        $filter = ['cardTypeIds' => [rtrim($typeWord, 's')], 'tags' => [], 'lacksTags' => [], 'controller' => $controller,
            'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => null];

        // Map the word position right after "this turn" back to the
        // matching TOKEN position, same technique as the sibling branches
        // above - what follows (past an optional comma) is the applied
        // effect clause.
        $afterPos = $verbPos + 3;
        $nonPunctSeen = 0;
        $appliedTokenIdx = null;
        foreach ($tokens as $ti => $t) {
            if ($t->type !== LexicalTokenType::Punctuation) {
                if ($nonPunctSeen === $afterPos) {
                    $appliedTokenIdx = $ti;
                    break;
                }
                $nonPunctSeen++;
            }
        }
        if ($appliedTokenIdx === null) {
            return null;
        }
        $appliedTokens = array_slice($tokens, $appliedTokenIdx);
        while (($appliedTokens[0]->type ?? null) === LexicalTokenType::Punctuation) {
            array_shift($appliedTokens);
        }

        $appliedEffect = $this->actionParser->parse($appliedTokens);
        if ($appliedEffect === null) {
            return null;
        }
        // "kill IT" - the pronoun resolves to a dangling target_binding (no
        // earlier Choose binding exists to fill it from, since this is the
        // ability's only sentence); here "it" means the object that fired
        // this delayed trigger, i.e. event_param, the same convention the
        // "enter ready" appliedEffect above uses directly.
        //
        // Named since task-157: EventDictionary's `deal_damage` declares exactly one object
        // parameter, `target` (the unit that takes the damage), so "it" is that parameter - the
        // same explicit name every other event-object pronoun carries (`card`, `unit`, `object`).
        if (
            ($appliedEffect['target']['reference']['role'] ?? null) === 'target_binding'
            && ($appliedEffect['target']['reference']['targetBindingId'] ?? null) === null
        ) {
            $appliedEffect['target']['reference'] = ['role' => 'event_param', 'eventParam' => 'target'];
        }

        return ['kind' => 'delayed', 'filter' => $filter, 'boundTo' => null, 'scope' => 'this_turn', 'quantifier' => 'each', 'eventId' => 'deal_damage', 'replacesEvent' => false, 'appliedEffect' => $appliedEffect];
    }

    /**
     * "When a friendly unit is played this turn, buff it." (Rally the
     * Troops, sfd-166-221, the only corpus card with this shape) - the
     * "When <subject> is played this turn, <effect>" phrasing of the SAME
     * card_played Delayed Passive Ability the "Units you play this turn
     * enter ready" (bare-plural) and "the next X you play this turn"
     * branches above already build, just with an explicit leading "When"
     * and "is played" instead of a relative "you play" clause - a
     * DIFFERENT surface grammar for the identical underlying concept,
     * mirroring how parseWhenTakesDamageDelayedEffect sits alongside those
     * same branches for a different EVENT instead. "friendly" canonicalizes
     * to the SAME 'you' Player token as everywhere else (verified against
     * the real tokenizer, not assumed) - checked positionally rather than
     * against the literal string 'friendly' for that reason.
     *
     * @param list<LexicalToken> $tokens the full clause, punctuation included
     * @param list<string> $canon canonical words only, no punctuation
     * @param list<string> $objectTypeWords
     */
    private function parseWhenPlayedDelayedEffect(array $tokens, array $canon, array $objectTypeWords): ?array
    {
        $verbPos = null;
        for ($i = 1, $n = count($canon); $i < $n - 1; $i++) {
            if ($canon[$i] === 'is' && ($canon[$i + 1] ?? null) === 'play' && ($canon[$i + 2] ?? null) === 'this turn') {
                $verbPos = $i;
                break;
            }
        }
        if ($verbPos === null) {
            return null;
        }

        $subjectCanon = array_slice($canon, 1, $verbPos - 1);
        $subjPos = 0;
        if (in_array($subjectCanon[0] ?? null, ['any', 'a', 'each', 'every'], true)) {
            $subjPos = 1;
        }
        $controller = null;
        if (($subjectCanon[$subjPos] ?? null) === 'you') {
            $controller = 'friendly';
            $subjPos++;
        } elseif (($subjectCanon[$subjPos] ?? null) === 'opponent') {
            $controller = 'enemy';
            $subjPos++;
        }
        $typeWord = $subjectCanon[$subjPos] ?? null;
        if ($typeWord === null || !in_array(rtrim($typeWord, 's'), $objectTypeWords, true) || isset($subjectCanon[$subjPos + 1])) {
            return null;
        }

        $filter = ['cardTypeIds' => [rtrim($typeWord, 's')], 'tags' => [], 'lacksTags' => [], 'controller' => $controller,
            'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => null];

        $afterPos = $verbPos + 3;
        $nonPunctSeen = 0;
        $appliedTokenIdx = null;
        foreach ($tokens as $ti => $t) {
            if ($t->type !== LexicalTokenType::Punctuation) {
                if ($nonPunctSeen === $afterPos) {
                    $appliedTokenIdx = $ti;
                    break;
                }
                $nonPunctSeen++;
            }
        }
        if ($appliedTokenIdx === null) {
            return null;
        }
        $appliedTokens = array_slice($tokens, $appliedTokenIdx);
        while (($appliedTokens[0]->type ?? null) === LexicalTokenType::Punctuation) {
            array_shift($appliedTokens);
        }

        $appliedEffect = $this->actionParser->parse($appliedTokens);
        if ($appliedEffect === null) {
            return null;
        }
        // "buff IT" - same dangling-pronoun-resolves-to-event_param
        // convention as parseWhenTakesDamageDelayedEffect's own "kill it".
        if (
            ($appliedEffect['target']['reference']['role'] ?? null) === 'target_binding'
            && ($appliedEffect['target']['reference']['targetBindingId'] ?? null) === null
        ) {
            $appliedEffect['target']['reference'] = ['role' => 'event_param'];
        }

        return ['kind' => 'delayed', 'filter' => $filter, 'boundTo' => null, 'scope' => 'this_turn', 'quantifier' => 'each', 'eventId' => 'card_played', 'replacesEvent' => false, 'appliedEffect' => $appliedEffect];
    }

    /**
     * "you may HAVE MY BASE MIGHT BECOME EQUAL TO THAT CARD'S ENERGY COST this turn" (Piltovan Guidebot
     * rad-057-167, task-211) / "you may HAVE ANOTHER UNIT'S BASE MIGHT BECOME 4 this turn" (Lulu,
     * Whimsical rad-110-167) - the causative form of Dragon Form's "Its base Might becomes 5 this turn".
     *
     * Rule 479.2.a puts the ASSIGNMENT of Might in the trait layer ("A unit's Might becomes 4 this
     * turn"), and 479.2.b recognises that layer by "become(s)": the node is the `set_trait` Dragon Form
     * already writes, read for X - any possessor ("my", "its", or a target phrase in the genitive) and
     * either a printed number or an "equal to" amount. "Base" carries no field, for the reason the Dragon
     * Form branch gives: a trait-layer assignment IS the base every arithmetic modifier applies on top of.
     * The leading "you may" is the caller's (rule 383.3.a.3 decides it on resolution).
     *
     * @param list<string>       $canon
     * @param list<LexicalToken> $words
     *
     * @return array<string, mixed>|null
     */
    private function tryParseHaveBaseMightBecome(array $canon, array $words): ?array
    {
        $base = array_search('base', $canon, true);

        if (($canon[0] ?? null) !== 'have' || !is_int($base) || $base < 2
            || array_slice($canon, $base + 1, 2) !== ['might', 'become']
        ) {
            return null;
        }

        $target = $this->possessorTarget(array_slice($canon, 1, $base - 1));
        $rest = array_slice($canon, $base + 3);
        $duration = ['kind' => 'permanent', 'condition' => null];

        if (end($rest) === 'this turn') {
            $duration = ['kind' => 'this_turn', 'condition' => null];
            array_pop($rest);
        }

        $amount = count($rest) === 1 && ($words[$base + 3] ?? null)?->type === LexicalTokenType::Number
            ? ['kind' => 'constant', 'amount' => (int) $words[$base + 3]->raw]
            : $this->possessedStatAmount($rest);

        if ($target === null || $amount === null) {
            return null;
        }

        return [
            'kind' => 'modifier',
            'layer' => 'trait',
            'operation' => 'set_trait',
            'target' => $target,
            'attribute' => 'might',
            'amount' => $amount,
            'grantedKeywordId' => null,
            'grantedAbility' => null,
            'copySource' => null,
            'permissionId' => null,
            'duration' => $duration,
        ];
    }

    /**
     * "becomes a unit gear with Might equal to its Energy cost until you choose another gear with me" (Lady of
     * Clockwork rad-145-167 / rad-171-167, task-220) - the pronoun subject ("It") already stripped by the caller, which
     * fills the placeholder target the way it does for "becomes a copy of".
     *
     * Rule 479.2.a lists Type and Base Might among the traits the Trait-Altering layer grants, removes or replaces,
     * and 479.2.b recognises that layer by "become(s)": the node is the `set_trait` Dragon Form writes, posing TWO
     * traits - the card types it names (`cardTypeIds`, 148: a "Unit Gear" is both) and the Base Might, an "equal to"
     * amount the possessor reads (206: a card's PRINTED cost). Its duration ends on a fact of the source and not of
     * game time: "until you choose another gear with me" is `until_source_chooses_again`.
     *
     * Read for X: any card types the lexicon classifies as Objects, either duration ("until you choose another
     * <type> with me", or none at all = permanent); anything else returns null and stays unresolved.
     *
     * @param list<LexicalToken> $words
     *
     * @return array<string, mixed>|null
     */
    private function tryParseBecomesType(array $words): ?array
    {
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        if (($canon[0] ?? null) !== 'become' || !in_array($canon[1] ?? null, ['a', 'an'], true)) {
            return null;
        }

        $types = [];
        $at = 2;
        while (($words[$at] ?? null)?->type === LexicalTokenType::Object && in_array($canon[$at], self::BECOMABLE_TYPES, true)) {
            $types[] = $canon[$at];
            ++$at;
        }

        $until = array_search('until', $canon, true);
        $end = is_int($until) ? $until : count($canon);

        if ($types === [] || array_slice($canon, $at, 2) !== ['with', 'might']) {
            return null;
        }

        $amount = $this->possessedStatAmount(array_slice($canon, $at + 2, $end - $at - 2));
        $duration = $this->sourceChoosesAgainDuration(is_int($until) ? array_slice($canon, $until) : []);

        if ($amount === null || $duration === null) {
            return null;
        }

        return [
            'kind' => 'modifier',
            'layer' => 'trait',
            'operation' => 'set_trait',
            'target' => TargetNodeFactory::forReference(['role' => 'self']),
            'attribute' => 'might',
            'amount' => $amount,
            'grantedKeywordId' => null,
            'grantedAbility' => null,
            'copySource' => null,
            'permissionId' => null,
            'cardTypeIds' => $types,
            'duration' => $duration,
        ];
    }

    /** The card types a "becomes a <type>" may pose (148, 143) - the permanents' classifications. */
    private const BECOMABLE_TYPES = ['unit', 'gear'];

    /**
     * "until you choose another <type> with me" - the window ends when the SOURCE ("with me") makes the same choice
     * again; no clause at all is the permanent window. Anything else is not this duration.
     *
     * @param list<string> $canon
     *
     * @return array{kind: string, condition: null}|null
     */
    private function sourceChoosesAgainDuration(array $canon): ?array
    {
        if ($canon === []) {
            return ['kind' => 'permanent', 'condition' => null];
        }

        $shape = array_slice($canon, 0, 4) === ['until', 'you', 'chosen', 'another'] && array_slice($canon, -2) === ['with', 'me']
            && count($canon) === 7 && in_array($canon[4], self::BECOMABLE_TYPES, true);

        return $shape ? ['kind' => 'until_source_chooses_again', 'condition' => null] : null;
    }

    /**
     * The object a genitive names: "my" is the source (359.3.f.1), "its"/"their"/"that <noun>'s" an
     * object named earlier and left dangling for the antecedent pass, anything else a target phrase
     * whose last word carries the "'s".
     *
     * @param list<string> $possessor
     *
     * @return array<string, mixed>|null
     */
    private function possessorTarget(array $possessor): ?array
    {
        if ($possessor === ['my']) {
            return TargetNodeFactory::forReference(['role' => 'self']);
        }

        if (in_array($possessor, [['its'], ['their']], true) || (count($possessor) === 2 && $possessor[0] === 'that')) {
            return TargetNodeFactory::forReference(['role' => 'target_binding', 'targetBindingId' => null]);
        }

        if ($possessor === []) {
            return null;
        }

        $last = count($possessor) - 1;
        $possessor[$last] = preg_replace("/(?:'s|’s)$/u", '', $possessor[$last]) ?? $possessor[$last];
        $match = $this->targetParser->parse($possessor);

        return $match !== null && $match['consumed'] === count($possessor) ? $match['target'] : null;
    }

    /**
     * "equal to <POSSESSOR> Might|Energy cost|Power cost" - a StatRefValueNode on the object the
     * genitive names (`possessorTarget()`); "Energy cost" is folded onto `energy_cost` (rule 206: the
     * PRINTED cost).
     *
     * @param list<string> $canon
     *
     * @return array<string, mixed>|null
     */
    private function possessedStatAmount(array $canon): ?array
    {
        if (array_slice($canon, 0, 2) !== ['equal', 'to'] || count($canon) < 4) {
            return null;
        }

        $phrase = array_slice($canon, 2);
        $stat = 'might';

        if (in_array($phrase[count($phrase) - 2] ?? null, ['energy', 'power'], true) && end($phrase) === 'cost') {
            $stat = $phrase[count($phrase) - 2] . '_cost';
            $phrase = array_slice($phrase, 0, -2);
        } elseif (end($phrase) === 'might') {
            $phrase = array_slice($phrase, 0, -1);
        } else {
            return null;
        }

        $of = $this->possessorTarget($phrase);

        return $of === null ? null : ['kind' => 'stat_ref', 'stat' => $stat, 'of' => $of, 'aggregation' => null];
    }

    /** "the next THREE times" — the occurrences a counted delayed ability lasts for (391.2). */
    private const OCCURRENCE_WORDS = ['two' => 2, 'three' => 3, 'four' => 4, 'five' => 5];

    private function parseStatRefValue(array $words): ?array
    {
        return $this->statRefValueParser->parse($words);
    }

    /**
     * "give +[Might] equal to its Might to another friendly unit this turn"
     * (Deathgrip sfd-163-221) - see the call site's own docblock for why
     * "its" is wired to a REAL bindingId here rather than left dangling
     * (targetBindingId: null) the way an unresolved general pronoun would
     * be elsewhere. Narrow, literal walk rather than a reuse of the ordinary
     * "give <target> <grant>" path (EffectWrapperParser's own "give"
     * branch): the grant clause comes BEFORE its target here, the reverse
     * of every other "give" sentence in the corpus.
     *
     * @param array $killTarget the kill cost's own TargetNode-shaped array
     * @param list<LexicalToken> $afterTokens tokens starting at "give"
     * @return array{killTarget: array, effect: array}|null
     */
    private function tryParseKillToGiveEqualToItsStat(array $killTarget, array $afterTokens): ?array
    {
        $words = array_values(array_filter($afterTokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        if (($words[0] ?? null) === null || mb_strtolower($words[0]->canonical ?? $words[0]->raw) !== 'give') {
            return null;
        }
        if (!isset($words[1]) || $words[1]->type !== LexicalTokenType::Symbol || $words[1]->canonical === null) {
            return null;
        }
        $stat = $words[1]->canonical;
        if (($words[2] ?? null) === null || mb_strtolower($words[2]->canonical ?? $words[2]->raw) !== 'equal'
            || ($words[3] ?? null) === null || mb_strtolower($words[3]->raw) !== 'to'
            || ($words[4] ?? null) === null || mb_strtolower($words[4]->raw) !== 'its'
            || !isset($words[5]) || mb_strtolower($words[5]->canonical ?? $words[5]->raw) !== $stat
            || ($words[6] ?? null) === null || mb_strtolower($words[6]->raw) !== 'to'
        ) {
            return null;
        }

        $targetWords = array_slice($words, 7);
        $targetCanon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $targetWords);
        $targetMatch = $this->targetParser->parse($targetCanon);
        if ($targetMatch === null) {
            return null;
        }
        $trailing = array_slice($targetWords, $targetMatch['consumed']);
        if (count($trailing) > 1 || (count($trailing) === 1 && $trailing[0]->type !== LexicalTokenType::Duration)) {
            return null;
        }
        $duration = count($trailing) === 1
            ? ['kind' => 'this_turn', 'condition' => null]
            : ['kind' => 'permanent', 'condition' => null];

        $bindingId = $killTarget['bindingId'] ?? 'killed_unit';
        $killTarget['bindingId'] = $bindingId;
        $ofKilledUnit = TargetNodeFactory::forReference(['role' => 'target_binding', 'targetBindingId' => $bindingId]);

        // 355.16 (task-169) - "Kill a friendly unit to give +[M] equal to its Might to ANOTHER
        // friendly unit" (Deathgrip): "another" is relative to the unit this same sentence kills,
        // not to the spell's source - a spell has no source on the Board (740.1.a), and the
        // TargetPhraseParser's default 'self' would exclude nothing. The relation is the one
        // Dragon's Rage already writes: target_binding to the earlier object.
        $target = $targetMatch['target'];
        if (($target['filter']['excludes'] ?? null) === ['role' => 'self']) {
            $target['filter']['excludes'] = ['role' => 'target_binding', 'targetBindingId' => $bindingId];
        }

        $effect = [
            'kind' => 'modifier', 'layer' => 'arithmetic', 'operation' => 'increase',
            'target' => $target, 'attribute' => $stat,
            'amount' => ['kind' => 'stat_ref', 'stat' => $stat, 'of' => $ofKilledUnit, 'aggregation' => null],
            'grantedKeywordId' => null,
            'duration' => $duration,
        ];

        return ['killTarget' => $killTarget, 'effect' => $effect];
    }

    /**
     * Parses a quoted "When <trigger>, <effect>." granted ability (see the
     * "SUBJECT has ..." branch at the top of parse()) into a
     * TriggeredAbilityNode, reusing TriggerClauseParser + this same class's
     * own parse() for the effect - the SAME two building blocks
     * AstAssembler uses to build a top-level Triggered ability, just
     * without AstAssembler's own bindingId-assignment/markMoveOriginLocationWord
     * steps (not needed here: the granted ability's trigger subject is
     * always the fixed role "I"/self in the one corpus example, never a
     * filtered object that would need a binding for the effect to refer
     * back to).
     *
     * @param list<LexicalToken> $tokens tokens after the stripped "have",
     *     with punctuation intact (quote marks carry no token at all - the
     *     Lexer drops them silently, same as every other stray punctuation)
     */
    /**
     * "give it \"<cost>: <effect>\"" - an Activated ability granted to another object.
     *
     * The quote marks carry no token (the Lexer drops them like other stray punctuation), so
     * what identifies the granted text is the COLON, exactly as it does for the static
     * spelling in StaticAbilityParser. The node built here is that method's, field for field.
     *
     * The granted effect goes through ActionEffectParser rather than the sequence parser -
     * this class cannot depend on the latter without a cycle - so a granted ability whose
     * effect is more than one action is refused rather than half-read.
     *
     * @param list<LexicalToken> $tokens everything after the leading "give"
     *
     * @return array<string, mixed>|null a ModifierEffectNode, or null if this is not that shape
     */
    private function tryParseGrantedActivatedAbility(array $tokens): ?array
    {
        $colonAt = null;
        $symbolAt = null;
        foreach ($tokens as $index => $token) {
            if ($token->type === LexicalTokenType::Punctuation && $token->raw === ':') {
                $colonAt = $index;
                break;
            }
            if ($symbolAt === null && $token->type === LexicalTokenType::Symbol) {
                $symbolAt = $index;
            }
        }
        if ($colonAt === null || $symbolAt === null || $symbolAt === 0) {
            return null;
        }

        $targetWords = array_map(
            static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw),
            array_values(array_filter(
                array_slice($tokens, 0, $symbolAt),
                static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
            )),
        );
        $targetMatch = $this->targetParser->parse($targetWords);
        if ($targetMatch === null || $targetMatch['consumed'] !== count($targetWords)) {
            return null;
        }

        $costs = $this->costParser->parse(array_slice($tokens, $symbolAt, $colonAt - $symbolAt));
        if ($costs === [] || ($costs[0]['kind'] ?? null) === 'unresolved') {
            return null;
        }

        $effect = $this->actionParser->parse(array_slice($tokens, $colonAt + 1));
        if (($effect['kind'] ?? null) !== 'action') {
            return null;
        }

        return [
            'kind' => 'modifier',
            'layer' => 'ability',
            'operation' => 'grant_ability',
            'target' => $targetMatch['target'],
            'attribute' => null,
            'amount' => null,
            'grantedKeywordId' => null,
            'grantedAbility' => [
                'kind' => 'activated',
                'costs' => $costs,
                'costModifiers' => [],
                'permissiveKeywordIds' => [],
                'effect' => $effect,
            ],
            'grantedAbilityPool' => null,
            'duration' => ['kind' => 'permanent', 'condition' => null],
        ];
    }

    private function tryParseGrantedTriggeredAbility(array $tokens): ?array
    {
        $nonPunct = array_values(array_filter($tokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        if ($nonPunct === [] || mb_strtolower($nonPunct[0]->canonical ?? $nonPunct[0]->raw) !== 'when') {
            return null;
        }

        // parseInline(), not parse(): by the time this sentence reaches
        // EffectWrapperParser it may already have had ALL its punctuation
        // stripped by SequenceEffectParser's pronoun-subject caller (see
        // TriggerClauseParser::parseInline's own docblock) - there is no
        // comma left to split on, so the comma-based parse() would silently
        // return an empty remainder instead of the granted ability's
        // effect clause.
        $result = $this->triggerParser->parseInline($nonPunct);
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
            'effect' => $this->parse($result['remainderTokens']),
        ];
    }

    /**
     * <a id="un-groupe-nest-pas-un-cout"></a>
     * (task-210) - does every component of a parsed cost act on a whole
     * group ("all your runes", determiner 'each') rather than on an object it designates?
     *
     * @param list<array<string, mixed>> $costResult
     */
    private function costActsOnAWholeGroup(array $costResult): bool
    {
        foreach ($costResult as $component) {
            if (($component['target']['determiner'] ?? null) !== 'each' || ($component['target']['reference'] ?? null) !== null) {
                return false;
            }
        }

        return $costResult !== [];
    }
}
