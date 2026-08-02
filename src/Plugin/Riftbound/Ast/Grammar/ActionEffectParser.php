<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Diagnostics\AstDiscardJournal;

use App\Plugin\Riftbound\Ast\Lexing\LexicalToken;
use App\Plugin\Riftbound\Ast\Lexing\LexicalTokenType;
use App\Plugin\Riftbound\Ast\Segmentation\KeywordIdLookupInterface;

/**
 * Stage 3d of the CardAst generation pipeline: parses a SINGLE, already-isolated
 * effect clause (no "you may" wrapper, no "if" condition, no duration suffix,
 * one sentence - see class docblock on the not-yet-built wrapper stages below)
 * into an ActionEffectNode-shaped array.
 *
 * Handles the direct-action leaf case only: <VERB> [<amount>] [<target>]. Two
 * verb categories are deliberately OUT of scope for this class, each requiring
 * different handling built on top of it rather than inside it:
 *
 *   - "give" (e.g. "give a unit +1 Might", "give me [Assault]") does not map to
 *     an EffectDictionary id at all - it signals a ModifierEffectNode (rules
 *     472.1.c/472.2.b), a structurally different node. Not handled here.
 *   - "choose"/"chosen" (e.g. "Choose a friendly unit.") establishes a target
 *     BINDING for a later sentence to reference via "it"/"them" - it is not an
 *     action with a game effect of its own. Not handled here.
 *
 * NOT YET BUILT (deliberately, to keep this delivery scoped): the wrapper
 * layers that sit above this leaf parser - OptionalEffectNode ("you may..."),
 * CostGatedEffectNode ("...to..."/"...if you do..." - the cost side would reuse
 * CostClauseParser's segment classification), SequenceEffectNode (splitting
 * multi-sentence effects and wiring "it" pronoun references back to earlier
 * Choose bindings), ConditionalEffectNode ("if..."), DurationEffectNode ("this
 * turn"). Each is its own follow-up stage consuming this class's output.
 *
 * Validated in Python against representative samples drawn from the 961
 * single-sentence effect clauses found across Triggered/Activated/Spell
 * abilities in the 952-card corpus (see effect_verb_frequency_against_corpus.py).
 * PHP was not available to execute in the authoring environment; transcribed
 * carefully from the validated Python logic, as with every prior stage.
 */
final class ActionEffectParser
{
    /** Zone canonicals as the Lexer actually emits them (single combined ZONE
     *  token, e.g. "battlefield" -> "battlefield zone") - see TargetPhraseParser's
     *  own $zoneWords for the same list used against a different trailer shape. */
    private const ZONE_TRAILER_WORDS = ['hand', 'main deck', 'rune deck', 'base', 'battlefield zone', 'facedown zone', 'legend zone', 'chain', 'trash', 'champion zone', 'banishment'];
    private const ZONE_TRAILER_DETERMINERS = ['your', 'the', 'a', 'an', 'any', 'that', 'their', 'this'];
    /** Prepositions introducing a Play/create_token destination trailer -
     *  wider than ActionEffectNode's own 'to'/'from' pair (see matchZoneTrailer's
     *  callers) because token-creation destinations are also phrased "INTO your
     *  base"/"IN your base"/"AT your base" in the corpus (Herald tokens etc.),
     *  all four attested for the exact same "controller's base" meaning. */
    private const DESTINATION_PREPOSITIONS = ['to', 'into', 'in', 'at'];
    /** Spelled-out counts for token creation ("Play TWO Gold gear tokens") -
     *  same list TargetPhraseParser::NUMBER_WORDS uses for the identical
     *  surface shape elsewhere, duplicated rather than shared because the two
     *  classes have no dependency relationship. */
    private const NUMBER_WORDS = ['two' => 2, 'three' => 3, 'four' => 4, 'five' => 5, 'six' => 6];
    /** Sentinel canonical AstAssembler substitutes for a literal "there" token
     *  when (and only when) the enclosing trigger clause was "moves FROM a
     *  location" (rule 359.3.f.3, Lillia, Fae Fawn's own canonical example) -
     *  this leaf parser has no visibility into the trigger, so AstAssembler
     *  marks the ONE word whose meaning depends on it before handing the
     *  remainder off to be parsed, rather than every leaf effect parser
     *  needing trigger context threaded through its signature. An ordinary
     *  "there" (e.g. after a conquer/hold trigger, which has no move at all)
     *  is never rewritten and keeps resolving to self, unchanged. */
    public const MOVE_ORIGIN_SENTINEL = 'there__move_origin_sentinel';

    public function __construct(
        private readonly EffectVerbMap $verbMap,
        private readonly TargetPhraseParser $targetParser,
        private readonly KeywordIdLookupInterface $keywordLookup,
        /** Null outside the generator; see AstDiscardJournal. */
        private readonly ?AstDiscardJournal $discardJournal = null,
    ) {
    }

    /**
     * @param list<LexicalToken> $clauseTokens a single sentence's tokens, no
     *     leading "you may", no trailing period
     * @return array|null an ActionEffectNode-shaped array, or null if the
     *     leading verb is not recognized (caller should fall back to
     *     UnresolvedEffectNode)
     */
    public function parse(array $clauseTokens): ?array
    {
        $words = array_values(array_filter(
            $clauseTokens,
            static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation,
        ));
        if ($words === []) {
            return null;
        }

        $canonicalWords = array_map(
            static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw),
            $words,
        );

        $verb = $canonicalWords[0];
        $pos = 1;

        if ($verb === 'gain') {
            $effectId = $this->verbMap->matchGain($canonicalWords);
        } else {
            $effectId = $this->verbMap->match($verb);
        }
        if ($effectId === null) {
            return null;
        }
        if ($effectId === 'play') {
            // "Play a 3 Might Mech unit token to your base." - a TOKEN being
            // CREATED, not an existing object being played from a zone. Tried
            // BEFORE the generic amount/target extraction below (which always
            // fails on this shape anyway - TargetPhraseParser has no notion of
            // "found this object just now with these printed stats", only of
            // selecting an EXISTING one) because falling through on failure
            // and building a generic ActionEffectNode afterwards would zero
            // out amount/target and silently dump the whole token description
            // into _unparsedContext with NO diagnostic ever raised - exactly
            // the "0 diagnostics but semantically wrong" trap already found
            // elsewhere this project (unl-082-219/unl-082a-219 measured with
            // target=null, amount=null despite "resolving" clean).
            $tokenCreation = $this->tryParseTokenCreation($words, $canonicalWords, $pos);
            if ($tokenCreation !== null) {
                return $tokenCreation;
            }
        }
        if ($effectId === 'add_resource') {
            // "[Add] :rb_rune_calm:." - the resource/domain/amount live
            // ENTIRELY in the run of Symbol tokens right after "add", which
            // the generic amount/target extraction below can never see
            // (ctype_digit never matches a Symbol token's raw
            // ":rb_..."-form, and TargetPhraseParser has no notion of a
            // resource symbol as an object). Found by auditing EVERY
            // add_resource card in the corpus (34) and measuring
            // resource=null/amount=null on ALL of them despite zero
            // diagnostics - the single most widespread instance of the
            // "resolves clean, silently wrong" trap found this session.
            $addResource = $this->tryParseAddResource($words, $pos);
            if ($addResource !== null) {
                return $addResource;
            }
        }
        if ($effectId === 'win_game' && array_slice($canonicalWords, $pos, 2) === ['the', 'game']) {
            // "win THE GAME" - the noun phrase is part of the verb's fixed
            // wording (rule 323.1), not a target.
            $pos += 2;
        }
        if ($effectId === 'deal_damage' && ($canonicalWords[$pos] ?? null) === 'damage') {
            // "Deal damage equal to my Might..." (21 corpus cards) - "damage"
            // is a redundant noun right after "deal" here (effectId already
            // says "deal_damage"), not part of the amount itself.
            $pos++;
        }
        $amount = null;
        if ($verb === 'gain') {
            // "gain N XP" is the confirmed real corpus order (number before
            // the word XP), not "gain XP N" - matchGain() already checks
            // both; this extracts the amount from whichever position matched.
            $numberThenNoun = ctype_digit($canonicalWords[1] ?? '')
                && in_array($canonicalWords[2] ?? null, ['xp', 'point', 'points'], true);
            if ($numberThenNoun) {
                $amount = ['kind' => 'constant', 'amount' => (int) $canonicalWords[1]];
                $pos = 3;
            } else {
                $pos = 2; // bare "gain XP", no number
            }
        } elseif ($pos < count($canonicalWords) && ctype_digit($canonicalWords[$pos])) {
            $amount = ['kind' => 'constant', 'amount' => (int) $canonicalWords[$pos]];
            $pos++;
        } elseif (array_slice($canonicalWords, $pos, 2) === ['that', 'much']) {
            // "deal THAT MUCH damage..." (Bullet Time) - refers back to the
            // ChosenAmountValueNode of the enclosing cost_gated's "Pay any
            // amount of X" cost (see the schema node's $comment).
            $amount = ['kind' => 'chosen_amount'];
            $pos += 2;
            if ($effectId === 'deal_damage' && ($canonicalWords[$pos] ?? null) === 'damage') {
                $pos++;
            }
        } elseif (array_slice($canonicalWords, $pos, 2) === ['equal', 'to']) {
            // "...equal to my Might" - a dynamic amount via the same
            // StatRefValueNode Sky Splitter needed, just a simpler
            // "POSSESSIVE STAT" shape (no "the highest/lowest... among"
            // aggregation).
            $possessive = $canonicalWords[$pos + 2] ?? null;
            $stat = $canonicalWords[$pos + 3] ?? null;
            $possessiveRef = ['my' => ['role' => 'self'], 'its' => ['role' => 'self'], 'their' => ['role' => 'self'], 'your' => ['role' => 'controller']];
            $stats = ['might', 'xp', 'hand_size', 'energy_cost', 'power_cost'];
            if (isset($possessiveRef[$possessive ?? '']) && in_array($stat, $stats, true)) {
                $amount = [
                    'kind' => 'stat_ref', 'stat' => $stat,
                    'of' => TargetNodeFactory::forReference($possessiveRef[$possessive]),
                    'aggregation' => null,
                ];
                $pos += 4;
            }
        }

