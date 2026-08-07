<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Diagnostics\AstDiscardJournal;
use App\Plugin\Riftbound\Ast\Lexing\LexicalToken;
use App\Plugin\Riftbound\Ast\Lexing\LexicalTokenType;

/**
 * Parses "I/This cost(s) <reduction> less [for each <target>][, to a minimum
 * of <reduction>]" into a CostModifierNode - the third distinct Static-shape
 * sub-pattern, alongside the "have"/"has" grant (ModifierGrantParser) and the
 * "can"/"can't"/"must"/"don't" permission family (PermissionModifierParser).
 * Confirmed by 21 corpus cards.
 *
 * A leading "If <condition>," (Find Your Center, Production Surge, Spoils of
 * War, Undying Loyalty) is already stripped by StaticAbilityParser's
 * splitLeadingCondition before this class ever sees the tokens - no extra
 * handling needed here for that case.
 *
 * Deliberately NOT handled (returns null, caller surfaces Unresolved):
 *
 *   - "for each card you've played this turn" (Battering Ram) - counting
 *     actions-this-turn is different from counting present objects matching
 *     a filter (TargetPhraseParser's territory); only the plain
 *     filtered-object count ("for each of your [Mighty] units", "for each
 *     card in your trash") is handled. ("for each Energy/Power it costs" -
 *     Atakhan, unl-170-219 - IS handled, via the optional $linkedBindingId
 *     parameter and linkedCostBinding, only reachable from
 *     PlayCostAbilityParser's "if you do" consequence path.)
 *   - A reduction applying to something OTHER than this card's own play cost
 *     (Bashful Bloom: "This ability costs [1] less..." - an activated
 *     ability's cost, not the card's; Ornn's Forge: another object's cost;
 *     Marai Spire: a category of costs "friendly Repeat costs") - appliesTo
 *     is fixed to 'own_play_cost' here; the others need their subject/target
 *     resolved differently, not attempted today.
 */
final class DynamicCostReductionParser
{
    /**
     * The clause shapes this class recognises AFTER a "for each <count>" phrase, as canonical
     * token runs. They mark where a counted-set qualifier ENDS: everything before one of these
     * that the target parser did not consume is a lost qualifier, everything from one of these
     * on is a clause with a home of its own.
     *
     * Without this list the countedSet site would fire on every card whose count phrase is
     * legitimately followed by a minimum ("for each of your units, to a minimum of [E]1") and
     * report a loss where there is none.
     *
     * @var list<list<string>>
     */
    private const RECOGNISED_TRAILERS = [
        ['to', 'a', 'minimum'],
        ['to', 'play', 'from'],
        ['and', 'entered_board'],
    ];

    public function __construct(
        private readonly TargetPhraseParser $targetParser,
        /** Null outside the generator; see AstDiscardJournal. */
        private readonly ?AstDiscardJournal $discardJournal = null,
    ) {
    }

