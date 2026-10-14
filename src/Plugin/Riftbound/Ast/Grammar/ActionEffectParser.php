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
    /**
     * Schema 2.169 (task-191) - the binding of the object an activated ability's exhaust COST
     * designates, read by the effect as "the unit you exhausted to pay for this ability". Fixed rather
     * than numbered: an ability has one cost, and the assembler that owns both halves pins it.
     */
    public const PAID_EXHAUST_BINDING = 'paid_exhaust_1';

    /** Zone canonicals as the Lexer actually emits them (single combined ZONE
     *  token, e.g. "battlefield" -> "battlefield zone") - see TargetPhraseParser's
     *  own $zoneWords for the same list used against a different trailer shape. */
    // 'play area' is the canonical the Lexer gives the printed word "board" - verified at the
    // tokenizer, not guessed - and `board` has been a ZoneId since the enum was written with
    // nothing able to name it here. "Put a Teemo unit you own into your hand from your
    // Champion Zone OR THE BOARD" (Swift Scout ogn-263-298 and two reprints) is what needed
    // it. Mapped to the 'board' ZoneId by the same canonical-to-id rewrite 'battlefield zone'
    // already goes through further down.
    private const ZONE_TRAILER_WORDS = ['hand', 'main deck', 'rune deck', 'base', 'battlefield zone', 'facedown zone', 'legend zone', 'chain', 'trash', 'champion zone', 'banishment', 'play area'];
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

    /**
     * 170.11.a — "occupied": a Unit is present, whoever controls it (schema 2.170, task-192). The
     * `containsFilter` "where you have units" writes, without the controller.
     */
    public const OCCUPANT_UNIT = [
        'cardTypeIds' => ['unit'], 'tags' => [], 'lacksTags' => [], 'controller' => null,
        'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => null,
    ];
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
        /**
         * Only to tell a token's printed region tag ("...token FROM BILGEWATER",
         * rule 187.10) from an arbitrary trailing word. Optional and defaulted so
         * the unit tests that build this parser directly keep their 4-argument
         * construction; without it the region simply stays unparsed and visible,
         * never guessed at.
         */
        private readonly ?TagIdLookupInterface $tagLookup = null,
        /**
         * Task-228 — the card types of each token the RULEBOOK names (`RuleTokens.json`, rule 187), keyed by its
         * lowercased name: "play that many BOMB TOKENS" (Hexplosive Minefield rad-142-167) writes no type word,
         * and rule 187.12 says what a Bomb is - "a domainless gear token". Defaulted for the unit tests that build
         * this parser directly; without it such a phrase stays unresolved, never typed by a guess.
         *
         * @var array<string, list<string>>
         */
        private readonly array $ruleTokenTypes = [],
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
        // "You may reveal FROM AMONG THEM a unit or gear with Energy cost no more than [3] and with Power cost no
        // more than [C] and draw it" (Trifarian Captain rad-129-167, task-213) - the pool phrase written BEFORE the
        // object, where Fate Weaver writes it after the cost limit. Same three words, same meaning (425.1 on a lot
        // a look opened, 437); moved behind the object - before the "and <verb>" that opens the next instruction -
        // so the one reader of "from among them" further down sees them where it already looks.
        if ($effectId === 'reveal' && array_slice($canonicalWords, 1, 3) === ['from', 'among', 'them']) {
            $pool = array_slice($words, 1, 3);
            $words = [$words[0], ...array_slice($words, 4)];
            $insertAt = count($words);
            foreach ($words as $index => $token) {
                if ($index > 1 && mb_strtolower($token->canonical ?? $token->raw) === 'and'
                    && ($words[$index + 1] ?? null)?->type === LexicalTokenType::Action
                ) {
                    $insertAt = $index;
                    break;
                }
            }
            array_splice($words, $insertAt, 0, $pool);
            $canonicalWords = array_map(
                static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw),
                $words,
            );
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
        /** Set only by the "add that much <resource>" branch below; null everywhere else. */
        $resource = null;
        $domain = null;
        $amount = null;

        // "Discard 1. Deal ITS ENERGY COST AS DAMAGE to a unit at a battlefield." (Get
        // Excited! ogn-008-298) - the amount is a stat read off an object an earlier step
        // named, written as a possessive in front of the verb's own noun rather than through
        // the "equal to" frame every other dynamic amount uses. The whole clause was dropped,
        // so the card dealt an unspecified amount to nothing.
        //
        // "its" is the discarded card, left dangling for the antecedent pass - which has a
        // binding to give it, since the bare "discard 1" path assigns `discarded_card_1`
        // precisely so a later sentence can point at it. "as damage" is the verb's own noun
        // (the effectId already says deal_damage) and carries nothing.
        if ($effectId === 'deal_damage'
            && ($canonicalWords[$pos] ?? null) === 'its'
            && in_array($canonicalWords[$pos + 1] ?? null, ['energy', 'power'], true)
            && ($canonicalWords[$pos + 2] ?? null) === 'cost'
        ) {
            $amount = [
                'kind' => 'stat_ref',
                'stat' => $canonicalWords[$pos + 1] . '_cost',
                'of' => TargetNodeFactory::forReference(['role' => 'target_binding', 'targetBindingId' => null]),
                'aggregation' => null,
            ];
            $pos += 3;
            if (array_slice($canonicalWords, $pos, 2) === ['as', 'damage']) {
                $pos += 2;
            }
        }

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

            // "Pay any amount of [Rainbow] to [Add] THAT MUCH ENERGY" (Hextech Anomaly
            // sfd-083-221) / "...to [Add] THAT MUCH [Rainbow]" (Ancient Henge sfd-117-221) -
            // WHICH resource the chosen amount is added as. tryParseAddResource above reads
            // the resource off a run of symbols immediately after the verb and returns early;
            // these two cards put an amount in between, so they never reach it and the
            // resource word was left behind while `resource` stayed null - an Add node saying
            // how much and not of what.
            //
            // Both spellings appear, one per card: the bare word "Energy" (a Resource token)
            // and the [Rainbow] symbol. Rule 163 gives Energy no domain and makes Power's the
            // rune's, which is why only the symbol path sets one.
            if ($effectId === 'add_resource') {
                $resourceToken = $words[$pos] ?? null;
                if (($canonicalWords[$pos] ?? null) === 'energy') {
                    $resource = 'energy';
                    $pos++;
                } elseif ($resourceToken !== null && $resourceToken->type === LexicalTokenType::Symbol) {
                    $cost = $this->symbolToResourceCost($resourceToken);
                    $resource = $cost['resource'];
                    $domain = $cost['domain'];
                    $pos++;
                }
            }
        } elseif (($equalTo = $this->matchEqualToAmount(
            $canonicalWords,
            $words,
            $pos,
            // 437.1 (task-224) - a player Predicts, so "[Predict] equal to ITS Power cost" (The Empyrean
            // rad-060-167) cannot read "its" on the ability's source: it names an object a clause before
            // introduced, left dangling like the imperative "Deal ... its Might" below.
            ($effectId === 'deal_damage' && mb_strtolower($words[0]->raw) === 'deal') || $effectId === 'predict',
        )) !== null) {
            $amount = $equalTo['amount'];
            $pos = $equalTo['pos'];
        }

        // "you SCORE 1 POINT." - the measure noun after the amount, exactly
        // like "damage" after "deal" above: the effectId already says which
        // counter is meant, so the word carries nothing the node does not
        // already hold. Only the "gain" spelling consumed it (matchGain reads
        // the noun to pick between gain_xp and gain_point, then skips past
        // it); the "score" spelling reaches this method through the plain
        // verb map and left the noun behind on all 20 corpus nodes - the
        // whole of report-unparsed's gain_point line, 20 nodes for 20 words.
        //
        // Consumed BEFORE the "for each" scaling below, since the corpus
        // order is "score 1 point for each ..." (ogn-121-298) - reading the
        // scale factor first would find "point" where it expects "for".
        $measureNouns = ['gain_point' => ['point', 'points'], 'gain_xp' => ['xp']];
        if ($amount !== null && in_array($canonicalWords[$pos] ?? null, $measureNouns[$effectId] ?? [], true)) {
            ++$pos;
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
        /** A coordinated second selection for the same verb — see where it is set. */
        $secondTarget = null;
        $attribute = null;

        // "Prevent THE NEXT 7 DAMAGE THAT WOULD BE DEALT TO IT this turn." (Ki Barrier
        // ven-126-166) / "Double ALL DAMAGE THAT WOULD BE DEALT TO IT this turn." (Lotus Trap
        // unl-013-219) - one clause naming an amount of FUTURE damage and whom it is headed
        // for. Both cards dropped it whole: Ki Barrier prevented an unspecified amount from
        // nothing, Lotus Trap doubled nothing.
        //
        // The quantity lands on `amount` and the recipient on `target` - the two fields the
        // node already has - rather than in a new "damage event" shape, because that is what
        // each of them is: 7 is how much, "it" is who. "All" is a whole-quantity, which the
        // node spells as a null amount (no other action writes a count for "all" either), so
        // only the numeric form sets one.
        //
        // "damage"/"dealt" both canonicalise to Actions ('damage', 'deal'), not to nouns or
        // participles - checked at the tokenizer, which is why this matches canonicals rather
        // than the printed words.
        if (in_array($effectId, ['prevent_damage', 'double'], true)) {
            $damageAt = $pos;
            if (($canonicalWords[$damageAt] ?? null) === 'the' && ($canonicalWords[$damageAt + 1] ?? null) === 'next') {
                $damageAt += 2;
            } elseif (($canonicalWords[$damageAt] ?? null) === 'all') {
                ++$damageAt;
            }
            $preventAmount = null;
            if (ctype_digit($canonicalWords[$damageAt] ?? '')) {
                $preventAmount = ['kind' => 'constant', 'amount' => (int) $canonicalWords[$damageAt]];
                ++$damageAt;
            }
            if ($damageAt > $pos
                && array_slice($canonicalWords, $damageAt, 6) === ['damage', 'that', 'would', 'be', 'deal', 'to']
            ) {
                $recipient = $this->targetParser->parse(array_slice($canonicalWords, $damageAt + 6));
                if ($recipient !== null) {
                    $amount = $preventAmount;
                    $target = $recipient['target'];
                    $pos = $damageAt + 6 + $recipient['consumed'];

                    // Schema 2.171 (task-193) - "Double all damage that would be dealt to it": what is
                    // doubled is the INCOMING DAMAGE (rules 369.1 / 370.1.b, a Replacement), not an
                    // attribute of the object (rule 433.1). Until 2.171 the node said `attribute: null`
                    // and the engine refused it as `double:attribute:none` - a double of nothing.
                    if ($effectId === 'double') {
                        $attribute = 'incoming_damage';
                    }
                }
            }
        }
        // "Double MY MIGHT this turn." / "Double A FRIENDLY UNIT'S MIGHT this
        // turn." - rule 433.1 makes Doubling "increasing a numeric attribute
        // by an amount equal to that attribute's current value", so the clause
        // names WHOSE attribute and WHICH one, and never an amount. The
        // generic target parse below can read neither half: the head noun of
        // the phrase it is handed is the STAT ("Might"), not the object, so it
        // fails outright. Every corpus double node consequently resolved with
        // target=null AND attribute=null - the entire meaning of the card in
        // _unparsedContext, zero diagnostics, which is how 7 nodes across
        // Last Stand, Vi and Fiora went unnoticed.
        if ($effectId === 'double') {
            $possessed = $this->matchPossessedAttribute($canonicalWords, $words, $pos)
                ?? $this->matchKeywordValueOf($canonicalWords, $words, $pos);
            if ($possessed !== null) {
                $target = $possessed['target'];
                $attribute = $possessed['attribute'];
                $pos = $possessed['pos'];
            }
        }

        // "SWAP THE MIGHT OF two units at the same battlefield this turn." (Switcheroo
        // sfd-145-221, the only swap node in the corpus) - the OF-genitive spelling of the
        // same shape the double branch above reads as a possessive: the head noun handed to
        // the generic target parse is the STAT, so it failed outright and the node published
        // target=null, attribute=null - a swap that swaps nothing, with zero diagnostics.
        //
        // `attributeB` stays null on purpose: it exists for swapping two DIFFERENT attributes
        // of one object, and this card swaps ONE attribute between two objects. The pair is
        // carried by the target's own count, which is where the sentence puts it.
        if ($effectId === 'swap_values' && ($canonicalWords[$pos] ?? null) === 'the'
            && ($words[$pos + 1] ?? null)?->type === LexicalTokenType::Stat
            && ($canonicalWords[$pos + 2] ?? null) === 'of'
        ) {
            $swapMatch = $this->targetParser->parse(array_slice($canonicalWords, $pos + 3));
            if ($swapMatch !== null) {
                $attribute = $canonicalWords[$pos + 1];
                $target = $swapMatch['target'];
                $pos += 3 + $swapMatch['consumed'];
            }
        }
        // 'place_in_zone' added to the two look-at verbs: "put THE TOP 2 CARDS OF YOUR MAIN
        // DECK into your trash" (Minefield sfd-212-221) names its source exactly the way
        // reveal and predict name theirs - a positional slice of an ordered zone, which the
        // generic target parser has no notion of - and lost the whole phrase for want of
        // being on this list. The destination trailer that follows is read separately, by the
        // place_in_zone preposition branch further down.
        if (in_array($effectId, ['reveal', 'predict', 'place_in_zone', 'banish'], true)) {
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
                // "banish THE TOP CARD of your Main Deck" (Runeblade Anvil rad-012-167, Akali, Brash
                // rad-015-167, task-210) - rule 428.1: a card banished from a hidden zone, the same
                // positional slice "reveal the top card" names. Its own fixed binding id (never the
                // shared counter, docs/CARDAST.md#discipline-schema): "that card" in the next sentence
                // names the banished card, not a revealed one.
                if ($effectId === 'banish') {
                    $target['bindingId'] = 'banish_target_1';
                }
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
        // 'discard' shares this reading: "Each player DISCARDS THEIR HAND, then draws 4"
        // (Invert Timelines ogn-201-298) empties a whole zone rather than selecting objects
        // from it, exactly as "reveal their hand" does, and lost both the zone and the "then
        // draws 4" clause behind it. The trailing-token test is relaxed to allow that
        // continuation, which the second-action path further down then reads.
        $revealHandFromZone = null;
        if (in_array($effectId, ['reveal', 'discard'], true)
            && in_array($canonicalWords[$pos] ?? null, ['their', 'your', 'my', 'its'], true)
            && ($canonicalWords[$pos + 1] ?? null) === 'hand'
            // The zone phrase may be followed by a continuation: "They reveal THEIR HAND AND
            // you choose a Mind card from it" (Decree of Strength ven-085-166) is one
            // sentence with two clauses, and requiring the phrase to end the clause left the
            // whole thing unread. 'discard' is unconditional here for the same reason on its
            // own card (Invert Timelines' "then draws 4"); for 'reveal' the continuation must
            // actually be a join, so an unrecognised trailer still keeps the clause visible
            // rather than being silently swallowed.
            && (!isset($canonicalWords[$pos + 2]) || $effectId === 'discard'
                || in_array($canonicalWords[$pos + 2], ['and', 'then'], true))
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
        // "deal 5 DAMAGE SPLIT AMONG any number of enemy units here"
        // (Volibear, Furious ogn-041-298/ogn-041a-298), "It deals damage equal
        // to its Might SPLIT AMONG enemy units at battlefields" (Alpha Strike
        // unl-192-219).
        //
        // Rule 715.3 names Splitting a property of the Deal action, and
        // Volibear is its worked example. Without it these nodes read "deal 5
        // to EACH enemy unit here" - the whole clause that says otherwise was
        // in _unparsedContext, and the difference is 5 damage against a board
        // versus 5 damage per unit on it.
        //
        // The noun "damage" is consumed here too. It is redundant after an
        // amount (the effectId already says damage) and the existing skip
        // further up only fires when it comes FIRST, in the amountless "deal
        // damage equal to..." form.
        $distribution = null;
        $splitPos = $pos;
        if ($effectId === 'deal_damage' && ($canonicalWords[$splitPos] ?? null) === 'damage') {
            $splitPos++;
        }
        if ($effectId === 'deal_damage'
            && ($canonicalWords[$splitPos] ?? null) === 'split'
            && ($canonicalWords[$splitPos + 1] ?? null) === 'among'
        ) {
            $distribution = 'split';
            $pos = $splitPos + 2;
        }

        $remaining = array_slice($canonicalWords, $pos);
        // Skip a leading "to"/"of" preposition before the target phrase -
        // "Deal 3 TO a unit" vs "Gain control OF a spell" (Mystic Reversal).
        if ($target === null && in_array($remaining[0] ?? null, ['to', 'of'], true)) {
            $remaining = array_slice($remaining, 1);
            $pos++;
        }
        // "then move YOUR UNIT there." (Stormbringer ogn-250-298, task-157) - the singular "your
        // unit" after "Choose a friendly unit" names THAT unit, not every friendly unit, and
        // "there" is its destination. Read as a generic phrase it became "move each friendly unit
        // at that battlefield" with no destination: the antecedent pass fills the dangling object
        // and the pronoun branch below reads "there" as the move's toZone.
        if ($target === null && $effectId === 'move' && array_slice($remaining, 0, 3) === ['your', 'unit', 'there']) {
            $target = TargetNodeFactory::forReference(['role' => 'target_binding', 'targetBindingId' => null]);
            $pos += 2;
        }
        // "Deal 5 damage split among units AT A SINGLE BATTLEFIELD." (Scorched Earth rad-006-167, task-210) - rule
        // 355.14.a/c: "split among some number of Units" designates any number of targets (up to the amount), and
        // "at a single battlefield" is a constraint the GROUP must fulfil together (355.11.b uses these very words),
        // not a place named elsewhere: the `is_at_same_location` the group form "at the same battlefield" already
        // writes, with the location left open. Only read after a split, and only when the suffix ends the phrase.
        $singleBattlefield = $distribution === 'split' && $target === null
            && array_slice($remaining, -4) === ['at', 'a', 'single', 'battlefield zone'];
        $targetMatch = $target === null
            ? $this->targetParser->parse($singleBattlefield ? array_slice($remaining, 0, -4) : $remaining)
            : null;
        if ($targetMatch !== null && $singleBattlefield) {
            $targetMatch['target']['determiner'] = 'any';
            $filter = (array) ($targetMatch['target']['filter'] ?? []);
            $filter['namedConditions'] = [...($filter['namedConditions'] ?? []), 'is_at_same_location'];
            $targetMatch['target']['filter'] = $filter;
            $targetMatch['target']['zone'] = ['zoneId' => 'battlefield', 'owner' => null, 'location' => null];
            $targetMatch['consumed'] += 4;
        }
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

            // "Return A FRIENDLY UNIT AND AN ENEMY UNIT to their owners' hands."
            // (Star-Crossed unl-128-219, Beast Below sfd-132-221) - TWO
            // independent selections for one verb, sharing the trailer that
            // follows them both. SelectorFilterNode is a conjunction, so
            // "friendly unit and enemy unit" cannot be one filter (nothing is
            // both), and the target parser correctly stopped at "and" - which
            // left the second half, and the destination behind it, unread.
            //
            // The same shape SequenceEffectParser already splits for "Choose a
            // friendly unit AND an enemy unit" (Challenge, Marching Orders):
            // two objects, not one filter. Split the same way, into two action
            // nodes that share every other field, assembled at the end of this
            // method once the trailers both of them take have been read.
            //
            // Guarded on a SECOND FULL TARGET parsing: "deal 4 to that unit AND
            // 1 to each other enemy unit" (Crescent Strike) has a number after
            // "and", which fails the target parse and leaves that card exactly
            // as it was rather than mangling it into a shared-amount pair.
            if (($canonicalWords[$pos] ?? null) === 'and') {
                $secondMatch = $this->targetParser->parse(array_slice($canonicalWords, $pos + 1));
                if ($secondMatch !== null && ($secondMatch['target']['filter'] ?? []) !== []) {
                    $secondTarget = $secondMatch['target'];
                    $pos += 1 + $secondMatch['consumed'];
                }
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
        /** A duration read out of order, ahead of a clause that follows it - see its writer. */
        $pendingDuration = null;
        /** The object a "to the location of X" destination derives its place from. */
        $locationOccupant = null;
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
            // 421 - Base is a valid Move destination like any other, this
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

            // "move an enemy unit FROM HERE to its base" (Janna, Savior sfd-053-221) - an
            // ORIGIN named by the bare pronoun, the mirror of the "to here" destination read
            // further down and unreadable by matchZoneTrailer for the same reason: it needs a
            // ZONE_TRAILER_WORDS token and "here" is not one. The origin was dropped and took
            // the destination behind it.
            //
            // "here" is the ability source's own location, the same reading every other
            // "here" in this class resolves to.
            if ($effectId === 'move' && array_slice($canonicalWords, $pos, 2) === ['from', 'here']) {
                $fromZone = [
                    'zoneId' => 'battlefield',
                    'owner' => null,
                    'location' => TargetNodeFactory::forReference(['role' => 'self']),
                ];
                $pos += 2;
            }

            if (($canonicalWords[$pos] ?? null) === 'from') {
                $zoneMatch = $this->matchZoneTrailer($canonicalWords, $pos + 1);
                if ($zoneMatch !== null) {
                    $fromZone = $zoneMatch['zone'];
                    $pos = $zoneMatch['pos'];

                    // "from your Champion Zone OR THE BOARD" (Swift Scout ogn-263-298 and its
                    // two reprints) - a source named as several alternatives. `zoneId` keeps
                    // the first, `alsoZoneIds` (schema 2.135) holds the rest, so every
                    // consumer that reads the scalar keeps working. Looped rather than
                    // written for one extra zone: nothing in the wording bounds the list.
                    while (($canonicalWords[$pos] ?? null) === 'or') {
                        $alsoMatch = $this->matchZoneTrailer($canonicalWords, $pos + 1);
                        if ($alsoMatch === null) {
                            break;
                        }
                        $fromZone['alsoZoneIds'] = [
                            ...($fromZone['alsoZoneIds'] ?? []),
                            $alsoMatch['zone']['zoneId'],
                        ];
                        $pos = $alsoMatch['pos'];
                    }
                }
            }

            if ($effectId === 'play' && $costLimit === null) {
                // <a id="chacune-avec"></a>
                // "Play up to 3 units and/or gear from your trash, EACH WITH Energy cost no more than [3] AND Power
                // cost no more than [Rainbow], ignoring their costs." (Remember the Fallen rad-135-167, task-231,
                // schema 2.193) - the distributive "each" in front of the limit says it applies per card (a
                // SelectorFilterNode tests one candidate at a time, the reading "each with 5 [M] or less" already
                // gets in TargetPhraseParser), and the SECOND limit names its own resource without repeating
                // "with" (206 / 163.2: two components, two ceilings - Trifarian Captain's pair).
                $limitAt = array_slice($canonicalWords, $pos, 2) === ['each', 'with'] ? $pos + 1 : $pos;
                $costLimit = $this->matchCostLimit($canonicalWords, $words, $limitAt);
                if ($costLimit !== null) {
                    $pos = $costLimit['pos'];
                    $secondLimit = ($canonicalWords[$pos] ?? null) === 'and'
                        ? $this->matchCostLimit($canonicalWords, $words, $pos + 1, true)
                        : null;
                    if ($secondLimit !== null) {
                        $costLimit['comparisons'] = [...$costLimit['comparisons'], ...$secondLimit['comparisons']];
                        $pos = $secondLimit['pos'];
                    }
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
            //
            // Widened from 'move' to 'play' as well: rule 355.2 makes a
            // battlefield a valid Play location exactly as rule 421 makes it a
            // valid Move destination, and the corpus writes it the same way -
            // "you may play IT HERE" (Rek'Sai, Swarm Queen sfd-170-221/
            // sfd-170a-221), "...play a unit from your trash HERE ignoring its
            // cost" (Ava Achiever ogn-107-298). Scoping the branch to 'move'
            // was not a decision about play, just the effect the first card
            // that needed it happened to use.
            // "move it TO THAT ENEMY UNIT'S BATTLEFIELD" (Zenith Blade ogn-262-298), "move a
            // different unit you control TO THE LOCATION OF the unit you exhausted to pay for
            // this ability" (Forgotten Signpost unl-045-219) - a destination named by the
            // OBJECT that occupies it. Rule 152.1 makes a Location a property of an object, so
            // this is a derivation, not a selection: `location_of_binding` (schema 2.135)
            // names it, and there is nothing for a filter to match on.
            //
            // Both spellings reduce to the same thing - the genitive ("X's battlefield") and
            // the periphrastic ("the location of X") - so they are read together and the
            // remaining phrase is handed to the ordinary target parser, which already knows
            // how to select the object itself.
            if (in_array($effectId, ['move', 'play'], true) && $toZone === null
                && ($canonicalWords[$pos] ?? null) === 'to'
            ) {
                // The two spellings end in different places, so each records its own end
                // rather than deriving one from the possessor's length: the periphrastic form
                // ends where the possessor phrase does, the genitive ends after the place
                // noun that FOLLOWS the possessor.
                $ownerPhraseWords = null;
                $ownerPhraseEnd = null;
                if (array_slice($canonicalWords, $pos + 1, 3) === ['the', 'location', 'of']) {
                    $ownerPhraseWords = array_slice($canonicalWords, $pos + 4);
                } else {
                    // The genitive spelling: "to THAT ENEMY UNIT'S BATTLEFIELD" (Zenith Blade
                    // ogn-262-298). Located by scanning for the place noun and reading the
                    // phrase in front of it, because the possessor's length varies - the same
                    // approach matchPossessedAttribute takes for "a friendly unit's Might".
                    // The apostrophe-s is stripped so the ordinary target parser, which reads
                    // canonical strings, sees the noun it knows.
                    for ($probe = $pos + 1, $n = count($canonicalWords); $probe < $n; $probe++) {
                        if (!in_array($canonicalWords[$probe], ['battlefield zone', 'location'], true)) {
                            continue;
                        }
                        $possessor = array_slice($canonicalWords, $pos + 1, $probe - $pos - 1);
                        $last = count($possessor) - 1;
                        if ($last < 0 || !preg_match("/(?:'s|’s)$/u", $possessor[$last])) {
                            break;
                        }
                        $possessor[$last] = preg_replace("/(?:'s|’s)$/u", '', $possessor[$last]);
                        $ownerPhraseWords = $possessor;
                        $ownerPhraseEnd = $probe + 1;
                        break;
                    }
                }
                if ($ownerPhraseWords !== null) {
                    $ownerMatch = $this->targetParser->parse($ownerPhraseWords);
                    if ($ownerMatch !== null && $ownerMatch['consumed'] === count($ownerPhraseWords)) {
                        // Periphrastic form: the phrase runs to the end of what was handed to
                        // the parser, so its own consumed count is the end.
                        $ownerPhraseEnd ??= $pos + 4 + $ownerMatch['consumed'];
                        $occupant = $ownerMatch['target'];
                        // Schema 2.164 - "to THAT enemy unit's battlefield" (Zenith Blade
                        // ogn-262-298): an anaphoric possessor names an object an EARLIER clause
                        // selected, not a new selection. Minting a `choose` for it produced a step
                        // whose reference pointed at its own binding. The location is left dangling
                        // (`location_of_binding` with no id) for the sequence's antecedent pass,
                        // which already fills that role from an ordinary object antecedent.
                        // Only the demonstrative "that": "the unit you exhausted to pay for this
                        // ability" (Forgotten Signpost unl-045-219) names a COST's object, which no
                        // antecedent pass of the effect can reach.
                        $anaphoric = ($ownerPhraseWords[0] ?? null) === 'that'
                            && ($occupant['reference']['role'] ?? null) === 'target_binding'
                            && ($occupant['reference']['targetBindingId'] ?? null) === null;
                        // Schema 2.169 (task-191) - "the unit you exhausted TO PAY FOR this ability"
                        // (Forgotten Signpost unl-045-219) names the object of the ability's own
                        // exhaust COST (rule 355.10.c: a cost's object is not a target). It gets the
                        // fixed binding the activated-ability assembler hands to that cost
                        // (`AstAssembler::bindPaidCostObject()`), and no `choose` of its own.
                        $paidCost = str_contains(' '.implode(' ', $ownerPhraseWords).' ', ' to pay for ');
                        if ($paidCost) {
                            $occupant['bindingId'] = self::PAID_EXHAUST_BINDING;
                        } elseif (!$anaphoric) {
                            $occupant['bindingId'] ??= 'location_owner_1';
                        }
                        $toZone = [
                            'zoneId' => 'battlefield',
                            'owner' => null,
                            'location' => TargetNodeFactory::forReference(
                                ['role' => 'location_of_binding', 'targetBindingId' => $anaphoric ? null : $occupant['bindingId']],
                            ),
                        ];
                        // The object whose location is meant is itself a selection the card
                        // makes, so it is kept as a step of its own rather than discarded once
                        // its binding has been read off.
                        $locationOccupant = $anaphoric || $paidCost ? null : $occupant;
                        $pos = $ownerPhraseEnd;
                    }
                }
            }

            if (in_array($effectId, ['move', 'play'], true) && $toZone === null) {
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

            // "Move a friendly unit TO OR FROM ITS BASE." (Unforgiven
            // ogn-259-298 and its two reprints) - one clause offering two
            // directions, which a single toZone/fromZone pair cannot state:
            // the mover picks one. Both the direction words and the zone were
            // dropped, so the node said only "move a friendly unit".
            //
            // Emitted as a ChoiceEffectNode over two move actions - the
            // schema's own way of saying "one of these", and the reading the
            // card gives: rule 421 makes Base an ordinary Move endpoint, so
            // "to its base" and "from its base" are two ordinary moves rather
            // than one exotic one. Built here, before the plain "to" trailer
            // below, because that trailer would otherwise claim the "to" and
            // leave "or from its base" behind.
            if ($effectId === 'move'
                && array_slice($canonicalWords, $pos, 3) === ['to', 'or', 'from']
            ) {
                $ownerAt = $pos + 3;
                $owner = in_array($canonicalWords[$ownerAt] ?? null, ['my', 'your', 'its', 'their'], true)
                    ? $canonicalWords[$ownerAt]
                    : null;
                $zoneMatch = $this->matchZoneTrailer($canonicalWords, $owner === null ? $ownerAt : $ownerAt + 1);
                if ($zoneMatch !== null) {
                    $endpoint = $zoneMatch['zone'];
                    if ($owner !== null) {
                        // "its"/"their" mean the MOVED object's own controller, "my"/"your"
                        // the ability's - the same split matchOwnerHandTrailer documents, and
                        // the same on-demand binding the move-to-base trailer below uses.
                        if (in_array($owner, ['its', 'their'], true) && $target !== null) {
                            $target['bindingId'] ??= 'move_target_1';
                            $endpoint['owner'] = ['role' => 'controller_of_binding', 'targetBindingId' => $target['bindingId']];
                        } else {
                            $endpoint['owner'] = ['role' => 'controller'];
                        }
                    }
                    $base = [
                        'kind' => 'action', 'effectId' => 'move', 'amount' => null, 'target' => $target,
                        'source' => null, 'fromZone' => null, 'toZone' => null, 'resource' => null,
                        'domain' => null, 'attribute' => null, 'attributeB' => null,
                        'enterExhausted' => null, 'ignoresCost' => null, 'costReduction' => null,
                        '_unparsedContext' => array_map(
                            static fn (LexicalToken $t): string => $t->raw,
                            array_slice($words, $zoneMatch['pos']),
                        ),
                    ];
                    $toMode = $base;
                    $toMode['toZone'] = $endpoint;
                    $fromMode = $base;
                    $fromMode['fromZone'] = $endpoint;
                    $fromMode['_unparsedContext'] = [];

                    return ['kind' => 'choice', 'modes' => [$toMode, $fromMode]];
                }
            }

            // "put it INTO YOUR HAND" (Stacked Deck ogn-183-298), "put it IN
            // YOUR HAND" (Ravenbloom Conservatory sfd-215-221), "...INTO YOUR
            // TRASH" (Lightning Rush ven-156-166) - the destination of a Put,
            // written with the preposition English gives a container rather
            // than the "to" a location takes. DESTINATION_PREPOSITIONS has
            // listed all four spellings since it was written and the
            // token-creation path uses the whole list; this trailer checked
            // only 'to', so every zone-destined `put` lost its destination and
            // read as putting the card nowhere.
            //
            // Widened for `place_in_zone` alone. 'in'/'at' are locative for the
            // other verbs in this block ("play a unit AT a battlefield" is
            // where it goes, but "banish a unit IN your trash" is where it
            // comes FROM), and reading those as destinations would invert the
            // meaning - the corpus evidence for the wider reading is entirely
            // Put clauses.
            $destinationPrepositions = $effectId === 'place_in_zone'
                ? self::DESTINATION_PREPOSITIONS
                : ['to'];
            if (in_array($canonicalWords[$pos] ?? null, $destinationPrepositions, true)) {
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
                        if ($ownerDeterminer === 'my' && ($toZone['zoneId'] ?? null) === 'battlefield'
                            && ($toZone['location'] ?? null) === null
                        ) {
                            // "move an enemy unit at a different location to MY battlefield" (Evelynn,
                            // Entrancing unl-141-219, task-183) - a battlefield is not owned (190): "my
                            // battlefield" is the Location of the source (359.3.f.1), the same node
                            // "to here" writes. Read as the controller's, it named no Location at all.
                            $toZone['owner'] = null;
                            $toZone['location'] = TargetNodeFactory::forReference(['role' => 'self']);
                        } elseif (in_array($ownerDeterminer, ['my', 'your'], true)) {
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
            // "...play a gear ... from hand THIS TURN, IGNORING ITS ENERGY COST."
            // (Jayce, Man of Progress sfd-084-221/ven-175-166) - a duration
            // phrase can sit between the zone trailer and this one, and while
            // it did, `ignoring` was never at $pos and the waiver was never
            // read: both cards played the gear at full cost, with the whole
            // tail in _unparsedContext.
            //
            // Captured into $pendingDuration rather than merely stepped over:
            // the trailer pass at the end of this method only reads a duration
            // that is still the LAST unread token, and skipping this one would
            // leave it stranded mid-stream - traded one silent loss for
            // another. Handing it forward keeps both halves of the sentence.
            // "Put a Teemo unit you own INTO YOUR HAND FROM YOUR CHAMPION ZONE OR THE BOARD"
            // (Swift Scout ogn-263-298 and two reprints) - the SOURCE written after the
            // destination. The probe for it runs before the destination branch, so these
            // three cards reached it with $pos still on "into" and lost the whole clause.
            // Both sides, like every other independent trailer in this method.
            if ($fromZone === null && ($canonicalWords[$pos] ?? null) === 'from') {
                $lateFrom = $this->matchZoneTrailer($canonicalWords, $pos + 1);
                if ($lateFrom !== null) {
                    $fromZone = $lateFrom['zone'];
                    $pos = $lateFrom['pos'];
                    while (($canonicalWords[$pos] ?? null) === 'or') {
                        $alsoMatch = $this->matchZoneTrailer($canonicalWords, $pos + 1);
                        if ($alsoMatch === null) {
                            break;
                        }
                        $fromZone['alsoZoneIds'] = [
                            ...($fromZone['alsoZoneIds'] ?? []),
                            $alsoMatch['zone']['zoneId'],
                        ];
                        $pos = $alsoMatch['pos'];
                    }
                }
            }

            // "play a unit from hand TO A BATTLEFIELD YOU CONTROL, REDUCING ITS COST BY [E]3"
            // (Here to Help sfd-111-221) - the discount written AFTER the destination. The
            // probe for it runs before the "to" trailer, so a card in this order reached it
            // with $pos still on "to" and lost the clause. Probed on both sides now, like the
            // cost limit and the "for each" factor before it - the corpus fixes no order
            // between independent trailers, and each time this has been assumed it has cost
            // a card its tail.
            if ($effectId === 'play' && $costReduction === null) {
                $lateReduction = $this->matchCostReduction($canonicalWords, $words, $pos);
                if ($lateReduction !== null) {
                    $costReduction = $lateReduction['value'];
                    $pos = $lateReduction['pos'];
                }
            }

            $ignoringPos = $pos;
            if (($words[$ignoringPos] ?? null)?->type === LexicalTokenType::Duration
                && in_array($words[$ignoringPos]->canonical, ['this turn', 'this combat'], true)
                && ($canonicalWords[$ignoringPos + 1] ?? null) === 'ignoring'
            ) {
                $pendingDuration = [
                    'kind' => $words[$ignoringPos]->canonical === 'this combat' ? 'this_combat' : 'this_turn',
                    'condition' => null,
                ];
                $ignoringPos++;
            }
            // "play a spell from your trash … WITHOUT PAYING ITS ENERGY COST" (Kai'Sa,
            // Evolutionary ogn-112-298/ogn-112a-298) - the other spelling of the same waiver,
            // and rule 356.1.b makes them the same thing: a base cost set to zero. Normalised
            // to the "ignoring" form by stepping over the extra word, so one branch reads
            // both rather than two branches drifting apart.
            if (($canonicalWords[$ignoringPos] ?? null) === 'without'
                && ($canonicalWords[$ignoringPos + 1] ?? null) === 'paying'
            ) {
                ++$ignoringPos;
            }

            if (in_array($canonicalWords[$ignoringPos] ?? null, ['ignoring', 'paying'], true)) {
                $pos = $ignoringPos;
                $ignorePos = $pos + 1;
                if (in_array($canonicalWords[$ignorePos] ?? null, ['its', 'their', 'my'], true)) {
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

        // "Channel 1 rune EXHAUSTED" - rule 431.2: "The Game Effect that
        // instructs a player to channel 1 or more runes may specify the
        // conditions or circumstances under which those runes enter the
        // board... that rune enters the board exhausted rather than ready",
        // and 431.5 gives the surface form ("Channel X rune(s)," optionally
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
        // (431), not something the parser should assert on every channel node.
        //
        // Widened to 'recall' (rules 451-455 - Recall sends an object to its
        // Base): "RECALL IT EXHAUSTED instead" (Highlander ogs-020-024,
        // Unlicensed Armory ogn-023-298, Zhonya's Hourglass ogn-077-298) says
        // what state it arrives in, exactly as "channel 1 rune exhausted" does.
        // Left unread, the word was picked up by the "and"/"then" second-action
        // path further down - "exhausted" being the SAME canonical 'exhaust' as
        // the standalone verb - and these cards came out as TWO actions,
        // recalling the unit and then exhausting something with no target at
        // all. A recall that arrives exhausted is one action, not two.
        $enterExhausted = null;
        if (in_array($effectId, ['channel', 'recall'], true) && ($canonicalWords[$pos] ?? null) === 'exhaust') {
            $enterExhausted = true;
            ++$pos;
        }

        // "Deal 1 to an enemy unit here FOR EACH CARD WITH [HIDDEN]" (Teemo,
        // Strategist ogn-121-298/ogn-121a-298 and two reprints) - the same
        // amount scaling read before the target further up, on the other side
        // of it. The corpus does not fix an order: "gain 1 XP for each
        // friendly unit" puts the factor first because the effect has no
        // target, "deal N to X for each Y" puts it last because it does. The
        // earlier probe therefore matched nothing on these four nodes and the
        // whole tail, scale factor and following clause alike, was dropped.
        //
        // Probed on both sides for the same reason matchCostLimit already is,
        // and stated the same way: one extra probe, and no ordering assumption
        // the English does not make.
        if ($amount !== null && array_slice($canonicalWords, $pos, 2) === ['for', 'each']) {
            $scaleMatch = $this->targetParser->parse(array_slice($canonicalWords, $pos + 2));
            if ($scaleMatch !== null) {
                $amount = [
                    'kind' => 'binary', 'op' => 'multiply', 'left' => $amount,
                    'right' => ['kind' => 'count', 'of' => $scaleMatch['target']],
                ];
                $pos += 2 + $scaleMatch['consumed'];
            }
        }

        // "deal damage to a unit EQUAL TO THE DAMAGE MARKED ON IT" (Morgana, Vindictive
        // ven-017-166/ven-186-166) - the amount written AFTER the target, the mirror of the
        // probe before it. Only attempted when no amount was found earlier, so a card that
        // states one up front is untouched.
        if ($amount === null) {
            $trailingAmount = $this->matchEqualToAmount($canonicalWords, $words, $pos);
            if ($trailingAmount !== null) {
                $amount = $trailingAmount['amount'];
                $pos = $trailingAmount['pos'];
            }
        }

        // "attach it TO ME" / "...TO A UNIT YOU CONTROL HERE" / "...TO IT" -
        // the Top-Most Card. Rule 435.1.a: "Attaching affects TWO cards at
        // once", one becoming Attached and the other the Top-Most Card. The
        // node's `target` is the first; nothing carried the second, so all six
        // corpus attach nodes stated what was attached and left the host in
        // _unparsedContext.
        //
        // "me" is handled separately from the target parser rather than
        // through it: the phrase is a bare self-reference with no filter, the
        // shape TargetPhraseParser returns null for.
        // "Counter a spell THAT COSTS no more than [E]4…" (Defy ogn-045-298), "reveal a card
        // WITH ENERGY COST [E]4 OR MORE" (Fate Weaver unl-064-219), "kill a unit WITH ENERGY
        // COST no more than my Might" (Noxian Demolitionist ven-080-166).
        //
        // The same cost limit the play/return/move family reads a few hundred lines up, for
        // the verbs OUTSIDE that family. It is probed here, separately, rather than by adding
        // these effectIds to that block: everything else in there is a zone trailer
        // ("from your trash", "to base"), and a countered spell or a killed unit has no zone
        // clause in any corpus card - joining the block would have opened three trailers to
        // gain one.
        if (in_array($effectId, ['counter', 'reveal', 'kill', 'banish'], true)
            && is_array($target['filter'] ?? null)
        ) {
            $outerCostLimit = $this->matchCostLimit($canonicalWords, $words, $pos);
            while ($outerCostLimit !== null) {
                $target['filter']['statComparisons'] = [
                    ...($target['filter']['statComparisons'] ?? []),
                    ...$outerCostLimit['comparisons'],
                ];
                $pos = $outerCostLimit['pos'];
                // "with Energy cost no more than [3] AND WITH POWER COST no more than [C]" (Trifarian Captain,
                // task-213) - a second limit, its own resource named (206 / 163.2): read by the same matcher.
                $outerCostLimit = array_slice($canonicalWords, $pos, 2) === ['and', 'with']
                    ? $this->matchCostLimit($canonicalWords, $words, $pos + 1)
                    : null;
            }

            // "reveal a spell with Energy cost [E]4 or more FROM AMONG THEM and draw it"
            // (Fate Weaver unl-064-219) - the pool phrase after the cost limit.
            // TargetPhraseParser reads "from among them" itself, but only within the phrase it
            // was handed, and the cost limit is consumed out here afterwards - so a card that
            // writes the limit BEFORE the pool leaves the pool stranded on this side of the
            // boundary. Read here for the same reason and in the same place as the limit.
            if (array_slice($canonicalWords, $pos, 3) === ['from', 'among', 'them']) {
                $target['fromAmong'] = ['role' => 'target_binding', 'targetBindingId' => null];
                $pos += 3;
            }
        }

        // The preposition follows the direction: an attach names the host it goes
        // TO, a detach the host it comes FROM ("detach that Equipment FROM IT",
        // Angle Shot sfd-011-221 and Strike Down sfd-107-221). Same field either
        // way - it is the Top-Most Card in both, and rule 435.1.a names it once.
        $attachTo = null;
        $hostPreposition = $effectId === 'detach' ? 'from' : 'to';
        if (in_array($effectId, ['attach', 'detach'], true) && ($canonicalWords[$pos] ?? null) === $hostPreposition) {
            $bareHost = ['me' => ['role' => 'self'], 'it' => ['role' => 'target_binding', 'targetBindingId' => null]];
            $next = $canonicalWords[$pos + 1] ?? null;
            if (isset($bareHost[$next]) && !isset($canonicalWords[$pos + 2])) {
                // A bare pronoun host has no filter for TargetPhraseParser to read; "it"
                // stays a dangling binding for the antecedent pass, like every other one.
                $attachTo = TargetNodeFactory::forReference($bareHost[$next]);
                $pos += 2;
            } else {
                $hostMatch = $this->targetParser->parse(array_slice($canonicalWords, $pos + 1));
                if ($hostMatch !== null) {
                    $attachTo = $hostMatch['target'];
                    $pos += 1 + $hostMatch['consumed'];
                }
            }
        }

        // "You may pay [E]1 to hide a card with [Hidden] INSTEAD OF [Rainbow]." (Swift Scout
        // ogn-263-298 and its two reprints) - the cost the stated one displaces. Rule 811.1.b
        // spells the Hide cost out for every card that has the keyword ("you may pay [A] to
        // hide this facedown..."), so naming [Rainbow] here restates that default rather than
        // narrowing it; the substitution itself is already expressed by the enclosing
        // cost_gated carrying [E]1 as the cost of hiding at all.
        //
        // Guarded on the symbol actually BEING the rules default. A card that replaced the
        // Hide cost with something else would be saying something the node does not carry,
        // and would keep its clause in _unparsedContext where the report can see it.
        if ($effectId === 'hide' && array_slice($canonicalWords, $pos, 2) === ['instead', 'of']
            && ($words[$pos + 2] ?? null)?->type === LexicalTokenType::Symbol
            && ($words[$pos + 2]->canonical ?? null) === 'rune_any'
            && !isset($canonicalWords[$pos + 3])
        ) {
            $pos += 3;
        }

        // "look at the top two cards of your Main Deck. … Put those you don't BACK IN ANY
        // ORDER." (The Candlelit Sanctum ogn-291-298) - "back" is the destination and it is
        // the only one the sentence can mean: the cards were taken off the top of the Main
        // Deck two steps earlier and nothing else has claimed them, so "back" is that deck's
        // top. Written as a bare adverb, it reached no zone-trailer branch and the clause was
        // dropped whole, leaving a Put with no destination at all.
        //
        // "in any order" is consumed and not represented, deliberately: rule 318's ordering
        // of a face-down stack is a player choice with no game-state consequence this schema
        // models, and there is no field that could hold "the player picks". Naming it here
        // rather than leaving it in _unparsedContext because the rest of the clause IS
        // represented - splitting the phrase would report a gap that is not one.
        if ($effectId === 'place_in_zone' && $toZone === null
            && array_slice($canonicalWords, $pos, 4) === ['back', 'in', 'any', 'order']
        ) {
            $toZone = ['zoneId' => 'main_deck', 'owner' => ['role' => 'controller'], 'position' => 'top'];
            $pos += 4;
        }

        // "Counter a spell. Return it to its owner's hand INSTEAD OF PUTTING IT IN THEIR
        // TRASH." (Abandon unl-131-219) - the destination the stated one displaces. Rule
        // 426.1.a.1 fixes that default for every countered card ("Cards that are cleared from
        // the chain in this way are placed in the trash"), so the clause restates the rule
        // rather than adding to it; the substitution itself is already expressed by this
        // node's own toZone naming the hand instead.
        //
        // Guarded on the displaced zone actually BEING that default, exactly like the Hide
        // cost above: a card redirecting something else would be saying something the node
        // does not carry, and keeps its clause visible.
        // "putting" keeps its surface form - the Lexicon has no entry for the gerund, so it
        // arrives as the raw word and NOT as the Action canonical 'put'. Checked at the
        // tokenizer; written against 'put' first, it matched nothing.
        if ($effectId === 'return'
            && array_slice($canonicalWords, $pos, 7) === ['instead', 'of', 'putting', 'it', 'in', 'their', 'trash']
            && !isset($canonicalWords[$pos + 7])
        ) {
            $pos += 7;
        }

        // "Take a turn AFTER THIS ONE." (Time Warp ogn-122-298) - rule 323's extra
        // turn is taken immediately after the current one, which is the only time an
        // extra turn can be taken; the phrase restates the default rather than
        // narrowing it, so there is nothing to model and nothing left to drop.
        if ($effectId === 'take_additional_turn'
            && array_slice($canonicalWords, $pos) === ['after', 'this', 'one']
        ) {
            $pos += 3;
        }

        // "replace that battlefield WITH A BRUSH BATTLEFIELD TOKEN" (Green
        // Father unl-195-219, unl-233-219, unl-233-star-219) - the object that
        // arrives, which a bare replace node had nowhere to put: the target
        // said which battlefield left and nothing said what took its place.
        //
        // Rule 187.8 defines the Brush battlefield token the same way rule
        // 187.1-187.11 define the unit tokens TokenSpecNode already carries,
        // so the token spec is reused rather than a new shape invented. The
        // NAME is what identifies it (a predefined token has no printed
        // stats), which is the field TokenSpecNode.name exists for.
        //
        // Matched on an uncanonicalised Word for the name, the same test the
        // token-creation path uses for its own type-name words.
        $replacement = null;
        if ($effectId === 'replace' && ($canonicalWords[$pos] ?? null) === 'with'
            && ($canonicalWords[$pos + 1] ?? null) === 'a'
            && ($words[$pos + 2] ?? null)?->type === LexicalTokenType::Word
            && ($words[$pos + 2]->canonical ?? null) === null
            && ($canonicalWords[$pos + 3] ?? null) === 'battlefield zone'
            && ($canonicalWords[$pos + 4] ?? null) === 'token'
        ) {
            $replacement = [
                'cardTypeIds' => ['battlefield'],
                'tags' => [],
                // Rule 187.8: the Brush token is domainless, like every other
                // predefined token, and has no Might - a battlefield has no
                // such stat at all.
                'might' => null,
                'domains' => [],
                'entersReady' => true,
                'grantedKeywordIds' => [],
                'name' => $words[$pos + 2]->raw,
            ];
            $pos += 5;
        }

        // "you may replace this WITH THE BATTLEFIELD IT REPLACED." (Brush unl-t03) - the other
        // half of rule 187.8: the token goes on over a battlefield, and this ability puts that
        // battlefield back. The replacement is a specific pre-existing object rather than a
        // token, which is why the token-spec branch above cannot take it.
        //
        // Which battlefield the token displaced is state the game must already track - the
        // swap is unplayable otherwise - so `replaced_by_self` (schema 2.139) names a relation
        // that exists rather than inventing one. Both "replace" and "replaced" canonicalise to
        // the same Action token, so the tail is matched on canonicals; written against the
        // surface spelling this branch would match nothing, the trap this file records for
        // "exhausted"/'exhaust' and "board"/'play area'.
        if ($effectId === 'replace' && $replacement === null
            && array_slice($canonicalWords, $pos) === ['with', 'the', 'battlefield zone', 'it', 'replace']
        ) {
            $replacement = [
                'bindingId' => null,
                'determiner' => 'self',
                'quantity' => null,
                'filter' => (object) [],
                'zone' => null,
                'reference' => ['role' => 'replaced_by_self'],
            ];
            $pos += 5;
        }

        // "...this turn." / "...this combat." - the window the action's own
        // modulation stays applied for (rule 433.1.a for Double, and the same
        // wording for Swap and Prevent). Read at the very end, once every
        // other field has taken what it wanted.
        //
        // Claimed ONLY when the trailer is the single remaining token, and
        // that restriction is the whole substance of this branch. Taken on any
        // sentence-final "this turn", it fired on 9 further corpus cards and
        // was wrong on every one of them, because the phrase was scoping
        // something the node never represented:
        //
        //   - a condition inside the clause - "Counter a spell IF an opponent
        //     has played another spell this turn" (Crumbling Sands), "Play me
        //     only to a battlefield you CONQUERED this turn" (Perched
        //     Grimwyrm): the window is the condition's, and the counter/play
        //     itself is instantaneous;
        //   - a delay rather than a window - "ready 2 runes AT THE END OF this
        //     turn" (Targon's Peak) names a moment, not a span;
        //   - a dropped sibling clause - "...put it in your trash AND GIVE ME
        //     +2 [M] this turn" (Pakaa Protector): the window belongs to the
        //     give, which this place_in_zone node does not carry at all.
        //
        // In each case the words were already sitting in _unparsedContext,
        // visibly incomplete. Lifting one of them into a modelled field would
        // have turned a loss the report can see into a claim it cannot check -
        // the trade §2 of docs/CARDAST.md warns against. Leaving the whole
        // phrase unparsed keeps the gap honest until the clause around it is
        // actually modelled.
        // "You control it UNTIL I LEAVE THE BOARD." (Akshan, Mischievous sfd-109-221) - a
        // window scoped to the ability's own source rather than to game time, which is what
        // DurationNode.kind='while_source_on_board' (schema 2.135) names. Rule 359.3.e.16
        // uses this card as its worked example. Left unread, the gain_control read as
        // permanent: a stolen gear that never came back.
        //
        // Read here rather than in the sentence-final trailer below because it is not one
        // token but five, and because it takes no condition - unlike 'while_condition', the
        // window is fixed by what the source is, not by a state to evaluate.
        // Matched on CANONICALS, which are not the surface words: "board" canonicalises to the
        // Zone 'play area' and "leave" to the Event 'leave'. Written against the spelling
        // first, this branch matched nothing - the same trap recorded for "exhausted"/
        // 'exhaust' and "at battlefields" earlier in this file.
        // "Prevent all spell and ability DAMAGE this turn." (Unyielding Spirit ogn-145-298) -
        // "damage" here is the HEAD NOUN of the phrase whose modifiers the target already
        // carries ("all spell and ability"), not a second verb. It lexes as Action 'damage'
        // all the same, so it sat unread between the target and the duration and stranded
        // both: the card read as preventing damage with no window at all.
        //
        // Nothing is lost by stepping over it - `effectId` is already 'prevent_damage', so
        // the word states what the node's own identity states. Restricted to that effectId
        // and to the position right after the target for exactly that reason: anywhere else
        // a "damage" token is a verb with its own object, and consuming it would drop a
        // clause.
        if ($effectId === 'prevent_damage' && ($canonicalWords[$pos] ?? null) === 'damage') {
            $pos++;
        }

        // "[Legion] - Kill it NOW INSTEAD." (Noxian Guillotine ogn-254-298) - a bonus clause
        // restating the card's base effect under a condition. "Instead" is rule 158.2: this
        // instruction REPLACES the earlier one, it does not add to it, and without it the two
        // abilities read as both applying - the card would kill the unit twice, once on the
        // delay and once now.
        //
        // "now" is consumed with it and nothing is lost: it says the kill is immediate, which
        // is what an action carrying no delay already says. The word only exists on the card
        // to contrast with the base effect's "the next time it takes damage".
        //
        // Claimed only as the whole remaining tail, for the reason the duration trailer is:
        // "instead" mid-clause belongs to a replacement construct that has its own parsers,
        // and taking it here would quietly gut them.
        $replacesPrevious = false;
        if (in_array(array_slice($canonicalWords, $pos), [['now', 'instead'], ['instead']], true)) {
            $replacesPrevious = true;
            $pos = count($canonicalWords);
        }

        if (array_slice($canonicalWords, $pos) === ['until', 'i', 'leave', 'the', 'play area']) {
            $pendingDuration ??= ['kind' => 'while_source_on_board', 'condition' => null];
            $pos += 5;
        }

        $unreadTokens = array_slice($words, $pos);
        $duration = $pendingDuration;
        if ($duration === null && count($unreadTokens) === 1
            && $unreadTokens[0]->type === LexicalTokenType::Duration
            && in_array($unreadTokens[0]->canonical, ['this turn', 'this combat'], true)
        ) {
            $duration = [
                'kind' => $unreadTokens[0]->canonical === 'this combat' ? 'this_combat' : 'this_turn',
                'condition' => null,
            ];
            // `$words` is left intact for the "and"/"then" second-action
            // re-parse further down; only the local unread list is emptied.
            $unreadTokens = [];
        }

        $firstAction = [
            'kind' => 'action',
            'effectId' => $effectId,
            'amount' => $amount,
            'target' => $target,
            'source' => null,
            'fromZone' => $fromZone,
            'toZone' => $toZone,
            'resource' => $resource,
            'domain' => $domain,
            'attribute' => $attribute,
            'attributeB' => null,
            'enterExhausted' => $enterExhausted,
            'ignoresCost' => $ignoresCost, 'costReduction' => $costReduction,
            '_unparsedContext' => array_map(
                static fn (LexicalToken $t): string => $t->raw,
                $unreadTokens,
            ),
        ];
        // Optional, on the model of ConditionalEffectNode.replacesPrevious:
        // emitted only when the card states a window, so the ~1000 action
        // nodes that state none keep their exact existing shape.
        if ($duration !== null) {
            $firstAction['duration'] = $duration;
        }
        // Same optional-key discipline again: only a clause that says "instead" carries it.
        if ($replacesPrevious) {
            $firstAction['replacesPrevious'] = true;
        }
        // Same optional-key discipline: only a replace that names its replacement carries it.
        if ($replacement !== null) {
            $firstAction['replacement'] = $replacement;
        }
        if ($attachTo !== null) {
            $firstAction['attachTo'] = $attachTo;
        }
        if ($distribution !== null) {
            $firstAction['distribution'] = $distribution;
        }
        // alternateCost is optional/non-required (rule 356.1.a's "play ...
        // for [Cost]" - see the "for" trailer check above) - the key is
        // added only when actually matched, so every OTHER action this
        // heavily-shared method builds (the overwhelming majority) stays
        // byte-for-byte unchanged rather than growing a new always-null key.
        if (isset($alternateCost)) {
            $firstAction['alternateCost'] = $alternateCost;
        }

        // The coordinated second selection read above: one verb, two objects,
        // one shared destination. Emitted as two action nodes rather than one
        // with two targets, because ActionEffectNode has exactly one `target`
        // and giving it a second would change a node every consumer already
        // reads. Built here, at the end, so both copies carry every trailer -
        // the "to their owners' hands" that follows them applies to both.
        // "…to the location of THE UNIT YOU EXHAUSTED to pay for this ability." The object
        // whose place the destination derives from is a selection the card makes, and the
        // binding read off it has to exist somewhere: emitted as a `choose` step before the
        // action, which is both what the card does (you pick that unit) and what the
        // antecedent machinery already understands.
        if ($locationOccupant !== null) {
            return ['kind' => 'sequence', 'steps' => [
                ['kind' => 'choose', 'target' => $locationOccupant],
                $firstAction,
            ]];
        }

        if ($secondTarget !== null) {
            $secondAction = $firstAction;
            $secondAction['target'] = $secondTarget;
            // The residual text belongs to the clause as a whole, not to each
            // half twice over; keeping it on the first node alone is what makes
            // report-unparsed count the sentence once.
            $secondAction['_unparsedContext'] = [];
            $secondAction = $this->rebindSharedOwner($firstAction, $secondAction);

            return ['kind' => 'sequence', 'steps' => [$firstAction, $secondAction]];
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
        // "play THAT MANY Bomb tokens" (Hexplosive Minefield rad-142-167, task-228) - the count of what an earlier
        // step of the same effect did, left dangling for the antecedent pass the way every bare pronoun is: a
        // `repeat` whose `times` counts that step's binding (rule 359.3.e.11 - "Kill any number of friendly Bomb
        // tokens", the previous sentence).
        $thatMany = false;
        if (array_slice($canonicalWords, $pos, 2) === ['that', 'many']) {
            $thatMany = true;
            $pos += 2;
        } elseif (($canonicalWords[$pos] ?? null) === 'a') {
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
        } elseif (($canonicalWords[$pos] ?? null) === 'token'
            && count($this->ruleTokenTypes[mb_strtolower(implode(' ', $tagWords))] ?? []) === 1
        ) {
            // Rule 187 (task-228) - "Bomb tokens" with no type word: the token the rulebook names carries its
            // own type (`$ruleTokenTypes`). Exactly one type, or the phrase stays unresolved.
            $cardTypeId = $this->ruleTokenTypes[mb_strtolower(implode(' ', $tagWords))][0];
        } else {
            return null;
        }

        if (($canonicalWords[$pos] ?? null) !== 'token') {
            return null;
        }
        $pos++;

        // "...Tentacle unit token FROM BILGEWATER" (Illaoi ven-182-166, Up
        // from the Deep ven-100-166) - a TAG, and the slot for it already
        // exists. This branch used to consume the region and record it in the
        // discard journal, on the reading that it named "which physical token
        // card to take" and had nowhere to go. Rule 187.10 says otherwise, in
        // as many words: "A 1 [M] Tentacle token is a domainless unit token
        // with 1 Might AND THE BILGEWATER TAG." The card names the token's
        // tag; TokenSpecNode.tags is where tags live. Nothing was missing from
        // the schema - the diagnosis was wrong, which is precisely what
        // pricing a discard site is for.
        //
        // Guarded on the word being a KNOWN TagDictionary entry rather than on
        // its capitalisation alone. Every region printed this way is one
        // (Bilgewater, Ionia, Noxus...), and requiring it keeps an unforeseen
        // "from SOMETHING" out of the tag list instead of inventing a tag from
        // whatever word followed. If it is not a known tag, the branch does
        // not match at all and the words stay in _unparsedContext, visible.
        //
        // "from your trash" cannot reach here regardless: 'trash' is a Zone
        // token with a canonical, so the Word test fails first.
        $originTags = [];
        $originWord = $words[$pos + 1] ?? null;
        if (($canonicalWords[$pos] ?? null) === 'from'
            && $originWord?->type === LexicalTokenType::Word
            && ($originWord->canonical ?? null) === null
        ) {
            $originTag = $this->tagLookup?->lookupTag(mb_strtolower($originWord->raw));
            if ($originTag !== null) {
                // Kept OUT of $tagWords, which is joined into a SINGLE tag
                // string further down ("Sand Soldier", "Shadow Clone" are one
                // tag each, not two): appending here would have produced the
                // single tag "Tentacle Bilgewater" instead of two.
                $originTags[] = $originTag;
                $pos += 2;
            }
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
        // "to A SINGLE battlefield" (task-228) - one destination for all the tokens this step plays, which is what
        // a token step with a count already asks: ONE location question for its N identical objects (rule 355.13).
        // The word restates that and is consumed; the zone trailer then reads "to a battlefield".
        if (in_array($canonicalWords[$pos] ?? null, self::DESTINATION_PREPOSITIONS, true)
            && ($canonicalWords[$pos + 1] ?? null) === 'a' && ($canonicalWords[$pos + 2] ?? null) === 'single'
        ) {
            array_splice($canonicalWords, $pos + 2, 1);
        }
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
            // "play a token HERE" is the source's Location (359.3.f.1); "play a token THERE" is a PLACE pronoun,
            // left dangling for the trigger's event location to answer - "When you conquer or hold, … play a ready
            // Reflection unit token THERE" (Deceiver unl-199-219, task-208, schema 2.178: the conquered or held
            // battlefield, 383.4.c / 383.4.d), the reading `move`/`play` already give "there" above.
            $destination = [
                'zoneId' => 'battlefield',
                'owner' => null,
                'location' => TargetNodeFactory::forReference(
                    $canonicalWords[$pos] === 'here'
                        ? ['role' => 'self']
                        : ['role' => 'target_binding', 'targetBindingId' => null],
                ),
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
            'tags' => array_merge([implode(' ', $tagWords)], $originTags),
            'might' => $might,
            'domains' => [],
            'entersReady' => $entersReadyOverride ?? ($cardTypeId === 'gear'),
            'grantedKeywordIds' => $grantedKeywordIds,
        ];

        $createTokenNode = ['kind' => 'create_token', 'bindingId' => null, 'token' => $token, 'copySource' => null, 'destination' => $destination];

        if ($thatMany) {
            if ($timesValue !== null) {
                return null;
            }

            return [
                'kind' => 'repeat',
                'times' => ['kind' => 'count', 'of' => TargetNodeFactory::forReference(
                    ['role' => 'target_binding', 'targetBindingId' => null],
                )],
                'effect' => $createTokenNode,
            ];
        }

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

        // "the top TWO cards of your Main Deck" (The Candlelit Sanctum ogn-291-298) - the
        // count spelt out. Only a bare digit was accepted, so this card's whole look-at clause
        // failed and took the two steps that reference its pool with it. NUMBER_WORDS is the
        // same constant the amount parsing already uses; "one" is absent from it deliberately
        // (see InEffectConditionParser's own copy), and is unnecessary here anyway - a
        // singular "the top card" carries no count word at all and already defaults to 1.
        $quantity = 1;
        if (ctype_digit($canonicalWords[$p] ?? '')) {
            $quantity = (int) $canonicalWords[$p];
            $p++;
        } elseif (isset(self::NUMBER_WORDS[$canonicalWords[$p] ?? ''])) {
            $quantity = self::NUMBER_WORDS[$canonicalWords[$p]];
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

        // "of YOUR Main Deck" / "of THEIR Main Deck". The second was ruled out here as never
        // evidenced ("an opponent's/another player's deck is never revealed-from in the
        // corpus"), which was wrong: "Each opponent reveals the top card of THEIR Main Deck"
        // (Blind Fury ogn-025-298) and "...looks at the top 5 cards of THEIR Main Deck"
        // (Promising Future ogn-115-298) both do exactly that, and both lost their whole
        // target phrase to this return.
        //
        // "their" is left as a DANGLING owner binding rather than resolved here, the same
        // convention the "reveal THEIR hand" path a few hundred lines up already uses: the
        // player meant is whoever the sentence's own subject named ("each opponent"), which
        // the antecedent pass resolves and this leaf parser cannot see.
        $possessive = $canonicalWords[$p + 1] ?? null;
        // "of EACH OPPONENT'S Main Deck" (Drakehound Packmaster rad-018-167, task-210) - rule 425.1:
        // the controller reveals, and the deck is the opponents' own. Unlike "their", the owner is
        // written in the phrase itself, so it is the role TargetPhraseParser already gives a zone
        // "each opponent's" names (`all_opponents`) and never a dangling binding.
        if ($possessive === 'each' && ($canonicalWords[$p + 2] ?? null) === "opponent's") {
            $possessive = 'each_opponent';
        }
        if (($canonicalWords[$p] ?? null) !== 'of' || !in_array($possessive, ['your', 'their', 'each_opponent'], true)) {
            return null;
        }
        $p += $possessive === 'each_opponent' ? 3 : 2;
        $deckOwner = match ($possessive) {
            'your' => ['role' => 'controller'],
            'each_opponent' => ['role' => 'all_opponents'],
            default => ['role' => 'target_binding', 'targetBindingId' => null],
        };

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
                'zone' => ['zoneId' => str_replace(' ', '_', $zoneWord), 'owner' => $deckOwner, 'position' => 'top'],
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
        // rule 170.11.a: "Battlefields can be 'occupied.' This means they have a
        // Unit present." Schema 2.170 (task-192) writes it as what OCCUPIES the
        // place, `containsFilter: {cardTypeIds: [unit]}` - the field "where you
        // have units" already uses. It was `lacksNamedConditions: ['is_open']`
        // until then, which is NOT the same state: 170.11.c makes "open"
        // unoccupied AND uncontrolled, so "not open" also admits an empty
        // battlefield somebody controls - and under "enemy" (controlled by an
        // opponent) it admitted every enemy battlefield, i.e. it said nothing.
        // The controller adjective that may follow lands on the location's own
        // filter.
        $isOccupied = false;
        if (($canonicalWords[$pos] ?? null) === 'occupied') {
            $isOccupied = true;
            $pos++;
        }

        // "Move any number of enemy units … TO A SINGLE LOCATION." (Tricksy Tentacles
        // unl-054-219) - the fourth word in this adjective slot, and the only one that adds
        // nothing: "single" says every moved unit ends up at the SAME place, which one
        // `toZone` on one action already says. It sat unread and stranded the destination
        // behind it, so the card moved units nowhere.
        if (($canonicalWords[$pos] ?? null) === 'single') {
            $pos++;
        }

        // "move it to A DIFFERENT battlefield" (Imposing Challenger unl-105-219),
        // "...to a different LOCATION" (Evelynn, Entrancing unl-141-219) - a
        // destination defined by what it is NOT: the place the moved object is
        // already at. Sits in the same adjective slot as "open"/"occupied"
        // above and was the only one of the three with no vocabulary entry, so
        // the whole trailer failed and both cards lost their destination.
        $isDifferent = false;
        if (($canonicalWords[$pos] ?? null) === 'different') {
            $isDifferent = true;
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

        // "its owner plays it TO THE SAME LOCATION, ignoring its cost" (Temporal Breach
        // ven-066-166) - "location" is the general word for the place an object occupies
        // (rule 197), and the cards use it interchangeably with "battlefield" in this
        // trailer. It was absent from ZONE_TRAILER_WORDS, so the destination failed and
        // stranded the whole tail behind it, "ignoring its cost" included.
        //
        // Read as the 'battlefield zone' spelling rather than added to the constant: that
        // list is a vocabulary of ZoneIds, and "location" is not a zone of its own - it is
        // how a card refers to a battlefield without naming which.
        $locationWord = $canonicalWords[$pos] ?? null;
        $zoneWord = $locationWord === 'location' ? 'battlefield zone' : $locationWord;
        // "the board" lexes as the Zone canonical 'play area'; the ZoneId is 'board'.
        $zoneIdOverride = $locationWord === 'play area' ? 'board' : null;
        if (!in_array($zoneWord, self::ZONE_TRAILER_WORDS, true)) {
            return null;
        }
        $pos++;

        if ($zoneWord === 'battlefield zone') {
            // Play (rule 355.2.a) and Move (rule 421) destinations/sources
            // are a specific Battlefield LOCATION ("a battlefield you
            // control"), never the whole public Battlefield Zone container -
            // mirrors ZoneId's own 'battlefield' vs 'battlefield_zone' split.
            $zoneId = 'battlefield';
            $owner = null;
            $location = ($isOpen || $isOccupied || $isDifferent || $locationController !== null)
                ? [
                    'bindingId' => null, 'determiner' => 'a', 'quantity' => null,
                    'filter' => [
                        'cardTypeIds' => ['battlefield'], 'tags' => [], 'lacksTags' => [],
                        'controller' => $locationController,
                        'namedConditions' => array_values(array_filter([
                            $isOpen ? 'is_open' : null,
                            $isDifferent ? 'is_different_location' : null,
                        ])),
                        'lacksNamedConditions' => [],
                        'hasKeywordIds' => [], 'excludes' => null,
                        ...($isOccupied ? ['containsFilter' => self::OCCUPANT_UNIT] : []),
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

            // "to a battlefield WHERE YOU HAVE UNITS" (Shadow Dash ven-148-166), "to a
            // location WHERE THERE'S A UNIT WITH THE SAME CONTROLLER" (Temptation
            // sfd-129-221) - the destination narrowed by what OCCUPIES it. Rule 197 makes a
            // Location a place objects occupy, and `containsFilter` (schema 2.135) is the
            // only field that can say anything about them: `namedConditions` describes the
            // candidate itself.
            //
            // Two spellings, one meaning. "where you have X" states the occupants' controller
            // in the verb, so 'friendly' is set here; "where there's X" states no controller
            // and lets the phrase itself carry one, which is how Temptation's "with the same
            // controller" reaches its own filter.
            if (($canonicalWords[$pos] ?? null) === 'where') {
                $occupantsAt = $pos + 1;
                $occupantController = null;
                if (($canonicalWords[$occupantsAt] ?? null) === 'you'
                    && ($canonicalWords[$occupantsAt + 1] ?? null) === 'have'
                ) {
                    $occupantController = 'friendly';
                    $occupantsAt += 2;
                } elseif (in_array($canonicalWords[$occupantsAt] ?? null, ["there's", 'there are'], true)) {
                    $occupantsAt++;
                }

                if ($occupantsAt > $pos + 1) {
                    $occupantMatch = $this->targetParser->parse(array_slice($canonicalWords, $occupantsAt));
                    if ($occupantMatch !== null) {
                        $contains = $occupantMatch['target']['filter'];
                        if ($occupantController !== null && is_array($contains)) {
                            $contains['controller'] = $occupantController;
                        }
                        $location ??= [
                            'bindingId' => null, 'determiner' => 'a', 'quantity' => null,
                            'filter' => [
                                'cardTypeIds' => ['battlefield'], 'tags' => [], 'lacksTags' => [],
                                'controller' => null, 'namedConditions' => [],
                                'lacksNamedConditions' => [], 'hasKeywordIds' => [], 'excludes' => null,
                            ],
                            'zone' => null, 'reference' => null,
                        ];
                        $location['filter']['containsFilter'] = $contains;
                        $pos = $occupantsAt + $occupantMatch['consumed'];
                    }
                }
            }

            return ['zone' => $location !== null ? ['zoneId' => $zoneId, 'owner' => $owner, 'location' => $location] : ['zoneId' => $zoneId, 'owner' => $owner], 'pos' => $pos];
        } else {
            $zoneId = $zoneIdOverride ?? str_replace(' ', '_', $zoneWord);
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
    private function matchCostLimit(array $canonicalWords, array $words, int $pos, bool $bareResource = false): ?array
    {
        $stated = null;
        if ($bareResource) {
            // `#chacune-avec` (task-231) - "… AND POWER COST no more than [Rainbow]": a second limit that names its
            // resource without its own "with". Only ever probed right after a first limit and its "and".
            if (!in_array($canonicalWords[$pos] ?? null, ['energy', 'power'], true)
                || ($canonicalWords[$pos + 1] ?? null) !== 'cost'
            ) {
                return null;
            }
            $stated = $canonicalWords[$pos];
            $pos += 2;
        } elseif (($canonicalWords[$pos] ?? null) === 'with') {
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
        } elseif (($canonicalWords[$pos] ?? null) === 'that' && ($canonicalWords[$pos + 1] ?? null) === 'costs'
            && ($canonicalWords[$pos + 2] ?? null) === 'no'
        ) {
            // "play a unit THAT COSTS NO MORE ENERGY AND NO MORE POWER THAN THE KILLED UNIT"
            // (Heedless Resurrection unl-142-219) - two ceilings in one clause, each naming
            // its resource, both measured against the SAME other object. Note "no more" here
            // is two plain words, unlike the "no more than" of Defy that the Lexer folds into
            // one 'at most' Operator token: the resource word sits between "more" and "than",
            // which stops that fold. Checked at the tokenizer, and the reason the branch below
            // never saw this card.
            $comparisons = [];
            $cursor = $pos + 2;
            while (array_slice($canonicalWords, $cursor, 2) === ['no', 'more']
                && in_array($canonicalWords[$cursor + 2] ?? null, ['energy', 'power'], true)
            ) {
                $comparisons[] = ['stat' => $canonicalWords[$cursor + 2] . '_cost'];
                $cursor += 3;
                if (($canonicalWords[$cursor] ?? null) === 'and') {
                    ++$cursor;
                }
            }
            if ($comparisons === [] || array_slice($canonicalWords, $cursor, 3) !== ['than', 'the', 'kill']
                || ($canonicalWords[$cursor + 3] ?? null) !== 'unit'
            ) {
                return null;
            }

            // "the killed unit" is a back-reference to an object an earlier step killed - the same
            // marker Baited Hook's own margin comparison uses. On Heedless Resurrection the kill is
            // the spell's ADDITIONAL COST (355.10.c), not a step: AstAssembler resolves the marker to
            // the cost's own binding (task-183), the sequence to a preceding kill step otherwise.
            $killed = TargetNodeFactory::forReference(['role' => 'target_binding', 'targetBindingId' => TargetPhraseParser::KILLED_UNIT]);

            return [
                'comparisons' => array_map(
                    static fn (array $c): array => [
                        'kind' => 'comparison',
                        'operator' => 'less_than_or_equal',
                        'left' => [
                            'kind' => 'stat_ref', 'stat' => $c['stat'],
                            'of' => TargetNodeFactory::forReference(['role' => 'filtered_object']),
                            'aggregation' => null,
                        ],
                        'right' => [
                            'kind' => 'stat_ref', 'stat' => $c['stat'],
                            'of' => $killed, 'aggregation' => null,
                        ],
                    ],
                    $comparisons,
                ),
                'pos' => $cursor + 4,
            ];
        } elseif (($canonicalWords[$pos] ?? null) === 'that' && ($canonicalWords[$pos + 1] ?? null) === 'costs') {
            // "Counter a spell THAT COSTS no more than [E]4 and no more than [Rainbow]."
            // (Defy ogn-045-298) - the relative-clause spelling of the same limit the
            // "with ... cost" and "costing" openers already accept. Named in
            // EffectWrapperParser::tryChooseWithCostLimit's docblock as one of the
            // "~8 others using a different wording" it deliberately left alone.
            $pos += 2;
        } else {
            return null;
        }

        // "play a spell from your trash WITH ENERGY COST LESS THAN YOUR POINTS" (Kai'Sa,
        // Evolutionary ogn-112-298/ogn-112a-298) - a limit whose ceiling is not a printed
        // symbol but a live game value, so neither the "at most <symbol>" loop nor the
        // "<symbol> or more" form below could read it, and the clause took the rest of the
        // sentence down with it ("without paying its Energy cost" included).
        //
        // `points` is already a StatRefValueNode stat - a player's Point Total, rule 468.1 -
        // and `of` is the CONTROLLER because "your" names the player, not an object. Distinct
        // from VictoryScoreValueNode, which is the fixed total needed to WIN (rule 478.3),
        // not the total currently held.
        // "less than" is ONE Operator token (canonical 'less than', space included), not two
        // words - verified at the tokenizer, the same trap the "up to" branch elsewhere in
        // this class was written against two words and matched nothing at all until it was
        // corrected.
        if (array_slice($canonicalWords, $pos, 3) === ['less than', 'your', 'points']) {
            return [
                'comparisons' => [[
                    'kind' => 'comparison',
                    'operator' => 'less_than',
                    'left' => [
                        'kind' => 'stat_ref',
                        'stat' => ($stated ?? 'energy') . '_cost',
                        'of' => TargetNodeFactory::forReference(['role' => 'filtered_object']),
                        'aggregation' => null,
                    ],
                    'right' => [
                        'kind' => 'stat_ref',
                        'stat' => 'points',
                        'of' => TargetNodeFactory::forReference(['role' => 'controller']),
                        'aggregation' => null,
                    ],
                ]],
                'pos' => $pos + 3,
            ];
        }

        // "reveal a card WITH ENERGY COST [E]4 OR MORE" (Fate Weaver unl-064-219) - the
        // MINIMUM form, where every branch here so far reads a maximum. Written with the
        // symbol first and the comparator after it, which is why the "at most" loop below
        // (comparator first) never saw it.
        //
        // "Counter a spell with Power cost [A][A] OR MORE" (Hush rad-041-167) - a Power amount is written
        // by REPEATING its symbol (one per Power, 131.3), never by a number on it: the run of Power symbols
        // is counted, each one worth one whatever its domain, and the comparator follows the last.
        $symbolFirst = $words[$pos] ?? null;
        $run = $symbolFirst !== null && $symbolFirst->type === LexicalTokenType::Symbol
            ? $this->powerSymbolRun($words, $pos)
            : 0;
        if ($symbolFirst !== null && $symbolFirst->type === LexicalTokenType::Symbol
            && ($canonicalWords[$pos + $run] ?? null) === 'or'
            && in_array($canonicalWords[$pos + $run + 1] ?? null, ['more', 'less'], true)
        ) {
            $cost = $this->symbolToResourceCost($symbolFirst);
            $cost['amount'] *= $cost['resource'] === 'power' ? $run : 1;
            $pos += $run - 1;

            return [
                'comparisons' => [[
                    'kind' => 'comparison',
                    'operator' => $canonicalWords[$pos + 2] === 'more' ? 'greater_than_or_equal' : 'less_than_or_equal',
                    'left' => [
                        'kind' => 'stat_ref',
                        'stat' => ($stated ?? $cost['resource']) . '_cost',
                        'of' => TargetNodeFactory::forReference(['role' => 'filtered_object']),
                        'aggregation' => null,
                    ],
                    'right' => ['kind' => 'constant', 'amount' => $cost['amount']],
                ]],
                'pos' => $pos + 3,
            ];
        }

        // "kill a unit WITH ENERGY COST NO MORE THAN MY MIGHT" (Noxian Demolitionist
        // ven-080-166) - a ceiling that is a live stat rather than a printed symbol, the
        // sibling of the "less than your points" form above. The at-most loop below reads
        // only symbols, so this card lost its whole filter.
        if (($canonicalWords[$pos] ?? null) === 'at most'
            && ($canonicalWords[$pos + 1] ?? null) === 'my'
            && in_array($canonicalWords[$pos + 2] ?? null, ['might', 'xp'], true)
        ) {
            return [
                'comparisons' => [[
                    'kind' => 'comparison',
                    'operator' => 'less_than_or_equal',
                    'left' => [
                        'kind' => 'stat_ref',
                        'stat' => ($stated ?? 'energy') . '_cost',
                        'of' => TargetNodeFactory::forReference(['role' => 'filtered_object']),
                        'aggregation' => null,
                    ],
                    'right' => [
                        'kind' => 'stat_ref',
                        'stat' => $canonicalWords[$pos + 2],
                        'of' => TargetNodeFactory::forReference(['role' => 'self']),
                        'aggregation' => null,
                    ],
                ]],
                'pos' => $pos + 3,
            ];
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
     * `EQUAL TO <something>` — a dynamic amount, in the three shapes the corpus prints.
     *
     * Extracted from the amount block so it can be probed on BOTH sides of the target, which
     * the corpus requires and only became visible once the third shape was added: "deal damage
     * EQUAL TO MY ASSAULT to an enemy unit here" (Lucian) writes the amount before the target,
     * "deal damage to a unit EQUAL TO THE DAMAGE MARKED ON IT" (Morgana) writes it after. The
     * pre-target probe alone left Morgana's clause unread on both its printings — the same
     * ordering assumption that hid the "for each" scale factor and the cost limit before it.
     *
     *  - **a stat** — "equal to my Might". A StatRefValueNode, the original reading.
     *  - **a valued keyword** — "equal to my Assault". Rules 807/809/812 give Assault, Deflect
     *    and Shield each a numeral, held by KeywordAbilityNode.value; this reads it. Matched
     *    through the keyword dictionary rather than a word list, since "Assault" is just a
     *    capitalised word to the Lexer and the dictionary is the closed vocabulary that says
     *    which capitalised words are keywords.
     *  - **marked damage** — "equal to the damage marked on it". Rule 467's marked damage,
     *    which nothing prints, so no existing ValueNode could hold it.
     *
     * @param list<string>       $canonicalWords
     * @param list<LexicalToken> $words
     *
     * @return array{amount: array<string, mixed>, pos: int}|null
     */
    private function matchEqualToAmount(array $canonicalWords, array $words, int $pos, bool $itsIsAnaphoric = false): ?array
    {
        if (array_slice($canonicalWords, $pos, 2) !== ['equal', 'to']) {
            return null;
        }

        $possessive = $canonicalWords[$pos + 2] ?? null;
        $possessiveRef = ['my' => ['role' => 'self'], 'its' => ['role' => 'self'], 'their' => ['role' => 'self'], 'your' => ['role' => 'controller']];

        // "Choose a friendly unit in your base. Deal damage equal to ITS Might to all enemy units
        // at a battlefield" (Stormbringer ogn-250-298, task-157) - an imperative "deal" has no
        // dealer of its own, so "its" cannot be the ability's source (a spell has no Might, rule
        // 141): it is the object an earlier step named, left dangling for the antecedent pass
        // exactly like "Deal ITS ENERGY COST as damage" above. The subject form "It deals damage
        // equal to its Might" (Last Breath, Strike Down, Alpha Strike) reads "its" on the DEALER
        // and keeps `self`: the caller tells the two apart by the verb's surface form, "Deal" in
        // the imperative against "deals" after a subject.
        if ($itsIsAnaphoric && $possessive === 'its') {
            $possessiveRef['its'] = ['role' => 'target_binding', 'targetBindingId' => null];
        }
        $stat = $canonicalWords[$pos + 3] ?? null;
        $statWords = 1;

        // "deal damage equal to THAT UNIT'S Might to a unit" (Primordial Roar rad-082-167, task-224) - a
        // demonstrative possessor, one word longer than "its" and as dangling: the clause that knows the
        // antecedent fills it (AstAssembler::shownOffReferences(), rule 832.1.d).
        $demonstrative = $possessive === 'that' && str_ends_with((string) $stat, "'s");
        if ($demonstrative) {
            $possessive = 'its';
            $possessiveRef['its'] = ['role' => 'target_binding', 'targetBindingId' => null];
            $stat = $canonicalWords[$pos + 4] ?? null;
            $pos++;
        }
        $stats = ['might', 'xp', 'hand_size', 'energy_cost', 'power_cost'];

        // "Deal damage equal to its ENERGY COST to a unit at a battlefield" (Improvised Projectile
        // rad-056-167, task-211) - "Energy cost" is two tokens, a Resource and the plain word "cost",
        // folded onto the single stat name `stat_ref` uses everywhere else, exactly as
        // ModifierGrantParser::matchEqualToPossessedStat() folds it. Rule 206: an effect that reads a
        // card's cost uses its PRINTED cost.
        if (in_array($stat, ['energy', 'power'], true) && ($canonicalWords[$pos + 4] ?? null) === 'cost') {
            $stat .= '_cost';
            $statWords = 2;
        }

        if (isset($possessiveRef[$possessive ?? '']) && in_array($stat, $stats, true)) {
            return [
                'amount' => [
                    'kind' => 'stat_ref', 'stat' => $stat,
                    'of' => TargetNodeFactory::forReference($possessiveRef[$possessive]),
                    'aggregation' => null,
                ],
                'pos' => $pos + 3 + $statWords,
            ];
        }

        if (isset($possessiveRef[$possessive ?? ''])
            && $this->keywordLookup->isKnownKeywordId(mb_strtolower((string) ($words[$pos + 3]->raw ?? '')))
        ) {
            return [
                'amount' => [
                    'kind' => 'keyword_value',
                    'keywordId' => mb_strtolower((string) $words[$pos + 3]->raw),
                    'of' => TargetNodeFactory::forReference($possessiveRef[$possessive]),
                ],
                'pos' => $pos + 4,
            ];
        }

        if (array_slice($canonicalWords, $pos + 2, 5) === ['the', 'damage', 'marked', 'on', 'it']) {
            // "it" is left dangling for the antecedent pass, like every other pronoun here.
            return [
                'amount' => [
                    'kind' => 'marked_damage',
                    'of' => TargetNodeFactory::forReference(['role' => 'target_binding', 'targetBindingId' => null]),
                ],
                'pos' => $pos + 7,
            ];
        }

        return null;
    }

    /**
     * The keywords whose X is a numeric attribute of the object that has them: the Assault Value
     * (807.1.b.2), the Deflect Value (809.1.b.2), the Shield Value (814.1.b.2) and the Hunt Value
     * (823.1.c.3). Every other keyword of the dictionary is redundant or valueless, so "double the
     * [Tank] of …" would name nothing rule 433.1 could increase.
     */
    private const VALUED_KEYWORDS = ['assault', 'deflect', 'shield', 'hunt'];

    /**
     * `the [KEYWORD] of <TARGET>` — "double THE [SHIELD] OF a unit you control here this turn"
     * (K'Sante, Dauntless rad-045-167/rad-045a-167, task-211).
     *
     * Rule 433.1 doubles "a numeric attribute", and a valued keyword's X is one: rules 807.1.b.2,
     * 809.1.b.2 and 814.1.b.2 name it the Assault/Deflect/Shield Value, and 807.2/809.2/814.2 sum
     * every instance into a single value - which is what is doubled. The OF-genitive is the spelling
     * Switcheroo's "swap the Might of" already reads; the keyword, a capitalised word the Lexer does
     * not know, is recognised through the closed keyword dictionary like "equal to my [Assault]".
     * The attribute recorded is the keyword id itself (schema 2.180), never a stat it would be confused
     * with.
     *
     * @param list<string>       $canonicalWords
     * @param list<LexicalToken> $words
     *
     * @return array{target: array<string, mixed>, attribute: string, pos: int}|null
     */
    private function matchKeywordValueOf(array $canonicalWords, array $words, int $pos): ?array
    {
        $keyword = mb_strtolower((string) ($words[$pos + 1]->raw ?? ''));

        if (($canonicalWords[$pos] ?? null) !== 'the' || ($canonicalWords[$pos + 2] ?? null) !== 'of'
            || !in_array($keyword, self::VALUED_KEYWORDS, true) || !$this->keywordLookup->isKnownKeywordId($keyword)
        ) {
            return null;
        }

        $match = $this->targetParser->parse(array_slice($canonicalWords, $pos + 3));

        if ($match === null) {
            return null;
        }

        return ['target' => $match['target'], 'attribute' => $keyword, 'pos' => $pos + 3 + $match['consumed']];
    }

    /**
     * `<POSSESSOR> <STAT>` — the attribute a Double clause names, and whose it is.
     *
     * Rule 433.1: Doubling increases a numeric attribute by its own current value, so the
     * clause carries an object and an attribute and no amount at all. Two surface forms,
     * both verified at the tokenizer rather than assumed:
     *
     * - a bare possessive pronoun — `Double MY Might` lexes as Word('my') + Stat('might');
     * - a full target phrase in the genitive — `Double A FRIENDLY UNIT'S Might` lexes as
     *   Determiner('a') + Player('you') + Word("unit's") + Stat('might'). "unit's" has no
     *   Lexicon entry, so it reaches this method as the raw word with its apostrophe-s
     *   still attached; stripping that suffix is what lets TargetPhraseParser (which reads
     *   canonical strings) see the ordinary "a friendly unit" it already knows.
     *
     * The stat is located by scanning for the Stat TOKEN rather than by position, because
     * the possessor's length varies. Only attributes in ActionEffectNode.attribute's enum
     * are accepted — a stat the field cannot hold is left unmatched rather than coerced.
     *
     * @param list<string>       $canonicalWords
     * @param list<LexicalToken> $words
     *
     * @return array{target: array<string, mixed>, attribute: string, pos: int}|null
     */
    private function matchPossessedAttribute(array $canonicalWords, array $words, int $pos): ?array
    {
        $statIndex = null;
        for ($i = $pos, $n = count($words); $i < $n; $i++) {
            if ($words[$i]->type === LexicalTokenType::Stat
                && in_array($canonicalWords[$i], ['might', 'energy_cost', 'power_cost'], true)
            ) {
                $statIndex = $i;
                break;
            }
        }
        if ($statIndex === null || $statIndex === $pos) {
            return null;
        }

        $possessor = array_slice($canonicalWords, $pos, $statIndex - $pos);

        // "my"/"its"/"their" all mean the ability's own source here - every
        // corpus card with this shape is a unit doubling ITS OWN Might (Vi,
        // Fiora). "your" would mean the controller, a PLAYER, which has no
        // Might at all, so it is deliberately absent: a player-possessive in
        // front of a stat is not a shape the rules produce.
        if (count($possessor) === 1 && in_array($possessor[0], ['my', 'its', 'their'], true)) {
            return [
                'target' => TargetNodeFactory::forReference(['role' => 'self']),
                'attribute' => $canonicalWords[$statIndex],
                'pos' => $statIndex + 1,
            ];
        }

        $last = count($possessor) - 1;
        $possessor[$last] = preg_replace("/(?:'s|’s)$/u", '', $possessor[$last]) ?? $possessor[$last];
        $match = $this->targetParser->parse($possessor);
        if ($match === null || $match['consumed'] !== count($possessor)) {
            return null;
        }

        return [
            'target' => $match['target'],
            'attribute' => $canonicalWords[$statIndex],
            'pos' => $statIndex + 1,
        ];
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

    /**
     * How many Power symbols follow one another from `$pos` - `1` for any non-Power symbol, since an Energy
     * amount is carried by the number on its single symbol (131.2) and a Power amount by repetition (131.3).
     *
     * @param list<LexicalToken> $words
     */
    private function powerSymbolRun(array $words, int $pos): int
    {
        $run = 0;
        while (($words[$pos + $run] ?? null)?->type === LexicalTokenType::Symbol
            && !str_starts_with($words[$pos + $run]->raw, ':rb_energy_')
        ) {
            ++$run;
        }

        return max(1, $run);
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

    /**
     * "Return a friendly unit and an enemy unit to THEIR OWNERS' hands" (Beast Below sfd-132-221,
     * Star-Crossed unl-128-219, task-168) - the shared trailer is plural: each half goes to the hand
     * of ITS OWN owner (056.2), so the copied `owner_of_binding` must name the second half's binding,
     * not the first's. Copying it verbatim sent the enemy unit to the friendly unit's owner.
     *
     * @param array<string, mixed> $first
     * @param array<string, mixed> $second
     *
     * @return array<string, mixed>
     */
    private function rebindSharedOwner(array $first, array $second): array
    {
        $owner = $first['toZone']['owner'] ?? null;
        $firstBinding = $first['target']['bindingId'] ?? null;

        if (!is_array($owner) || !is_string($firstBinding)
            || !in_array($owner['role'] ?? null, ['owner_of_binding', 'controller_of_binding'], true)
            || ($owner['targetBindingId'] ?? null) !== $firstBinding
            || ($second['target']['bindingId'] ?? null) !== null
        ) {
            return $second;
        }

        $secondBinding = preg_replace('/_1$/', '_2', $firstBinding);
        $second['target']['bindingId'] = $secondBinding === $firstBinding ? $firstBinding . '_2' : $secondBinding;
        $second['toZone']['owner']['targetBindingId'] = $second['target']['bindingId'];

        return $second;
    }
}
