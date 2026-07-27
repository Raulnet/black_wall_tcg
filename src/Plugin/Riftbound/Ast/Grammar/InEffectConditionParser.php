<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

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
    ];

    /** Same duplicated-constant pattern as TargetPhraseParser/ActionEffectParser's own NUMBER_WORDS. */
    private const NUMBER_WORDS = ['two' => 2, 'three' => 3, 'four' => 4, 'five' => 5, 'six' => 6];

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
        $matched = $this->tryParsePlayedThisFromHand($canon, $words)
            ?? $this->tryParsePlayedMeToBattlefield($canon, $words)
            ?? $this->tryParseAllFourTagsAmongUnits($canon, $words)
            ?? $this->tryParseCurrentPhase($canon, $words)
            ?? $this->tryParseBoundStatComparison($canon, $words)
            ?? $this->tryParseEnemyUnitAloneHere($canon, $words)
            ?? $this->tryParseRevealedObject($canon, $words)
            ?? $this->tryParsePlayedCardThisTurn($canon, $words)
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
            ?? $this->tryParseSelfStateClause($canon, $words)
            ?? $this->tryParseMovedNTimesThisTurn($canon, $words)
            ?? $this->tryParseScoreWithinVictoryRange($canon, $words)
            ?? $this->tryParseHandSizeComparison($canon, $words)
            ?? $this->tryParseExactHandAndUnitCounts($canon, $words)
            ?? $this->tryParseAssignedDamageThisTurn($canon, $words)
            ?? $this->tryParseSubjectAdjectiveState($canon, $words)
            ?? $this->tryParseSubjectExistenceOrEvent($canon, $words);

        if ($matched !== null) {
            return $matched;
        }

        return [
            'kind' => 'unresolved',
            'rawText' => implode(' ', array_map(static fn (LexicalToken $t): string => $t->raw, $words)),
            'reason' => 'embedded "if" condition did not match a recognized shape (paid-additional-cost / type-check / named-state / existence)',
        ];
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
        if (($canon[0] ?? null) === 'it' && in_array($canon[1] ?? null, ['had', 'has'], true)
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
        if ($afterIAm !== null && array_slice($afterIAm, 0, 3) === ['at', 'a', 'battlefield zone']) {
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
                return ['kind' => 'ordinal_occurrence', 'ordinal' => $ordinal, 'scope' => 'this_turn', 'eventId' => 'move_completed', 'phase' => null];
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
        if ($who !== null && $rest !== null && array_slice($rest, 0, 3) === ['score', 'is', 'within']
            && ctype_digit($rest[3] ?? '') && array_slice($rest, 4, 2) === ['points', 'of']
            && array_slice($rest, 6, 3) === ['the', 'victory', 'score']
        ) {
            return [
                'kind' => 'within_range',
                'value' => ['kind' => 'stat_ref', 'stat' => 'points', 'of' => TargetNodeFactory::forReference($who), 'aggregation' => null],
                'of' => ['kind' => 'victory_score'],
                'range' => ['kind' => 'constant', 'amount' => (int) $rest[3]],
            ];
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
    // ZONE, confirmed against real tokenizer output; "at battlefields"
    // here is the same silently-dropped LocationQualifier convention as
    // "units here" elsewhere, since no SPECIFIC battlefield is named).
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
                        'zone' => null, 'reference' => null,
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

        if ($canon === ['this', 'kill', 'it'] || $canon === ['it', 'would', 'die', 'this turn']) {
            // "If this kills it, draw 1." (Disintegrate) / "If it would die
            // this turn, banish it instead." (Smite) - the SAME underlying
            // check (is the just-dealt damage lethal), just RETROSPECTIVE
            // phrasing in the first ("this" = the damage already dealt) vs
            // PROSPECTIVE in the second ("would die" = about to happen,
            // gating what replaces it) - both reduce to "it" no longer
            // existing. Reuses ExistenceConditionNode(negated) rather than a
            // new outcome-check ConditionNode kind for what is still only 2
            // corpus cards combined.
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
            $targetMatch = $this->targetParser->parse(array_slice($canon, $existencePos));
            if ($targetMatch !== null) {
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

    /** NamedConditionNode.of is a TargetNode, not a ReferenceNode - wrap the bound reference the same way pronoun targets already do elsewhere. */
    private function asTargetNode(array $reference): array
    {
        return TargetNodeFactory::forReference($reference);
    }
}