    /**
     * @param list<LexicalToken> $bodyTokens tokens after the subject ("I"/
     *     "This") has already been consumed by the caller
     * @param string|null $linkedBindingId set only when called from
     *     PlayCostAbilityParser for an additional-cost "if you do" consequence
     *     whose killed/sacrificed cost-choice target carries a bindingId
     *     (Atakhan, unl-170-219 - see the "for each Energy/Power it costs"
     *     branch below and linkedCostBinding's own schema $comment). Null for
     *     every one of this class's other 6 call sites (a bare top-level
     *     Static "I cost X less..." ability has no such object to link to).
     * @return array|null a CostModifierNode-shaped array (or, only when
     *     $linkedBindingId produced TWO "and"-joined linked reductions, a
     *     list of exactly 2 CostModifierNode arrays - Atakhan's Energy AND
     *     Power components), or null if this is not the cost-reduction
     *     pattern at all
     */
    public function parse(array $bodyTokens, ?string $linkedBindingId = null): array|null
    {
        $words = array_values(array_filter($bodyTokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        if ($words === [] || !in_array(mb_strtolower($words[0]->raw), ['cost', 'costs'], true)) {
            return null;
        }

        $i = 1;
        $count = count($words);
        if ($i >= $count || $words[$i]->type !== LexicalTokenType::Symbol) {
            return null;
        }
        // A RUN of consecutive symbols, not just one - Master Yi, Unstoppable:
        // "I cost [Energy]4[Calm][Calm] less" (energy + two rune-domain power
        // symbols, THREE ResourceCostNode entries). Single-symbol stays a bare
        // ResourceCostNode (the common case, unchanged); a run of 2+ becomes
        // an array - CostModifierNode.reductionPerMatch was widened for this
        // after finding real corpus evidence (the same card's 3 Level-tiered
        // variants), not attempted when this class was first built for lack
        // of any example at the time.
        $symbolCosts = [];
        $isChoice = false;
        while ($i < $count && $words[$i]->type === LexicalTokenType::Symbol) {
            $symbolCosts[] = $this->symbolToResourceCost($words[$i]);
            $i++;
            // "cost [Energy]1 OR [Rainbow] less" (Irelia, Graceful sfd-141/
            // 141a; Twin Disciplines sfd-149/149a) - "or" between symbols
            // means the payer picks ONE alternative reduction, unlike a bare
            // run of consecutive symbols (Master Yi, Unstoppable), which
            // means all of them apply together, summed. Continues the SAME
            // symbol-run loop rather than a separate branch since both
            // shapes share the "one or more ResourceCostNode entries"
            // collection step - only the joining word differs.
            if ($i < $count && mb_strtolower($words[$i]->canonical ?? $words[$i]->raw) === 'or'
                && isset($words[$i + 1]) && $words[$i + 1]->type === LexicalTokenType::Symbol
            ) {
                $isChoice = true;
                $i++;
            }
        }
        $reduction = count($symbolCosts) === 1 ? $symbolCosts[0] : $symbolCosts;

        // "cards with [Reaction] cost [Rainbow] MORE to play." (Mystic Vortex
        // ven-160-166) - this class only ever read 'less' because every
        // pre-Vendetta card it served was a reduction; CostModifierNode has
        // carried 'direction' since schema 2.82 for exactly the increase
        // case, it just had no way in from this grammar. Purely additive: a
        // 'more' sentence returned null here before.
        $directionWord = $i < $count ? mb_strtolower($words[$i]->canonical ?? $words[$i]->raw) : null;
        if (!in_array($directionWord, ['less', 'more'], true)) {
            return null;
        }
        $direction = $directionWord === 'more' ? 'increase' : 'decrease';
        $i++;
        // "to play" spells out which cost is meant; rule 356 gives a card
        // only one that a bare "costs X more/less" could refer to, so the two
        // phrasings say the same thing and the words are simply consumed.
        if (mb_strtolower($words[$i]->canonical ?? $words[$i]->raw ?? '') === 'to'
            && mb_strtolower($words[$i + 1]->canonical ?? $words[$i + 1]->raw ?? '') === 'play'
        ) {
            $i += 2;
        }

        $countedBy = null;
        $linkedCostBinding = null;
        $countedSetNarrowed = false;
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), array_slice($words, $i));
        if (array_slice($canon, 0, 2) === ['for', 'each']) {
            $rest = array_slice($canon, 2);
            // "for each point you scored from holding this turn"
            // (Needlessly Large Yordle, sfd-055-221, the only corpus card
            // with this shape) - an EVENT count (rule 466.2.b's Hold
            // scoring), not a matching-OBJECT count TargetPhraseParser can
            // resolve ("point" is not a card type or tag) - checked first,
            // narrowly, before falling through to the generic target-count
            // path below.
            if (array_slice($rest, 0, 5) === ['point', 'you', 'scored', 'from', 'holding']
                && ($rest[5] ?? null) === 'this turn'
            ) {
                $countedBy = ['kind' => 'event_count', 'eventId' => 'held', 'of' => ['role' => 'controller'], 'scope' => 'this_turn'];
                $i += 2 + 6;
            } elseif ($linkedBindingId !== null && isset($reduction['resource'])
                && in_array($rest[0] ?? null, ['energy', 'power'], true) && $rest[0] === $reduction['resource']
                && ($rest[1] ?? null) === 'it' && in_array($rest[2] ?? null, ['cost', 'costs'], true)
            ) {
                // "I cost [E]1 less for each Energy it costs and [O]1 less
                // for each Power it costs." (Atakhan, unl-170-219, the only
                // corpus card with this shape) - linkedCostBinding's own
                // intended case (see that field's schema $comment, never
                // wired anywhere before this): the reduction scales with a
                // component of the SACRIFICED object's own printed cost
                // (bound via the additional cost's own KillCostNode target),
                // not a count of present matching objects. WHICH component
                // to read is not a separate field - inferred from
                // reductionPerMatch's own resource type matching the "for
                // each ENERGY/POWER" word here (Energy reduction reads the
                // bound object's Energy cost; the Order-rune reduction reads
                // its Power cost, since "Power" on a printed cost is
                // domain-agnostic).
                $linkedCostBinding = $linkedBindingId;
                $i += 2 + 3;
            } else {
                $targetMatch = $this->targetParser->parse($rest);
                if ($targetMatch === null) {
                    return null;
                }
                $countedBy = ['kind' => 'count', 'of' => $targetMatch['target']];
                $i += 2 + $targetMatch['consumed'];
                $lostQualifier = $this->qualifierBefore(array_slice($rest, $targetMatch['consumed']));
                $countedSetNarrowed = $lostQualifier !== [];
                if ($lostQualifier !== []) {
                    // The counted set is now WIDER than the card says, and the artifact shows
                    // nothing of it: "for each card with my name in your trash" builds a count
                    // over a filter with no zone and no name (Shadowblade Lurker), which counts
                    // the whole trash. The direction matters — this site always makes a card
                    // look CHEAPER than it is, never dearer.
                    $this->discardJournal?->record(
                        'DynamicCostReductionParser::countedSet',
                        'a qualifier on the counted set is dropped, so the count is taken over a wider set than the text names',
                        implode(' ', $lostQualifier),
                    );
                }
            }
        }

        // "...AND [O]1 less for each Power it costs." - a second, independent
        // linked-cost reduction joined by "and" right after the first (see
        // above). Only meaningful once the first clause already resolved to
        // a linkedCostBinding; recurses into parse() for the second half
        // with the SAME $linkedBindingId, since it is grammatically
        // identical to the first clause just with a different symbol/
        // resource word. Checked before the minimum-cost/tail-trailer logic
        // below, which has no concept of a second reduction and would
        // otherwise silently drop this whole clause (this class has no
        // _unparsedContext tracking of its own - see the Monch fix's own
        // comment on this method's pre-existing looseness).
        if ($linkedCostBinding !== null) {
            $afterFirstClause = array_slice($words, $i);
            $afterFirstClauseCanon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $afterFirstClause);
            if (($afterFirstClauseCanon[0] ?? null) === 'and') {
                // The second clause has no "cost/costs" verb of its own
                // ("...and [O]1 less for each Power it costs" - the verb was
                // only stated once, before the first clause) - parse()'s
                // entry contract requires it (line 65 above), so a synthetic
                // token stands in for it before recursing.
                $secondClauseTokens = [new LexicalToken('costs', LexicalTokenType::Word), ...array_slice($afterFirstClause, 1)];
                $second = $this->parse($secondClauseTokens, $linkedBindingId);
                if (is_array($second) && !array_is_list($second)) {
                    return [
                        [
                            'kind' => 'cost_modifier',
                            'appliesTo' => 'own_play_cost',
                            'appliesToFilter' => null,
                            'reductionPerMatch' => $reduction,
                            'reductionIsChoice' => $isChoice,
                            'countedBy' => null,
                            'minimumCost' => null,
                            'linkedCostBinding' => $linkedCostBinding,
                            'direction' => $direction,
                        ],
                        $second,
                    ];
                }
            }
        }