        // "gain 1 XP for each friendly unit" - a scaling factor on the amount,
        // not the effect's target. Mirrors the same "for each" scaling built
        // for ModifierGrantParser's arithmetic grants - reuses BinaryValueNode
        // (multiply) rather than a parallel concept.
        if ($amount !== null && array_slice($canonicalWords, $pos, 2) === ['for', 'each']) {
            $scaleMatch = $this->targetParser->parse(array_slice($canonicalWords, $pos + 2));
            if ($scaleMatch !== null) {
                $amount = ['kind' => 'binary', 'op' => 'multiply', 'left' => $amount, 'right' => ['kind' => 'count', 'of' => $scaleMatch['target']]];
                $pos += 2 + $scaleMatch['consumed'];
            }
        }

        $target = null;
        if (in_array($effectId, ['reveal', 'predict'], true)) {
            // "Reveal the TOP rune of your rune deck..." (ogn-200-298) /
            // "...the top 5 cards of your Main Deck." (ogn-121-298) /
            // "LOOK at the top 3 cards of your Main Deck..." (Ivern,
            // Nurturer unl-051-219/unl-051a-219 - "look" canonicalizes to
            // the Action 'predict', the SAME target-shaped clause as
            // "reveal the top...", just a different verb; this branch was
            // scoped to 'reveal' only until this fix, missing every
            // "look at the top..." corpus card entirely) - a POSITIONAL
            // slice of an ordered zone (rule: a deck is a stack, "top N"
            // always means the first N from it - there is no other legal
            // reading), not an ordinary object filter TargetPhraseParser
            // has any notion of. Tried before the generic target parse
            // below, which always fails on this shape anyway (silently, no
            // diagnostic - found on 30+ corpus "look/reveal the top..."
            // cards: target=null, the whole "the top N X of your ZONE"
            // phrase dumped into _unparsedContext).
            $revealTopPos = $pos;
            if ($effectId === 'predict' && ($canonicalWords[$revealTopPos] ?? null) === 'at') {
                // "look AT the top..." - "reveal" needs no preposition
                // ("reveal the top..."), but "look" always takes "at"
                // first, verified against real tokenizer output.
                $revealTopPos++;
            }
            $revealMatch = $this->tryParseRevealTop($canonicalWords, $revealTopPos);
            if ($revealMatch !== null) {
                $target = $revealMatch['target'];
                $pos = $revealMatch['pos'];
            }
        }
        // "They reveal THEIR HAND." (Scuttle Crab unl-053-219, Mindsplitter
        // ogn-192-298, Sabotage ogn-156-298 - the latter two already
        // counted "resolved" with this silently dropped into
        // _unparsedContext, zero diagnostics) - revealing a whole ZONE's
        // contents, not a filtered object selection, so 'target' stays
        // null and 'fromZone' names the zone instead (the same field
        // 'play'/'return' already use for their own zone references).
        // Owner left as a DANGLING target_binding (targetBindingId=null) -
        // "their" here always means "the SAME person the sentence's own
        // subject pronoun already refers to" (a reflexive "reveal your own
        // hand"), which SequenceEffectParser's existing antecedent-fill
        // pass already resolves consistently for 'source' on this exact
        // action node (both dangling references share the same Choose
        // antecedent) - no new binding logic needed. Set into
        // $revealHandFromZone here and merged into $fromZone below (after
        // that variable's own unconditional (re)initialization to null for
        // the play/return/move family a few lines down - assigning here
        // directly would just be overwritten).
        $revealHandFromZone = null;
        if ($effectId === 'reveal' && in_array($canonicalWords[$pos] ?? null, ['their', 'your', 'my', 'its'], true)
            && ($canonicalWords[$pos + 1] ?? null) === 'hand' && !isset($canonicalWords[$pos + 2])
        ) {
            $possessive = $canonicalWords[$pos];
            // "my"/"your" both mean the ABILITY'S OWN controller (a PLAYER
            // role, not 'self' - Hand is a per-PLAYER zone, mirrors the
            // SAME "my"/"your" -> controller reading already used for
            // Move's "to my/your base" destination); "their"/"its" are the
            // dangling-binding case described above.
            $revealHandFromZone = ['zoneId' => 'hand', 'owner' => in_array($possessive, ['my', 'your'], true)
                ? ['role' => 'controller']
                : ['role' => 'target_binding', 'targetBindingId' => null]];
            $pos += 2;
        }
        $remaining = array_slice($canonicalWords, $pos);
        // Skip a leading "to"/"of" preposition before the target phrase -
        // "Deal 3 TO a unit" vs "Gain control OF a spell" (Mystic Reversal).
        if ($target === null && in_array($remaining[0] ?? null, ['to', 'of'], true)) {
            $remaining = array_slice($remaining, 1);
            $pos++;
        }
        $targetMatch = $target === null ? $this->targetParser->parse($remaining) : null;
        if ($targetMatch !== null) {
            $target = $targetMatch['target'];
            $pos += $targetMatch['consumed'];

            // "Channel 1 rune exhausted." / "Ready 2 runes." / "Ready 4
            // friendly runes." - TargetPhraseParser's bare-noun-with-no-
            // article default (used correctly elsewhere for a STANDING
            // rule, e.g. "Units can't move to base" -> determiner='each',
            // a genuine "every matching object") also fires here, where the
            // noun instead follows a NUMERIC amount just consumed above -
            // "1 rune"/"2 runes" means exactly that many, not "every rune".
            // Silently produced the wrong meaning on 25+ corpus cards
            // (Mobilize, Catalyst of Aeons, Aphelios Exalted, Virtuoso...),
            // all already showing zero diagnostics since the target still
            // parsed successfully, just to a determiner that contradicted
            // the amount sitting right next to it. Narrowly scoped: only
            // overridden when no EXPLICIT "each"/"every"/"all" word is what
            // actually produced it (checked against $remaining, the exact
            // words handed to the target parser) - "deal 3 to ALL enemy
            // units" (Anivia, Cannon Barrage...) keeps its real 'each'.
            if ($amount !== null && $amount['kind'] === 'constant' && $target['determiner'] === 'each'
                && !in_array($remaining[0] ?? null, ['each', 'every', 'all'], true)
            ) {
                $target['determiner'] = 'a';
            }
        }

