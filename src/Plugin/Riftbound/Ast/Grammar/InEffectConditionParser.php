<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Diagnostics\AstDiscardJournal;
use App\Plugin\Riftbound\Ast\Lexing\LexicalToken;
use App\Plugin\Riftbound\Ast\Lexing\LexicalTokenType;

/**
 * Parses an embedded "if <condition>" clause WITHIN an effect sentence (as
 * opposed to a trigger clause's own leading condition, or the ability-level
 * "While/As <condition>," handled by StaticAbilityParser) into a ConditionNode.
 * Confirmed as the largest sub-pattern in "unrecognized leaf effect": 59 of
 * 178 distinct remaining sentences start with "if".
 *
 * Four sub-patterns, all reusing existing ConditionNode variants rather than
 * inventing a new one:
 *
 *   - "if you paid the additional cost" -> NamedConditionNode('paid_
 *     additional_cost') - by far the most common single phrase (Akshan, Bard
 *     Mercurial, Blast Corps Cadet, Frostcoat Cub, Conscription, Nami,
 *     Pyke Dockside, Sea Monkey, Zaun Punk...), tied to the additional-cost-
 *     to-play family (PlayCostAbilityParser) but appearing here as a
 *     TRIGGERED ability's own condition ("When you play me, if you paid the
 *     additional cost, <effect>"), not paired with a preceding cost sentence.
 *   - "if it's/it is/it was [already] a/an <TYPE>" -> MatchesFilterConditionNode
 *     checking a bound reference's card type.
 *   - "if it's/it is/it was [already] <adjective>" (stunned/equipped/buffed)
 *     -> NamedConditionNode on the same bound reference.
 *   - "if you control/have <target phrase>" -> ExistenceConditionNode.
 *
 * Everything else (numeric comparisons like "if you have exactly 4 cards",
 * "if an opponent's score is within 3 points of the Victory Score", negated
 * "if you couldn't/don't") is surfaced as UnresolvedConditionNode rather than
 * guessed at - each is a real, narrower pattern that would need its own
 * grounding, not safely covered by generalizing from these four.
 */
final class InEffectConditionParser
{
    private const ADJECTIVE_STATE_WORDS = [
        'stun' => 'is_stunned', 'buff' => 'is_buffed', 'exhaust' => 'is_exhausted', 'ready' => 'is_ready',
        // "If it's attacking, deal 4 to it instead." (Sudden Storm,
        // sfd-017-221) - the SAME is_attacker/is_defender NamedConditionIds
        // already used for "I'm attacking or defending" (rule 364.3.a) above,
        // just on a BOUND reference ("it") instead of self. 'defending'/
        // 'defender' added for symmetry with the already-established pair,
        // though only the 'attacking' form is evidenced in the corpus here.
        'attacking' => 'is_attacker', 'attacker' => 'is_attacker',
        'defending' => 'is_defender', 'defender' => 'is_defender',
        // "If it's equipped, you may attach one of its Equipment to me."
        // (Azir, Ascendant sfd-050-221/sfd-050a-221, the only corpus card
        // at this "it's X" position) - 'equipped' canonicalizes to the SAME
        // Action token 'attach' as 'attached' (verified against real
        // tokenizer output), the exact shared-canonical-token ambiguity
        // class found repeatedly this session for "buff" - mapped to
        // is_equipped (a UNIT's own state) rather than is_attached (a
        // GEAR's) only because no corpus card currently uses "it's attached"
        // at this same position to compete for the key; revisit if one ever
        // does; that would need real disambiguation by the bound target's
        // own card type, not just the word.
        'attach' => 'is_equipped',
        // "When you play me, ... choose an enemy gear. IF IT'S [EMPOWERED],
        // disempower it. Otherwise, kill it." (Tomb-Raider Barbara
        // ven-037-166, plus ven-127-166 with the same sentence) - rule 828's
        // Empowered STATUS on a BOUND reference. The self-position reading
        // ("If I'm [Empowered]") already existed in tryParseSelfStateClause,
        // whose own comment named this exact table as the place to extend
        // once a card checked the status on another object; these cards are
        // that card. "Empowered" has no Lexicon entry and stays a plain Word
        // token (verified against real tokenizer output), so the lower-cased
        // raw word IS the key here.
        'empowered' => 'is_empowered',
        // "Reveal the top card of your Main Deck. IF IT'S [MIGHTY], draw it." (Raving Witness
        // rad-074-167) - rule 707's DESCRIPTION of a unit with 5+ Might, read on a BOUND reference
        // the way "If I was [Mighty]" (Unsung Hero) already reads it on self. "[Mighty]" has no
        // Lexicon entry and arrives as the bare word (verified against real tokenizer output).
        'mighty' => 'is_mighty',
    ];

    /**
     * Same duplicated-constant pattern as TargetPhraseParser/ActionEffectParser's own
     * NUMBER_WORDS.
     *
     * 'one' added here and NOT in the two siblings: the two other users of this map inside
     * this class already special-cased it inline (`$countWord === 'one' ? 1 : …`), which is
     * the tell that it belongs in the map and was left out by oversight rather than by
     * design. Its absence cost "draw 1 IF YOU HAVE ONE OR FEWER CARDS IN YOUR HAND" (Loose
     * Cannon ogn-251-298 and its two reprints): tryParseHandSizeComparison matched every
     * word of that sentence except the count, so the whole condition went unparsed while
     * the identically-shaped "two or fewer" (Dunebreaker sfd-027-221) resolved.
     *
     * The siblings are left alone deliberately - in a TARGET phrase "one" is far more often
     * a pronoun ("choose one", "one of them") than a count, and widening them would be a
     * change with no card asking for it.
     */
    private const NUMBER_WORDS = ['one' => 1, 'two' => 2, 'three' => 3, 'four' => 4, 'five' => 5, 'six' => 6];

    /** Same closed 3-phase vocabulary as PhaseTriggerParser::PHASE_EVENT_MAP, duplicated rather than shared (that map is private and keyed to EventIds, not this node's own 'phase' enum). */
    private const PHASE_WORDS = ['beginning phase' => 'beginning', 'awaken phase' => 'awaken', 'draw phase' => 'draw'];

    /** Same closed phase vocabulary as PhaseTriggerParser::PHASE_EVENT_MAP (4 entries, Main Phase included here unlike PHASE_WORDS above), keyed to the CURRENT-phase NamedConditionId family instead (schema 2.117) - see that enum's own $comment. */
    private const CURRENT_PHASE_CONDITIONS = [
        'beginning phase' => 'is_beginning_phase',
        'awaken phase' => 'is_awaken_phase',
        'draw phase' => 'is_draw_phase',
        'main phase' => 'is_main_phase',
    ];

    public function __construct(
        private readonly TargetPhraseParser $targetParser,
        /** Null outside the generator; see AstDiscardJournal. */
        private readonly ?AstDiscardJournal $discardJournal = null,
    ) {
    }

