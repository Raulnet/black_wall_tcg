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
    private const ADJECTIVE_STATE_WORDS = ['stun' => 'is_stunned', 'buff' => 'is_buffed', 'exhaust' => 'is_exhausted', 'ready' => 'is_ready'];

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

        // "you've played (a/another) card this turn" (16+ corpus cards:
        // Noxus Hopeful, Dangerous Duo, Scrapyard Champion, Sun Disc,
        // Trifarian Gloryseeker, Vanguard Captain, Darius Executioner, Hand
        // of Noxus, Noxian Guillotine, Battering Ram, Undying Legion...) -
        // the SAME has_played_card_this_turn NamedConditionId Legion's own
        // condition already uses internally, just never wired to recognize
        // it from written card TEXT until now. "you've" carries no token of
        // its own (a bare unmatched WORD, contraction not split).
        if (($canon[0] ?? null) === "you've" && ($canon[1] ?? null) === 'play'
            && in_array($canon[2] ?? null, ['a', 'another'], true)
            && ($canon[3] ?? null) === 'card' && ($canon[4] ?? null) === 'this turn'
        ) {
            return ['kind' => 'named', 'conditionId' => 'has_played_card_this_turn', 'of' => $this->asTargetNode(['role' => 'controller'])];
        }
        if (($canon[0] ?? null) === "you've" && ($canon[1] ?? null) === 'discard'
            && ($canon[2] ?? null) === 'a' && ($canon[3] ?? null) === 'card' && ($canon[4] ?? null) === 'this turn'
        ) {
            return ['kind' => 'named', 'conditionId' => 'has_discarded_card_this_turn', 'of' => $this->asTargetNode(['role' => 'controller'])];
        }
        if (($canon[0] ?? null) === "you've" && ($canon[1] ?? null) === 'gain'
            && ($canon[2] ?? null) === 'xp' && ($canon[3] ?? null) === 'this turn'
        ) {
            return ['kind' => 'named', 'conditionId' => 'has_gained_xp_this_turn', 'of' => $this->asTargetNode(['role' => 'controller'])];
        }

        // "an opponent's score is within 3 points of the Victory Score"
        // (Find Your Center, Leona Zealot, Chem-Baroness, Poppy Paragon) /
        // "your score is within..." - rule 478.3's Victory Score constant,
        // compared via the new WithinRangeConditionNode. "score" carries no
        // canonical form of its own (bare WORD, stays as-is) - reuses
        // StatRefValueNode.stat='points' (the same underlying Point Total
        // concept Draven, Showboat needed for "your points").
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

        // "I'm at a battlefield" (contraction, ONE token) vs "I AM at a
        // battlefield" (Peak Guardian: "if I am at a battlefield...") - TWO
        // separate tokens, "I" and "am" never merging the way "I'm" does.
        // Checked as two alternate leading widths rather than assuming the
        // contraction is the only surface form.
        $afterIAm = null;
        if (array_slice($canon, 0, 1) === ["i'm"]) {
            $afterIAm = array_slice($canon, 1);
        } elseif (array_slice($canon, 0, 2) === ['i', 'am']) {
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

        // "If I have moved twice this turn, I don't take damage." (Kayn,
        // Unleashed) - an OrdinalOccurrenceConditionNode (rule 383.1) used
        // as a STANDALONE Static condition rather than embedded in
        // TriggerNode.filters, the one case that needs eventId set (schema
        // 2.53) since there is no enclosing trigger to borrow the counted
        // event from otherwise. Only 'move'->'move_completed' evidenced -
        // not generalized to other verbs without a second corpus example to
        // confirm the mapping.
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
                return ['kind' => 'ordinal_occurrence', 'ordinal' => $ordinal, 'scope' => 'this_turn', 'eventId' => 'move_completed'];
            }
        }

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
                'value' => ['kind' => 'stat_ref', 'stat' => 'points', 'of' => ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null, 'reference' => $who], 'aggregation' => null],
                'of' => ['kind' => 'victory_score'],
                'range' => ['kind' => 'constant', 'amount' => (int) $rest[3]],
            ];
        }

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
                'target' => ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null, 'reference' => ['role' => 'target_binding', 'targetBindingId' => null]],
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

        $pos = null;
        $selfLead = false;
        if (($canon[0] ?? null) === "it's") {
            $pos = 1;
        } elseif (($canon[0] ?? null) === 'it' && in_array($canon[1] ?? null, ['is', 'was'], true)) {
            $pos = 2;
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

        // "you control/have X", "an opponent controls X", "a player has X" -
        // existence, generalized beyond just "you" (found via "an opponent
        // controls a stunned unit" - "controls" canonicalizes to 'controller',
        // not 'control', a third form alongside "control"/"have"). Reflects
        // the subject into the target's controller filter when it isn't
        // already more specific (a bare "opponent"/"you" subject implies the
        // existing unit belongs to that same player).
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

        return [
            'kind' => 'unresolved',
            'rawText' => implode(' ', array_map(static fn (LexicalToken $t): string => $t->raw, $words)),
            'reason' => 'embedded "if" condition did not match a recognized shape (paid-additional-cost / type-check / named-state / existence)',
        ];
    }

    /** NamedConditionNode.of is a TargetNode, not a ReferenceNode - wrap the bound reference the same way pronoun targets already do elsewhere. */
    private function asTargetNode(array $reference): array
    {
        return ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => (object) [], 'zone' => null, 'reference' => $reference];
    }
}