        // "draw 1, then discard 1. Then, do the following based on the
        // discarded card's type: ..." (Hwei, Brooding Painter unl-080-219,
        // the only corpus card with this shape) - a bare "discard 1" (no
        // filter/zone consumed at all) still names an object a LATER
        // sentence needs to reference ("the discarded card's type") -
        // exactly the same "a leaf parser must pre-assign a fixed binding
        // nothing else provides" need tryParseRevealTop() already solves
        // for Predict/reveal-top targets, just for 'discard' instead.
        // Scoped to amount===constant(1) (a "discard 2" back-reference to
        // "the discarded cardS" as a plural group is a different,
        // unevidenced shape) and to a fully bare clause (nothing left
        // unconsumed at $pos), so an ordinary filtered "discard a unit"/
        // "discard 1 card from your hand" (already resolving through the
        // target parser above, which leaves $target non-null) never takes
        // this path.
        if ($effectId === 'discard' && $target === null
            && ($amount['kind'] ?? null) === 'constant' && ($amount['amount'] ?? null) === 1
            && $pos === count($canonicalWords)
        ) {
            $target = [
                'bindingId' => 'discarded_card_1',
                'determiner' => 'exactly',
                'quantity' => ['kind' => 'constant', 'amount' => 1],
                'filter' => ['cardTypeIds' => [], 'tags' => [], 'lacksTags' => [], 'controller' => null, 'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => null],
                'zone' => null,
                'reference' => null,
            ];
        }

        $fromZone = $revealHandFromZone;
        $toZone = null;
        $ignoresCost = null;
        $costReduction = null;
        if ($effectId === 'play' || $effectId === 'return' || $effectId === 'move'
            || $effectId === 'place_in_zone' || $effectId === 'banish' || $effectId === 'recycle'
        ) {
            // "Play a unit FROM your trash..." / "...play it TO base..." /
            // "...ignoring its Energy cost." - three independent optional
            // trailers on the Play leaf effect (rule 355.2 valid Play
            // locations; rule 356.1.b.1/b.2 cost-ignoring). Found via 22
            // corpus cards containing "ignoring...cost" after a 'play' verb
            // (Baited Hook, Dazzling Aurora, Fizz Trickster, Portal Rescue,
            // Rift Herald, The Harrowing...) - most of which were ALREADY
            // resolving as a bare ActionEffectNode before this addition,
            // silently dropping "from ZONE"/"to ZONE"/"ignoring its cost"
            // into _unparsedContext with no diagnostic ever raised (the leaf
            // effect DID resolve, just incompletely - a schema gap, not a
            // parse failure).
            //
            // 'return' shares this same fromZone/toZone reading ("return a
            // spell FROM your trash TO your hand") - "ignoring...cost" never
            // evidenced for 'return', but leaving the check active is
            // harmless since it simply never matches.
            //
            // 'move' added for "move X TO (my/your/its/their) base" (rule
            // 420 - Base is a valid Move destination like any other, this
            // path was simply never extended to the 'move' effectId before):
            // 18 corpus cards (Relentless Pursuit sfd-184-221 among them),
            // most already "resolving" with this destination silently lost
            // into _unparsedContext, same class of 0-diagnostic-but-
            // incomplete gap as the 'play'/'return' one above. Unlike those
            // two, the owner determiner right before the zone word is never
            // "your"/"the" (already in ZONE_TRAILER_DETERMINERS) but
            // "my"/"your"/"its"/"their" instead - probed for separately
            // below since matchZoneTrailer() deliberately does not treat
            // those as its own determiners (see matchOwnerHandTrailer's own
            // docblock on the same "its"/"my" vs "your"/"the" split).
            // "my"/"your" both mean the ABILITY'S OWN controller regardless
            // of whose unit is being moved ("move an enemy gear to YOUR
            // base" - sfd-109-221); "its"/"their" mean the MOVED OBJECT's
            // own controller instead ("move a unit... to ITS base" -
            // unl-207-219), assigning the target a bindingId on demand the
            // same way the 'return' owner's-hand branch below already does.
            //
            // 'banish' and 'recycle' added last, and found by measurement
            // rather than by reading: app:riftbound:cards:report-unparsed
            // lists every node that resolved while dropping words, and 3 of
            // them were a bare "FROM your trash" trailer on these two verbs
            // - "banish all units FROM YOUR TRASH" (Cursed Sarcophagus),
            // "recycle N cards FROM YOUR TRASH" / "FROM TRASHES". Exactly
            // the incomplete-but-diagnostic-free class the comment above
            // describes, and the same fix: the trailer parser was already
            // general, only this effectId list was not.
            //
            // What it does NOT do, stated because the opposite was assumed
            // first: it does not make 'banish' readable as removal. 19 of
            // the 21 corpus banish nodes carry no zone at all because their
            // text names none - they banish "me"/"this" (determiner 'self')
            // or something anaphoric ("banish one FROM AMONG THEM", the top
            // 5 cards revealed a clause earlier). Only ONE node gains a
            // zone here. Telling a deck-digging banish from a board removal
            // needs the anaphora resolved, which is a different and much
            // larger problem - see
            // src/Plugin/Riftbound/document/deck-analyse/kpi-board.md#kpi-23
            // for why the removal KPI excludes the effect entirely.
            // "Play a unit WITH ENERGY COST NO MORE THAN [E]2..." / "...WITH
            // COST NO MORE THAN [E]2 AND NO MORE THAN [Rainbow]..." / "...a
            // unit COSTING NO MORE THAN [E]3 AND NO MORE THAN [Rainbow]..."
            // - rule 356: what the player is allowed to pick, not what they
            // then pay. Read FIRST in this trailer block because the clause
            // sits between the target noun and the "from ZONE"/"ignoring its
            // cost" trailers below: while it was unconsumed, everything after
            // it was stranded too, which is why these cards lost their whole
            // tail rather than one clause.
            //
            // EffectWrapperParser::tryChooseWithCostLimit() built this shape
            // first, for the Choose sentence, and its docblock names this
            // very set as deliberately left alone ("Spectral Matron
            // ogn-226-298 and ~8 others... use a different wording"). Same
            // node shape, same reason it cannot live in TargetPhraseParser:
            // that one takes CANONICAL STRINGS, and a symbol's amount
            // ([E]3 -> 3) only exists on the token.
            //
            // Attempted on BOTH sides of the zone trailer below, because the
            // corpus does not fix an order: most cards write the limit first
            // ("a unit WITH COST AT MOST [E]2 FROM YOUR TRASH", Undying
            // Loyalty), Fizz Trickster sfd-140-221 writes the zone first ("a
            // spell FROM YOUR TRASH WITH ENERGY COST NO MORE THAN [E]3").
            // One extra probe, and no ordering assumption the English does
            // not make.
            $costLimit = null;
            if ($effectId === 'play') {
                $costLimit = $this->matchCostLimit($canonicalWords, $words, $pos);
                if ($costLimit !== null) {
                    $pos = $costLimit['pos'];
                }
            }

            if (($canonicalWords[$pos] ?? null) === 'from') {
                $zoneMatch = $this->matchZoneTrailer($canonicalWords, $pos + 1);
                if ($zoneMatch !== null) {
                    $fromZone = $zoneMatch['zone'];
                    $pos = $zoneMatch['pos'];
                }
            }

            if ($effectId === 'play' && $costLimit === null) {
                $costLimit = $this->matchCostLimit($canonicalWords, $words, $pos);
                if ($costLimit !== null) {
                    $pos = $costLimit['pos'];
                }
            }

            if ($costLimit !== null && is_array($target['filter'] ?? null)) {
                $target['filter']['statComparisons'] = [
                    ...($target['filter']['statComparisons'] ?? []),
                    ...$costLimit['comparisons'],
                ];
            }

            // "...REDUCING ITS ENERGY COST BY [E]5" (Wild Claw ven-089-166) /
            // "...REDUCING ITS COST BY [E]5" (Reinforce ogn-062-298) - rule
            // 356.4.b's discount, applied once at the moment the card is
            // played. `costReduction` has been in the schema since 2.68 and
            // its $comment describes exactly this; no parser had ever filled
            // it from this leaf path.
            //
            // Distinct from `ignoresCost`, which is an all-or-nothing waiver
            // to zero, and from an ongoing ModifierEffectNode, which has no
            // "apply once during this play resolution" duration to express.
            if ($effectId === 'play' && $costReduction === null) {
                $reduction = $this->matchCostReduction($canonicalWords, $words, $pos);
                if ($reduction !== null) {
                    $costReduction = $reduction['value'];
                    $pos = $reduction['pos'];
                }
            }
            if ($effectId === 'place_in_zone'
                && array_slice($canonicalWords, $pos, 3) === ['on', 'the', 'top']
            ) {
                // "Its owner places it ON THE TOP OR BOTTOM OF their Main
                // Deck." (Keeper's Verdict, unl-204-219) / "...put it ON THE
                // TOP OR BOTTOM OF your Main Deck." (sfd-169-221) - the only
                // 2 corpus cards with this destination-position phrasing (as
                // opposed to ZoneRefNode.position's existing SOURCE use,
                // schema 2.95, "the top N cards of your Main Deck" to
                // reveal/look at) - 'top_or_bottom' (schema 2.125) since the
                // acting player CHOOSES between the two at the moment of
                // placement, a genuine choice neither fixed 'top' nor
                // 'bottom' alone would represent; only 'top or bottom' is
                // evidenced (no bare "the top of"/"the bottom of" placement
                // destination in the corpus), so no single-position variant
                // is attempted here.
                $ownerPos = $pos + 3;
                $isChoice = array_slice($canonicalWords, $ownerPos, 2) === ['or', 'bottom'];
                if ($isChoice) {
                    $ownerPos += 2;
                }
                if (($canonicalWords[$ownerPos] ?? null) === 'of'
                    && in_array($canonicalWords[$ownerPos + 1] ?? null, ['your', 'their'], true)
                    && ($canonicalWords[$ownerPos + 2] ?? null) === 'main deck'
                ) {
                    $ownerWord = $canonicalWords[$ownerPos + 1];
                    if ($ownerWord === 'your') {
                        $owner = ['role' => 'controller'];
                    } elseif ($target !== null && ($target['reference']['role'] ?? null) === 'target_binding') {
                        // "their Main Deck" = the OWNER of the object just
                        // placed ("it") - $target is already a PRONOUN
                        // reference (Keeper's Verdict: "it" = the enemy unit
                        // chosen in the previous sentence), itself still a
                        // DANGLING target_binding at this point (filled only
                        // later, by SequenceEffectParser's own antecedent-fill
                        // pass, which runs AFTER this whole leaf parses) - so
                        // this owner reference is left dangling too (same
                        // targetBindingId: null), resolved to the SAME final
                        // binding by that SAME later pass, rather than
                        // minting an unrelated fresh bindingId here that
                        // nothing else would ever reference.
                        $owner = ['role' => 'owner_of_binding', 'targetBindingId' => $target['reference']['targetBindingId']];
                    } else {
                        // Genuine fresh filtered selection (no existing
                        // binding to reuse) - mint one on demand, the same
                        // convention matchOwnerHandTrailer's own "return...to
                        // its owner's hand" branch already uses.
                        if ($target !== null && ($target['bindingId'] ?? null) === null) {
                            $target['bindingId'] = 'place_target_1';
                        }
                        $owner = ['role' => 'owner_of_binding', 'targetBindingId' => $target['bindingId'] ?? null];
                    }
                    $toZone = ['zoneId' => 'main_deck', 'owner' => $owner, 'position' => $isChoice ? 'top_or_bottom' : 'top'];
                    $pos = $ownerPos + 3;
                }
            }
            // "move an enemy unit TO HERE" (Blitzcrank, Impassive) / "you may
            // move me THERE" (Loyal Pup) - a Move destination named by a bare
            // pronoun rather than by a zone word, which matchZoneTrailer
            // cannot see: it needs a ZONE_TRAILER_WORDS token, and neither of
            // these is one. Both destinations were dropped whole.
            //
            // The two do NOT mean the same thing, and the split mirrors what
            // this pipeline already does everywhere else: "here" is the
            // ability source's own location (role 'self', the same reading
            // the token-creation destination below uses), "there" refers to a
            // battlefield established earlier in the ability — a dangling
            // target_binding, exactly like "that battlefield" in
            // matchZoneTrailer.
            if ($effectId === 'move' && $toZone === null) {
                $isTo = ($canonicalWords[$pos] ?? null) === 'to';
                $pronoun = $isTo ? ($canonicalWords[$pos + 1] ?? null) : ($canonicalWords[$pos] ?? null);
                if (in_array($pronoun, ['here', 'there'], true)) {
                    $toZone = [
                        'zoneId' => 'battlefield',
                        'owner' => null,
                        'location' => TargetNodeFactory::forReference(
                            $pronoun === 'here'
                                ? ['role' => 'self']
                                : ['role' => 'target_binding', 'targetBindingId' => null],
                        ),
                    ];
                    $pos += $isTo ? 2 : 1;
                }
            }

            if (($canonicalWords[$pos] ?? null) === 'to') {
                $ownerDeterminer = null;
                $zoneProbePos = $pos + 1;
                if ($effectId === 'move' && in_array($canonicalWords[$zoneProbePos] ?? null, ['my', 'your', 'its', 'their'], true)) {
                    $ownerDeterminer = $canonicalWords[$zoneProbePos];
                    $zoneProbePos++;
                }
                $zoneMatch = $this->matchZoneTrailer($canonicalWords, $zoneProbePos);
                if ($zoneMatch !== null) {
                    $toZone = $zoneMatch['zone'];
                    if ($ownerDeterminer !== null) {
                        // Always wins over whatever matchZoneTrailer decided
                        // internally, regardless of whether it already set an
                        // owner - matchZoneTrailer's own "unqualified base
                        // defaults to the controller's own base" rule
                        // (rule 355.2.a, a PLAY-specific reading) fires
                        // whenever IT sees no determiner immediately before
                        // the zone word, but $ownerDeterminer here was
                        // stripped from canonicalWords by THIS caller before
                        // ever calling matchZoneTrailer - so from
                        // matchZoneTrailer's own perspective "to its base"
                        // looks identical to a truly bare "to base", wrongly
                        // triggering that PLAY-only default for a MOVE
                        // destination. Found via Star Spring (unl-215-219):
                        // "move another unit they control here to ITS base"
                        // - the moved unit isn't necessarily the ability's own
                        // controller (controllerRef=any_player), so silently
                        // defaulting to role='controller' here would name the
                        // WRONG player's base with zero diagnostics raised.
                        if (in_array($ownerDeterminer, ['my', 'your'], true)) {
                            $toZone['owner'] = ['role' => 'controller'];
                        } else {
                            if ($target !== null && ($target['bindingId'] ?? null) === null) {
                                $target['bindingId'] = 'move_target_1';
                            }
                            $toZone['owner'] = ['role' => 'controller_of_binding', 'targetBindingId' => $target['bindingId'] ?? null];
                        }
                    }
                    $pos = $zoneMatch['pos'];
                } elseif ($effectId === 'return') {
                    $ownerHandMatch = $this->matchOwnerHandTrailer($canonicalWords, $pos + 1);
                    if ($ownerHandMatch !== null) {
                        // "return a friendly unit to ITS OWNER'S hand" /
                        // "return me to MY OWNER'S hand" / "return all
                        // units to THEIR OWNERS' hands" - unlike "to YOUR
                        // hand" (already covered above via matchZoneTrailer,
                        // a fixed role='controller'), "owner" here can
                        // differ from the ability's controller (rule: Owner
                        // and Controller are DELIBERATELY distinct concepts
                        // - Control can change hands, Owner never does) -
                        // needs a real reference back to the TARGET object
                        // just parsed above, not a fixed role. Assigns a
                        // bindingId to $target on demand (mirrors
                        // bindCostChoiceTarget's same "give it a binding
                        // only once something actually needs to reference
                        // it" reasoning), since a bare "return a unit"
                        // target never gets one otherwise.
                        if ($target !== null && ($target['bindingId'] ?? null) === null) {
                            $target['bindingId'] = 'return_target_1';
                        }
                        $toZone = [
                            'zoneId' => 'hand',
                            'owner' => ['role' => 'owner_of_binding', 'targetBindingId' => $target['bindingId'] ?? null],
                        ];
                        $pos = $ownerHandMatch['pos'];
                    }
                }
            }
            if (($canonicalWords[$pos] ?? null) === 'ignoring') {
                $ignorePos = $pos + 1;
                if (in_array($canonicalWords[$ignorePos] ?? null, ['its', 'their'], true)) {
                    $ignorePos++;
                } elseif (array_slice($canonicalWords, $ignorePos, 3) === ['any', 'and', 'all']) {
                    $ignorePos += 3;
                }
                $resourceWord = $canonicalWords[$ignorePos] ?? null;
                $scope = in_array($resourceWord, ['energy', 'power'], true) ? $resourceWord : null;
                if ($scope !== null) {
                    $ignorePos++;
                }
                if (in_array($canonicalWords[$ignorePos] ?? null, ['cost', 'costs'], true)) {
                    $ignoresCost = $scope ?? 'all';
                    $pos = $ignorePos + 1;
                }
            }
            // "play this FROM YOUR TRASH FOR [Rainbow]." (Death from Below
            // unl-186-219, Legion Rearguard-style unl-025-219) - rule 356.1.a:
            // "If an ability or instruction allows you to play a card 'for
            // [Cost]', replace the card's Base Costs with [Cost]" - a REPLACE,
            // distinct from ignoresCost (an all-or-nothing waiver to zero) and
            // costReduction (a partial, dynamically-computed reduction from
            // the printed cost) - this is a wholly alternate cost. A RUN of
            // consecutive symbols (mirrors DynamicCostReductionParser's own
            // "I cost [Energy]4[Calm][Calm] less" handling) rather than a
            // single one, on the same "not attempted without corpus evidence"
            // discipline every other run-vs-single split in this pipeline
            // follows - not evidenced with more than one symbol here, but
            // cheap to support since the loop shape already exists.
            if ($effectId === 'play' && ($canonicalWords[$pos] ?? null) === 'for') {
                $forPos = $pos + 1;
                $altCosts = [];
                while (isset($words[$forPos]) && $words[$forPos]->type === LexicalTokenType::Symbol) {
                    $altCosts[] = $this->symbolToResourceCost($words[$forPos]);
                    $forPos++;
                }
                if ($altCosts !== []) {
                    $alternateCost = count($altCosts) === 1 ? $altCosts[0] : $altCosts;
                    $pos = $forPos;
                }
            }
        }

        // "Channel 1 rune EXHAUSTED" - rule 430.2: "The Game Effect that
        // instructs a player to channel 1 or more runes may specify the
        // conditions or circumstances under which those runes enter the
        // board... that rune enters the board exhausted rather than ready",
        // and 430.5 gives the surface form ("Channel X rune(s)," optionally
        // followed by conditions). Materially different from a plain channel:
        // an exhausted rune cannot pay Energy this turn (rule 164.2.a needs a
        // ready rune), so the two produce the same board size and a different
        // amount of usable resource.
        //
        // `enterExhausted` was in the schema from the start - its $comment is
        // literally "Channel-specific: 'Channel 1 rune exhausted'" - and no
        // parser had ever populated it from this path, so all 29 corpus nodes
        // dropped the word into _unparsedContext and read as ordinary
        // channels. Found by app:riftbound:cards:report-unparsed, where the
        // WORDS column showed 29 nodes for exactly 29 words: one word, one
        // meaning, no ambiguity to resolve.
        //
        // Matches the canonical 'exhaust', NOT the surface 'exhausted': the
        // Lexicon folds "exhaust"/"exhausts"/"exhausted" into one ACTION
        // token. The token-creation path above (Gold gear tokens) was written
        // against the raw word first and matched nothing at all until it was
        // corrected - the same mistake was available here and is why this
        // says 'exhaust'.
        //
        // Left `null` rather than `false` when the word is absent: null means
        // the card said nothing, and the ready default is the rules' business
        // (430), not something the parser should assert on every channel node.
        $enterExhausted = null;
        if ($effectId === 'channel' && ($canonicalWords[$pos] ?? null) === 'exhaust') {
            $enterExhausted = true;
            ++$pos;
        }

        $firstAction = [
            'kind' => 'action',
            'effectId' => $effectId,
            'amount' => $amount,
            'target' => $target,
            'source' => null,
            'fromZone' => $fromZone,
            'toZone' => $toZone,
            'resource' => null,
            'domain' => null,
            'attribute' => null,
            'attributeB' => null,
            'enterExhausted' => $enterExhausted,
            'ignoresCost' => $ignoresCost, 'costReduction' => $costReduction,
            '_unparsedContext' => array_map(
                static fn (LexicalToken $t): string => $t->raw,
                array_slice($words, $pos),
            ),
        ];
        // alternateCost is optional/non-required (rule 356.1.a's "play ...
        // for [Cost]" - see the "for" trailer check above) - the key is
        // added only when actually matched, so every OTHER action this
        // heavily-shared method builds (the overwhelming majority) stays
        // byte-for-byte unchanged rather than growing a new always-null key.
        if (isset($alternateCost)) {
            $firstAction['alternateCost'] = $alternateCost;
        }

        // "Draw 1 and channel 1 rune exhausted." (Find Your Center) - a
        // SECOND action joined by "and" within the SAME sentence was only
        // ever kept as raw _unparsedContext strings before, never actually
        // re-parsed into its own action node - found by re-checking a card
        // believed already fixed and noticing its second half never turned
        // into real structure, just leftover text.
        //
        // "Reveal the top rune of your rune deck, THEN recycle it."
        // (ogn-200-298) - the SAME continuation, just joined by "then"
        // instead of "and" (a comma precedes it here, unlike "and"'s
        // usually-bare join, but commas are already stripped from $words
        // by the caller before this method ever sees them). "it" in the
        // second half resolves back to the first action's OWN target
        // (assigned a bindingId by tryParseRevealTop specifically so this
        // works) via a small LOCAL fill - this is an intra-clause binding
        // SequenceEffectParser's own (cross-SENTENCE) fill pass never sees,
        // since both halves collapse into ONE step in its eyes.
        // "Take control of it, exhaust it, and recall it." (Conscription,
        // unl-140-219 - the SAME 3-action "VERB it, VERB it, and VERB it"
        // shape already hand-built for Soraka, Wanderer's "heal it,
        // exhaust it, and recall it", just reached generically here
        // instead) - the comma before a MIDDLE action in an Oxford-comma
        // list (no "and"/"then" at all before it) is already stripped by
        // the caller same as every other comma, so $canonicalWords[$pos]
        // is directly the NEXT verb itself ('exhaust') rather than a
        // separator word. Recognized via the SAME EffectVerbMap lookup
        // this method's own leading-verb dispatch already trusts (not a
        // guess at "any word could be a verb here") - continuing WITHOUT
        // skipping a word, unlike the literal 'and'/'then' case just
        // below, since there is no separator token to skip past.
        // "Channel 1 rune EXHAUSTED." / "Channel 2 runes exhausted. If you
        // couldn't..." - rule 181.1's trailing STATE modifier on the object
        // just created/targeted (always the CLAUSE'S LAST word, no object
        // of its own) canonicalizes to the exact same 'exhaust' word as a
        // genuine standalone "exhaust IT" action - requiring at least one
        // more word after it (a pronoun/target the bare-verb reading needs
        // to consume) keeps this from firing on the trailing-state case,
        // which has nothing left to consume. Found by regressing
        // ogn-071-298/ogn-134-298/ogn-138-298 (all pre-existing "channel...
        // exhausted" cards) the first time this bare-verb continuation was
        // added.
        $nextIsBareVerb = $pos + 1 < count($canonicalWords) && $this->verbMap->match($canonicalWords[$pos] ?? '') !== null;
        if (in_array($canonicalWords[$pos] ?? null, ['and', 'then'], true) || $nextIsBareVerb) {
            $secondAction = $this->parse(array_slice($words, $pos + ($nextIsBareVerb ? 0 : 1)));
            if ($secondAction === null) {
                // "Deal 2 to an enemy unit here AND 1 to all other enemy
                // units here." (ogn-200-298, Fury branch) - the SECOND half
                // has NO verb at all (elided, borrowing "deal" from the
                // first half), unlike "and channel 1 rune exhausted." above
                // which repeats its own verb - $this->parse() above always
                // requires a leading verb, so it correctly returns null
                // here and this narrower fallback (amount + target only,
                // same $effectId reused) is tried instead.
                $secondAction = $this->tryParseElidedVerbContinuation(array_slice($words, $pos + 1), array_slice($canonicalWords, $pos + 1), $effectId);
            }
            if ($secondAction !== null) {
                if (($target['bindingId'] ?? null) !== null) {
                    $secondAction = $this->fillDanglingTargetBindingLocal($secondAction, $target['bindingId']);
                }

                // $firstAction's own _unparsedContext (built above, before
                // this "and"/"then" check ran) was computed from every word
                // starting at $pos - the SAME words just handed to
                // $secondAction's own parse() call. Left uncleared, the
                // continuation's content was duplicated: fully structured
                // in $secondAction, AND dumped as raw leftover text on
                // $firstAction right next to it - a silent "0 diagnostic but
                // wrong" case (found on Sprite Fountain/Diana, Lunari
                // unl-079-219, but structurally present on every prior
                // corpus card taking this branch, e.g. ogn-200-298's own
                // "reveal the top rune..., then recycle it").
                $firstAction['_unparsedContext'] = [];

                return ['kind' => 'sequence', 'steps' => [$firstAction, $secondAction]];
            }
        }

        return $firstAction;
    }