    /**
     * @param list<LexicalToken> $conditionTokens the tokens between "if" and
     *     the following comma (the "if" token itself already excluded)
     * @return array a ConditionNode-shaped array
     */
    public function parse(array $conditionTokens): array
    {
        $words = array_values(array_filter($conditionTokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        // ORDER IS SIGNIFICANT: several of these shapes overlap on their first
        // words, and the earlier, narrower entry is the one meant to win - so
        // this stays a short-circuiting chain rather than a lookup table. Each
        // helper documents the corpus card(s) that justify it.
        $matched = $this->tryParseShowedOff($canon)
            ?? $this->tryParseControlsThisBattlefield($canon)
            ?? $this->tryParsePlayedThisFromHand($canon, $words)
            ?? $this->tryParsePlayedMeToBattlefield($canon, $words)
            ?? $this->tryParseAllFourTagsAmongUnits($canon, $words)
            ?? $this->tryParseCurrentPhase($canon, $words)
            ?? $this->tryParseBoundStatComparison($canon, $words)
            ?? $this->tryParseEnemyUnitAloneHere($canon, $words)
            ?? $this->tryParseThereIsExactCount($canon, $words)
            ?? $this->tryParseSourceAtBattlefieldWithCount($canon)
            ?? $this->tryParseIsYourTurn($canon)
            ?? $this->tryParseYourZoneIsEmpty($canon)
            ?? $this->tryParseDuringShowdownsHere($canon)
            ?? $this->tryParseChosenObjectThisTurn($canon)
            ?? $this->tryParseYouChooseObject($canon)
            ?? $this->tryParseThereIsObject($canon)
            ?? $this->tryParseYouHaveExactCount($canon)
            ?? $this->tryParseRevealedLowestCost($canon)
            ?? $this->tryParseRevealedObject($canon, $words)
            ?? $this->tryParsePlayedCardThisTurn($canon, $words)
            ?? $this->tryParsePlayedToABattlefieldThisTurn($canon)
            ?? $this->tryParseDiscardedThisTurn($canon, $words)
            ?? $this->tryParseGainedResourceThisTurn($canon, $words)
            ?? $this->tryParsePlayedSpellThisTurn($canon, $words)
            ?? $this->tryParseSpentThisTurn($canon, $words)
            ?? $this->tryParseSpentToPlaySpellThisTurn($canon, $words)
            ?? $this->tryParseSpentOnThisPlay($canon, $words)
            ?? $this->tryParseAttackingOrDefendingAlone($canon, $words)
            ?? $this->tryParseDiedAlone($canon, $words)
            ?? $this->tryParseDidNotDieAlone($canon, $words)
            ?? $this->tryParseCombatWhereAttackerAndTied($canon, $words)
            ?? $this->tryParseNotDealtDamageThisTurn($canon, $words)
            ?? $this->tryParseSelfStateClause($canon, $words)
            ?? $this->tryParseMovedNTimesThisTurn($canon, $words)
            ?? $this->tryParseScoreWithinVictoryRange($canon, $words)
            ?? $this->tryParseHandSizeComparison($canon, $words)
            ?? $this->tryParseTotalMightComparison($canon)
            ?? $this->tryParseOwnMightAgainstTotal($canon)
            ?? $this->tryParseExactHandAndUnitCounts($canon, $words)
            ?? $this->tryParseAssignedDamageThisTurn($canon, $words)
            ?? $this->tryParseSubjectAdjectiveState($canon, $words)
            ?? $this->tryParseControlCountComparison($canon)
            ?? $this->tryParseYouControlNone($canon)
            ?? $this->tryParseSubjectExistenceOrEvent($canon, $words)
            ?? $this->tryParseConjunction($canon, $words);

        if ($matched !== null) {
            return $matched;
        }

        return [
            'kind' => 'unresolved',
            'rawText' => implode(' ', array_map(static fn (LexicalToken $t): string => $t->raw, $words)),
            'reason' => 'embedded "if" condition did not match a recognized shape (paid-additional-cost / type-check / named-state / existence)',
        ];
    }

    /**
     * "If you showed off a unit, deal damage equal to that unit's Might to a unit." (Primordial Roar
     * rad-082-167), "if you showed off a card" (The Empyrean rad-060-167), the bare "If you showed off,
     * play four ... instead" (Rousing Display rad-127-167) - rule 832.1.c.1: "Showing Off one or more
     * Cards or Game Objects in this way can be referenced by linked abilities and instructions"
     * (task-224, schema 2.188). A NAMED condition with no board subject - the shape of
     * `paid_additional_cost`, both read the DECISION step 2 recorded (832.1.c.2, 356.4.f.1). Its `of`
     * carries what the shown-off object must have been ("a unit", "a card"): the empty filter for the
     * bare form, which any shown-off object satisfies.
     *
     * @param list<string> $canon
     *
     * @return array<string, mixed>|null
     */
    private function tryParseShowedOff(array $canon): ?array
    {
        if (array_slice($canon, 0, 3) !== ['you', 'showed', 'off']) {
            return null;
        }

        $rest = array_slice($canon, 3);

        if ($rest === []) {
            return [
                'kind' => 'named',
                'conditionId' => 'showed_off',
                'of' => ['bindingId' => null, 'determiner' => 'a', 'quantity' => null, 'filter' => (object) [], 'zone' => null],
            ];
        }

        $match = $this->targetParser->parse($rest);

        if ($match === null || $match['consumed'] !== count($rest)) {
            return null;
        }

        return ['kind' => 'named', 'conditionId' => 'showed_off', 'of' => $match['target']];
    }

    /**
     * <a id="le-battlefield-de-la-source"></a>
     * "At the end of your turn, IF YOU CONTROL THIS BATTLEFIELD, play a Gold gear token exhausted." (Resource Extractor
     * rad-052-167) / "WHILE YOU OR AN ALLY CONTROL THIS BATTLEFIELD, that player may hide an additional card here."
     * (Bushwhack Trap rad-108-167, task-227) - rule 190.4.a / 190.5: Control of a Battlefield is a constant state of a
     * PLAYER. "This battlefield" is not an object the source names but the Battlefield the source sits at (a gear
     * deployed there, 830) - the place `is_at_my_battlefield` already calls "my battlefield". So this is a NAMED
     * condition (schema 2.189, `controls_my_battlefield`) whose `of` is the player who must control it, the
     * convention of `is_your_turn`: `controller` for "you", `self_or_teammate` for "you or an ally". It read as an
     * existence of the source itself ("if there is me"), and the control was lost in silence.
     *
     * @param list<string> $canon
     *
     * @return array<string, mixed>|null
     */
    private function tryParseControlsThisBattlefield(array $canon): ?array
    {
        $role = 'controller';
        $rest = $canon;

        if (array_slice($rest, 0, 2) === ['you', 'or'] && in_array($rest[2] ?? null, ['a', 'an'], true)
            && in_array($rest[3] ?? null, ['ally', 'teammate'], true)
        ) {
            $role = 'self_or_teammate';
            $rest = ['you', ...array_slice($rest, 4)];
        }

        if (($rest[0] ?? null) !== 'you' || !in_array($rest[1] ?? null, ['control', 'controller'], true)
            || ($rest[2] ?? null) !== 'this' || !in_array($rest[3] ?? null, ['battlefield', 'battlefield zone'], true)
            || isset($rest[4])
        ) {
            return null;
        }

        return ['kind' => 'named', 'conditionId' => 'controls_my_battlefield', 'of' => $this->asTargetNode(['role' => $role])];
    }

    // "If you played this from your hand, draw 1." (Back Off,
    // unl-042-219, the only corpus card with this exact positive
    // phrasing) - the POSITIVE reading of the SAME 'was_played_from_hand'
    // NamedConditionId already built (schema 2.69) for Rek'Sai,
    // Breacher's negated filter use ("played from anywhere OTHER THAN a
    // player's hand" -> lacksNamedConditions) - no new schema needed,
    // just a second construction site as a bare embedded condition on
    // self rather than a target filter.
    /**
     * @param list<string> $canon lower-cased canonical form of $words, same positions
     * @param list<LexicalToken> $words the condition's tokens, punctuation stripped
     * @return array|null a ConditionNode-shaped array, or null if this shape did not match
     */
    private function tryParsePlayedThisFromHand(array $canon, array $words): ?array
    {
        // "...and YOU PLAYED THIS FROM FACE DOWN" (The Waters' Wage rad-100-167) - rule 811's origin
        // of the play, the positive sibling of was_played_from_hand: the item that resolves was
        // played from a Facedown Zone (420.1.a, 811.1.d).
        // « *… if I WAS PLAYED FROM FACE DOWN* » (`Elnuk Herd` rad-081-167, task-213) — the passive
        // impression of the same origin, said by the permanent of itself (`I` canonicalises to `i`).
        if (array_slice($canon, 0, 5) === ['you', 'play', 'this', 'from', 'facedown zone'] && !isset($canon[5])
            || $canon === ['i', 'was', 'play', 'from', 'facedown zone']
        ) {
            return ['kind' => 'named', 'conditionId' => 'was_played_from_facedown', 'of' => $this->asTargetNode(['role' => 'self'])];
        }

        if (($canon[0] ?? null) === 'you' && ($canon[1] ?? null) === 'play' && ($canon[2] ?? null) === 'this'
            && ($canon[3] ?? null) === 'from' && ($canon[4] ?? null) === 'your' && ($canon[5] ?? null) === 'hand'
            && !isset($canon[6])
        ) {
            return ['kind' => 'named', 'conditionId' => 'was_played_from_hand', 'of' => $this->asTargetNode(['role' => 'self'])];
        }

        return null;
    }

    // "If you play me to a battlefield, I enter ready." (Shadow,
    // unl-194-219, the only corpus card with this shape) - a Replacement
    // ability's watchedEvent.filters condition narrowing the entry-state
    // override to ONE of the two valid Play destinations (rule 355.2:
    // base or a battlefield) - reuses the EXISTING is_at_battlefield
    // NamedConditionId ("checks whether THIS object itself is at a
    // battlefield, any battlefield") rather than a new node, since by
    // the time this replacement's condition is checked the destination
    // is already determined.
    /**
     * @param list<string> $canon lower-cased canonical form of $words, same positions
     * @param list<LexicalToken> $words the condition's tokens, punctuation stripped
     * @return array|null a ConditionNode-shaped array, or null if this shape did not match
     */
    private function tryParsePlayedMeToBattlefield(array $canon, array $words): ?array
    {
        if (($canon[0] ?? null) === 'you' && ($canon[1] ?? null) === 'play' && ($canon[2] ?? null) === 'me'
            && ($canon[3] ?? null) === 'to' && ($canon[4] ?? null) === 'a' && ($canon[5] ?? null) === 'battlefield zone'
            && !isset($canon[6])
        ) {
            return ['kind' => 'named', 'conditionId' => 'is_at_battlefield', 'of' => $this->asTargetNode(['role' => 'self'])];
        }

        return null;
    }

    // "When I attack WHILE YOUR UNITS HAVE ALL 4 TAGS, [Stun] an enemy
    // unit here." (Daisy!, unl-196-219, the only corpus card with this
    // shape) - "all 4 tags" refers back to the SAME 4 tags this exact
    // card's own earlier paragraph names explicitly ("Reduce my cost by
    // [E]1 for each of the following tags among your units - Bird, Cat,
    // Dog, and Poro.") - read unambiguously from this card's own printed
    // text (both paragraphs are on the SAME card), not invented or
    // guessed. Same AND-of-existence decomposition as Ivern (unl-177-219,
    // schema-free, no new node) - each check is free to match a
    // DIFFERENT friendly unit, exactly what "your units" (collective,
    // not "a single unit with all 4 tags") allows.
    /**
     * @param list<string> $canon lower-cased canonical form of $words, same positions
     * @param list<LexicalToken> $words the condition's tokens, punctuation stripped
     * @return array|null a ConditionNode-shaped array, or null if this shape did not match
     */
    private function tryParseAllFourTagsAmongUnits(array $canon, array $words): ?array
    {
        if ($canon === ['your', 'unit', 'have', 'all', '4', 'tags']) {
            $tags = ['Bird', 'Cat', 'Dog', 'Poro'];
            $conditions = array_map(static fn (string $tag): array => [
                'kind' => 'existence', 'negated' => false,
                'target' => [
                    'bindingId' => null, 'determiner' => 'a', 'quantity' => null,
                    'filter' => [
                        'cardTypeIds' => ['unit'], 'tags' => [$tag], 'lacksTags' => [],
                        'controller' => 'friendly', 'namedConditions' => [], 'lacksNamedConditions' => [],
                        'hasKeywordIds' => [], 'excludes' => null, 'statComparisons' => [], 'hasNamedTag' => null,
                    ],
                    'zone' => null,
                ],
            ], $tags);

            return ['kind' => 'logical', 'op' => 'and', 'conditions' => $conditions];
        }

        return null;
    }

    // "If it's your Beginning Phase, draw 2 instead." (LeBlanc,
    // Fragmented unl-172-219/unl-172a-219, the only corpus card with
    // this shape) - a CURRENT-phase check (see CURRENT_PHASE_CONDITIONS'
    // own $comment and the NamedConditionId enum's own $comment for the
    // full reasoning). "your" -> of=controller, the same convention
    // has_played_card_this_turn/combat_tied already use.
    /**
     * @param list<string> $canon lower-cased canonical form of $words, same positions
     * @param list<LexicalToken> $words the condition's tokens, punctuation stripped
     * @return array|null a ConditionNode-shaped array, or null if this shape did not match
     */
    private function tryParseCurrentPhase(array $canon, array $words): ?array
    {
        if (($canon[0] ?? null) === "it's" && ($canon[1] ?? null) === 'your'
            && isset(self::CURRENT_PHASE_CONDITIONS[$canon[2] ?? ''])
            && !isset($canon[3])
        ) {
            return ['kind' => 'named', 'conditionId' => self::CURRENT_PHASE_CONDITIONS[$canon[2]], 'of' => $this->asTargetNode(['role' => 'controller'])];
        }

        return null;
    }

    // "Kill a unit at a battlefield. Then, if it had 3 Might or less,
    // you may play this from your trash..." (Death from Below,
    // unl-186-219, the only corpus card with this shape) - a stat
    // comparison against a bound reference ("it" = the killed unit),
    // reusing StatRefValueNode/ComparisonConditionNode exactly like the
    // resource_spent comparisons already built elsewhere - "it" is left
    // as a dangling target_binding (targetBindingId: null), filled by
    // SequenceEffectParser's own antecedent-fill pass the same way every
    // other bare "it"/"its" pronoun in this pipeline resolves.
    /**
     * @param list<string> $canon lower-cased canonical form of $words, same positions
     * @param list<LexicalToken> $words the condition's tokens, punctuation stripped
     * @return array|null a ConditionNode-shaped array, or null if this shape did not match
     */
    private function tryParseBoundStatComparison(array $canon, array $words): ?array
    {
        // "has" canonicalizes to the MODIFIER token 'have' (verified against
        // real tokenizer output), which is why the original 'has' entry here
        // never actually matched anything - Death from Below (unl-186-219)
        // reached this branch through "had", which stays a raw word. Found on
        // Wind and Ghosts (ven-106-166): "If it HAS 3 [Might] or less...".
        if (($canon[0] ?? null) === 'it' && in_array($canon[1] ?? null, ['had', 'has', 'have'], true)
            && isset($words[2]) && $words[2]->type === LexicalTokenType::Number
            && isset($words[3]) && $words[3]->type === LexicalTokenType::Symbol && $words[3]->canonical === 'might'
            && ($canon[4] ?? null) === 'or' && in_array($canon[5] ?? null, ['less', 'more'], true)
            && !isset($canon[6])
        ) {
            return [
                'kind' => 'comparison',
                'operator' => $canon[5] === 'less' ? 'less_than_or_equal' : 'greater_than_or_equal',
                'left' => ['kind' => 'stat_ref', 'stat' => 'might', 'of' => $this->asTargetNode(['role' => 'target_binding', 'targetBindingId' => null])],
                'right' => ['kind' => 'constant', 'amount' => $words[2]->numericValue ?? (int) $words[2]->raw],
            ];
        }

        return null;
    }

    // "if an enemy unit is alone here" (Kha'Zix, Mutating Horror
    // unl-143-219/unl-143a-219, the only corpus card with this embedded
    // form) - the SAME "alone <=> exactly one such unit at that location"
    // reduction SequenceEffectParser::tryParseMoveThenAloneAtOrigin
    // already builds for Isolate (unl-124-219, rule 741.1: alone means no
    // OTHER unit sharing that controller is at the same location, so an
    // existentially-quantified enemy unit being alone is just a count of
    // exactly one), differing only in WHERE: Isolate names "that
    // battlefield" (the move origin, a fresh binding), here "here" is the
    // source's OWN battlefield at trigger time (reference role 'self',
    // the same role every other "here" on a self-anchored ability uses).
    /**
     * @param list<string> $canon lower-cased canonical form of $words, same positions
     * @param list<LexicalToken> $words the condition's tokens, punctuation stripped
     * @return array|null a ConditionNode-shaped array, or null if this shape did not match
     */
    /**
     * "if THERE IS EXACTLY ONE other unit you control here" (Shen, Scourge
     * of Shadows ven-042-166/ven-042a-166/ven-170-166 and Shen, Leader of
     * the Kinkou Order ven-138-166/ven-138a-166 - 5 corpus printings, one
     * sentence).
     *
     * The existential-there phrasing with an EXACT count: the same
     * ExistenceConditionNode the "alone here" shape just above already
     * builds by hand, but with the object description delegated to
     * TargetPhraseParser instead of hard-coded, since here it carries a real
     * "other" exclusion and a controller qualifier.
     *
     * Gated on the OPERATOR token "exactly" (canonical 'equal'), which is
     * what keeps this away from the other existential-there sentences in the
     * corpus - "if there is A READY ENEMY UNIT here" (Dune Drake) and "if
     * there are NO OTHER friendly units here" (the alone reminders) both
     * lack it and keep their existing handling.
     *
     * A trailing "here" is turned into a real battlefield zone reference
     * (same shape as the alone-here branch), rather than left to
     * TargetPhraseParser's generic silent "here" skip - the count is only
     * meaningful relative to a location.
     *
     * @param list<string> $canon lower-cased canonical form of $words, same positions
     * @param list<LexicalToken> $words the condition's tokens, punctuation stripped
     * @return array|null a ConditionNode-shaped array, or null if this shape did not match
     */
    /**
     * "IF IT'S YOUR TURN, move a friendly unit in a showdown to base..."
     * (Rogue Assassin, ven-139-166, the only corpus card with this shape).
     *
     * Rule 313: each turn has exactly one Turn Player. The check only means
     * anything on an ability usable during an opponent's turn ([Action]/
     * [Reaction]), which is exactly what this card is.
     *
     * @param list<string> $canon
     * @return array|null a ConditionNode-shaped array, or null
     */
    /**
     * "Use only if YOU'VE CHOSEN AN ENEMY UNIT THIS TURN..." (Hungry Wolf,
     * ven-125-166).
     *
     * The same EventOccurredConditionNode shape as the "you've played a spell
     * this turn" branch, on rule 355.10's Choose (targeting) action instead -
     * the 'chosen' EventId already existed for triggers ("When an opponent
     * chooses me"), just never as an embedded history check.
     *
     * @param list<string> $canon
     * @return array|null a ConditionNode-shaped array, or null
     */
    private function tryParseChosenObjectThisTurn(array $canon): ?array
    {
        if (($canon[0] ?? null) !== "you've" || ($canon[1] ?? null) !== 'chosen'
            || end($canon) !== 'this turn'
        ) {
            return null;
        }

        $objectWords = array_slice($canon, 2, -1);
        $match = $this->targetParser->parse($objectWords);
        if ($match === null || $match['consumed'] !== count($objectWords)
            || !is_array($match['target']['filter'] ?? null)
        ) {
            return null;
        }

        return [
            'kind' => 'event_occurred', 'eventId' => 'chosen', 'filter' => $match['target']['filter'],
            'scope' => 'this_turn', 'count' => null, 'sourceCardTypeIds' => null, 'phase' => null,
        ];
    }

    /**
     * "This costs [2] less IF YOU CHOOSE A BIRD, CAT, DOG, OR PORO." (Undying Loyalty
     * unl-168-219, task-205) - a condition on the object a LATER instruction of the same spell
     * designates: rule 356.4.b reads discounts at step 3 of playing, AFTER the choices of step 2
     * (355.5), so "you choose" names that designation. Written as a `matches_filter` on a
     * dangling `target_binding`, which `SequenceEffectParser::bindForwardChoice()` binds FORWARD
     * to the designating instruction - the only antecedent the sentence has is after it.
     *
     * @param list<string> $canon
     * @return array<string, mixed>|null a ConditionNode-shaped array, or null
     */
    private function tryParseYouChooseObject(array $canon): ?array
    {
        // "choose" canonicalises to `chosen` (docs/CARDAST.md §2: verified at the tokenizer).
        if (($canon[0] ?? null) !== 'you' || ($canon[1] ?? null) !== 'chosen') {
            return null;
        }

        $objectWords = array_slice($canon, 2);
        $match = $this->targetParser->parse($objectWords);
        if ($match === null || $match['consumed'] !== count($objectWords)
            || !is_array($match['target']['filter'] ?? null) || ($match['target']['filter']['tags'] ?? []) === []
        ) {
            return null;
        }

        return [
            'kind' => 'matches_filter',
            'of' => ['role' => 'target_binding', 'targetBindingId' => null],
            'filter' => $match['target']['filter'],
        ];
    }

    /**
     * "DURING SHOWDOWNS HERE, cards with [Reaction] cost [Rainbow] more to
     * play." (Mystic Vortex, ven-160-166, the only corpus card with this
     * shape) - the leading clause StaticAbilityParser::splitLeadingCondition
     * now hands over. Reuses the existing 'is_in_showdown' NamedConditionId
     * (rules 144.1.c/154/806) on self: the card is the battlefield, so "here"
     * and "this object is in a showdown" are the same statement.
     *
     * @param list<string> $canon
     * @return array|null a ConditionNode-shaped array, or null
     */
    private function tryParseDuringShowdownsHere(array $canon): ?array
    {
        // The caller strips the leading While/As/If/During word before
        // handing the condition over, so what arrives is just its content.
        if ($canon !== ['showdowns', 'here'] && $canon !== ['a', 'showdown', 'here']) {
            return null;
        }

        return ['kind' => 'named', 'conditionId' => 'is_in_showdown', 'of' => $this->asTargetNode(['role' => 'self'])];
    }

    /**
     * "When you hold here, IF YOUR RUNE DECK IS EMPTY, you score 1 point." (Cosmic Vista rad-160-167, task-215) - a
     * zone of the controller holding no card: the negated existence Hallowed Tomb's "if it is empty" already writes
     * for the Champion Zone (`existence`, `negated`, `zone.owner: controller`), said of ANY zone a player owns
     * (rules 104-108). Written for X: the zone is the one the card names, never Cosmic Vista's.
     *
     * @param list<string> $canon
     * @return array<string, mixed>|null
     */
    private function tryParseYourZoneIsEmpty(array $canon): ?array
    {
        $zones = ['rune deck' => 'rune_deck', 'main deck' => 'main_deck', 'trash' => 'trash', 'hand' => 'hand', 'champion zone' => 'champion_zone'];

        if (count($canon) !== 4 || $canon[0] !== 'your' || !isset($zones[$canon[1]]) || array_slice($canon, 2) !== ['is', 'empty']) {
            return null;
        }

        return [
            'kind' => 'existence',
            'negated' => true,
            'target' => [
                'bindingId' => null, 'determiner' => 'a', 'quantity' => null, 'filter' => (object) [],
                'zone' => ['zoneId' => $zones[$canon[1]], 'owner' => ['role' => 'controller']],
                'reference' => null,
            ],
        ];
    }

    private function tryParseIsYourTurn(array $canon): ?array
    {
        // "When you play me, IF IT'S NOT YOUR TURN, give me [Temporary]." (Momentary Companion
        // rad-095-167) - the negation of the same Turn Player check (rule 304), written the way the
        // Empower use restriction already negates is_empowered: a `not` LogicalConditionNode.
        if ($canon === ["it's", 'not', 'your', 'turn']) {
            return [
                'kind' => 'logical', 'op' => 'not',
                'conditions' => [['kind' => 'named', 'conditionId' => 'is_your_turn', 'of' => $this->asTargetNode(['role' => 'controller'])]],
            ];
        }

        if ($canon !== ["it's", 'your', 'turn']) {
            return null;
        }

        return ['kind' => 'named', 'conditionId' => 'is_your_turn', 'of' => $this->asTargetNode(['role' => 'controller'])];
    }

    /**
     * "This costs [2] less IF YOU'VE PLAYED A UNIT OR GEAR TO A BATTLEFIELD THIS TURN." (Hold 'Em
     * rad-070-167) - the event_occurred check "you've played a spell this turn" already builds, with
     * WHERE the card was played as a predicate on the played object: is_at_battlefield, the reading
     * "If you play me to a battlefield" (Shadow) already gives the same words. Written for any object
     * phrase the target parser reads whole, never for "a unit or gear" alone.
     *
     * @param list<string> $canon
     * @return array<string, mixed>|null a ConditionNode-shaped array, or null if this shape did not match
     */
    private function tryParsePlayedToABattlefieldThisTurn(array $canon): ?array
    {
        $count = count($canon);
        if (($canon[0] ?? null) !== "you've" || ($canon[1] ?? null) !== 'play' || $count < 7
            || array_slice($canon, $count - 4) !== ['to', 'a', 'battlefield zone', 'this turn']
        ) {
            return null;
        }

        $object = array_slice($canon, 2, $count - 6);
        $match = $this->targetParser->parse($object);
        if ($match === null || $match['consumed'] !== count($object) || !is_array($match['target']['filter'] ?? null)
            || ($match['target']['filter']['cardTypeIds'] ?? []) === []
        ) {
            return null;
        }

        $filter = $match['target']['filter'];
        $filter['controller'] = 'friendly';
        $filter['namedConditions'] = [...($filter['namedConditions'] ?? []), 'is_at_battlefield'];

        return [
            'kind' => 'event_occurred', 'eventId' => 'card_played', 'scope' => 'this_turn',
            'filter' => $filter, 'count' => null, 'sourceCardTypeIds' => null, 'phase' => null,
        ];
    }

    /**
     * "If it's your turn AND you played this from face down, play three ready Gold gear tokens
     * instead." (The Waters' Wage rad-100-167) - TWO conditions joined by "and", each a shape this
     * parser already reads on its own. Tried LAST, and only on a condition no other shape took
     * whole, so it can only rescue an otherwise-unresolved condition: every half must resolve, and
     * the first "and" whose two halves both resolve is the split (rule 740: an "and" of conditions).
     *
     * @param list<string>       $canon
     * @param list<LexicalToken> $words
     * @return array<string, mixed>|null a LogicalConditionNode-shaped array, or null
     */
    private function tryParseConjunction(array $canon, array $words): ?array
    {
        foreach ($canon as $at => $word) {
            if ($word !== 'and' || $at === 0 || $at === count($canon) - 1) {
                continue;
            }

            $left = $this->parse(array_slice($words, 0, $at));
            $right = $this->parse(array_slice($words, $at + 1));
            if (($left['kind'] ?? null) !== 'unresolved' && ($right['kind'] ?? null) !== 'unresolved') {
                return ['kind' => 'logical', 'op' => 'and', 'conditions' => [$left, $right]];
            }
        }

        return null;
    }

    /**
     * "While THERE'S A STUNNED ENEMY UNIT HERE, I have +2 [Might]." (Kennen,
     * Keeper of Balance ven-135-166/ven-135a-166).
     *
     * The plain existential-there with no count at all - the general case of
     * tryParseThereIsExactCount just below, which requires the OPERATOR
     * "exactly". Checked AFTER every other shape in the chain so it can only
     * ever rescue a condition that would otherwise be unresolved.
     *
     * A trailing "here" becomes a real battlefield reference (same as the
     * exact-count branch and the "alone here" one) rather than
     * TargetPhraseParser's generic silent skip: an existence check is only
     * meaningful relative to where it looks.
     *
     * @param list<string> $canon
     * @return array|null a ConditionNode-shaped array, or null
     */
    /**
     * "If YOU HAVE EXACTLY TWO UNITS THERE, they each get +1 [Might] this
     * turn." (Shadow Dash, ven-148-166, the only corpus card with this
     * shape) - the possessive phrasing of the exact-count existence check
     * tryParseThereIsExactCount already builds for "there is exactly one
     * other unit you control here". "you have" supplies the controller,
     * which the object words then do not repeat.
     *
     * @param list<string> $canon
     * @return array|null a ConditionNode-shaped array, or null
     */
    private function tryParseYouHaveExactCount(array $canon): ?array
    {
        if (array_slice($canon, 0, 3) !== ['you', 'have', 'equal']) {
            return null;
        }

        $countWord = $canon[3] ?? '';
        $count = $countWord === 'one' ? 1 : (self::NUMBER_WORDS[$countWord] ?? (ctype_digit($countWord) ? (int) $countWord : null));
        $rest = array_slice($canon, 4);
        if ($count === null || $rest === []) {
            return null;
        }

        $match = $this->targetParser->parse($rest);
        if ($match === null || $match['consumed'] !== count($rest)
            || !is_array($match['target']['filter'] ?? null)
            || ($match['target']['filter']['cardTypeIds'] ?? []) === []
        ) {
            return null;
        }

        $target = $match['target'];
        $target['determiner'] = 'exactly';
        $target['quantity'] = ['kind' => 'constant', 'amount' => $count];
        $target['filter']['controller'] ??= 'friendly';

        return ['kind' => 'existence', 'negated' => false, 'target' => $target];
    }

    private function tryParseThereIsObject(array $canon): ?array
    {
        $lead = $canon[0] ?? null;
        $rest = $lead === "there's" ? array_slice($canon, 1)
            : (($lead === 'there' && in_array($canon[1] ?? null, ['is', 'are'], true)) ? array_slice($canon, 2) : null);
        if ($rest === null || $rest === []) {
            return null;
        }

        // "if THERE ARE NO open battlefields" (Demon Shade rad-102-167, task-227) - the ABSENCE of the object:
        // the same existence, negated. The phrase after "no" is read as the singular "an open battlefield" is.
        $negated = $rest[0] === 'no';
        if ($negated) {
            $rest = array_slice($rest, 1);
        }

        $match = $negated ? self::openBattlefields(array_values($rest)) : null;
        $match ??= $rest === [] ? null : $this->targetParser->parse($rest);
        if ($match === null || $match['consumed'] !== count($rest)
            || !is_array($match['target']['filter'] ?? null)
            || ($match['target']['filter']['cardTypeIds'] ?? []) === []
        ) {
            return null;
        }

        $target = $match['target'];
        if ($negated) {
            $target['determiner'] = 'a';

            return ['kind' => 'existence', 'negated' => true, 'target' => $target];
        }
        if (end($rest) === 'here') {
            $target['zone'] = [
                'zoneId' => 'battlefield', 'owner' => null,
                'location' => TargetNodeFactory::forReference(['role' => 'self']),
            ];
        }

        return ['kind' => 'existence', 'negated' => false, 'target' => $target];
    }

    /**
     * "open battlefields" - rule 170.11.c's state of a Battlefield ("unoccupied and uncontrolled"), the `is_open`
     * predicate the Move destination "to an open battlefield" already writes. TargetPhraseParser reads no adjective
     * before a Battlefield, and the plural lexes as an Object where the singular is a Zone: both spellings are read.
     *
     * @param list<string> $rest
     *
     * @return array{target: array<string, mixed>, consumed: int}|null
     */
    private static function openBattlefields(array $rest): ?array
    {
        if (count($rest) !== 2 || $rest[0] !== 'open' || !in_array($rest[1], ['battlefield', 'battlefield zone'], true)) {
            return null;
        }

        return ['consumed' => 2, 'target' => [
            'bindingId' => null, 'determiner' => 'a', 'quantity' => null,
            'filter' => [
                'cardTypeIds' => ['battlefield'], 'tags' => [], 'lacksTags' => [], 'controller' => null,
                'namedConditions' => ['is_open'], 'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => null,
            ],
            'zone' => null, 'reference' => null,
        ]];
    }

    private function tryParseThereIsExactCount(array $canon, array $words): ?array
    {
        if (($canon[0] ?? null) !== 'there' || !in_array($canon[1] ?? null, ['is', 'are'], true)
            || ($canon[2] ?? null) !== 'equal'
        ) {
            return null;
        }

        $countWord = $canon[3] ?? '';
        $count = $countWord === 'one' ? 1 : (self::NUMBER_WORDS[$countWord] ?? (ctype_digit($countWord) ? (int) $countWord : null));
        if ($count === null) {
            return null;
        }

        $rest = array_slice($canon, 4);
        $match = $this->targetParser->parse($rest);
        if ($match === null || $match['consumed'] !== count($rest)) {
            return null;
        }

        $target = $match['target'];
        $target['determiner'] = 'exactly';
        $target['quantity'] = ['kind' => 'constant', 'amount' => $count];
        if (end($rest) === 'here') {
            $target['zone'] = [
                'zoneId' => 'battlefield', 'owner' => null,
                'location' => TargetNodeFactory::forReference(['role' => 'self']),
            ];
        }

        return ['kind' => 'existence', 'negated' => false, 'target' => $target];
    }

    /**
     * "I have [Shield 3] while I'M AT A BATTLEFIELD WITH EXACTLY ONE OTHER UNIT YOU CONTROL."
     * (Disciple of Shen ven-117-166) / "I don't deal combat damage unless I'M AT A BATTLEFIELD WITH
     * EXACTLY ONE OTHER UNIT YOU CONTROL." (Sacred Protector ven-129-166) - task-199.
     *
     * The same exact-count existence tryParseThereIsExactCount builds for Shen's "there is exactly one
     * other unit you control HERE", said from the source's side: "I'm at a battlefield" is the "here"
     * (rule 141.1.a.1 - the source's Location) narrowed to a Battlefield, which is exactly what the
     * `zone: {battlefield, location: self}` the "here" branch writes already says - a source at its
     * Base is not "at a battlefield" - hence the explicit is_at_battlefield clause. "with" then counts what
     * OCCUPIES that Location (rule 170.11.a). Gated on the OPERATOR "exactly" (canonical 'equal'), the
     * only count the corpus writes after it; the object phrase must be consumed whole.
     *
     * Before this branch the leading "I'm" matched nothing, so the trailing "while" was not claimed
     * (StaticAbilityParser::splitTrailingCondition) and Disciple's grant read as PERMANENT - more
     * than the card - and Sacred Protector's "unless" kept an unresolved node.
     *
     * @param list<string> $canon
     * @return array<string, mixed>|null a ConditionNode-shaped array, or null
     */
    private function tryParseSourceAtBattlefieldWithCount(array $canon): ?array
    {
        if (array_slice($canon, 0, 6) !== ["i'm", 'at', 'a', 'battlefield zone', 'with', 'equal']) {
            return null;
        }

        $countWord = $canon[6] ?? '';
        $count = self::NUMBER_WORDS[$countWord] ?? (ctype_digit($countWord) ? (int) $countWord : null);
        $rest = array_slice($canon, 7);
        if ($count === null || $rest === []) {
            return null;
        }

        $match = $this->targetParser->parse($rest);
        if ($match === null || $match['consumed'] !== count($rest)
            || !is_array($match['target']['filter'] ?? null)
            || ($match['target']['filter']['cardTypeIds'] ?? []) === []
        ) {
            return null;
        }

        $target = $match['target'];
        $target['determiner'] = 'exactly';
        $target['quantity'] = ['kind' => 'constant', 'amount' => $count];
        $target['zone'] = [
            'zoneId' => 'battlefield', 'owner' => null,
            'location' => TargetNodeFactory::forReference(['role' => 'self']),
        ];

        // Two clauses, as printed: "I'm at a battlefield" (the 'is_at_battlefield' predicate on the
        // source, Renata's "only while I'm at a battlefield") AND the count "here". The "here" alone
        // would also read a source at its Base, whose Location is the Base (141.1.a.1).
        return [
            'kind' => 'logical', 'op' => 'and',
            'conditions' => [
                ['kind' => 'named', 'conditionId' => 'is_at_battlefield', 'of' => $this->asTargetNode(['role' => 'self'])],
                ['kind' => 'existence', 'negated' => false, 'target' => $target],
            ],
        ];
    }

    private function tryParseEnemyUnitAloneHere(array $canon, array $words): ?array
    {
        if ($canon === ['a', 'opponent', 'unit', 'is', 'alone', 'here']) {
            return [
                'kind' => 'existence', 'negated' => false,
                'target' => [
                    'bindingId' => null, 'determiner' => 'exactly', 'quantity' => ['kind' => 'constant', 'amount' => 1],
                    'filter' => ['cardTypeIds' => ['unit'], 'tags' => [], 'lacksTags' => [], 'controller' => 'enemy', 'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => null, 'statComparisons' => []],
                    'zone' => [
                        'zoneId' => 'battlefield', 'owner' => null,
                        'location' => TargetNodeFactory::forReference(['role' => 'self']),
                    ],
                    'reference' => null,
                ],
            ];
        }

        return null;
    }

    // "if you revealed a Bird, Cat, Dog, or Poro, do this: [Buff] a
    // friendly unit." (Ivern, Nurturer unl-051-219/unl-051a-219, the
    // only corpus card with this shape) - a historical event check
    // ("revealed" canonicalizes to the EVENT token 'reveal', added
    // schema 2.67 for Void Hatchling's own Replacement use of the same
    // eventId) on WHAT was revealed, reusing EventOccurredConditionNode
    // the same way the "died this turn" branch below does for a
    // different event. Unlike that branch (subject-first: "<target>
    // died this turn"), here the subject is the FIXED pronoun "you"
    // (the controller who did the revealing, from the preceding "look
    // at the top 3... you may reveal a unit" sentence), and the target
    // phrase describes the REVEALED OBJECT instead - delegates the
    // whole "a Bird, Cat, Dog, or Poro" tail to TargetPhraseParser
    // directly (already handles comma/or-joined tag lists with no
    // trailing type word - verified against the real tokenizer/parser,
    // "Bird, Cat, Dog, and Poro units" is that exact method's own
    // worked example, just without the trailing "units" here since the
    // type is already established by "reveal A UNIT" earlier in the
    // ability). Requires the target phrase to consume every remaining
    // word (no leftover) so a differently-shaped "you revealed..."
    // sentence not evidenced in the corpus falls through to Unresolved
    // instead of a silently-partial match.
    /**
     * "If you revealed a card with the lowest Energy cost, draw it." (Mechanical Bandit rad-111-167, task-219) -
     * rule 425.1 / 206: a comparison INSIDE the pool every player just revealed ("each player reveals the top card
     * of their Main Deck"), read on the printed cost (206). "A card with the lowest" is true of every card that ties,
     * so the clause is: the lowest Energy cost among the cards YOU revealed is at most the lowest among all of them.
     * Written with the existing nodes - a comparison of two stat_ref aggregates over the pool, which the reveal binds
     * under its fixed literal id (reveal_target_1) - so no schema field is added.
     *
     * @param list<string> $canon lower-cased canonical form of the condition words
     * @return array<string, mixed>|null a ConditionNode-shaped array, or null if this shape did not match
     */
    private function tryParseRevealedLowestCost(array $canon): ?array
    {
        $extremes = ['lowest' => 'lowest', 'highest' => 'highest'];
        $stats = ['energy' => 'energy_cost', 'power' => 'power_cost'];

        if (count($canon) !== 9 || array_slice($canon, 0, 6) !== ['you', 'reveal', 'a', 'card', 'with', 'the']
            || !isset($extremes[$canon[6]]) || !isset($stats[$canon[7]]) || $canon[8] !== 'cost'
        ) {
            return null;
        }

        $pool = $this->targetParser->parse(['each', 'card']);
        if ($pool === null || !is_array($pool['target']['filter'] ?? null)) {
            return null;
        }

        $all = $pool['target'];
        $all['fromAmong'] = ['role' => 'target_binding', 'targetBindingId' => 'reveal_target_1'];
        $yours = $all;
        $yours['filter']['controller'] = 'friendly';

        return [
            'kind' => 'comparison',
            'operator' => $canon[6] === 'lowest' ? 'less_than_or_equal' : 'greater_than_or_equal',
            'left' => ['kind' => 'stat_ref', 'stat' => $stats[$canon[7]], 'of' => $yours, 'aggregation' => $extremes[$canon[6]]],
            'right' => ['kind' => 'stat_ref', 'stat' => $stats[$canon[7]], 'of' => $all, 'aggregation' => $extremes[$canon[6]]],
        ];
    }

    /**
     * @param list<string> $canon lower-cased canonical form of $words, same positions
     * @param list<LexicalToken> $words the condition's tokens, punctuation stripped
     * @return array|null a ConditionNode-shaped array, or null if this shape did not match
     */
    private function tryParseRevealedObject(array $canon, array $words): ?array
    {
        if (($canon[0] ?? null) === 'you' && ($canon[1] ?? null) === 'reveal') {
            $revealedMatch = $this->targetParser->parse(array_slice($canon, 2));
            if ($revealedMatch !== null && $revealedMatch['consumed'] === count($canon) - 2) {
                return [
                    'kind' => 'event_occurred',
                    'eventId' => 'reveal',
                    'filter' => $revealedMatch['target']['filter'],
                    'scope' => 'this_turn',
                    'count' => null,
                    'sourceCardTypeIds' => null,
                    'phase' => null,
                ];
            }
        }

        return null;
    }

    // "you've played (a/another) card this turn" (16+ corpus cards:
    // Noxus Hopeful, Dangerous Duo, Scrapyard Champion, Sun Disc,
    // Trifarian Gloryseeker, Vanguard Captain, Darius Executioner, Hand
    // of Noxus, Noxian Guillotine, Battering Ram, Undying Legion...) -
    // the SAME has_played_card_this_turn NamedConditionId Legion's own
    // condition already uses internally, just never wired to recognize
    // it from written card TEXT until now. "you've" carries no token of
    // its own (a bare unmatched WORD, contraction not split).
    /**
     * @param list<string> $canon lower-cased canonical form of $words, same positions
     * @param list<LexicalToken> $words the condition's tokens, punctuation stripped
     * @return array|null a ConditionNode-shaped array, or null if this shape did not match
     */
    private function tryParsePlayedCardThisTurn(array $canon, array $words): ?array
    {
        if (($canon[0] ?? null) === "you've" && ($canon[1] ?? null) === 'play'
            && in_array($canon[2] ?? null, ['a', 'another'], true)
            && ($canon[3] ?? null) === 'card' && ($canon[4] ?? null) === 'this turn'
        ) {
            return ['kind' => 'named', 'conditionId' => 'has_played_card_this_turn', 'of' => $this->asTargetNode(['role' => 'controller'])];
        }

        return null;
    }

    /**
     * @param list<string> $canon lower-cased canonical form of $words, same positions
     * @param list<LexicalToken> $words the condition's tokens, punctuation stripped
     * @return array|null a ConditionNode-shaped array, or null if this shape did not match
     */
    private function tryParseDiscardedThisTurn(array $canon, array $words): ?array
    {
        if (($canon[0] ?? null) === "you've" && ($canon[1] ?? null) === 'discard'
            && ($canon[2] ?? null) === 'a' && ($canon[3] ?? null) === 'card' && ($canon[4] ?? null) === 'this turn'
        ) {
            return ['kind' => 'named', 'conditionId' => 'has_discarded_card_this_turn', 'of' => $this->asTargetNode(['role' => 'controller'])];
        }

        return null;
    }

    /**
     * @param list<string> $canon lower-cased canonical form of $words, same positions
     * @param list<LexicalToken> $words the condition's tokens, punctuation stripped
     * @return array|null a ConditionNode-shaped array, or null if this shape did not match
     */
    private function tryParseGainedResourceThisTurn(array $canon, array $words): ?array
    {
        if (($canon[0] ?? null) === "you've" && ($canon[1] ?? null) === 'gain'
            && ($canon[2] ?? null) === 'xp' && ($canon[3] ?? null) === 'this turn'
        ) {
            return ['kind' => 'named', 'conditionId' => 'has_gained_xp_this_turn', 'of' => $this->asTargetNode(['role' => 'controller'])];
        }

        return null;
    }

    // "If you've played a spell this turn, you may pay [Chaos] as an
    // additional cost to play me." (Crescent Guardian, unl-122-219, the
    // only corpus card with this shape) - unlike the bare
    // has_played_card_this_turn NamedConditionId just above (any card,
    // no type filter), this needs a TYPE-filtered check
    // (cardTypeIds=['spell']), which that fixed predicate has no room
    // for. Reuses EventOccurredConditionNode instead (already built for
    // "if an enemy unit has died this turn") - its own $comment notes
    // 'filter' constrains the AFFECTED object regardless of controller,
    // but a controller filter on the PLAYED card itself
    // (controller='friendly') reads identically to "YOU played it" for
    // a card_played event, so no new field is needed here either.
    /**
     * @param list<string> $canon lower-cased canonical form of $words, same positions
     * @param list<LexicalToken> $words the condition's tokens, punctuation stripped
     * @return array|null a ConditionNode-shaped array, or null if this shape did not match
     */
    private function tryParsePlayedSpellThisTurn(array $canon, array $words): ?array
    {
        if (($canon[0] ?? null) === "you've" && ($canon[1] ?? null) === 'play'
            && ($canon[2] ?? null) === 'a' && ($canon[3] ?? null) === 'spell' && ($canon[4] ?? null) === 'this turn'
            && !isset($canon[5])
        ) {
            return [
                'kind' => 'event_occurred', 'eventId' => 'card_played', 'scope' => 'this_turn',
                'filter' => ['cardTypeIds' => ['spell'], 'tags' => [], 'lacksTags' => [], 'controller' => 'friendly', 'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => null, 'statComparisons' => []],
                'count' => null, 'sourceCardTypeIds' => null, 'phase' => null,
            ];
        }

        // "Counter a spell IF AN OPPONENT HAS PLAYED ANOTHER SPELL THIS TURN." (Crumbling
        // Sands ven-039-166) - the same event check with the other player as its subject, so
        // the only difference in the node is controller='enemy'. Written third-person ("an
        // opponent HAS played") rather than as the contraction above, which is why the
        // fixed-skeleton match could not stretch to cover it.
        //
        // "ANOTHER spell" (task-205) is an exclusion, and the countered spell is what it
        // excludes: a spell on the Chain has been Finalized (420.4.b), so the very spell the
        // counter targets HAS been played this turn and would satisfy the check on its own -
        // the card would counter any spell. The exclusion points at the target of the
        // instruction this condition guards, which this parser cannot see: it is written as a
        // dangling `target_binding`, and `SequenceEffectParser::tryParseTrailingIf()` binds it
        // to the designating instruction of the same sentence.
        if (($canon[0] ?? null) === 'a' && ($canon[1] ?? null) === 'opponent'
            && ($canon[2] ?? null) === 'have' && ($canon[3] ?? null) === 'play'
            && ($canon[4] ?? null) === 'another' && ($canon[5] ?? null) === 'spell'
            && ($canon[6] ?? null) === 'this turn' && !isset($canon[7])
        ) {
            return [
                'kind' => 'event_occurred', 'eventId' => 'card_played', 'scope' => 'this_turn',
                'filter' => ['cardTypeIds' => ['spell'], 'tags' => [], 'lacksTags' => [], 'controller' => 'enemy', 'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => ['role' => 'target_binding', 'targetBindingId' => null], 'statComparisons' => []],
                'count' => null, 'sourceCardTypeIds' => null, 'phase' => null,
            ];
        }

        return null;
    }

    // "If you've spent at least [Rainbow][Rainbow] this turn, ..."
    // (Sivir, Mercenary - sfd-143-221/sfd-143a-221, the only corpus
    // cards with this shape) - "spent" canonicalizes to Action 'lose'
    // (the same alias already noted for The Boss's "spend a buff" -
    // verified against real tokenizer output, not assumed). A RUN of
    // consecutive Symbol tokens after "at least" (one Symbol lexeme per
    // unit spent, only the any-domain 'rune_any'/Rainbow form evidenced)
    // is counted rather than read from a single numeric token - the new
    // ResourceSpentValueNode (schema 2.80).
    /**
     * @param list<string> $canon lower-cased canonical form of $words, same positions
     * @param list<LexicalToken> $words the condition's tokens, punctuation stripped
     * @return array|null a ConditionNode-shaped array, or null if this shape did not match
     */
    private function tryParseSpentThisTurn(array $canon, array $words): ?array
    {
        if (($canon[0] ?? null) === "you've" && ($canon[1] ?? null) === 'lose' && ($canon[2] ?? null) === 'at least') {
            $symbolCount = 0;
            $pos = 3;
            while (isset($words[$pos]) && $words[$pos]->type === LexicalTokenType::Symbol && $words[$pos]->canonical === 'rune_any') {
                $symbolCount++;
                $pos++;
            }
            if ($symbolCount > 0 && ($canon[$pos] ?? null) === 'this turn' && !isset($canon[$pos + 1])) {
                return [
                    'kind' => 'comparison', 'operator' => 'greater_than_or_equal',
                    'left' => ['kind' => 'resource_spent', 'resource' => 'power', 'domain' => null, 'of' => ['role' => 'controller'], 'scope' => 'this_turn', 'activityCardTypeIds' => null],
                    'right' => ['kind' => 'constant', 'amount' => $symbolCount],
                ];
            }
        }

        return null;
    }

    // "If you've spent [E]4 or more to play a spell this turn, ..."
    // (Prepared Neophyte unl-004-219, Jhin, Meticulous Killer
    // unl-089-219/unl-089a-219, the only 3 corpus cards with this
    // shape) - the SAME resource_spent comparison as Sivir just above,
    // but a SINGLE Symbol lexeme carrying its own numericValue (e.g.
    // ':rb_energy_4:' = 4) rather than a RUN of repeated one-unit
    // symbols, and scoped to a specific ACTIVITY ("to play a spell")
    // via the new activityCardTypeIds field (schema 2.90) rather than
    // counting every payment this turn unconditionally.
    /**
     * @param list<string> $canon lower-cased canonical form of $words, same positions
     * @param list<LexicalToken> $words the condition's tokens, punctuation stripped
     * @return array|null a ConditionNode-shaped array, or null if this shape did not match
     */
    private function tryParseSpentToPlaySpellThisTurn(array $canon, array $words): ?array
    {
        if (($canon[0] ?? null) === "you've" && ($canon[1] ?? null) === 'lose'
            && isset($words[2]) && $words[2]->type === LexicalTokenType::Symbol
            && ($canon[3] ?? null) === 'or' && ($canon[4] ?? null) === 'more'
            && ($canon[5] ?? null) === 'to' && ($canon[6] ?? null) === 'play'
            && ($canon[7] ?? null) === 'a' && ($canon[9] ?? null) === 'this turn'
            && !isset($canon[10])
        ) {
            $symbol = $words[2];
            $cardTypeWord = $canon[8] ?? null;
            $cardTypeIds = ['unit', 'gear', 'spell', 'rune', 'legend', 'battlefield'];
            $isEnergy = str_starts_with($symbol->raw, ':rb_energy_');
            if (in_array($cardTypeWord, $cardTypeIds, true)) {
                return [
                    'kind' => 'comparison', 'operator' => 'greater_than_or_equal',
                    'left' => [
                        'kind' => 'resource_spent',
                        'resource' => $isEnergy ? 'energy' : 'power',
                        'domain' => $isEnergy || $symbol->canonical === 'rune_any' ? null : (str_starts_with($symbol->canonical ?? '', 'rune_') ? substr($symbol->canonical, 5) : null),
                        'of' => ['role' => 'controller'], 'scope' => 'this_turn',
                        'activityCardTypeIds' => [$cardTypeWord],
                    ],
                    'right' => ['kind' => 'constant', 'amount' => $symbol->numericValue ?? 1],
                ];
            }
        }

        return null;
    }

    // "When you play a spell, if YOU SPENT [E]4 or more, ready me."
    // (Revna the Lorekeeper unl-005-219, Forgotten Library unl-211-219,
    // Virtuoso unl-181-219/unl-226-219/unl-226-star-219) - "you spent"
    // (no contraction, unlike "you've spent" above - verified against
    // real tokenizer output, not assumed) with NO trailing "this turn"
    // or activity clause at all: both are already implicit from the
    // ENCLOSING "When you play a spell," trigger this condition always
    // follows in every corpus example. scope='triggering_play' (schema
    // 2.91) rather than 'this_turn' - see that field's own $comment on
    // why reusing the cumulative per-turn reading here would be wrong.
    /**
     * @param list<string> $canon lower-cased canonical form of $words, same positions
     * @param list<LexicalToken> $words the condition's tokens, punctuation stripped
     * @return array|null a ConditionNode-shaped array, or null if this shape did not match
     */
    private function tryParseSpentOnThisPlay(array $canon, array $words): ?array
    {
        if (($canon[0] ?? null) === 'you' && ($canon[1] ?? null) === 'lose'
            && isset($words[2]) && $words[2]->type === LexicalTokenType::Symbol
            && ($canon[3] ?? null) === 'or' && ($canon[4] ?? null) === 'more'
            && !isset($canon[5])
        ) {
            $symbol = $words[2];
            $isEnergy = str_starts_with($symbol->raw, ':rb_energy_');

            return [
                'kind' => 'comparison', 'operator' => 'greater_than_or_equal',
                'left' => [
                    'kind' => 'resource_spent',
                    'resource' => $isEnergy ? 'energy' : 'power',
                    'domain' => $isEnergy || $symbol->canonical === 'rune_any' ? null : (str_starts_with($symbol->canonical ?? '', 'rune_') ? substr($symbol->canonical, 5) : null),
                    'of' => ['role' => 'controller'], 'scope' => 'triggering_play', 'activityCardTypeIds' => null,
                ],
                'right' => ['kind' => 'constant', 'amount' => $symbol->numericValue ?? 1],
            ];
        }

        return null;
    }

    // "an opponent's score is within 3 points of the Victory Score"
    // (Find Your Center, Leona Zealot, Chem-Baroness, Poppy Paragon) /
    // "your score is within..." - rule 478.3's Victory Score constant,
    // compared via the new WithinRangeConditionNode. "score" carries no
    // canonical form of its own (bare WORD, stays as-is) - reuses
    // StatRefValueNode.stat='points' (the same underlying Point Total
    // concept Draven, Showboat needed for "your points").
    /**
     * @param list<string> $canon lower-cased canonical form of $words, same positions
     * @param list<LexicalToken> $words the condition's tokens, punctuation stripped
     * @return array|null a ConditionNode-shaped array, or null if this shape did not match
     */
    private function tryParseAttackingOrDefendingAlone(array $canon, array $words): ?array
    {
        // "I have +2 Might while I'm attacking with another unit." (Crimson Pigeons unl-154-219) -
        // rule 364.3.a's Conditional Passive Ability, the attacker designation of rule 466.2.c on
        // the source AND on another friendly unit. Written with the two pieces this parser already
        // builds - the is_attacker NamedConditionId on self, and an existence of another friendly
        // unit (the excludes:self of the "alone" shape below) carrying the same designation as a
        // filter, the way TargetPhraseParser writes "an attacking unit" (namedConditions).
        if (($canon[0] ?? null) === "i'm" && in_array($canon[1] ?? null, ['attacking', 'attacker'], true)
            && array_slice($canon, 2) === ['with', 'another', 'unit']
        ) {
            return ['kind' => 'logical', 'op' => 'and', 'conditions' => [
                ['kind' => 'named', 'conditionId' => 'is_attacker', 'of' => $this->asTargetNode(['role' => 'self'])],
                ['kind' => 'existence', 'negated' => false,
                    'target' => ['bindingId' => null, 'determiner' => 'a', 'quantity' => null,
                        'filter' => ['cardTypeIds' => ['unit'], 'tags' => [], 'lacksTags' => [], 'controller' => 'friendly',
                            'namedConditions' => ['is_attacker'], 'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => ['role' => 'self']],
                        'zone' => null]],
            ]];
        }

        if (($canon[0] ?? null) === "i'm" && in_array($canon[1] ?? null, ['attacking', 'attacker'], true)
            && ($canon[2] ?? null) === 'or' && in_array($canon[3] ?? null, ['defend', 'defending', 'defender'], true)
        ) {
            // "While I'm attacking or defending alone, I have +2 Might."
            // (Wielder of Water) - rule 364.3.a's OWN canonical example of a
            // Conditional Passive Ability. "attacking"/"defending" reuse the
            // already-built is_attacker/is_defender NamedConditionIds via a
            // LogicalConditionNode(or) rather than a new pair of ids for the
            // gerund forms.
            $orCondition = ['kind' => 'logical', 'op' => 'or', 'conditions' => [
                ['kind' => 'named', 'conditionId' => 'is_attacker', 'of' => $this->asTargetNode(['role' => 'self'])],
                ['kind' => 'named', 'conditionId' => 'is_defender', 'of' => $this->asTargetNode(['role' => 'self'])],
            ]];
            if (($canon[4] ?? null) === 'alone') {
                // Rule 741.1: "A unit is alone when there are no other
                // friendly units at the same location." The "at the same
                // location" part is not captured (no clean home for it -
                // the same simplification already applied to other bare
                // "here" skips), only "no other friendly units" globally.
                $aloneCondition = [
                    'kind' => 'existence', 'negated' => true,
                    'target' => ['bindingId' => null, 'determiner' => 'each', 'quantity' => null,
                        'filter' => ['cardTypeIds' => ['unit'], 'tags' => [], 'lacksTags' => [], 'controller' => 'friendly',
                            'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => ['role' => 'self']],
                        'zone' => null],
                ];

                return ['kind' => 'logical', 'op' => 'and', 'conditions' => [$orCondition, $aloneCondition]];
            }

            return $orCondition;
        }

        return null;
    }

    // "If I died alone, draw 1." (Lonely Poro sfd-036-221, Deathknell
    // trigger; unl-221-219 - the only 2 corpus cards) - the SAME rule
    // 741.1 "alone" predicate as the attacking/defending case just
    // above, just checked RETROSPECTIVELY at the moment of death rather
    // than as an ongoing Conditional Passive Ability. "died" -> Event
    // canon 'die', not reused as a trigger verb here (this IS the
    // trigger's own condition clause, already inside a Deathknell/"When
    // I die" TriggeredAbilityNode by the time this text is parsed).
    /**
     * @param list<string> $canon lower-cased canonical form of $words, same positions
     * @param list<LexicalToken> $words the condition's tokens, punctuation stripped
     * @return array|null a ConditionNode-shaped array, or null if this shape did not match
     */
    private function tryParseDiedAlone(array $canon, array $words): ?array
    {
        if (($canon[0] ?? null) === 'i' && ($canon[1] ?? null) === 'die' && ($canon[2] ?? null) === 'alone') {
            return [
                'kind' => 'existence', 'negated' => true,
                'target' => ['bindingId' => null, 'determiner' => 'each', 'quantity' => null,
                    'filter' => ['cardTypeIds' => ['unit'], 'tags' => [], 'lacksTags' => [], 'controller' => 'friendly',
                        'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => ['role' => 'self']],
                    'zone' => null],
            ];
        }

        return null;
    }

    // "If I didn't die alone, draw 1." (Deathknell unl-156-219, the only
    // corpus card with this exact negated phrasing) - the NEGATION of "I
    // died alone" just above. "not alone" = there WERE other friendly
    // units (the card's own reminder confirms it verbatim: "I wasn't
    // alone if there were other friendly units here."), i.e. the SAME
    // existence check just NOT negated. "didn't" carries no token of its
    // own (a bare unmatched WORD, contraction not split - verified
    // against the real tokenizer).
    /**
     * @param list<string> $canon lower-cased canonical form of $words, same positions
     * @param list<LexicalToken> $words the condition's tokens, punctuation stripped
     * @return array|null a ConditionNode-shaped array, or null if this shape did not match
     */
    private function tryParseDidNotDieAlone(array $canon, array $words): ?array
    {
        if (($canon[0] ?? null) === 'i' && ($canon[1] ?? null) === "didn't"
            && ($canon[2] ?? null) === 'die' && ($canon[3] ?? null) === 'alone'
        ) {
            return [
                'kind' => 'existence', 'negated' => false,
                'target' => ['bindingId' => null, 'determiner' => 'each', 'quantity' => null,
                    'filter' => ['cardTypeIds' => ['unit'], 'tags' => [], 'lacksTags' => [], 'controller' => 'friendly',
                        'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => ['role' => 'self']],
                    'zone' => null],
            ];
        }

        return null;
    }

    /**
     * @param list<string> $canon lower-cased canonical form of $words, same positions
     * @param list<LexicalToken> $words the condition's tokens, punctuation stripped
     * @return array|null a ConditionNode-shaped array, or null if this shape did not match
     */
    private function tryParseCombatWhereAttackerAndTied(array $canon, array $words): ?array
    {
        if (array_slice($canon, 0, 11) === ['a', 'combat', 'where', 'you', 'are', 'the', 'attacker', 'ends', 'in', 'a', 'tie']) {
            // "If a combat where you are the attacker ends in a tie, recall
            // ALL units instead." (Symbol of the Solari, the only corpus
            // card mentioning ties - not a defined term in the core rules
            // doc at all, so this card's own reminder text - "Ties are
            // calculated after combat damage is dealt." - is the only
            // grounding for the concept). Two conjoined facts, both about
            // the PLAYER rather than a unit: "you are the attacker" reuses
            // is_attacker (rule 459.2.b.1/461.7.a confirm PLAYERS, not just
            // Units, gain the Attacker designation - the existing
            // is_attacker/is_defender pair was only ever exercised with
            // of=self/unit before, e.g. the "attacking or defending alone"
            // branch above, but nothing in the id's own definition restricts
            // it to units) with of=controller instead of of=self; "ends in a
            // tie" is a new combat_tied NamedConditionId, also of=controller
            // since it describes the current combat's outcome relative to
            // this ability's controller, not an intrinsic property of any
            // one object - mirrors has_played_card_this_turn/has_gained_xp_
            // this_turn's own of=controller precedent for player-scoped,
            // non-object-intrinsic named conditions.
            return ['kind' => 'logical', 'op' => 'and', 'conditions' => [
                ['kind' => 'named', 'conditionId' => 'is_attacker', 'of' => $this->asTargetNode(['role' => 'controller'])],
                ['kind' => 'named', 'conditionId' => 'combat_tied', 'of' => $this->asTargetNode(['role' => 'controller'])],
            ]];
        }

        return null;
    }

    // "I'm at a battlefield" (contraction, ONE token) vs "I AM at a
    // battlefield" (Peak Guardian: "if I am at a battlefield...") - TWO
    // separate tokens, "I" and "am" never merging the way "I'm" does.
    // Checked as two alternate leading widths rather than assuming the
    // contraction is the only surface form. "I WAS <adjective>" (Unsung
    // Hero sfd-167-221: "If I was Mighty, draw 2." - a Deathknell's own
    // condition, checked RETROSPECTIVELY at the moment of death) is the
    // SAME predicate just past tense, no new ConditionNode needed - same
    // "check the state at the moment this fires" reading as "I died
    // alone" above, just for an adjective state instead of existence.
    /**
     * @param list<string> $canon lower-cased canonical form of $words, same positions
     * @param list<LexicalToken> $words the condition's tokens, punctuation stripped
     * @return array|null a ConditionNode-shaped array, or null if this shape did not match
     */
    private function tryParseSelfStateClause(array $canon, array $words): ?array
    {
        $afterIAm = null;
        if (array_slice($canon, 0, 1) === ["i'm"]) {
            $afterIAm = array_slice($canon, 1);
        } elseif (array_slice($canon, 0, 2) === ['i', 'am']) {
            $afterIAm = array_slice($canon, 2);
        } elseif (array_slice($canon, 0, 2) === ['i', 'was']) {
            $afterIAm = array_slice($canon, 2);
        }
        if ($afterIAm !== null && $afterIAm === ['at', 'a', 'battlefield zone']) {
            // The comparison is EXACT and not a prefix, unlike the three
            // branches below it: "I'm at a battlefield WITH EXACTLY ONE OTHER
            // UNIT YOU CONTROL" (Sacred Protector ven-129-166, reached since
            // StaticAbilityParser reads a trailing "unless") is a NARROWER
            // predicate, and answering `is_at_battlefield` to it would say
            // TRUE where the card says false - lifting a restriction the card
            // keeps. Falling through leaves an UnresolvedConditionNode, which
            // is an avowal a reader can refuse by name. The 15 corpus cards
            // that phrase the plain check ("Use this ability only while I'm at
            // a battlefield.") end exactly there and are untouched.
            // "Use this ability only while I'm at a battlefield." (Caitlyn,
            // Patrolling - 15 corpus cards for this exact phrase) - a
            // LOCATION state check on self (positioned at a battlefield, as
            // opposed to base or elsewhere), distinct from an
            // ExistenceConditionNode (which checks OTHER objects exist, not
            // self's own location).
            return ['kind' => 'named', 'conditionId' => 'is_at_battlefield', 'of' => $this->asTargetNode(['role' => 'self'])];
        }

        if ($afterIAm !== null && array_slice($afterIAm, 0, 1) === ['mighty']) {
            // "While I'm [Mighty], I have [Deflect]..." (Fiora, Victorious) -
            // rule 706's is_mighty predicate, already declared in the schema
            // and already wired for TargetPhraseParser's adjective-filter
            // position ("a Mighty unit"), but never for THIS Conditional
            // Passive Ability subject position (rule 364.3.a) until now -
            // the only corpus card using "I'm/I am Mighty" as a standalone
            // static condition rather than a target filter adjective.
            return ['kind' => 'named', 'conditionId' => 'is_mighty', 'of' => $this->asTargetNode(['role' => 'self'])];
        }

        $timesWord = $afterIAm[1] ?? '';

        if ($afterIAm !== null && ($afterIAm[0] ?? null) === 'empowered'
            && (isset(self::NUMBER_WORDS[$timesWord]) || ctype_digit($timesWord))
            && in_array($afterIAm[2] ?? null, ['time', 'times'], true)
        ) {
            // "While I'm [Empowered] three times, I have [Deflect 3] and [Ganking]." (Kayle,
            // Justified ven-134-166/ven-185-166, task-200) - rule 442.1.c.1 lets a Game Object be
            // Empowered several times, so "three times" is a COUNT of the Empowered status, not the
            // binary state: answering `is_empowered` would grant both keywords from the first
            // Empower on. The count reached (>=), the reading of "N times" in a passive (364.3.a);
            // under the card's own bound ("up to three times") it is also the exact count.
            return [
                'kind' => 'comparison',
                'operator' => 'greater_than_or_equal',
                'left' => [
                    'kind' => 'stat_ref',
                    'stat' => 'empowered',
                    'of' => $this->asTargetNode(['role' => 'self']),
                    'aggregation' => null,
                ],
                'right' => [
                    'kind' => 'constant',
                    'amount' => self::NUMBER_WORDS[$timesWord] ?? (int) $timesWord,
                ],
            ];
        }

        if ($afterIAm !== null && array_slice($afterIAm, 0, 1) === ['empowered']) {
            // "When I move, you may deal 1 to a unit at a battlefield I moved
            // to or from. If I'm [Empowered], deal 2 instead." (Akali, Deadly
            // Weapon ven-021-166/ven-021a-166) - rule 828's Empowered STATUS
            // checked on self, the same is_empowered NamedConditionId the
            // Empowered keyword's own dependent ability is gated on
            // (KeywordAbilityResolver::empoweredCondition). Sits beside
            // 'mighty' above rather than in ADJECTIVE_STATE_WORDS because that
            // table serves the BOUND-reference position ("if it's stunned"),
            // and no corpus card yet writes "if it's Empowered" about another
            // object - ven-127-166's "If it's [Empowered], disempower it" does,
            // so this is the next place to extend when that card is reached.
            // "Empowered" has no Lexicon entry and stays a plain Word token
            // (verified by running the Lexer on the real card text), so the
            // lower-cased canonical IS the raw word here.
            return ['kind' => 'named', 'conditionId' => 'is_empowered', 'of' => $this->asTargetNode(['role' => 'self'])];
        }

        if ($afterIAm !== null && array_slice($afterIAm, 0, 2) === ['in', 'combat']) {
            // "While I'm in combat, friendly spells cost..." (Vex, Cheerless
            // sfd-146-221, the only corpus card with this exact self-condition
            // phrasing) - rule 741.3: "A unit is in combat if it is occupying
            // a battlefield where combat is ongoing and has a combat
            // designation." Broader than is_attacker/is_defender (true for
            // EITHER), modeled as its own NamedConditionId (is_in_combat,
            // schema 2.81) since the card text uses the rule's own general
            // term rather than naming a specific designation.
            return ['kind' => 'named', 'conditionId' => 'is_in_combat', 'of' => $this->asTargetNode(['role' => 'self'])];
        }

        if ($afterIAm !== null && array_slice($afterIAm, 0, 2) === ['in', 'a'] && ($afterIAm[2] ?? null) === 'showdown') {
            // "While I'm in a showdown, your spells have [Repeat] ..."
            // (Syndra, Transcendent unl-146-219, the only corpus card with
            // this self-condition phrasing) - a Showdown is a formally-named
            // game state (rules 144.1.c/154/806: a contested-battlefield
            // resolution window during which some actions are restricted).
            // "I'm in a showdown" checks self's own participation in one, the
            // SAME self-state-check shape as is_in_combat just above (rule
            // 741.3), modeled as its own NamedConditionId since the card text
            // uses the rule's own term rather than a combat designation.
            return ['kind' => 'named', 'conditionId' => 'is_in_showdown', 'of' => $this->asTargetNode(['role' => 'self'])];
        }

        return null;
    }

    // "If I have moved twice this turn, I don't take damage." (Kayn,
    // Unleashed) - an OrdinalOccurrenceConditionNode (rule 383.1) used
    // as a STANDALONE Static condition rather than embedded in
    // TriggerNode.filters, the one case that needs eventId set (schema
    // 2.53) since there is no enclosing trigger to borrow the counted
    // event from otherwise. Only 'move'->'move_completed' evidenced -
    // not generalized to other verbs without a second corpus example to
    // confirm the mapping.
    /**
     * @param list<string> $canon lower-cased canonical form of $words, same positions
     * @param list<LexicalToken> $words the condition's tokens, punctuation stripped
     * @return array|null a ConditionNode-shaped array, or null if this shape did not match
     */
    private function tryParseMovedNTimesThisTurn(array $canon, array $words): ?array
    {
        if (array_slice($canon, 0, 2) === ['i', 'have'] && ($canon[2] ?? null) === 'move') {
            $ordinal = match ($canon[3] ?? null) {
                'once' => 1,
                'twice' => 2,
                default => null,
            };
            if ($ordinal === null && ctype_digit($canon[3] ?? '') && ($canon[4] ?? null) === 'times') {
                $ordinal = (int) $canon[3];
                $timesConsumed = 2;
            } else {
                $timesConsumed = 1;
            }
            if ($ordinal !== null && array_slice($canon, 3 + $timesConsumed, 1) === ['this turn']) {
                // Schema 2.164 - `of` names WHO moved: this shape only ever reads "I have moved",
                // and the node said nothing of it, so a reader had to know the parser to know the
                // count was the source's own (Kayn, Unleashed ogn-189-298).
                return [
                    'kind' => 'ordinal_occurrence', 'ordinal' => $ordinal, 'scope' => 'this_turn',
                    'eventId' => 'move_completed', 'phase' => null, 'of' => ['role' => 'self'],
                ];
            }
        }

        return null;
    }

    /**
     * @param list<string> $canon lower-cased canonical form of $words, same positions
     * @param list<LexicalToken> $words the condition's tokens, punctuation stripped
     * @return array|null a ConditionNode-shaped array, or null if this shape did not match
     */
    private function tryParseScoreWithinVictoryRange(array $canon, array $words): ?array
    {
        $who = null;
        $rest = null;
        if (array_slice($canon, 0, 2) === ['a', "opponent's"]) {
            $who = ['role' => 'all_opponents'];
            $rest = array_slice($canon, 2);
        } elseif (($canon[0] ?? null) === 'your') {
            $who = ['role' => 'controller'];
            $rest = array_slice($canon, 1);
        }
        // "If your score is NOT within 3 points of the Victory Score, I enter
        // ready." (Corrupted Dragon, ven-091-166) - the negated reading of
        // the same proximity check, wrapped in the existing 'not'
        // LogicalConditionNode rather than given a flag of its own, matching
        // how every other negation in this class is expressed.
        $negated = false;
        if ($who !== null && $rest !== null && array_slice($rest, 0, 3) === ['score', 'is', 'not']) {
            $negated = true;
            $rest = [...array_slice($rest, 0, 2), ...array_slice($rest, 3)];
        }
        if ($who !== null && $rest !== null && array_slice($rest, 0, 3) === ['score', 'is', 'within']
            && ctype_digit($rest[3] ?? '') && array_slice($rest, 4, 2) === ['points', 'of']
            && array_slice($rest, 6, 3) === ['the', 'victory', 'score']
        ) {
            $within = [
                'kind' => 'within_range',
                'value' => ['kind' => 'stat_ref', 'stat' => 'points', 'of' => TargetNodeFactory::forReference($who), 'aggregation' => null],
                'of' => ['kind' => 'victory_score'],
                'range' => ['kind' => 'constant', 'amount' => (int) $rest[3]],
            ];

            return $negated ? ['kind' => 'logical', 'op' => 'not', 'conditions' => [$within]] : $within;
        }

        return null;
    }

    // "If you have two or fewer cards in your hand, I enter ready."
    // (Dunebreaker, sfd-027-221, the only corpus card with this shape) -
    // hand_size is already a StatRefValueNode stat (added for "your
    // Mights"/points-style comparisons elsewhere), just never wired to a
    // "you have N (or fewer/or more) cards in your hand" sentence
    // before. Reuses ComparisonConditionNode rather than a new node -
    // the same shape "N or more excess damage" below already uses for
    // its own "or" comparator.
    /**
     * @param list<string> $canon lower-cased canonical form of $words, same positions
     * @param list<LexicalToken> $words the condition's tokens, punctuation stripped
     * @return array|null a ConditionNode-shaped array, or null if this shape did not match
     */
    /**
     * "<target> HAVE TOTAL MIGHT <N> OR MORE/LESS" — a sum across a selection.
     *
     * "draw 1 if YOUR OTHER UNITS HAVE TOTAL MIGHT 5 OR MORE" (Kinkou Initiate unl-097-219).
     * The word "total" is what makes it a sum rather than a per-unit threshold — five 1 [M]
     * units satisfy it and none of them satisfies it alone — which is the same distinction
     * `aggregation: 'sum'` records for the filter form of this phrase in TargetPhraseParser.
     * Here it lands on a ComparisonConditionNode instead, since the clause is a gate on the
     * effect rather than a narrowing of a selection.
     *
     * @param list<string> $canon
     *
     * @return array<string, mixed>|null
     */
    /**
     * "MY MIGHT IS GREATER THAN THE TOTAL MIGHT OF <target>" — the source's own stat against
     * a sum across a selection.
     *
     * "move me there if MY MIGHT IS GREATER THAN THE TOTAL MIGHT OF ENEMY UNITS THERE"
     * (Maduli the Gatekeeper unl-144-219). Both sides are Might, but they are read
     * differently: the left is one object's, the right an aggregate over many, which is the
     * distinction `aggregation: 'sum'` carries and the reason the two-constant comparison
     * shapes elsewhere in this class cannot express it.
     *
     * "greater than" is ONE Operator token (canonical with the space), like "up to" and "less
     * than" before it — checked at the tokenizer.
     *
     * @param list<string> $canon
     *
     * @return array<string, mixed>|null
     */
    private function tryParseOwnMightAgainstTotal(array $canon): ?array
    {
        if (array_slice($canon, 0, 6) !== ['my', 'might', 'is', 'greater than', 'the', 'total']
            || ($canon[6] ?? null) !== 'might'
            || ($canon[7] ?? null) !== 'of'
        ) {
            return null;
        }

        $subject = $this->targetParser->parse(array_slice($canon, 8));
        if ($subject === null) {
            return null;
        }

        return [
            'kind' => 'comparison',
            'operator' => 'greater_than',
            'left' => [
                'kind' => 'stat_ref', 'stat' => 'might',
                'of' => $this->asTargetNode(['role' => 'self']), 'aggregation' => null,
            ],
            'right' => [
                'kind' => 'stat_ref', 'stat' => 'might',
                'of' => $subject['target'], 'aggregation' => 'sum',
            ],
        ];
    }

    private function tryParseTotalMightComparison(array $canon): ?array
    {
        $haveAt = array_search('have', $canon, true);
        if ($haveAt === false || $haveAt === 0
            || array_slice($canon, $haveAt + 1, 2) !== ['total', 'might']
            || !ctype_digit($canon[$haveAt + 3] ?? '')
            || ($canon[$haveAt + 4] ?? null) !== 'or'
            || !in_array($canon[$haveAt + 5] ?? null, ['more', 'less'], true)
        ) {
            return null;
        }

        $subject = $this->targetParser->parse(array_slice($canon, 0, $haveAt));
        if ($subject === null || $subject['consumed'] !== $haveAt) {
            return null;
        }

        return [
            'kind' => 'comparison',
            'operator' => $canon[$haveAt + 5] === 'more' ? 'greater_than_or_equal' : 'less_than_or_equal',
            'left' => [
                'kind' => 'stat_ref', 'stat' => 'might',
                'of' => $subject['target'], 'aggregation' => 'sum',
            ],
            'right' => ['kind' => 'constant', 'amount' => (int) $canon[$haveAt + 3]],
        ];
    }

    private function tryParseHandSizeComparison(array $canon, array $words): ?array
    {
        if (($canon[0] ?? null) === 'you' && ($canon[1] ?? null) === 'have'
            && (ctype_digit($canon[2] ?? '') || isset(self::NUMBER_WORDS[$canon[2] ?? '']))
            && ($canon[3] ?? null) === 'or' && in_array($canon[4] ?? null, ['fewer', 'more'], true)
            && ($canon[5] ?? null) === 'card' && array_slice($canon, 6, 3) === ['in', 'your', 'hand']
        ) {
            $amount = ctype_digit($canon[2]) ? (int) $canon[2] : self::NUMBER_WORDS[$canon[2]];

            return [
                'kind' => 'comparison',
                'operator' => $canon[4] === 'fewer' ? 'less_than_or_equal' : 'greater_than_or_equal',
                'left' => ['kind' => 'stat_ref', 'stat' => 'hand_size', 'of' => $this->asTargetNode(['role' => 'controller']), 'aggregation' => null],
                'right' => ['kind' => 'constant', 'amount' => $amount],
            ];
        }

        return null;
    }

    // "if you have exactly 4 cards in hand and exactly 4 units at
    // battlefields, you win the game." (Gutter Palace, unl-088-219, the
    // only corpus card with this shape) - a compound win condition
    // (rule 323.1) joining TWO independent counts with "and", the
    // second ELLIPTICALLY sharing "you have" from the first ("exactly 4
    // units at battlefields" has no verb of its own - "battlefields"
    // canonicalizes to the OBJECT/cardTypeId token 'battlefield', not a
    // ZONE, confirmed against real tokenizer output). "at battlefields" is
    // RECORDED as the bare plural `TargetPhraseParser` writes (schema 2.162,
    // `zone.allLocations`) since task-159: dropped, the count read the whole
    // Board - Base included - the day `win_game` became executable, i.e. a
    // strictly WIDER condition than the card prints.
    // "exactly" canonicalizes to its own OPERATOR token 'equal' -
    // distinct from the "N or fewer/more" branch just above, which only
    // ever sees a bare digit/number-word in that position. Represented
    // as LogicalConditionNode(and) over a ComparisonConditionNode
    // (hand_size) and an ExistenceConditionNode whose target COUNTS
    // rather than merely checks presence (determiner='exactly' already
    // supports this, no new ConditionNode kind needed).
    /**
     * @param list<string> $canon lower-cased canonical form of $words, same positions
     * @param list<LexicalToken> $words the condition's tokens, punctuation stripped
     * @return array|null a ConditionNode-shaped array, or null if this shape did not match
     */
    private function tryParseExactHandAndUnitCounts(array $canon, array $words): ?array
    {
        if (array_slice($canon, 0, 3) === ['you', 'have', 'equal']
            && ctype_digit($canon[3] ?? '')
            && array_slice($canon, 4, 3) === ['card', 'in', 'hand']
            && ($canon[7] ?? null) === 'and'
            && ($canon[8] ?? null) === 'equal'
            && ctype_digit($canon[9] ?? '')
            && ($canon[10] ?? null) === 'unit'
            && ($canon[11] ?? null) === 'at'
            && ($canon[12] ?? null) === 'battlefield'
            && !isset($canon[13])
        ) {
            $handCount = (int) $canon[3];
            $unitCount = (int) $canon[9];

            return ['kind' => 'logical', 'op' => 'and', 'conditions' => [
                [
                    'kind' => 'comparison', 'operator' => 'equals',
                    'left' => ['kind' => 'stat_ref', 'stat' => 'hand_size', 'of' => $this->asTargetNode(['role' => 'controller']), 'aggregation' => null],
                    'right' => ['kind' => 'constant', 'amount' => $handCount],
                ],
                [
                    'kind' => 'existence', 'negated' => false,
                    'target' => [
                        'bindingId' => null, 'determiner' => 'exactly', 'quantity' => ['kind' => 'constant', 'amount' => $unitCount],
                        'filter' => ['cardTypeIds' => ['unit'], 'tags' => [], 'lacksTags' => [], 'controller' => 'friendly', 'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => null, 'statComparisons' => []],
                        'zone' => ['zoneId' => 'battlefield', 'owner' => null, 'location' => null, 'allLocations' => true],
                        'reference' => null,
                    ],
                ],
            ]];
        }

        return null;
    }

    /**
     * @param list<string> $canon lower-cased canonical form of $words, same positions
     * @param list<LexicalToken> $words the condition's tokens, punctuation stripped
     * @return array|null a ConditionNode-shaped array, or null if this shape did not match
     */
    // "if I haven't been dealt damage this turn" (Affectionate Poro,
    // ven-024-166, the only corpus card with this shape) - a per-OBJECT
    // per-turn history predicate about self, so it joins the
    // NamedConditionId family rather than becoming an
    // EventOccurredConditionNode: that node constrains the affected object
    // through a SelectorFilterNode, which has no way to say "and that object
    // is this very card" (its controller/type/tag vocabulary describes
    // CATEGORIES of object, never identity). Same shape as the existing
    // per-player history predicates has_played_card_this_turn /
    // has_discarded_card_this_turn / has_gained_xp_this_turn, just with
    // of=self instead of of=controller. Negation via the existing 'not'
    // LogicalConditionNode, exactly as the Empower keyword's own "Use only
    // if not Empowered" restriction already negates is_empowered - the enum
    // stays positive-only, as everywhere else here.
    /**
     * @param list<string> $canon lower-cased canonical form of $words, same positions
     * @param list<LexicalToken> $words the condition's tokens, punctuation stripped
     * @return array|null a ConditionNode-shaped array, or null if this shape did not match
     */
    private function tryParseNotDealtDamageThisTurn(array $canon, array $words): ?array
    {
        if ($canon !== ['i', "haven't", 'been', 'deal', 'damage', 'this turn']) {
            return null;
        }

        return ['kind' => 'logical', 'op' => 'not', 'conditions' => [[
            'kind' => 'named',
            'conditionId' => 'has_been_dealt_damage_this_turn',
            'of' => $this->asTargetNode(['role' => 'self']),
        ]]];
    }

    private function tryParseAssignedDamageThisTurn(array $canon, array $words): ?array
    {
        if (($canon[0] ?? null) === 'you' && ($canon[1] ?? null) === 'assigned'
            && ctype_digit($canon[2] ?? '') && array_slice($canon, 3, 2) === ['or', 'more']
            && array_slice($canon, 5, 2) === ['excess', 'damage']
        ) {
            // "if you assigned 5 or more excess damage to enemy units"
            // (Tryndamere, Barbarian) - "excess damage" is not a formally-
            // defined CoreRules term, a card-text-level concept (commonly
            // "overkill" damage in other TCGs) tracked as a runtime combat-
            // resolution value. "assigned" carries no canonical form of its
            // own (verified against real tokenizer output, not assumed).
            //
            // Bare "if you assigned 3 or more excess damage" with NO "to
            // <target>" trailing at all (Piltover Enforcer unl-187-219/
            // unl-229-219/unl-229-star-219, Trapping Grounds unl-217-219,
            // Yeti Brawler unl-018-219) is actually the MAJORITY phrasing (5
            // of 6 corpus cards) - Tryndamere's own "to enemy units" is the
            // outlier. ExcessDamageValueNode.to widened to nullable (schema
            // 2.92) rather than guessing a target filter with no target
            // words to ground it in.
            if (!isset($canon[7])) {
                return [
                    'kind' => 'comparison', 'operator' => 'greater_than_or_equal',
                    'left' => ['kind' => 'excess_damage_assigned', 'by' => ['role' => 'controller'], 'to' => null],
                    'right' => ['kind' => 'constant', 'amount' => (int) $canon[2]],
                ];
            }
            if (($canon[7] ?? null) === 'to') {
                $targetMatch = $this->targetParser->parse(array_slice($canon, 8));
                if ($targetMatch !== null) {
                    return [
                        'kind' => 'comparison', 'operator' => 'greater_than_or_equal',
                        'left' => ['kind' => 'excess_damage_assigned', 'by' => ['role' => 'controller'], 'to' => $targetMatch['target']],
                        'right' => ['kind' => 'constant', 'amount' => (int) $canon[2]],
                    ];
                }
            }
        }

        if ($canon === ['this', 'kill', 'it']) {
            // "If this kills it, draw 1." (Disintegrate) - "it" no longer
            // existing once the just-dealt damage is lethal. Reuses
            // ExistenceConditionNode(negated) rather than a new outcome-check
            // ConditionNode kind. "If it would die this turn, banish it
            // instead." (Smite) used to land here too, and is NOT the same
            // check: it is a rule-390.3 Delayed Replacement, built by
            // SequenceEffectParser::splitIfItWouldDieThisTurn() since task-144.
            return [
                'kind' => 'existence',
                'negated' => true,
                'target' => TargetNodeFactory::forReference(['role' => 'target_binding', 'targetBindingId' => null]),
            ];
        }

        if (array_slice($canon, 0, 5) === ['you', 'pay', 'the', 'additional', 'cost']
            || array_slice($canon, 0, 5) === ['you', 'pay', 'my', 'additional', 'cost']
        ) {
            // "you paid MY additional cost" (Safety Inspector) - a corpus
            // variant using "my" instead of "the", found by testing this
            // exact phrase and seeing it fail despite looking identical to
            // the already-handled case.
            return [
                'kind' => 'named',
                'conditionId' => 'paid_additional_cost',
                'of' => ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null],
            ];
        }

        return null;
    }

    /**
     * @param list<string> $canon lower-cased canonical form of $words, same positions
     * @param list<LexicalToken> $words the condition's tokens, punctuation stripped
     * @return array|null a ConditionNode-shaped array, or null if this shape did not match
     */
    private function tryParseSubjectAdjectiveState(array $canon, array $words): ?array
    {
        // "Reveal the top card of your Main Deck. IF IT HAS THAT TYPE, recycle it." (Scrutinizing Scope rad-064-167,
        // task-228) - rule 760: the type a player guessed earlier in the same effect (a `name_tag` of `card_type`),
        // checked on the object "it" names - the type twin of "a unit with the named tag" (`hasNamedTag`). Left
        // dangling for the antecedent pass like every bare "it".
        if ($canon === ['it', 'have', 'that', 'type']) {
            return [
                'kind' => 'matches_filter',
                'of' => ['role' => 'target_binding', 'targetBindingId' => null],
                'filter' => [
                    'cardTypeIds' => [], 'tags' => [], 'lacksTags' => [], 'controller' => null, 'namedConditions' => [],
                    'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => null, 'statComparisons' => [],
                    'hasNamedTag' => null, 'hasNamedType' => true,
                ],
            ];
        }

        $pos = null;
        $selfLead = false;
        if (($canon[0] ?? null) === "it's") {
            $pos = 1;
        } elseif (($canon[0] ?? null) === 'it' && in_array($canon[1] ?? null, ['is', 'was'], true)) {
            $pos = 2;
        } elseif (array_slice($canon, 0, 3) === ['the', 'play', 'card'] && in_array($canon[3] ?? null, ['is', 'was'], true)) {
            // "If the played card is a unit, you may play it here." (Rek'Sai,
            // Swarm Queen sfd-170-221/sfd-170a-221) - "the played card"
            // refers back to whichever card the PRECEDING "You may play
            // one." sentence chose (from among the revealed cards) - a
            // dangling target_binding (targetBindingId: null), the SAME
            // general pronoun->binding gap already documented elsewhere
            // (TargetNode.bindingId's own notes) rather than a newly wired
            // real binding; "the played card" is just a differently-worded
            // pronoun for the same not-yet-generally-solved antecedent
            // problem "it"/"its" already hit, not a new grammar shape.
            $pos = 4;
        } elseif (($canon[0] ?? null) === 'this' && in_array($canon[1] ?? null, ['is', 'was'], true)) {
            // "Opponents' spells cost [E]1 more. IF THIS IS [EMPOWERED], they
            // cost [E]1[Rainbow] more instead." (Helm of Suppression,
            // ven-045-166) - "this" is the SOURCE CARD, exactly like "I"/"I'm"
            // just below, not a bound reference: a Gear says "this" where a
            // Unit says "I" (the same split already visible in the Empower
            // reminder texts, "Empower this" vs "Empower me").
            $pos = 2;
            $selfLead = true;
        } elseif (($canon[0] ?? null) === "i'm" || (($canon[0] ?? null) === 'i' && ($canon[1] ?? null) === 'am')) {
            // "While I'm buffed", "While I'm Mighty" - the source card's own
            // state, same adjective/type-check machinery as "it's X", just
            // self instead of a bound reference.
            $pos = ($canon[0] ?? null) === "i'm" ? 1 : 2;
            $selfLead = true;
        }
        if ($pos !== null) {
            if (($canon[$pos] ?? null) === 'already') {
                $pos++;
            }
            $boundReference = $selfLead ? ['role' => 'self'] : ['role' => 'target_binding', 'targetBindingId' => null];

            $rest = array_slice($canon, $pos);
            if (isset(self::ADJECTIVE_STATE_WORDS[$rest[0] ?? null])) {
                return ['kind' => 'named', 'conditionId' => self::ADJECTIVE_STATE_WORDS[$rest[0]], 'of' => $this->asTargetNode($boundReference)];
            }

            $targetMatch = $this->targetParser->parse($rest);
            if ($targetMatch !== null && ($targetMatch['target']['filter']['cardTypeIds'] !== [] || $targetMatch['target']['filter']['tags'] !== [])) {
                return [
                    'kind' => 'matches_filter',
                    'of' => $boundReference,
                    'filter' => $targetMatch['target']['filter'],
                ];
            }
        }

        return null;
    }

    /**
     * "If you control FEWER RUNES THAN AN OPPONENT at the start of your
     * Beginning Phase, ..." (Forsaken Baccai ven-005-166, Oasis Raider
     * ven-006-166) - a comparison between TWO COUNTS, not an existence check.
     *
     * Checked immediately before tryParseSubjectExistenceOrEvent because both
     * open on "you control": that method would otherwise match first and read
     * the whole thing as "there exists a rune you control", silently dropping
     * the entire "fewer ... than an opponent" comparison while still resolving.
     *
     * Both sides count the SAME object phrase, differing only in controller
     * (rule 355.4's own reading of "than an opponent": the opponent's count of
     * that same thing). ComparisonConditionNode + CountValueNode both already
     * existed; nothing new was needed in the schema. "fewer" is the only
     * spelling evidenced - "more" is accepted here because it is the same
     * grammar with the operator flipped, not a guess about a different shape.
     *
     * The trailing phase clause is NOT this method's concern: it is split off
     * upstream by StaticAbilityParser::tryParsePhaseTriggerInsideCondition,
     * which turns it into the ability's trigger. This method only ever sees
     * "you control fewer runes than a opponent" ("an" canonicalizes to "a").
     *
     * @param list<string> $canon lower-cased canonical form, punctuation stripped
     * @return array|null a ConditionNode-shaped array, or null if this shape did not match
     */
    private function tryParseControlCountComparison(array $canon): ?array
    {
        if (($canon[0] ?? null) !== 'you'
            || !in_array($canon[1] ?? null, ['control', 'controller', 'have'], true)
            || !in_array($canon[2] ?? null, ['fewer', 'more'], true)
        ) {
            return null;
        }

        $objectMatch = $this->targetParser->parse(array_slice($canon, 3));
        if ($objectMatch === null) {
            return null;
        }

        $rest = array_slice($canon, 3 + $objectMatch['consumed']);
        // Only the "an opponent" comparand is evidenced; anything else (a
        // named player, a number, another object phrase) is a different
        // comparison that must not be force-fitted into this one.
        if ($rest !== ['than', 'a', 'opponent'] && $rest !== ['than', 'opponent']) {
            return null;
        }

        // The controller lives on the FILTER, never on the TargetNode itself
        // (TargetNode has no such property - setting one there produces a node
        // that resolves fine but is invalid against the schema, which
        // CardAstSchemaContractTest catches).
        $countOf = static function (array $target, string $controller): array {
            $target['filter']['controller'] = $controller;

            return ['kind' => 'count', 'of' => $target];
        };

        return [
            'kind' => 'comparison',
            'operator' => $canon[2] === 'fewer' ? 'less_than' : 'greater_than',
            'left' => $countOf($objectMatch['target'], 'friendly'),
            'right' => $countOf($objectMatch['target'], 'enemy'),
        ];
    }

    /**
     * <a id="you-control-no"></a>
     * "I enter ready if YOU CONTROL NO OTHER UNITS." (Disposal Expert, rad-093-167, task-223 - the only corpus card) -
     * an ABSENCE over the controller's whole Board, no location written: neither "here" nor the "alone" of rule
     * 740.2.a, which is per location. Written as the count the engine already reads (`at_most 0`, the
     * `CountMatches` of ExistenceConditionShape), the "other" staying on the filter as `excludes: self`, the way
     * "you have exactly N other units" is written above. Without the leading "you control no" this returns null.
     *
     * @param list<string> $canon
     * @return array<string, mixed>|null a ConditionNode-shaped array, or null
     */
    private function tryParseYouControlNone(array $canon): ?array
    {
        if (($canon[0] ?? null) !== 'you' || !in_array($canon[1] ?? null, ['control', 'controller'], true)
            || ($canon[2] ?? null) !== 'no'
        ) {
            return null;
        }

        $rest = array_slice($canon, 3);
        $match = $rest === [] ? null : $this->targetParser->parse($rest);
        if ($match === null || $match['consumed'] !== count($rest)
            || !is_array($match['target']['filter'] ?? null)
            || ($match['target']['filter']['cardTypeIds'] ?? []) === []
        ) {
            return null;
        }

        $target = $match['target'];
        $target['determiner'] = 'at_most';
        $target['quantity'] = ['kind' => 'constant', 'amount' => 0];
        $target['filter']['controller'] ??= 'friendly';

        return ['kind' => 'existence', 'negated' => false, 'target' => $target];
    }

    // "you control/have X", "an opponent controls X", "a player has X" -
    // existence, generalized beyond just "you" (found via "an opponent
    // controls a stunned unit" - "controls" canonicalizes to 'controller',
    // not 'control', a third form alongside "control"/"have"). Reflects
    // the subject into the target's controller filter when it isn't
    // already more specific (a bare "opponent"/"you" subject implies the
    // existing unit belongs to that same player).
    /**
     * @param list<string> $canon lower-cased canonical form of $words, same positions
     * @param list<LexicalToken> $words the condition's tokens, punctuation stripped
     * @return array|null a ConditionNode-shaped array, or null if this shape did not match
     */
    private function tryParseSubjectExistenceOrEvent(array $canon, array $words): ?array
    {
        $existenceControllerHint = null;
        $existencePos = null;
        if (($canon[0] ?? null) === 'you' && in_array($canon[1] ?? null, ['control', 'controller', 'have'], true)) {
            $existenceControllerHint = 'friendly';
            $existencePos = 2;
        } elseif (($canon[0] ?? null) === 'opponent' && in_array($canon[1] ?? null, ['control', 'controller', 'have'], true)) {
            $existenceControllerHint = 'enemy';
            $existencePos = 2;
        } elseif (($canon[0] ?? null) === 'a' && ($canon[1] ?? null) === 'opponent' && in_array($canon[2] ?? null, ['control', 'controller', 'have'], true)) {
            // "an opponent controls X" - "an" canonicalizes to "a" (same
            // determiner-canonicalization surprise as the permission-phrase
            // table earlier), so the article is NOT dropped and sits at
            // index 0, unlike the bare "opponent controls X" case above.
            $existenceControllerHint = 'enemy';
            $existencePos = 3;
        } elseif (($canon[0] ?? null) === 'a' && ($canon[1] ?? null) === 'player' && in_array($canon[2] ?? null, ['controls', 'controller', 'has'], true)) {
            $existencePos = 3;
        }
        // "an enemy unit has died this turn" (Spoils of War) / "a unit died
        // this turn" (Towering Pairofant) - a HISTORICAL event check
        // ("died" -> EVENT canon 'die', the SAME TriggerVerbMap mapping to
        // 'permanent_killed' used for ordinary "When a unit dies" triggers),
        // distinct from the existence branch below (checks CURRENT board
        // presence, not a past event). "has" is optional (present in one
        // corpus card, absent in the other).
        $eventSubjectMatch = $this->targetParser->parse($canon);
        if ($eventSubjectMatch !== null) {
            $afterSubject = array_slice($canon, $eventSubjectMatch['consumed']);
            if (($afterSubject[0] ?? null) === 'have') {
                $afterSubject = array_slice($afterSubject, 1);
            }
            if (($afterSubject[0] ?? null) === 'die' && ($afterSubject[1] ?? null) === 'this turn') {
                return [
                    'kind' => 'event_occurred',
                    'eventId' => 'permanent_killed',
                    'filter' => $eventSubjectMatch['target']['filter'],
                    'scope' => 'this_turn',
                    'count' => null,
                    'sourceCardTypeIds' => null,
                    'phase' => null,
                ];
            }

            // "a friendly unit died DURING YOUR BEGINNING PHASE this turn"
            // (Shadow Watcher, unl-037-219, the only corpus card with this
            // exact embedded-condition shape) - the SAME died-this-turn
            // check as just above, narrowed to a specific phase window via
            // the new 'phase' field (schema 2.93) rather than a separate
            // node - "during your X Phase" only ever narrows an already-
            // this_turn-scoped check in the corpus, never appears alone.
            if (($afterSubject[0] ?? null) === 'die' && ($afterSubject[1] ?? null) === 'during'
                && ($afterSubject[2] ?? null) === 'your' && isset(self::PHASE_WORDS[$afterSubject[3] ?? ''])
                && ($afterSubject[4] ?? null) === 'this turn'
            ) {
                return [
                    'kind' => 'event_occurred',
                    'eventId' => 'permanent_killed',
                    'filter' => $eventSubjectMatch['target']['filter'],
                    'scope' => 'this_turn',
                    'count' => null,
                    'sourceCardTypeIds' => null,
                    'phase' => self::PHASE_WORDS[$afterSubject[3]],
                ];
            }
        }

        if ($existencePos !== null) {
            $existenceWords = array_slice($canon, $existencePos);
            $targetMatch = $this->targetParser->parse($existenceWords);
            if ($targetMatch !== null) {
                // Whatever the target parser did not consume is gone, and this branch never
                // looked: "you control a battlefield WITH EXACTLY TWO UNITS THERE" (Keeper of
                // Law ven-119-166) becomes "you control a battlefield", a condition true far
                // more often than the card's. The branch that reads the trailing condition on
                // a cost reduction stops reporting such a card the moment this one answers, so
                // without this site a partial answer would read as a complete one - the exact
                // failure mode step 11 exists to close.
                $leftover = array_slice($existenceWords, $targetMatch['consumed']);
                $target = $targetMatch['target'];
                $occupants = $this->battlefieldOccupantCount($target, $leftover);
                if ($occupants !== null) {
                    $target['filter']['containsFilter'] = $occupants[0];
                    $target['filter']['containsCount'] = $occupants[1];
                    $targetMatch['target'] = $target;
                    $leftover = [];
                }
                if ($leftover !== []) {
                    $this->discardJournal?->record(
                        'InEffectConditionParser::existenceQualifier',
                        'a qualifier on the existence condition is dropped, so the condition holds more often than the card allows',
                        implode(' ', $leftover),
                    );
                }

                $target = $targetMatch['target'];
                // $target['filter'] is (object) [] (a stdClass, not an array)
                // when the matched target came from TargetPhraseParser's
                // pronoun branch (e.g. "you control it") - array-style access
                // on a stdClass throws, caught only by a real PHP run
                // ("Cannot use object of type stdClass as array"), not by the
                // hand-written Python mirror (dicts don't have this
                // distinction). A pronoun target has no meaningful filter to
                // inject a controller hint into anyway - its 'reference'
                // field already carries everything needed.
                if ($existenceControllerHint !== null && is_array($target['filter']) && ($target['filter']['controller'] ?? null) === null) {
                    $target['filter']['controller'] = $existenceControllerHint;
                }

                return ['kind' => 'existence', 'negated' => false, 'target' => $target];
            }
        }

        return null;
    }

    /**
     * "you control a battlefield WITH EXACTLY TWO UNITS THERE" (Keeper of Law ven-119-166, task-199)
     * - the qualifier the existence branch above used to journal as dropped. Rule 198.1 makes a
     * Battlefield a Location objects occupy, and `containsFilter` (schema 2.135) already narrows a
     * Location by WHAT occupies it ("a battlefield where you have units"); this adds HOW MANY,
     * `containsCount` (schema 2.174). "there" is the Location just named (359.3.f.1) and closes the
     * phrase; the counted objects are of any controller, the card naming none.
     *
     * Only a Battlefield population takes it, and only "with" + the operator "exactly" + a number +
     * an object phrase consumed whole + "there": anything else stays journaled as a dropped
     * qualifier rather than half-read.
     *
     * @param array<string, mixed> $target the battlefield the existence describes
     * @param list<string> $leftover the words the target parser did not consume
     * @return array{0: array<string, mixed>, 1: array{determiner: string, amount: int}}|null
     */
    private function battlefieldOccupantCount(array $target, array $leftover): ?array
    {
        if (!is_array($target['filter'] ?? null) || ($target['filter']['cardTypeIds'] ?? null) !== ['battlefield']
            || array_slice($leftover, 0, 2) !== ['with', 'equal'] || end($leftover) !== 'there'
        ) {
            return null;
        }

        $countWord = $leftover[2] ?? '';
        $count = self::NUMBER_WORDS[$countWord] ?? (ctype_digit($countWord) ? (int) $countWord : null);
        $phrase = array_slice($leftover, 3, -1);
        if ($count === null || $phrase === []) {
            return null;
        }

        $match = $this->targetParser->parse($phrase);
        if ($match === null || $match['consumed'] !== count($phrase) || !is_array($match['target']['filter'] ?? null)
            || ($match['target']['filter']['cardTypeIds'] ?? []) === []
        ) {
            return null;
        }

        return [$match['target']['filter'], ['determiner' => 'exactly', 'amount' => $count]];
    }

    /** NamedConditionNode.of is a TargetNode, not a ReferenceNode - wrap the bound reference the same way pronoun targets already do elsewhere. */
    private function asTargetNode(array $reference): array
    {
        return TargetNodeFactory::forReference($reference);
    }
}