        $minimumCost = null;
        $afterMinimumIndex = $i;
        $rest = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), array_slice($words, $i));
        if (array_slice($rest, 0, 3) === ['to', 'a', 'minimum']
            && ($rest[3] ?? null) === 'of'
        ) {
            $minSymbolIndex = $i + 4;
            if ($minSymbolIndex < $count && $words[$minSymbolIndex]->type === LexicalTokenType::Symbol) {
                $minimumCost = $this->symbolToResourceCost($words[$minSymbolIndex]);
                $afterMinimumIndex = $minSymbolIndex + 1;
            }
        }

        $modifier = [
            'kind' => 'cost_modifier',
            'appliesTo' => 'own_play_cost',
            'appliesToFilter' => null,
            'reductionPerMatch' => $reduction,
            'reductionIsChoice' => $isChoice,
            'countedBy' => $countedBy,
            'minimumCost' => $minimumCost,
            'linkedCostBinding' => $linkedCostBinding,
            'direction' => $direction,
        ];

        // A floor the card states and the node does not carry. `minimumCost` is a field of the
        // schema that stays null, which is the one loss NONE of the three health reports can
        // see: report-unresolved needs a node that failed to build, report-unparsed needs
        // leftover words in `_unparsedContext`, and neither looks for a field left null that
        // should have been filled. Reached here when the minimum clause sits behind something
        // this method stopped at — Battering Ram's count phrase, today.
        $sentenceCanon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);
        if ($minimumCost === null && $this->indexOfRun($sentenceCanon, ['to', 'a', 'minimum']) !== null) {
            $this->discardJournal?->record(
                'DynamicCostReductionParser::minimumCost',
                'the card states a floor on the reduced cost and the node keeps minimumCost null, so the card reads cheaper than it can ever be',
                implode(' ', array_slice($sentenceCanon, $i)),
            );
        }

        // "I cost [Energy]2 less to play from anywhere other than your
        // hand." (Void Drone sfd-010-221; Drag Under sfd-164-221, the only 2
        // corpus cards with this shape) - previously this trailing clause
        // was silently DROPPED with zero diagnostics (this method never
        // checked for leftover tokens after the minimum-cost suffix), making
        // Void Drone's own-cost reduction look UNCONDITIONAL when the card
        // text actually restricts it to being played from anywhere other
        // than hand - the same "0 diagnostics but wrong" class of bug found
        // repeatedly this session. Reuses the existing 'was_played_from_hand'
        // NamedConditionId (added for Rek'Sai, Breacher's OTHER-units filter
        // use of the same concept) negated via a LogicalConditionNode, since
        // NamedConditionNode itself has no negation flag of its own.
        $tailCanon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), array_slice($words, $afterMinimumIndex));
        if ($tailCanon === ['to', 'play', 'from', 'anywhere', 'other', 'than', 'your', 'hand']) {
            $selfTarget = TargetNodeFactory::forReference(['role' => 'self']);

            return [
                'kind' => 'conditional',
                'condition' => [
                    'kind' => 'logical', 'op' => 'not',
                    'conditions' => [['kind' => 'named', 'conditionId' => 'was_played_from_hand', 'of' => $selfTarget]],
                ],
                'then' => $modifier,
                'else' => null,
            ];
        }

        // "I cost [E]2 less AND ENTER READY." (Monch, unl-035-219, the only
        // corpus card with this trailer on a cost reduction) - same
        // compound-predicate shape as ModifierGrantParser's own "and enter
        // ready" handling (see that method's $entryStateEffectId). Rather
        // than bailing to null (the original behavior, which silently lost
        // the whole cost reduction too - this method has no separate
        // "partial success" return), the modifier is returned complete, with
        // an internal '_companionEntryStateEffectId' marker StaticAbilityParser
        // recognizes and strips before building a companion top-level
        // ReplacementAbilityNode (a CostModifierNode has no field of its own
        // for an entry-state override - a genuinely separate AbilityNode).
        // Scoped narrowly to this EXACT 3-word trailer (not a blanket
        // "any leftover tail" check - that regressed 6 other corpus cards
        // whose trailing clauses this method already tolerates/partially
        // handles in ways not fully understood without a wider audit, e.g.
        // Battering Ram's "for each card you've played this turn, to a
        // minimum of..." - out of scope for this fix).
        if (count($tailCanon) === 3 && $tailCanon[0] === 'and' && $tailCanon[1] === 'entered_board'
            && in_array($tailCanon[2], ['ready', 'exhaust'], true)
        ) {
            $modifier['_companionEntryStateEffectId'] = $tailCanon[2];

            return $modifier;
        }

        // Everything else this method walked past. The two trailers above return before this
        // point because they ARE represented; what is left here is the looseness the Monch fix
        // named without pricing ("6 other corpus cards whose trailing clauses this method
        // already tolerates in ways not fully understood"). Skipped when the counted-set site
        // already fired: `$i` never advanced past that qualifier, so the same words would be
        // counted a second time here and both sites would read inflated.
        if ($tailCanon !== [] && !$countedSetNarrowed) {
            $this->discardJournal?->record(
                'DynamicCostReductionParser::trailingClause',
                'a clause after the reduction is consumed without being represented, so the modifier reads as unconditional',
                implode(' ', $tailCanon),
            );
        }

        return $modifier;
    }

    /**
     * The part of an unconsumed run that precedes the next clause this class knows how to read,
     * i.e. the words that were qualifying the counted set and are now gone. Everything from a
     * RECOGNISED_TRAILERS run onwards belongs to another clause and is not this site's loss.
     *
     * @param list<string> $leftover canonical tokens the target parser did not consume
     * @return list<string>
     */
    private function qualifierBefore(array $leftover): array
    {
        $end = count($leftover);
        foreach (self::RECOGNISED_TRAILERS as $trailer) {
            $at = $this->indexOfRun($leftover, $trailer);
            if ($at !== null && $at < $end) {
                $end = $at;
            }
        }

        return array_slice($leftover, 0, $end);
    }

    /**
     * @param list<string> $haystack
     * @param list<string> $run
     */
    private function indexOfRun(array $haystack, array $run): ?int
    {
        $last = count($haystack) - count($run);
        for ($at = 0; $at <= $last; $at++) {
            if (array_slice($haystack, $at, count($run)) === $run) {
                return $at;
            }
        }

        return null;
    }

    /** Exposed for StaticAbilityParser's friendly/enemy cost-split special case (Vex, Cheerless), which needs the same Symbol->ResourceCostNode conversion without going through this class's own "less"-only grammar. */
    public function symbolToResourceCost(LexicalToken $symbolToken): array
    {
        $isEnergy = str_starts_with($symbolToken->raw, ':rb_energy_');

        return [
            'kind' => 'resource',
            'resource' => $isEnergy ? 'energy' : 'power',
            'amount' => $isEnergy ? ($symbolToken->numericValue ?? 1) : 1,
            'domain' => ($isEnergy || $symbolToken->canonical === null || $symbolToken->canonical === 'rune_any')
                ? null
                : (str_starts_with($symbolToken->canonical, 'rune_') ? substr($symbolToken->canonical, 5) : null),
        ];
    }
}