    /**
     * @param list<LexicalToken> $words
     * @param list<string> $canonicalWords
     */
    private function tryParseElidedVerbContinuation(array $words, array $canonicalWords, string $effectId): ?array
    {
        if (!ctype_digit($canonicalWords[0] ?? '')) {
            // Only the "AMOUNT to TARGET" elliptical shape is evidenced -
            // bail rather than guess at a verb-less continuation with no
            // leading number either.
            return null;
        }
        $amount = ['kind' => 'constant', 'amount' => (int) $canonicalWords[0]];
        $pos = 1;

        $remaining = array_slice($canonicalWords, $pos);
        if (($remaining[0] ?? null) === 'to') {
            $remaining = array_slice($remaining, 1);
            $pos++;
        }
        $targetMatch = $this->targetParser->parse($remaining);
        if ($targetMatch === null) {
            return null;
        }
        $target = $targetMatch['target'];
        $pos += $targetMatch['consumed'];
        if ($target['determiner'] === 'each' && !in_array($remaining[0] ?? null, ['each', 'every', 'all'], true)) {
            // Same bare-noun-after-amount fix the main parse() flow already
            // applies (see its own comment) - kept in sync deliberately.
            $target['determiner'] = 'a';
        }

        if ($pos !== count($canonicalWords)) {
            // Trailing text this narrow fallback doesn't recognize - bail
            // rather than claim a complete result that silently drops it.
            return null;
        }

        return [
            'kind' => 'action', 'effectId' => $effectId, 'amount' => $amount, 'target' => $target,
            'source' => null, 'fromZone' => null, 'toZone' => null, 'resource' => null, 'domain' => null,
            'attribute' => null, 'attributeB' => null, 'enterExhausted' => null, 'ignoresCost' => null, 'costReduction' => null,
            '_unparsedContext' => [],
        ];
    }

    /**
     * Token-creation shape of the 'play' verb: "Play [COUNT] [ready] [N
     * Might] TYPE-WORDS unit|gear token(s) [with KEYWORD] [DESTINATION]
     * [exhausted] [for each SCALE]." - a CreateTokenEffectNode (optionally
     * wrapped in a RepeatEffectNode for a literal plural count or a "for
     * each" scale), never a bare ActionEffectNode(play) with target=null.
     * Returns null (never a partial match) on anything past the recognized
     * shape, so the caller falls back to an honest UnresolvedEffectNode
     * rather than silently dropping token stats/keywords/destination the way
     * the generic 'play' branch did before this method existed.
     *
     * @param list<LexicalToken> $words
     * @param list<string> $canonicalWords
     */
    private function tryParseTokenCreation(array $words, array $canonicalWords, int $pos): ?array
    {
        $count = 1;
        if (($canonicalWords[$pos] ?? null) === 'a') {
            $pos++;
        } elseif (isset(self::NUMBER_WORDS[$canonicalWords[$pos] ?? ''])) {
            $count = self::NUMBER_WORDS[$canonicalWords[$pos]];
            $pos++;
        } else {
            return null;
        }

        $entersReadyOverride = null;
        if (($canonicalWords[$pos] ?? null) === 'ready') {
            // rule 181.1/182.1.d: a token unit defaults to entering
            // EXHAUSTED, this word is the only way to override that default.
            $entersReadyOverride = true;
            $pos++;
        }

        // "a 1 [Might] Recruit unit token" - the ordinary shape, a plain digit.
        $might = null;
        if (ctype_digit($canonicalWords[$pos] ?? '') && ($canonicalWords[$pos + 1] ?? null) === 'might') {
            $might = (int) $canonicalWords[$pos];
            $pos += 2;
        } elseif (($canonicalWords[$pos + 1] ?? null) === 'might'
            && ($words[$pos] ?? null)?->type === LexicalTokenType::Symbol
            && ($words[$pos]->numericValue ?? null) !== null
        ) {
            // "a [Energy]1 [Might] Tentacle unit token" (Illaoi ven-182-166,
            // Ultrasoft Poro unl-160-219) - the SOURCE DATA prints the count
            // with the Energy symbol where a bare digit belongs, so the Might
            // value arrives as a Symbol token rather than a Number. Reading
            // the card, "[Energy]1 [Might]" is plainly "1 Might": the symbol
            // carries numericValue 1 and the [Might] symbol right after it is
            // what names the stat.
            //
            // Accepted rather than "fixed" in cards.json, which is vendor
            // data re-fetched wholesale. Guarded on numericValue being
            // present and on the next token being [Might], so a symbol that
            // carries no number cannot silently become a body.
            //
            // Both cards used to fall out of this method entirely (the tag
            // loop that follows found a Symbol where it needs a Word and
            // returned null), so their whole token became a bare
            // `play` with the description in _unparsedContext - invisible to
            // tokenPressure (KPI 24), the payload built to count exactly
            // these bodies.
            $might = (int) $words[$pos]->numericValue;
            $pos += 2;
        }

        // The token's type-name words: consecutive raw capitalized words the
        // Lexer left uncanonicalized ("Recruit", "Mech", "Sand Soldier",
        // "Shadow Clone", "Gold" - rule 184.5's own Gold gear token) - joined
        // into ONE tag string, mirroring SelectorFilterNode.tags' own
        // intentionally free-form (not dictionary-checked) treatment of tag
        // strings, since these token type names never appear as a real
        // printed card's tags in TagDictionary.json (tokens aren't
        // corpus cards in their own right).
        $tagWords = [];
        while (isset($words[$pos]) && $words[$pos]->type === LexicalTokenType::Word && $words[$pos]->canonical === null) {
            $tagWords[] = $words[$pos]->raw;
            $pos++;
        }
        if ($tagWords === []) {
            return null;
        }

        $cardTypeId = null;
        if (($canonicalWords[$pos] ?? null) === 'unit') {
            $cardTypeId = 'unit';
            $pos++;
        } elseif (($canonicalWords[$pos] ?? null) === 'gear') {
            $cardTypeId = 'gear';
            $pos++;
        } else {
            return null;
        }

        if (($canonicalWords[$pos] ?? null) !== 'token') {
            return null;
        }
        $pos++;

        // "...Tentacle unit token FROM BILGEWATER" (Illaoi ven-182-166, Up
        // from the Deep ven-100-166) - the region that names WHICH physical
        // token card to take, not a zone and not a game property: a token has
        // cardTypeIds, tags, might, domains, entersReady and grantedKeywordIds
        // in the schema, and no slot for where the cardboard comes from.
        //
        // Consumed rather than left to fail the whole match: without it both
        // cards fell out of this method entirely and their token became a bare
        // `play` with everything in _unparsedContext - invisible to KPI 24,
        // which exists to count exactly these bodies. Recorded in the discard
        // journal because it IS a deliberate consume-without-representing, and
        // the whole point of that journal is that such a decision carries a
        // number instead of a claim.
        //
        // Matched on an uncanonicalised capitalised Word, the same test the
        // tag loop above uses: "from your trash" cannot reach this branch,
        // 'trash' being a Zone token with a canonical.
        if (($canonicalWords[$pos] ?? null) === 'from'
            && ($words[$pos + 1] ?? null)?->type === LexicalTokenType::Word
            && ($words[$pos + 1]->canonical ?? null) === null
        ) {
            $this->discardJournal?->record(
                'ActionEffectParser::tokenOrigin',
                'the region naming which physical token card to use has no slot on CreateTokenEffectNode',
                implode(' ', [$canonicalWords[$pos], $words[$pos + 1]->raw]),
            );
            $pos += 2;
        }

        // "with [Deflect]" / "with [Temporary]" - a keyword printed directly
        // on the token (rule 181.1), not a separate grant effect.
        $grantedKeywordIds = [];
        while (($canonicalWords[$pos] ?? null) === 'with') {
            $keywordWord = $words[$pos + 1] ?? null;
            if ($keywordWord === null) {
                break;
            }
            $normalized = mb_strtolower(str_replace('-', '_', $keywordWord->raw));
            if (!$this->keywordLookup->isKnownKeywordId($normalized)) {
                break;
            }
            $grantedKeywordIds[] = $normalized;
            $pos += 2;
            if (($canonicalWords[$pos] ?? null) === 'and' && ($words[$pos + 1] ?? null) !== null) {
                // Not yet evidenced with 2+ keywords in the corpus, but
                // mirrors ModifierGrantParser's own "and"-continuation for
                // multi-keyword grants rather than a narrower one-keyword-only
                // read that would need revisiting the first time it appears.
                $pos++;
            } else {
                break;
            }
        }

        // Destination: "to/into/in/at [DETERMINER] ZONE" (reuses the same
        // Play-effect zone trailer as the ordinary 'play' branch, rule 355.2)
        // OR a bare "here"/"there" - both resolve to the ability SOURCE's own
        // current battlefield in every corpus occurrence EXCEPT one (a
        // triggered ability noting "the location I just moved to/conquered
        // at", rule 359.3.f.3) - a real answer for
        // CreateTokenEffectNode.destination, not the discardable "at a
        // battlefield" LocationQualifier gap TargetPhraseParser uses when
        // FILTERING an existing object. The one exception is the
        // MOVE_ORIGIN_SENTINEL AstAssembler substitutes for "there" after a
        // "moves FROM a location" trigger (Lillia, Fae Fawn, rule 359.3.f.3's
        // own worked example): that "there" is the location self moved AWAY
        // FROM, which is NOT where self currently is by the time this effect
        // resolves, so it needs the event's noted origin instead of a live
        // self-reference.
        $destination = null;
        if (in_array($canonicalWords[$pos] ?? null, self::DESTINATION_PREPOSITIONS, true)) {
            $zoneMatch = $this->matchZoneTrailer($canonicalWords, $pos + 1);
            if ($zoneMatch !== null) {
                $destination = $zoneMatch['zone'];
                $pos = $zoneMatch['pos'];
            }
        } elseif (($canonicalWords[$pos] ?? null) === self::MOVE_ORIGIN_SENTINEL) {
            $destination = [
                'zoneId' => 'battlefield',
                'owner' => null,
                'location' => TargetNodeFactory::forReference(['role' => 'event_param', 'eventParam' => 'from']),
            ];
            $pos++;
        } elseif (in_array($canonicalWords[$pos] ?? null, ['here', 'there'], true)) {
            $destination = [
                'zoneId' => 'battlefield',
                'owner' => null,
                'location' => TargetNodeFactory::forReference(['role' => 'self']),
            ];
            $pos++;
        }

        // "exhausted" as a trailing state override (rule 181.1) - Gold gear
        // tokens (rule 184.5) are the only corpus case, since Gear defaults
        // to entering ready (rule 149.1) and this overrides it. Checks the
        // canonical form 'exhaust' (verified via the real tokenizer), not
        // the raw surface word 'exhausted' this check was originally
        // (wrongly) written against - the Lexer canonicalizes "exhausted"
        // to 'exhaust' the same way it does everywhere else in this file,
        // so the literal-string version never matched a single corpus card.
        if (($canonicalWords[$pos] ?? null) === 'exhaust') {
            $entersReadyOverride = false;
            $pos++;
        }

        // "for each X" - a scaling factor on the COUNT of tokens created
        // (Assembly Rig's sibling Sand Soldier card: "...token for each
        // Equipment you control"), the same BinaryValueNode(multiply) shape
        // already used for 'gain'/arithmetic scaling above in this class.
        $timesValue = null;
        if (array_slice($canonicalWords, $pos, 2) === ['for', 'each']) {
            $scaleMatch = $this->targetParser->parse(array_slice($canonicalWords, $pos + 2));
            if ($scaleMatch === null) {
                return null;
            }
            $timesValue = ['kind' => 'binary', 'op' => 'multiply', 'left' => ['kind' => 'constant', 'amount' => $count], 'right' => ['kind' => 'count', 'of' => $scaleMatch['target']]];
            $pos += 2 + $scaleMatch['consumed'];
        }

        if ($pos !== count($canonicalWords)) {
            // Trailing text this method doesn't recognize - bail out to an
            // honest UnresolvedEffectNode rather than claim a complete result
            // that silently drops whatever comes after.
            return null;
        }

        $token = [
            'cardTypeIds' => [$cardTypeId],
            'tags' => [implode(' ', $tagWords)],
            'might' => $might,
            'domains' => [],
            'entersReady' => $entersReadyOverride ?? ($cardTypeId === 'gear'),
            'grantedKeywordIds' => $grantedKeywordIds,
        ];

        $createTokenNode = ['kind' => 'create_token', 'bindingId' => null, 'token' => $token, 'copySource' => null, 'destination' => $destination];

        if ($timesValue === null && $count === 1) {
            return $createTokenNode;
        }

        return [
            'kind' => 'repeat',
            'times' => $timesValue ?? ['kind' => 'constant', 'amount' => $count],
            'effect' => $createTokenNode,
        ];
    }

    /**
     * Extracts resource/domain/amount from the run of Symbol tokens right
     * after "add" - the SAME symbol-run reading CostClauseParser::
     * parseSymbolGroup() already uses for costs (energy symbols carry their
     * own numericValue; rune symbols are always quantity 1 each, 'rune_any'
     * meaning no specific domain - "rainbow"). Unlike a cost run, a run of
     * IDENTICAL (resource, domain) symbols here means one bigger amount
     * (ogn-113-298: two Rainbow symbols = "Add 2 [any domain] Power", not
     * two separate 1-Power gains), so same-key entries are summed rather
     * than kept as parallel entries the way a cost list would. Two
     * DIFFERENT resources in the same run (unl-022-219/unl-049-219: Energy
     * 1 + Rainbow Power 1) build a 'sequence' of two ActionEffectNodes -
     * ActionEffectNode has only ONE resource/domain/amount, no list form.
     *
     * @param list<LexicalToken> $words
     * @return array|null null if there is no Symbol token right after "add"
     *     at all (falls back to the generic/unresolved path unchanged)
     */
    private function tryParseAddResource(array $words, int $pos): ?array
    {
        $symbolRun = [];
        $scanPos = $pos;
        while (isset($words[$scanPos]) && $words[$scanPos]->type === LexicalTokenType::Symbol) {
            $symbolRun[] = $words[$scanPos];
            $scanPos++;
        }
        if ($symbolRun === []) {
            return null;
        }

        $merged = [];
        foreach ($symbolRun as $token) {
            $isEnergy = str_starts_with($token->raw, ':rb_energy_');
            $domain = $isEnergy || $token->canonical === null || $token->canonical === 'rune_any'
                ? null
                : (str_starts_with($token->canonical, 'rune_') ? substr($token->canonical, 5) : null);
            $key = ($isEnergy ? 'energy' : 'power') . '|' . ($domain ?? '');
            $amount = $isEnergy ? ($token->numericValue ?? 1) : 1;
            if (isset($merged[$key])) {
                $merged[$key]['amount'] += $amount;
            } else {
                $merged[$key] = ['resource' => $isEnergy ? 'energy' : 'power', 'domain' => $domain, 'amount' => $amount];
            }
        }
        $merged = array_values($merged);

        $trailing = array_map(static fn (LexicalToken $t): string => $t->raw, array_slice($words, $scanPos));
        $buildNode = static function (array $entry, array $unparsedContext): array {
            return [
                'kind' => 'action', 'effectId' => 'add_resource',
                'amount' => ['kind' => 'constant', 'amount' => $entry['amount']],
                'target' => null, 'source' => null, 'fromZone' => null, 'toZone' => null,
                'resource' => $entry['resource'], 'domain' => $entry['domain'],
                'attribute' => null, 'attributeB' => null, 'enterExhausted' => null, 'ignoresCost' => null, 'costReduction' => null,
                '_unparsedContext' => $unparsedContext,
            ];
        };

        if (count($merged) === 1) {
            return $buildNode($merged[0], $trailing);
        }

        $steps = [];
        foreach ($merged as $i => $entry) {
            $steps[] = $buildNode($entry, $i === count($merged) - 1 ? $trailing : []);
        }

        return ['kind' => 'sequence', 'steps' => $steps];
    }

    /**
     * "the top rune of your rune deck" / "the top 5 cards of your Main
     * Deck" - a POSITIONAL slice of an ordered zone (a deck is a stack;
     * "top N" always means the first N from it, the only legal reading),
     * not an ordinary filtered-object TargetNode TargetPhraseParser knows
     * how to build. Always assigns a bindingId (never referenced by a
     * bare TargetPhraseParser pronoun match, only by ActionEffectParser's
     * own "and"/"then"-continuation local fill - see its call site), since
     * every corpus occurrence is immediately followed by "then recycle
     * it"/"draw it"/etc. referencing what was just revealed.
     *
     * @param list<string> $canonicalWords
     * @return array{target: array, pos: int}|null
     */
    private function tryParseRevealTop(array $canonicalWords, int $pos): ?array
    {
        if (($canonicalWords[$pos] ?? null) !== 'the' || ($canonicalWords[$pos + 1] ?? null) !== 'top') {
            return null;
        }
        $p = $pos + 2;

        $quantity = 1;
        if (ctype_digit($canonicalWords[$p] ?? '')) {
            $quantity = (int) $canonicalWords[$p];
            $p++;
        }

        $typeWord = $canonicalWords[$p] ?? null;
        $cardTypeIds = [];
        if ($typeWord !== null && in_array(rtrim($typeWord, 's'), ['unit', 'gear', 'spell', 'rune', 'battlefield', 'legend'], true)) {
            $cardTypeIds = [rtrim($typeWord, 's')];
            $p++;
        } elseif ($typeWord === 'card') {
            // Generic "card" - no cardTypeId restriction, matches
            // GENERIC_OBJECT_WORDS' own precedent elsewhere in this pipeline.
            $p++;
        } else {
            return null;
        }

        if (($canonicalWords[$p] ?? null) !== 'of' || ($canonicalWords[$p + 1] ?? null) !== 'your') {
            // "your" only evidenced possessive - an opponent's/another
            // player's deck is never revealed-from in the corpus.
            return null;
        }
        $p += 2;

        $zoneWord = $canonicalWords[$p] ?? null;
        if (!in_array($zoneWord, ['main deck', 'rune deck'], true)) {
            return null;
        }
        $p++;

        return [
            'target' => [
                'bindingId' => 'reveal_target_1',
                'determiner' => 'exactly',
                'quantity' => ['kind' => 'constant', 'amount' => $quantity],
                'filter' => ['cardTypeIds' => $cardTypeIds, 'tags' => [], 'lacksTags' => [], 'controller' => null, 'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => null],
                // 'position' => 'top' (schema 2.95) - the long-documented
                // Predict-position gap (see this method's own docblock
                // update): every corpus occurrence of this shape says "the
                // top", never "the bottom" - only 'top' is evidenced.
                'zone' => ['zoneId' => str_replace(' ', '_', $zoneWord), 'owner' => ['role' => 'controller'], 'position' => 'top'],
                'reference' => null,
            ],
            'pos' => $p,
        ];
    }

    /**
     * Small LOCAL counterpart to SequenceEffectParser::fillDanglingTargetBindings()
     * - that class's own fill pass operates across SENTENCES within one
     * ability; this one is for the "X, then Y" continuation just above,
     * entirely WITHIN a single leaf clause this class never hands back to
     * SequenceEffectParser as separate steps. Not extracted into a shared
     * utility for a single reuse each way - simple enough to duplicate.
     *
     * @param mixed $node
     * @return mixed
     */
    private function fillDanglingTargetBindingLocal($node, string $bindingId)
    {
        if (!is_array($node)) {
            return $node;
        }
        if (($node['role'] ?? null) === 'target_binding' && array_key_exists('targetBindingId', $node) && $node['targetBindingId'] === null) {
            $node['targetBindingId'] = $bindingId;

            return $node;
        }
        foreach ($node as $key => $value) {
            $node[$key] = $this->fillDanglingTargetBindingLocal($value, $bindingId);
        }

        return $node;
    }

    /**
     * "its owner's hand" / "my owner's hand" / "their owners' hands" - a
     * 'return' destination matchZoneTrailer() can't recognize on its own:
     * "its"/"my" aren't in ZONE_TRAILER_DETERMINERS (they mean OWNERSHIP
     * here, not the usual "which zone" qualifier "your"/"the" express), and
     * "owner's"/"owners'" sits between the determiner and the zone noun
     * with no equivalent anywhere else in this grammar. Plural "hands" also
     * loses its Zone canonical entirely when preceded by "owners'" (a Lexer
     * quirk found by executing the real tokenizer, not assumed - the
     * SINGULAR "hand" canonicalizes fine on its own), so this checks the
     * raw word directly rather than relying on canonical for that one case.
     *
     * @param list<string> $canonicalWords
     * @return array{pos: int}|null
     */
    private function matchOwnerHandTrailer(array $canonicalWords, int $pos): ?array
    {
        if (in_array($canonicalWords[$pos] ?? null, ['its', 'my', 'their', 'his', 'her'], true)) {
            $pos++;
        }
        if (!in_array($canonicalWords[$pos] ?? null, ["owner's", "owners'"], true)) {
            return null;
        }
        $pos++;
        if (!in_array($canonicalWords[$pos] ?? null, ['hand', 'hands'], true)) {
            return null;
        }
        $pos++;

        return ['pos' => $pos];
    }

    /**
     * @param list<string> $canonicalWords
     * @return array{zone: array, pos: int}|null
     */
    private function matchZoneTrailer(array $canonicalWords, int $pos): ?array
    {
        $determiner = null;
        if (in_array($canonicalWords[$pos] ?? null, self::ZONE_TRAILER_DETERMINERS, true)) {
            $determiner = $canonicalWords[$pos];
            $pos++;
        }

        // "play me TO AN OPEN battlefield" (rule 169.10.c: "Battlefields can
        // be 'open.' This means they are unoccupied and uncontrolled.") -
        // only meaningful before the 'battlefield zone' word (no other zone
        // has this state), checked here rather than folded into
        // ZONE_TRAILER_WORDS since it narrows WHICH battlefield rather than
        // naming a different zone.
        $isOpen = false;
        if (($canonicalWords[$pos] ?? null) === 'open') {
            $isOpen = true;
            $pos++;
        }

        // "move me TO AN OCCUPIED ENEMY battlefield" (Maduli the Gatekeeper) -
        // the exact negation of the "open" state right above, which rule
        // 169.10.c defines as "unoccupied AND uncontrolled": so "occupied" is
        // `lacksNamedConditions: ['is_open']` rather than a new vocabulary
        // entry, and the controller adjective that may follow it lands on the
        // location's own filter. Both were dropped whole before, taking the
        // destination with them.
        $isOccupied = false;
        if (($canonicalWords[$pos] ?? null) === 'occupied') {
            $isOccupied = true;
            $pos++;
        }

        // The Lexer folds "enemy" onto the canonical 'opponent' (a Player token, not a bare
        // word) - checking the surface spelling here matched nothing at all, the same trap
        // the "exhausted"/'exhaust' and "at battlefields" plural cases sprang earlier. The
        // filter value stays 'enemy', which is the SelectorFilterNode vocabulary.
        $locationController = null;
        if (($canonicalWords[$pos] ?? null) === 'opponent') {
            $locationController = 'enemy';
            $pos++;
        } elseif (($canonicalWords[$pos] ?? null) === 'you') {
            // The mirror spelling: "a friendly battlefield" canonicalises to 'you', not to
            // 'friendly'. Verified through the tokenizer rather than assumed symmetrical —
            // the first draft of this branch checked 'friendly' and was dead code.
            $locationController = 'friendly';
            $pos++;
        }

        // "move a unit you control TO THE SAME battlefield" (Fae Porter,
        // Call to Battle) - "the same" names a battlefield established
        // earlier in the same ability, which is exactly what "that
        // battlefield" already means below. Folded onto that determiner
        // rather than given its own branch: two spellings, one antecedent.
        if (($canonicalWords[$pos] ?? null) === 'same') {
            $determiner = 'that';
            $pos++;
        }

        $zoneWord = $canonicalWords[$pos] ?? null;
        if (!in_array($zoneWord, self::ZONE_TRAILER_WORDS, true)) {
            return null;
        }
        $pos++;

        if ($zoneWord === 'battlefield zone') {
            // Play (rule 355.2.a) and Move (rule 420) destinations/sources
            // are a specific Battlefield LOCATION ("a battlefield you
            // control"), never the whole public Battlefield Zone container -
            // mirrors ZoneId's own 'battlefield' vs 'battlefield_zone' split.
            $zoneId = 'battlefield';
            $owner = null;
            $location = ($isOpen || $isOccupied || $locationController !== null)
                ? [
                    'bindingId' => null, 'determiner' => 'a', 'quantity' => null,
                    'filter' => [
                        'cardTypeIds' => ['battlefield'], 'tags' => [], 'lacksTags' => [],
                        'controller' => $locationController,
                        'namedConditions' => $isOpen ? ['is_open'] : [],
                        'lacksNamedConditions' => $isOccupied ? ['is_open'] : [],
                        'hasKeywordIds' => [], 'excludes' => null,
                    ],
                    'zone' => null, 'reference' => null,
                ]
                : ($determiner === 'this'
                    // "move an enemy unit TO THIS battlefield" (Iascylla
                    // unl-050-219, Azir Sovereign sfd-177-221/sfd-177a-221) -
                    // the battlefield where THIS ability's source currently
                    // is, the same self-referential location reading
                    // "here"/ogn-222-298's "there" already resolve to
                    // elsewhere in this class - "this" as a battlefield
                    // determiner is unambiguous (never means "this unit"
                    // here, the noun right after it IS the zone word).
                    ? TargetNodeFactory::forReference(['role' => 'self'])
                    : ($determiner === 'that'
                        // "move up to one enemy unit TO THAT battlefield."
                        // (Moonfall, unl-198-219 + 4 sibling corpus cards:
                        // unl-112-219, unl-055-219/unl-055a-219, unl-139-219)
                        // - "that battlefield" refers back to an
                        // ALREADY-ESTABLISHED battlefield from earlier in the
                        // same ability (a Choose step's own target, or a
                        // trigger's own destination) - was previously
                        // silently dropped to location=null (0 diagnostics,
                        // the "resolved but wrong" class of bug found
                        // repeatedly this session: unl-112-219 already
                        // "resolved" this way before this fix). Left as a
                        // DANGLING target_binding (targetBindingId: null),
                        // the same "a later pass resolves it" convention
                        // every other bare pronoun in this pipeline uses -
                        // filled by SequenceEffectParser's own
                        // antecedent-fill pass when an earlier Choose step
                        // exists (Moonfall's own case); stays dangling
                        // (still schema-valid, no worse than the prior
                        // location=null) for the trigger-destination variant
                        // (unl-112/055/055a), which needs a DIFFERENT
                        // antecedent source (the move event's own
                        // destination) not yet wired anywhere - a narrower,
                        // separate gap, documented in the handoff rather
                        // than solved here.
                        ? TargetNodeFactory::forReference(['role' => 'target_binding', 'targetBindingId' => null])
                        : null));

            // "move a unit you control to a battlefield YOU CONTROL" (Call to Battle,
            // Shadow Dash) - the controller stated AFTER the zone word instead of before it,
            // a relative clause rather than an adjective. Same meaning, same field; without
            // it the destination parsed and the two words stayed behind, which is enough to
            // strand whatever follows.
            if ($location === null
                && ($canonicalWords[$pos] ?? null) === 'you'
                && ($canonicalWords[$pos + 1] ?? null) === 'control'
            ) {
                $location = [
                    'bindingId' => null, 'determiner' => 'a', 'quantity' => null,
                    'filter' => [
                        'cardTypeIds' => ['battlefield'], 'tags' => [], 'lacksTags' => [],
                        'controller' => 'friendly', 'namedConditions' => [],
                        'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => null,
                    ],
                    'zone' => null, 'reference' => null,
                ];
                $pos += 2;
            }

            return ['zone' => $location !== null ? ['zoneId' => $zoneId, 'owner' => $owner, 'location' => $location] : ['zoneId' => $zoneId, 'owner' => $owner], 'pos' => $pos];
        } else {
            $zoneId = str_replace(' ', '_', $zoneWord);
            // "their" deliberately excluded from this owner inference -
            // unlike "your" (always the ability's controller), "their" is
            // genuinely ambiguous without seeing the sentence's subject (may
            // not be the controller at all, e.g. a pronoun-subject "then"
            // clause acting on a different player) - left as owner=null
            // (unresolved) rather than guessed.
            $owner = $determiner === 'your' ? ['role' => 'controller'] : null;
            if ($owner === null && $determiner === null && $zoneId === 'base') {
                // Rule 355.2.a: an unqualified "base" as a Play destination
                // always defaults to the controller's OWN base - there is no
                // other legal reading (a card can't be Played to an
                // opponent's Base).
                $owner = ['role' => 'controller'];
            }
        }

        return ['zone' => ['zoneId' => $zoneId, 'owner' => $owner], 'pos' => $pos];
    }

    /** Same Symbol->ResourceCostNode conversion as DynamicCostReductionParser::symbolToResourceCost() - duplicated rather than adding a constructor dependency just for this one "play ... for [Cost]" trailer (rule 356.1.a, see its own call site's comment). */
    /**
     * A cost limit on what the played card may be: `WITH [ENERGY|POWER] COST`
     * or `COSTING`, then one or more `AT MOST <symbol>` joined by `AND`.
     *
     * Three surface wordings, one canonical shape — verified through the real tokenizer
     * rather than assumed, since "no more than" is a single `at most` Operator token and
     * "costing" stays a plain Word:
     *
     *   with energy cost | at most <E2>
     *   with cost        | at most <E2> and at most <rune_any>
     *   costing          | at most <E3> and at most <rune_any>
     *
     * **Which stat each comparison lands on comes from the symbol, not from the sentence.**
     * The two-comparison wordings never name Energy or Power at all — they say "cost ... and
     * ..." and let `[E]2` versus `[Rainbow]` carry the distinction. `symbolToResourceCost()`
     * already draws exactly that line, so it is the authority here; the optional resource
     * word before `cost` is only a cross-check on the single-comparison form.
     *
     * `at most` only. `at least` is the operator the sibling builder also accepts, but no
     * corpus card gates a *play* on a minimum cost, and inventing the branch would be the
     * unevidenced guess this pipeline keeps out.
     *
     * @param list<string>       $canonicalWords
     * @param list<LexicalToken> $words
     *
     * @return array{comparisons: list<array<string, mixed>>, pos: int}|null
     */
    private function matchCostLimit(array $canonicalWords, array $words, int $pos): ?array
    {
        $stated = null;
        if (($canonicalWords[$pos] ?? null) === 'with') {
            ++$pos;
            if (in_array($canonicalWords[$pos] ?? null, ['energy', 'power'], true)) {
                $stated = $canonicalWords[$pos];
                ++$pos;
            }

            if (($canonicalWords[$pos] ?? null) !== 'cost') {
                return null;
            }
            ++$pos;
        } elseif (($canonicalWords[$pos] ?? null) === 'costing') {
            ++$pos;
        } else {
            return null;
        }

        $comparisons = [];
        while (($canonicalWords[$pos] ?? null) === 'at most') {
            $symbol = $words[$pos + 1] ?? null;
            if ($symbol === null || $symbol->type !== LexicalTokenType::Symbol) {
                break;
            }

            $cost = $this->symbolToResourceCost($symbol);
            $comparisons[] = [
                'kind' => 'comparison',
                'operator' => 'less_than_or_equal',
                'left' => [
                    'kind' => 'stat_ref',
                    'stat' => ($stated ?? $cost['resource']) . '_cost',
                    'of' => TargetNodeFactory::forReference(['role' => 'filtered_object']),
                    'aggregation' => null,
                ],
                'right' => ['kind' => 'constant', 'amount' => $cost['amount']],
            ];

            // Only the first comparison can borrow the sentence's resource word; a following
            // one always names itself through its own symbol.
            $stated = null;
            $pos += 2;
            if (($canonicalWords[$pos] ?? null) === 'and' && ($canonicalWords[$pos + 1] ?? null) === 'at most') {
                ++$pos;
            }
        }

        return $comparisons === [] ? null : ['comparisons' => $comparisons, 'pos' => $pos];
    }

    /**
     * `REDUCING ITS [ENERGY|POWER] COST BY <symbol>` — rule 356.4.b's one-shot discount.
     *
     * Returns a ValueNode, which is what `costReduction` is typed as: the amount carried by
     * the symbol. The resource word is accepted and not stored, because the field is
     * documented as the Energy-cost discount and no corpus card reduces Power this way — the
     * word is consumed so it stops landing in `_unparsedContext`, not silently reinterpreted.
     *
     * @param list<string>       $canonicalWords
     * @param list<LexicalToken> $words
     *
     * @return array{value: array<string, mixed>, pos: int}|null
     */
    private function matchCostReduction(array $canonicalWords, array $words, int $pos): ?array
    {
        if (($canonicalWords[$pos] ?? null) !== 'reducing' || ($canonicalWords[$pos + 1] ?? null) !== 'its') {
            return null;
        }

        $cursor = $pos + 2;
        if (in_array($canonicalWords[$cursor] ?? null, ['energy', 'power'], true)) {
            ++$cursor;
        }

        if (($canonicalWords[$cursor] ?? null) !== 'cost' || ($canonicalWords[$cursor + 1] ?? null) !== 'by') {
            return null;
        }

        $symbol = $words[$cursor + 2] ?? null;
        if ($symbol === null || $symbol->type !== LexicalTokenType::Symbol) {
            return null;
        }

        return [
            'value' => ['kind' => 'constant', 'amount' => $this->symbolToResourceCost($symbol)['amount']],
            'pos' => $cursor + 3,
        ];
    }

    private function symbolToResourceCost(LexicalToken $symbolToken): array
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
