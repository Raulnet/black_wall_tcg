<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Diagnostics\AstDiscardJournal;

/**
 * The single, shared target/subject-phrase parser for the whole pipeline:
 * effect targets, cost targets (CostClauseParser), and trigger subjects
 * (TriggerSubjectParser) all delegate to this class rather than keeping their
 * own copies. Handles: determiners (a/one/each/every/all/target/another/other/
 * "your"), "one of your"/"one or more" (trigger-subject phrasing), "up to N"
 * quantities, the exhaust/buff/ready adjective skip (namedConditions),
 * "with <Keyword>" filters, and "it"/"me"/"them"/"this" pronoun targets
 * (referencing an earlier binding or the source).
 *
 * UNIFIED (2nd revision) after CostTargetParser and TriggerSubjectParser's own
 * object-matcher were found to have silently diverged from this class: this
 * class alone gained "your"/"with <keyword>"/"up to N" support while building
 * the Static-ability parsers, and neither of the other two copies was updated
 * to match. That divergence caused a REAL bug, caught by comparing a live run
 * of the actual PHP pipeline (GenerateCardAstCommand) against the Python
 * validation script's numbers: the Python script only ever had one shared
 * parse_target_phrase function and could not diverge this way, so it quietly
 * over-predicted how many trigger subjects would resolve. CostTargetParser.php
 * is kept in the repository only as a historical reference of the pre-
 * unification shape; nothing in the pipeline constructs it anymore.
 */
final class TargetPhraseParser
{
    /** 421.1 (task-212) — « *an enemy unit that moved this turn* », a fact of the turn about the candidate. */
    private const MOVED_THIS_TURN = 'has_moved_this_turn';

    /** "the killed unit" - a marker the sequence resolves to the previous kill step's binding. */
    public const KILLED_UNIT = '__killed_unit';

    /**
     * Schema 2.192 (task-230) - "the gear you RETURNED": the prefix of the marker naming the object an
     * additional cost of the card designated in being paid, by the cost's verb (`return`, `kill`, `exhaust` - the
     * canonicals the Lexer gives the participles). `AstAssembler::paidCostReferences()` resolves it.
     */
    public const PAID_COST_PREFIX = '__paid_cost:';

    /** The cost verbs a "<object> you <verb>" possessor may name (CostClauseParser's designating choices). */
    public const PAID_COST_VERBS = ['return', 'kill', 'exhaust'];

    /**
     * The zone nouns a "in your/the <zone>" trailer may name. Hoisted to a constant when the
     * trailer gained a second call site; the list itself is unchanged, and being named once is
     * what keeps the two sites from drifting apart.
     *
     * @var list<string>
     */
    private const ZONE_WORDS = [
        'hand', 'main deck', 'rune deck', 'base', 'battlefield zone', 'facedown zone',
        'legend zone', 'chain', 'trash', 'champion zone', 'banishment', 'play area',
    ];

    public function __construct(
        private readonly ?\App\Plugin\Riftbound\Ast\Segmentation\KeywordIdLookupInterface $keywordLookup = null,
        private readonly ?TagIdLookupInterface $tagLookup = null,
        /**
         * Optional and null by default so every unit test — and any caller building this
         * parser by hand — keeps working and simply records nothing. Only the generator
         * passes one, because only a full corpus run makes the counts mean anything.
         */
        private readonly ?AstDiscardJournal $discardJournal = null,
    ) {
    }

    private const OBJECT_TYPE_WORDS = ['unit', 'gear', 'spell', 'rune', 'battlefield', 'legend'];
    /** Generic terms consumed like a type word but NOT a real CardTypeId - "a card"/"a permanent" means no type restriction at all, not a 7th enum value. */
    private const GENERIC_OBJECT_WORDS = ['card', 'permanent'];
    private const CONTROLLER_WORDS = ['you' => 'friendly', 'opponent' => 'enemy'];

    /** Same closed DomainId vocabulary as CardAst.schema.json/SymbolDictionary rune ids, minus 'colorless' (never written as a target qualifier). */
    private const DOMAIN_WORDS = ['order', 'mind', 'body', 'calm', 'chaos', 'fury'];
    // 'facedown zone' is the ZONE canonical the Lexer produces for the raw
    // word "facedown" (Lexicon.json ZONE entry, shared with "in its Facedown
    // Zone" phrasing) - but "a facedown card"/"a facedown unit" uses it
    // ADJECTIVALLY before a noun, not as the zone noun itself. Reuses the
    // is_hidden_facedown NamedConditionId already declared in
    // CardAst.schema.json, just never wired to this adjective position
    // before (found via "you control a facedown card at a battlefield"
    // falling through to UnresolvedConditionNode in InEffectConditionParser).
    // 'attacking'/'defend' wired last, and they are the combat DESIGNATIONS of rule 466.2
    // rather than states of their own: is_attacker/is_defender have been in the
    // NamedConditionId enum since it was written and had no adjective position to be reached
    // from. "Move AN ATTACKING UNIT to its base" (Overzealous Fan sfd-128-221), "[Stun] AN
    // ATTACKING UNIT" (Thwonk! sfd-040-221), "[Stun] AN ATTACKING ENEMY UNIT" (Existential
    // Dread unl-134-219) all failed the whole target parse on the unknown word and lost their
    // destination with it.
    //
    // The two keys are not spelt alike because the Lexicon does not treat them alike, which
    // is the sort of thing this file's own history says to check rather than assume:
    // "attacking" has no entry and arrives as the raw word, while "defending" canonicalises
    // to the Event token 'defend'. Verified at the tokenizer, not inferred from the pair.
    //
    // Schema 2.163: "damaged" is a STATE read on the object, never a fact of the turn. Rule 142.2
    // makes Damage "a value tracked per-Unit" (143.3.a: marked on the unit), so "kill all DAMAGED
    // enemy units here" (Warwick, Hunter) asks "does it carry damage NOW?" - and a unit dealt
    // damage this turn then healed (419, a Combat Cleanup per 143.3.b.2) answers no, where the
    // history predicate answers yes. The adjective used to write
    // `has_been_dealt_damage_this_turn`, the per-turn HISTORY predicate Affectionate Poro's
    // "if I haven't been dealt damage this turn" needs (InEffectConditionParser, unchanged): two
    // different questions under one id. Warwick was its only occupant through this map.
    private const ADJECTIVE_CONDITIONS = ['exhaust' => 'is_exhausted', 'buff' => 'is_buffed', 'ready' => 'is_ready', 'token' => 'is_token', 'stun' => 'is_stunned', 'mighty' => 'is_mighty', 'facedown zone' => 'is_hidden_facedown', 'empowered' => 'is_empowered', 'attacking' => 'is_attacker', 'defend' => 'is_defender', 'attach' => 'is_attached', 'damage' => 'is_damaged'];
    private const PRONOUNS = ['it' => 'target_binding', 'them' => 'target_binding', 'me' => 'self', 'this' => 'self', 'i' => 'self'];
    private const NUMBER_WORDS = ['two' => 2, 'three' => 3, 'four' => 4, 'five' => 5, 'six' => 6];
    private const EXCLUDING_DETERMINERS = ['another', 'other'];

    /**
     * « in your trash », « from your trash », « in the chain » — la zone d'un objet quand
     * elle appartient au joueur qui agit (ou à personne).
     *
     * **Public parce qu'un coût en a besoin autant qu'une cible.** `CostClauseParser` lit
     * « Recycle 3 from your trash » sans jamais passer par une phrase de cible : le nombre
     * consomme la place du groupe nominal. Il lui faut donc ce fragment-ci, et le dupliquer
     * chez lui aurait recopié `ZONE_WORDS` — soit un second vocabulaire de zones à maintenir,
     * exactement ce que le projet interdit. La méthode ne consomme rien elle-même : elle
     * décrit trois mots, l'appelant décide s'il les avale.
     *
     * `friendly` est rendu à part car il ne concerne pas la zone mais la CIBLE : « in your
     * trash » implique que l'objet visé est ami, ce qu'un coût n'a pas à conclure.
     *
     * **`from` n'est PAS accepté par défaut, et c'est une mesure, pas une prudence.** Le faire
     * a été essayé : sur 20 cartes d'effet — `Cemetery Attendant`, `Morbid Return`,
     * `Rift Herald`… — la phrase de cible se mettait à avaler « from your trash », et la zone
     * quittait `ActionEffectNode.fromZone`, où elle était correctement rangée, pour atterrir
     * sur `target.zone`. Rien n'était perdu et tout avait bougé : un lecteur qui interroge
     * `fromZone` lisait `null` sur 20 cartes d'un coup. Le corpus n'a pas de diagnostic pour
     * ça — les trois rapports restent à zéro dans les deux cas — seul le diff artefact par
     * artefact le montre.
     *
     * Un appelant qui possède déjà sa préposition (un coût, où aucun `fromZone` n'existe)
     * l'ouvre explicitement.
     *
     * @param list<string>        $canonicalWords
     * @param list<string>        $prepositions   `['in']` par défaut ; voir ci-dessus
     *
     * @return array{zone: array{zoneId: string, owner: array{role: string}|null}, friendly: bool}|null
     */
    public function matchOwnZoneTrailer(array $canonicalWords, int $pos, array $prepositions = ['in']): ?array
    {
        if ($pos + 2 >= \count($canonicalWords)
            || !\in_array($canonicalWords[$pos], $prepositions, true)
            || !\in_array($canonicalWords[$pos + 1], ['your', 'the'], true)
            || !\in_array($canonicalWords[$pos + 2], self::ZONE_WORDS, true)
        ) {
            return null;
        }

        $isYour = $canonicalWords[$pos + 1] === 'your';
        $zoneWord = $canonicalWords[$pos + 2];

        return [
            'zone' => [
                'zoneId' => $zoneWord === 'play area' ? 'board' : str_replace(' ', '_', $zoneWord),
                'owner' => $isYour ? ['role' => 'controller'] : null,
            ],
            'friendly' => $isYour,
        ];
    }

    /**
     * @param list<string> $canonicalWords
     * @return array{target: array, consumed: int}|null
     */
    public function parse(array $canonicalWords): ?array
    {
        if ($canonicalWords === []) {
            return null;
        }

        // Schema 2.193 (task-231) - a disjunction of filters, set by `#une-alternative-de-filtres`.
        $anyOfFilters = null;

        // "recycle ALL YOUR runes" (Coalesced Energy rad-016-167, task-210) - "all" in front of the
        // possessive restates the group "your runes" already names: the same determiner 'each'
        // ("ready your runes", Ekko, Recurrent). Read as that phrase, one word later.
        if ($canonicalWords[0] === 'all' && ($canonicalWords[1] ?? null) === 'your') {
            $rest = $this->parse(array_slice($canonicalWords, 1));

            if ($rest !== null && ($rest['target']['determiner'] ?? null) === 'each') {
                return ['target' => $rest['target'], 'consumed' => $rest['consumed'] + 1];
            }

            return null;
        }

        // "Choose an OCCUPIED enemy battlefield." (Rally for War rad-007-167, task-210) - rule 170.11.a: "occupied"
        // says a Unit is present, whoever controls it - the `containsFilter` ActionEffectParser::OCCUPANT_UNIT already
        // writes for "to an occupied enemy battlefield" (Maduli). Read here for a battlefield SELECTED rather than a
        // destination: the word is lifted out, the rest parses as before, and the filter gains what occupies it.
        $occupied = array_search('occupied', array_slice($canonicalWords, 0, 3), true);
        if ($occupied !== false && in_array('battlefield zone', array_slice($canonicalWords, $occupied + 1, 2), true)) {
            $rest = $this->parse([...array_slice($canonicalWords, 0, $occupied), ...array_slice($canonicalWords, $occupied + 1)]);

            if ($rest === null || ($rest['target']['filter']['cardTypeIds'] ?? null) !== ['battlefield']) {
                return null;
            }

            $rest['target']['filter']['containsFilter'] = ActionEffectParser::OCCUPANT_UNIT;

            return ['target' => $rest['target'], 'consumed' => $rest['consumed'] + 1];
        }

        // "Players can't score here until their third turn." (Forgotten
        // Monument, sfd-209-221, the only corpus card with this bare-plural
        // player subject) - a Static ability's subject naming EVERY player
        // rather than a filtered game OBJECT, the same "each_player"
        // ReferenceNode role TriggerNode/EffectSubjectParser already use for
        // "Each player..."/"you and each opponent...", just with no
        // "each"/determiner at all in front (rule text states it directly,
        // mirroring the bare-plural OBJECT_TYPE_WORDS branch further down -
        // "Units can't move..." - for objects). Returned early since a
        // player subject has no cardTypeIds/tags filter to build at all.
        if (rtrim($canonicalWords[0], 's') === 'player') {
            return [
                'target' => ['bindingId' => null, 'determiner' => 'each', 'quantity' => null, 'filter' => (object) [], 'zone' => null, 'reference' => ['role' => 'each_player']],
                'consumed' => 1,
            ];
        }

        // "Starting with the next player, each player plays THOSE CARDS, ignoring Energy
        // costs." (Promising Future ogn-115-298) - the plural demonstrative, pointing back at
        // the cards each player chose a sentence earlier. Semantically "them" with its noun
        // spelled out, which is why it resolves to the same dangling binding the PRONOUNS
        // table produces - but it is two tokens, and that table is keyed on one, so the phrase
        // matched nothing and the play node lost both its object and the cost waiver behind
        // it.
        //
        // `determiner: 'each'` rather than 'self': the referent is a set, one card per player,
        // and every one of them is played.
        // "kill this to play THE BANISHED CARD, ignoring its cost." (Dockside Lock-Up rad-136-167, task-228) - rule
        // 428.3: "Cards and effects can refer to cards that were banished by the same object" - the prenominal twin of
        // "a unit banished with this" below (`is_banished_with_me`), of any card type: the card is whatever the
        // source's own banish put there. "banished" canonicalises to the Action `banish`, verified at the tokenizer.
        // No binding id is drawn: nothing later names it, and the shared counter would renumber every card after.
        if (array_slice($canonicalWords, 0, 3) === ['the', 'banish', 'card']) {
            return [
                'target' => [
                    'bindingId' => null, 'determiner' => 'the', 'quantity' => null,
                    'filter' => [
                        'cardTypeIds' => [], 'tags' => [], 'lacksTags' => [], 'controller' => null,
                        'namedConditions' => ['is_banished_with_me'], 'lacksNamedConditions' => [],
                        'hasKeywordIds' => [], 'excludes' => null, 'statComparisons' => [], 'hasNamedTag' => null,
                    ],
                    'zone' => null, 'reference' => null,
                ],
                'consumed' => 3,
            ];
        }

        if (array_slice($canonicalWords, 0, 2) === ['those', 'card']) {
            $target = TargetNodeFactory::forReference(['role' => 'target_binding', 'targetBindingId' => null]);
            $target['determiner'] = 'each';

            return ['target' => $target, 'consumed' => 2];
        }

        if (isset(self::PRONOUNS[$canonicalWords[0]])) {
            $role = self::PRONOUNS[$canonicalWords[0]];
            $reference = $role === 'target_binding'
                ? ['role' => 'target_binding', 'targetBindingId' => null]
                : ['role' => 'self'];

            return [
                'target' => TargetNodeFactory::forReference($reference),
                'consumed' => 1,
            ];
        }

        // "Look at the top 5 cards... you may banish one and play it. RECYCLE
        // THE REST." (Reinforce ogn-062-298, Wild Claw ven-089-166 + 16 more
        // printings) - the whole of what is left of a set established earlier
        // in the same ability. Three surface forms, no object word in any of
        // them, which is why the parser returned null outright and the effect
        // came out with target: null and the phrase in _unparsedContext:
        //
        //   "the rest"           -> the | rest              (Determiner|Word)
        //   "the remaining cards"-> the | remaining | card  (…|Word|Object)
        //   "the other"          -> the | other             (Determiner|Determiner)
        //
        // Represented as `each` over `fromAmong`, the pool reference added in
        // schema 2.130 for the sibling phrasing "from among them" — which the
        // very same cards already carry on their banish step. Left dangling
        // (targetBindingId: null) for SequenceEffectParser's antecedent pass,
        // the convention every bare pronoun here follows.
        //
        // **No exclusion node, and that is a rules argument rather than a
        // shortcut.** "The rest" could look like "the pool MINUS the one
        // taken", which would need the earlier selection bound and excluded.
        // But a card that is banished goes to Banishment and a card that is
        // played goes to the board: it has physically left the group being
        // looked at. The remainder is therefore a fact about game state at
        // resolution time, not a description this node has to carry — the
        // group is a set of real objects that shrinks as cards leave it.
        // Describing it as an exclusion would restate what the zone change
        // already says.
        //
        // The schema's own `excludes` $comment lists "'the other' referring to
        // the remainder of a previously revealed/chosen set" among the shapes
        // it deliberately does not model, and says to revisit later. This is
        // that revisit — and the answer is that it never belonged in
        // `excludes` at all.
        if ($canonicalWords[0] === 'the' && count($canonicalWords) >= 2) {
            $isRemainder = $canonicalWords[1] === 'rest'
                || ($canonicalWords[1] === 'remaining' && rtrim($canonicalWords[2] ?? '', 's') === 'card')
                // "Draw one and recycle THE OTHER." (Called Shot) — only when
                // it is the entire phrase. "the other <noun>" is an ordinary
                // exclusion ("another friendly Mech") and must keep falling
                // through to the determiner handling below.
                || ($canonicalWords[1] === 'other' && count($canonicalWords) === 2);

            if ($isRemainder) {
                return [
                    'target' => [
                        'bindingId' => null,
                        'determiner' => 'each',
                        'quantity' => null,
                        'filter' => (object) [],
                        'zone' => null,
                        'reference' => null,
                        'fromAmong' => ['role' => 'target_binding', 'targetBindingId' => null],
                    ],
                    'consumed' => $canonicalWords[1] === 'remaining' ? 3 : 2,
                ];
            }
        }

        // "Put THOSE YOU DON'T back in any order." (The Candlelit Sanctum ogn-291-298) and
        // "Draw ANY YOU DID NOT PLAY THIS WAY." (Void Rush sfd-188-221) - the same remainder
        // as "the rest", spelt as a negated relative clause. Both cards state it after a
        // partial selection from a pool their own earlier step established, and both dropped
        // the phrase entirely, leaving the final step with no target at all.
        //
        // Modelled exactly like "the rest", and for the reason set out above it: what is left
        // of a group is a fact about game state at resolution time, not an exclusion this node
        // has to describe - the objects taken have physically left the group. Which verb the
        // clause negates ("don't" recycle, "did not play") therefore adds nothing to carry,
        // since in every case it names the same taking that already happened.
        $remainderClauses = [
            ['those', 'you', "don't"],
            ['any', 'you', 'did', 'not', 'play', 'this', 'way'],
        ];
        foreach ($remainderClauses as $clause) {
            if (array_slice($canonicalWords, 0, count($clause)) === $clause) {
                return [
                    'target' => [
                        'bindingId' => null,
                        'determiner' => 'each',
                        'quantity' => null,
                        'filter' => (object) [],
                        'zone' => null,
                        'reference' => null,
                        'fromAmong' => ['role' => 'target_binding', 'targetBindingId' => null],
                    ],
                    'consumed' => count($clause),
                ];
            }
        }

        // "Deal 6 to EACH OF up to two units." (Singularity ogn-105-298) - a partitive "each
        // of" in front of a quantified phrase. It distributes the effect over the selection,
        // which is what an effect applied to a multi-object target already does, so the two
        // words carry nothing the node below does not; dropping them lets the "up to N"
        // branch see the phrase it knows. Left in place, they made the determiner detection
        // read "each" and the rest fail, so the card dealt 6 to nothing in particular.
        $eachOfWords = 0;
        /** Set only by the "you own" branch; ownership is not control (rules 183/189). */
        $ownedBy = null;
        if (array_slice($canonicalWords, 0, 2) === ['each', 'of']) {
            $canonicalWords = array_slice($canonicalWords, 2);
            $eachOfWords = 2;
        }

        // "You may play ONE OF THEM" (Void Rush sfd-188-221), "ready TWO OF THEM" (Arise!
        // sfd-198-221), "recycle ONE OR BOTH OF THEM" (The Candlelit Sanctum ogn-291-298) -
        // a partitive selection out of a pool an earlier step established, which is exactly
        // what `fromAmong` means ("the pool a selection is drawn from"). The phrase differs
        // from "from among them" only in wording, and only that wording was recognised, so
        // every one of these came out as a bare unparsed clause with no target at all.
        //
        // "one or both" is read as "up to two": both halves of the disjunction are counts, and
        // the pool these cards draw from is two cards deep, so the upper bound is the whole
        // statement. The lower bound of one is not modelled anywhere in TargetNode and would
        // need its own field to be; recording the bound the schema can hold is the honest
        // half rather than none of it.
        // "You may PLAY ONE. Then recycle the rest." (Rek'Sai sfd-170-221/sfd-170a-221, Baited
        // Hook sfd-187-221), "You may BANISH ONE, then play it." (Void Burrower sfd-243-221),
        // "DRAW ONE and recycle the other." (Called Shot sfd-122-221) - the same partitive
        // with the pool left implicit. Every corpus instance follows a "look at the top N"
        // step in the same sequence, so the pool is never in doubt; only the words naming it
        // are absent.
        //
        // Restricted to the WHOLE phrase being the bare count. "When you recycle ONE OR MORE
        // CARDS…" (Ivern's reminder and three siblings) is a quantity in a trigger clause, not
        // a selection, and stays out because it is three words longer.
        $partitiveCounts = ['one' => 1, 'two' => 2, 'three' => 3, 'both' => 2];
        // count() directly, not $count: that variable is initialised further down, after the
        // determiner block this branch precedes.
        if (count($canonicalWords) === 1 && isset($partitiveCounts[$canonicalWords[0] ?? ''])) {
            return [
                'target' => [
                    'bindingId' => null,
                    'determiner' => 'up_to',
                    'quantity' => ['kind' => 'constant', 'amount' => $partitiveCounts[$canonicalWords[0]]],
                    'filter' => (object) [],
                    'zone' => null,
                    'reference' => null,
                    'fromAmong' => ['role' => 'target_binding', 'targetBindingId' => null],
                ],
                'consumed' => 1 + $eachOfWords,
            ];
        }

        // "you may attach ONE OF ITS EQUIPMENT to me" (Azir, Ascendant sfd-050-221/
        // sfd-050a-221) - a partitive over the things attached to another object, rather than
        // over a revealed pool. The count and the "of" are the same words the pool partitive
        // above reads; what follows them is a possessive, which sends the phrase somewhere
        // else entirely: `attachedTo` (schema 2.135) rather than `fromAmong`.
        //
        // Rule 718 makes Attachment a state linking two specific cards, so "its Equipment" is
        // a relation to the unit the ability chose a step earlier - a dangling reference for
        // the antecedent pass, exactly like every other "its". The existing `is_attached`
        // (attached to anything) and `is_attached_to_me` (attached to the source) both say
        // something different, and using either would have selected the wrong Equipment.
        if (isset($partitiveCounts[$canonicalWords[0] ?? ''])
            && ($canonicalWords[1] ?? null) === 'of'
            && ($canonicalWords[2] ?? null) === 'its'
            && $this->tagLookup !== null
            && ($attachedTag = $this->tagLookup->lookupTag(rtrim($canonicalWords[3] ?? '', 's'))) !== null
        ) {
            return [
                'target' => [
                    'bindingId' => null,
                    'determiner' => 'up_to',
                    'quantity' => ['kind' => 'constant', 'amount' => $partitiveCounts[$canonicalWords[0]]],
                    'filter' => [
                        'cardTypeIds' => [], 'tags' => [$attachedTag], 'lacksTags' => [],
                        'controller' => null, 'namedConditions' => [], 'lacksNamedConditions' => [],
                        'hasKeywordIds' => [], 'excludes' => null, 'statComparisons' => [],
                        'hasNamedTag' => null,
                        'attachedTo' => ['role' => 'target_binding', 'targetBindingId' => null],
                    ],
                    'zone' => null,
                    'reference' => null,
                ],
                'consumed' => 4 + $eachOfWords,
            ];
        }

        $partitiveEnd = null;
        if (isset($partitiveCounts[$canonicalWords[0] ?? ''])) {
            $partitiveQuantity = $partitiveCounts[$canonicalWords[0]];
            if (($canonicalWords[1] ?? null) === 'of') {
                $partitiveEnd = 2;
            } elseif (($canonicalWords[1] ?? null) === 'or'
                && isset($partitiveCounts[$canonicalWords[2] ?? ''])
                && ($canonicalWords[3] ?? null) === 'of'
            ) {
                $partitiveQuantity = max($partitiveQuantity, $partitiveCounts[$canonicalWords[2]]);
                $partitiveEnd = 4;
            }
        }
        if ($partitiveEnd !== null && in_array($canonicalWords[$partitiveEnd] ?? null, ['them', 'these'], true)) {
            return [
                'target' => [
                    'bindingId' => null,
                    'determiner' => 'up_to',
                    'quantity' => ['kind' => 'constant', 'amount' => $partitiveQuantity],
                    'filter' => (object) [],
                    'zone' => null,
                    'reference' => null,
                    'fromAmong' => ['role' => 'target_binding', 'targetBindingId' => null],
                ],
                'consumed' => $partitiveEnd + 1 + $eachOfWords,
            ];
        }

        $pos = 0;
        $count = count($canonicalWords);
        $quantity = null;
        $impliedController = null;
        $boundReference = null;
        $zone = null;
        // Filled by the determiner branches below, which run BEFORE
        // $namedConditions is initialised further down and would otherwise
        // write into a variable that is about to be reset to [].
        $prenominalConditions = [];
        $viaControllerPrefix = false;
        /** "something" is its own head noun — see the branch that sets it. */
        $headIsAnyObject = false;

        if ($canonicalWords[0] === 'your' || ($canonicalWords[0] === 'of' && ($canonicalWords[1] ?? null) === 'your')) {
            // "Your units", "Your other units" - possessive, no article. Implies
            // determiner='each' (bare plural, no "a") and controller='friendly',
            // both overridable by what follows. "of your units" is the same
            // shape one word later - "for each OF YOUR Mighty units" (Jaull-
            // Fish), the leading "of" left over after a caller (e.g.
            // DynamicCostReductionParser) already consumed "for each" itself.
            $impliedController = 'friendly';
            $pos = $canonicalWords[0] === 'of' ? 2 : 1;
            $determinerWord = 'each';
            if (($canonicalWords[$pos] ?? null) === "opponents'") {
                // "Your opponents' [Hidden] cards..." (Noxus Saboteur) - the
                // possessive belongs to the OPPONENT here, not to "you" -
                // "Your" is just introducing "your opponents", not directly
                // possessing the noun itself. The only corpus card with this
                // exact construction, but a real reversal, not a guess: "your
                // opponents' cards" unambiguously means enemy-controlled cards.
                $impliedController = 'enemy';
                $pos++;
            }
            if (($canonicalWords[$pos] ?? null) === 'other') {
                $pos++;
            }
        } elseif ($canonicalWords[0] === 'up to' && isset($canonicalWords[1])
            && (ctype_digit($canonicalWords[1]) || isset(self::NUMBER_WORDS[$canonicalWords[1]]) || $canonicalWords[1] === 'one')
        ) {
            // "up to" is ONE canonical token (the Lexer's Operator token, canon
            // 'up to' with the space) - the previous form of this branch
            // checked for two separate words 'up'+'to' and therefore never
            // matched anything: all 15 corpus "up to N X" cards (Sona
            // Harmonious, ogs-011-024, unl-104-219, Guerilla Warfare...) were
            // silently dropping the whole phrase into _unparsedContext with
            // zero diagnostics. The count may be a digit ("up to 4") or a
            // number word ("up to two"); 'one' is accepted here (unl-118-219
            // "up to one enemy unit") even though NUMBER_WORDS deliberately
            // excludes it - in this position it cannot be the standalone
            // "Choose one" determiner.
            $quantity = ['kind' => 'constant', 'amount' => ctype_digit($canonicalWords[1])
                ? (int) $canonicalWords[1]
                : ($canonicalWords[1] === 'one' ? 1 : self::NUMBER_WORDS[$canonicalWords[1]])];
            $pos = 2;
        } elseif ($canonicalWords[0] === 'any' && ($canonicalWords[1] ?? null) === 'number' && ($canonicalWords[2] ?? null) === 'of') {
            // "any number of friendly units" - unbounded quantity, TargetNode
            // already has an 'any' determiner value that nothing produced yet.
            $determinerWord = 'any';
            $pos = 3;

            // "any number of YOUR units" (Bard Mercurial) / "any number of
            // YOUR TOKEN units" (Azir Sovereign) - the possessive and a
            // prenominal adjective both sit between "of" and the noun, and
            // neither was consumed here: the possessive is only handled by the
            // branch that starts the WHOLE phrase with "your", and adjectives
            // only in the postnominal "units that are exhausted" form. So the
            // parser stopped dead on "your" and returned null, which is why
            // these 5 Move nodes lost their entire clause - subject,
            // destination and all - rather than just the qualifier.
            //
            // Scoped to this branch on purpose. Consuming a prenominal
            // adjective wherever a noun is expected would be the general fix,
            // but TargetPhraseParser is the most-reused parser of the
            // pipeline and several of these adjectives already resolve
            // through other paths; a corpus-wide behaviour change is not
            // worth 5 nodes without measuring it on its own.
            if (($canonicalWords[$pos] ?? null) === 'your') {
                $impliedController = 'friendly';
                ++$pos;
            }

            // Only when a NOUN still follows. Several entries of
            // ADJECTIVE_CONDITIONS are also object words - "any number of
            // BUFFS" (Albus Ferros) is a count of buffs, not an adjective
            // waiting for a noun - and eating the noun as its own qualifier
            // left the phrase without a subject at all. Caught by the
            // corpus diff, which showed spend_buff going 6 -> 7 while move
            // improved: a batch that fixes one effect and worsens another is
            // exactly what measuring the whole corpus is for.
            $nextWord = rtrim($canonicalWords[$pos + 1] ?? '', 's');
            if (isset(self::ADJECTIVE_CONDITIONS[$canonicalWords[$pos] ?? ''])
                && in_array($nextWord, self::OBJECT_TYPE_WORDS, true)
            ) {
                $prenominalConditions[] = self::ADJECTIVE_CONDITIONS[$canonicalWords[$pos]];
                ++$pos;
            }
        } elseif ((ctype_digit($canonicalWords[0]) || isset(self::NUMBER_WORDS[$canonicalWords[0]]))
            && ($canonicalWords[1] ?? null) === 'or' && ($canonicalWords[2] ?? null) === 'more'
        ) {
            // "two or more gear" (Dropboarder sfd-072-221) / "two or more
            // other units" (sfd-176-221) - the SAME at_least determiner as
            // the "N+" numeral-plus form just below, just spelled out in
            // words with "or more" instead of a bare "+" suffix. Checked
            // first since this form's first token is a plain digit/word,
            // not the '+'-suffixed Number lexeme the regex below expects.
            $quantity = ['kind' => 'constant', 'amount' => ctype_digit($canonicalWords[0]) ? (int) $canonicalWords[0] : self::NUMBER_WORDS[$canonicalWords[0]]];
            $determinerWord = 'at_least';
            $pos = 3;
        } elseif ((ctype_digit($canonicalWords[0]) || isset(self::NUMBER_WORDS[$canonicalWords[0]]))
            && ($canonicalWords[1] ?? null) === 'or' && ($canonicalWords[2] ?? null) === 'fewer'
        ) {
            // "if you control 4 OR FEWER runes" (Eclipse Dragon ven-016-166,
            // Renekton ven-019-166/ven-019a-166, and the tail condition of
            // Baccai Sandspinner ven-001-166) - the exact mirror of the "N or
            // more" branch just above, token for token: the tokenizer emits
            // [Number][Connector:or][Word] for both, only the final word
            // differs ("fewer" vs "more", verified by running the Lexer on the
            // real card text). 'fewer' is the only spelling evidenced; "or
            // less" would be a separate word and is not added on speculation.
            $quantity = ['kind' => 'constant', 'amount' => ctype_digit($canonicalWords[0]) ? (int) $canonicalWords[0] : self::NUMBER_WORDS[$canonicalWords[0]]];
            $determinerWord = 'at_most';
            $pos = 3;
        } elseif ((ctype_digit($canonicalWords[0]) || isset(self::NUMBER_WORDS[$canonicalWords[0]]))
            && isset($canonicalWords[1])
        ) {
            // "kill 3 OTHER FRIENDLY UNITS and/or gear" (Bottled Constellation ven-067-166) -
            // a plain count in front of the noun, with no comparator at all. Every OTHER
            // numeric shape had a branch ("up to N", "N or more", "N or fewer", "N+") and this,
            // the simplest of them, had none: the phrase failed outright and the card lost its
            // whole cost.
            //
            // Reached only in COST and subject position in practice. An effect's own amount is
            // consumed by ActionEffectParser before the target parser is ever called ("deal 3
            // to a unit" hands over "a unit"), so a digit still leading the phrase here is a
            // quantity OF the noun rather than of the action.
            //
            // 'exactly', not 'up_to': the card says three, not up to three - that spelling has
            // its own branch above and its own determiner.
            $quantity = ['kind' => 'constant', 'amount' => ctype_digit($canonicalWords[0])
                ? (int) $canonicalWords[0]
                : self::NUMBER_WORDS[$canonicalWords[0]]];
            $determinerWord = 'exactly';
            $pos = 1;
        } elseif (preg_match('/^([0-9]+)\+$/', $canonicalWords[0], $atLeastMatch) === 1) {
            // "7+ units here" (The Grand Plaza) / "8+ runes" (ogs-004-024) /
            // "4+ units at that battlefield" (ogs-023-024) - an at-least
            // count, kept as one Number lexeme by the Lexer precisely so
            // this branch can see the '+' (a plain "7" here would be
            // indistinguishable from an exact count).
            $quantity = ['kind' => 'constant', 'amount' => (int) $atLeastMatch[1]];
            $determinerWord = 'at_least';
            $pos = 1;
        } elseif (isset(self::NUMBER_WORDS[$canonicalWords[0]])) {
            // "Give TWO friendly units +2 Might" - a bare spelled-out number
            // as the determiner (a fixed count, not a ceiling like "up to
            // two" would be - hence 'exactly', not 'up_to').
            $quantity = ['kind' => 'constant', 'amount' => self::NUMBER_WORDS[$canonicalWords[0]]];
            $determinerWord = 'exactly';
            $pos = 1;
        } elseif (
            (isset(self::CONTROLLER_WORDS[$canonicalWords[0]]) || $canonicalWords[0] === "opponents'")
            && isset($canonicalWords[1])
            && (in_array(rtrim($canonicalWords[1], 's'), self::OBJECT_TYPE_WORDS, true) || isset(self::ADJECTIVE_CONDITIONS[$canonicalWords[1]]))
        ) {
            // "OPPONENTS' SPELLS cost [E]1 more." (Helm of Suppression,
            // ven-045-166) - the possessive-plural spelling of the same
            // controller prefix, accepted only HERE (leading position,
            // immediately followed by a type/adjective word) rather than
            // added to CONTROLLER_WORDS: that constant is also consulted
            // mid-phrase (the "X you control" positions below), where
            // "opponents'" instead introduces a ZONE owner ("up to 3 cards
            // FROM OPPONENTS' TRASHES", Disposal Order unl-103-219) and
            // already has its own handling.
            // "enemy unit" / "friendly unit" - bare CONTROLLER-word prefix, no
            // article at all (not even "your"/"each") - e.g. Against the Odds:
            // "for each enemy unit there". Distinct from "your X" only in
            // using the plain controller word instead of the possessive.
            $impliedController = self::CONTROLLER_WORDS[$canonicalWords[0]] ?? 'enemy';
            $determinerWord = 'each';
            $pos = 1;
            $viaControllerPrefix = true;
        } elseif (
            in_array(rtrim($canonicalWords[0], 's'), self::OBJECT_TYPE_WORDS, true)
            || in_array(rtrim($canonicalWords[0], 's'), self::GENERIC_OBJECT_WORDS, true)
            || isset(self::ADJECTIVE_CONDITIONS[$canonicalWords[0]])
            // "draw 1 FOR EACH BATTLEFIELD you or allies control" (Right of Conquest
            // unl-015-219) - the caller's "for each" probe has already eaten the determiner,
            // so what arrives here is a bare "battlefield ...". Every other bare head noun is
            // an OBJECT_TYPE_WORD; a battlefield arrives as the Zone token 'battlefield zone'
            // instead, which is why it alone fell through this branch and returned null. The
            // type loop below already normalises that spelling to the 'battlefield' cardType.
            || $canonicalWords[0] === 'battlefield zone'
            // "CHAMPION units here have +1 [M]" (Packed Amphitheater, task-215) - a supertype in front of
            // the bare plural, read by the supertype pass below (133.7.a).
            || ($canonicalWords[0] === 'champion' && rtrim($canonicalWords[1] ?? '', 's') === 'unit')
        ) {
            // "Units can't move to base.", "Token units have..." - a bare plural
            // subject with NO determiner at all (not even "your"/"each") - rule
            // text simply states the type/adjective directly. Implies determiner
            // ='each' (a standing rule about every matching object), pos=0 since
            // nothing was actually consumed as a determiner.
            $determinerWord = 'each';
            $pos = 0;
        } elseif ($canonicalWords[0] === 'that') {
            // "that unit" - refers back to an already-established target
            // (Mirror Image: "Choose a unit... It becomes a copy of THAT
            // unit."), the same target_binding reference "it" uses, just in
            // determiner position before a noun instead of standing alone.
            $boundReference = ['role' => 'target_binding', 'targetBindingId' => null];
            $pos = 1;
        } elseif ($this->tagLookup !== null && (
            $this->tagLookup->lookupTag(rtrim($canonicalWords[0], "s'")) !== null
            || (($canonicalWords[1] ?? null) !== null && $this->tagLookup->lookupTag($canonicalWords[0] . ' ' . rtrim($canonicalWords[1], "s'")) !== null)
        )) {
            // "Sand Soldiers you play have [Weaponmaster]." (Emperor of the
            // Sands, sfd-247-221) - a bare TAG subject with no determiner at
            // all, the same "no article" shape as the bare OBJECT_TYPE_WORDS
            // branch just above ("Units can't move..."), just for a tag name
            // instead of a cardType/adjective word - checked here only as a
            // cheap existence probe (singular or two-word); pos stays 0 so
            // the real tag-consuming loop further down (which already
            // handles multi-tag "and"/"or" lists and the two-word/plural
            // lookup) does the actual matching.
            $determinerWord = 'each';
            $pos = 0;
        } elseif ($canonicalWords[0] === 'the' && isset($canonicalWords[1])
            && (isset(self::CONTROLLER_WORDS[$canonicalWords[1]])
                || in_array(rtrim($canonicalWords[1], 's'), self::OBJECT_TYPE_WORDS, true))
        ) {
            // "Choose a friendly unit and an enemy unit. ... give THE
            // FRIENDLY UNIT +2 [Might] this turn." (Rampage, ven-083-166) -
            // the definite article referring back to something already
            // chosen in the same ability. 'the' was missing from the
            // determiner list entirely, so any such phrase failed the whole
            // parse and vanished into _unparsedContext.
            //
            // Admitted only when the very next word is a controller word or
            // an object type: "the" opens far too many ordinary sentences
            // ("The first time...", "the rest", "the top card") for a bare
            // article to be safe on its own, and every one of those keeps
            // failing here exactly as before.
            $determinerWord = 'the';
            $pos = 1;
        } elseif ($canonicalWords[0] === 'something') {
            // "you may ready SOMETHING ELSE THAT'S EXHAUSTED" (Miss Fortune, Captain
            // ogn-162-298/ogn-162a-298), "…SOMETHING BESIDES ME THAT'S EXHAUSTED" (Jayce,
            // Brilliant Inventor ven-068-166/ven-068a-166), "…SOMETHING YOU CONTROL to
            // empower a legend" (Profiteer ven-082-166).
            //
            // "something" is a type-free head: it admits any game object, which is exactly an
            // empty cardTypeIds list - the card deliberately does not say unit or gear. It has
            // no determiner at all, so the guard below rejected the whole phrase and every one
            // of these targets came out null with the words in _unparsedContext.
            //
            // Determiner 'a', not 'each': "ready something exhausted" readies ONE object, and
            // the bare-noun 'each' default further up is for standing rules ("Units can't move
            // to base"), not for a single selection.
            $determinerWord = 'a';
            $pos = 1;
            // "something" IS the noun, so the object-word requirement further down is already
            // satisfied - without this the phrase resolves every qualifier and then returns
            // null for having found no head, which is how the branch below came out dead on
            // its first run.
            $headIsAnyObject = true;

            // "else" and "besides me" both say the same thing - not the ability's own source -
            // and SelectorFilterNode.excludes already carries it. Handled here rather than in
            // the EXCLUDING_DETERMINERS list because neither word is a determiner: they follow
            // the head instead of preceding it.
            if (($canonicalWords[$pos] ?? null) === 'else') {
                $excludesSelf = true;
                $pos++;
            } elseif (($canonicalWords[$pos] ?? null) === 'besides' && ($canonicalWords[$pos + 1] ?? null) === 'me') {
                $excludesSelf = true;
                $pos += 2;
            }

            // "that's" carries no meaning of its own here - it only attaches the adjective
            // that follows, which the ADJECTIVE_CONDITIONS pass further down already reads.
            if (($canonicalWords[$pos] ?? null) === "that's") {
                $pos++;
            }
        } elseif (!in_array($canonicalWords[0], ['a', 'one', 'each', 'every', 'all', 'target', 'another', 'other'], true)) {
            return null;
        } else {
            $pos = 1;
        }

        $determinerWord ??= ($quantity !== null ? 'up_to' : $canonicalWords[0]);
        $controller = $impliedController;
        $controllerRef = null;
        // `??= false` rather than a plain assignment: the "something else"/"something besides
        // me" branch above already decided this, and overwriting it here would drop the
        // exclusion those two words exist to state.
        $excludesSelf ??= false;

        // "Move A DIFFERENT UNIT you control to the location of the unit you exhausted…"
        // (Forgotten Signpost unl-045-219) - a prenominal exclusion, like "another"/"other"
        // in EXCLUDING_DETERMINERS, but excluding an object the SENTENCE named rather than
        // the ability's own source: the unit that must not be picked is the one exhausted to
        // pay for the ability, not this card. So the exclusion is a dangling binding for the
        // antecedent pass, not the fixed `{role: self}` those determiners produce.
        //
        // Distinct from the "a DIFFERENT battlefield" destination qualifier, which is about a
        // PLACE and became the `is_different_location` predicate: there is no object to point
        // at there, here there is.
        $excludesRef = null;
        if (($canonicalWords[$pos] ?? null) === 'different') {
            $excludesRef = ['role' => 'target_binding', 'targetBindingId' => null];
            $pos++;
        }
        $excludesSelf = $excludesSelf
            || in_array($determinerWord, self::EXCLUDING_DETERMINERS, true)
            || ($canonicalWords[0] === 'your' && ($canonicalWords[1] ?? null) === 'other');

        // "buff ALL OTHER friendly units there" (Peak Guardian) / "1 to ALL
        // OTHER enemy units here" (Twisted Fate, Gambler) - "all" and
        // "other" as two SEPARATE adjacent words, unlike "your other units"
        // (already handled above at determiner-detection time) or a bare
        // "other unit" (canonicalWords[0] itself, already an EXCLUDING_
        // DETERMINERS value). Neither existing check fires here since
        // $determinerWord is 'all', not 'other', and canonicalWords[0]
        // isn't 'your' - found via 2 corpus cards both silently losing the
        // "OTHER" exclusion (self stayed eligible to match its own filter).
        if (!$excludesSelf && $determinerWord === 'all' && ($canonicalWords[$pos] ?? null) === 'other') {
            $excludesSelf = true;
            $pos++;
        }

        // "buff up to two OTHER friendly units" (ogn-141-298) - same
        // self-exclusion as "all other" just above, in the position right
        // after an "up to N" quantity (whose branch sets no determiner word
        // of its own, so $determinerWord defaulted to 'up_to' and the 'all'
        // check can never cover it).
        if (!$excludesSelf && $determinerWord === 'up_to' && ($canonicalWords[$pos] ?? null) === 'other') {
            $excludesSelf = true;
            $pos++;
        }

        // "two or more OTHER units in your base" (Xin Zhao, Vigilant -
        // sfd-176-221) - same self-exclusion gap as the two checks just
        // above, for the new "N or more" at_least form (see that branch's
        // own comment).
        if (!$excludesSelf && $determinerWord === 'at_least' && ($canonicalWords[$pos] ?? null) === 'other') {
            $excludesSelf = true;
            $pos++;
        }

        // "kill 3 OTHER friendly units and/or gear" (Bottled Constellation ven-067-166) - the
        // fourth spelling of the same gap, for the plain-count determiner. Three near-identical
        // checks above each cover one determiner because each numeric branch sets a different
        // one; this adds the last of them rather than leaving the exclusion silently dropped
        // (which would let the source satisfy its own kill cost).
        if (!$excludesSelf && $determinerWord === 'exactly' && ($canonicalWords[$pos] ?? null) === 'other') {
            $excludesSelf = true;
            $pos++;
        }

        // "Deal 4 to that unit and 1 to EACH OTHER enemy unit there." (Crescent Strike
        // unl-072-219) - the fifth spelling, for the plain "each" determiner, which none of
        // the four checks above sets. Without it the phrase matched nothing at all and the
        // card lost its entire area-damage clause.
        //
        // Marked as a DANGLING exclusion rather than `{role: self}` like its four
        // neighbours, and the difference is not cosmetic: this card is a SPELL, so "other"
        // cannot mean "other than me" - it means other than the unit the sentence just
        // named. That is precisely the `role='target_binding'` use the schema documents for
        // `excludes` (Dragon's Rage), and the antecedent pass in SequenceEffectParser fills
        // it the same way it fills the "a DIFFERENT unit" exclusion above. Writing
        // `{role: self}` here would have produced a node that parses clean and claims
        // something false - the trade docs/CARDAST.md §2 rules out.
        if (!$excludesSelf && $excludesRef === null && $determinerWord === 'each'
            && ($canonicalWords[$pos] ?? null) === 'other'
        ) {
            $excludesRef = ['role' => 'target_binding', 'targetBindingId' => null];
            $pos++;
        }

        // "one of your ..." / "one or more ..." - trigger-subject phrasing
        // ("one or more enemy units die"), moved here from TriggerSubjectParser
        // when that class was unified to delegate to this one instead of
        // keeping its own diverging copy of this logic.
        if ($determinerWord === 'one' && $pos + 1 < $count && $canonicalWords[$pos] === 'of' && $canonicalWords[$pos + 1] === 'your') {
            $pos += 2; // skip "of your"
            $controller ??= 'friendly';
            // "give ONE OF YOUR OTHER units here +3 Might..." (Yuumi,
            // Magical Cat unl-056-219, the only corpus card with this
            // shape) - same self-exclusion gap as the at_least/all/up_to
            // checks above, for the "one of your" form specifically -
            // "other" was never checked here at all, so "other units"
            // reached the object-type-word loop below expecting a
            // type/tag word and failed to match anything.
            if (($canonicalWords[$pos] ?? null) === 'other') {
                $excludesSelf = true;
                $pos++;
            }
        } elseif ($determinerWord === 'one' && $pos + 1 < $count && $canonicalWords[$pos] === 'of' && $canonicalWords[$pos + 1] === 'their') {
            // "one of THEIR gear" (Acceptable Losses, Cull the Weak, Safety
            // Inspector, Shard of Undoing) - "their" belongs to whichever
            // player is performing this action (each_player/all_opponents,
            // set by the enclosing sentence's subject), NOT a fixed
            // friendly/enemy relationship. Found by testing "Each player
            // kills one of their gear." and seeing controller wrongly come
            // out 'friendly' regardless of what followed "of" - the ORIGINAL
            // check here never verified the word after "of" was "your" at
            // all. Left unresolved (no controller value) rather than
            // guessing, since this schema has no "belongs to the acting
            // player" controller value.
            $pos += 2;
        } elseif ($determinerWord === 'one' && $pos < $count && $canonicalWords[$pos] === 'or') {
            // "When ONE OR MORE friendly units attack here" (Demacian Standard rad-156-167, task-227) - the same
            // `at_least` the spelt "two or more" writes above, with one: the phrase names a GROUP of objects, and a
            // trigger whose subject is a group fires once for the objects of one fact (383.4.e.2.a), not once each.
            // It read as a bare "a", which said one object where the card says any number of them.
            $determinerWord = 'at_least';
            $quantity = ['kind' => 'constant', 'amount' => 1];
            $pos += 2;
        }

        // "non-token"/"non-Recruit" - "non" and the negated word are ADJACENT
        // canonical words by this point (the hyphen between them is its own
        // PUNCT token, already filtered out by the caller). Checked before
        // the positive adjective/tag checks below since a negated word must
        // not also be read as a positive one.
        $lacksNamedConditions = [];
        $lacksTags = [];
        $lacksCardTypeIds = [];
        if ($pos + 1 < $count && $canonicalWords[$pos] === 'non') {
            $negatedWord = $canonicalWords[$pos + 1];
            if (in_array($negatedWord, self::OBJECT_TYPE_WORDS, true)) {
                // Schema 2.163: "a NON-UNIT card" (Sabotage) - the negated twin of cardTypeIds that
                // SequenceEffectParser's Choose-from-a-revealed-hand branch avowed as missing. Rule
                // 355.9 lets a clause bound what may be chosen by classification; this one bounds
                // it by the classification the card must NOT have.
                $lacksCardTypeIds[] = $negatedWord;
                $pos += 2;
            } elseif (isset(self::ADJECTIVE_CONDITIONS[$negatedWord])) {
                $lacksNamedConditions[] = self::ADJECTIVE_CONDITIONS[$negatedWord];
                $pos += 2;
            } elseif ($this->tagLookup !== null && ($negatedTag = $this->tagLookup->lookupTag(rtrim($negatedWord, 's'))) !== null) {
                $lacksTags[] = $negatedTag;
                $pos += 2;
            }
        }

        // "attach A DETACHED EQUIPMENT you control to a unit you control" (Grandmaster at
        // Arms sfd-193-221, both of its abilities) - an adjective that states the ABSENCE of
        // a condition, where ADJECTIVE_CONDITIONS states presence. The two are not spelt
        // alike and the Lexicon does not treat them alike either: "attached" folds onto the
        // Action 'attach', "detached" onto 'detach', so one map cannot serve both.
        //
        // Written as `lacksNamedConditions: ['is_attached']` rather than as a condition of
        // its own: rule 718 makes Attached a binary state ("Attached is the state of a card
        // being linked to another... it remains in this state until Detached"), so detached
        // is exactly its negation and a second vocabulary entry would be a synonym.
        if ($pos < $count && $canonicalWords[$pos] === 'detach') {
            $lacksNamedConditions[] = 'is_attached';
            $pos++;
        }

        $namedConditions = $prenominalConditions;
        /** @var list<string> $historyConditions */
        $historyConditions = [];
        $domainIds = [];
        $includesAbilities = false;
        $bareTokenAsNoun = false;

        // "return YOUR CHOSEN CHAMPION from your trash…" (Hallowed Tomb ogn-281-298) - a two
        // word name for a STATUS, not a zone: rule 103.3.a.3 says a player's Chosen Champion
        // is the card picked at deck building "and also any Champion Unit with the same name
        // … in their Main Deck, their hand, their trash, or on the board". So it is a
        // predicate on a unit, which is what `is_chosen_champion` (schema 2.147) says.
        //
        // Neither word could do it alone: "chosen" is the Target token every "the chosen unit"
        // produces, "Champion" is a plain Word, and the pair matched no branch at all - the
        // whole phrase failed and took the return's zones down with it.
        $isChosenChampion = array_slice($canonicalWords, $pos, 2) === ['chosen', 'champion'];
        if ($isChosenChampion) {
            $namedConditions[] = 'is_chosen_champion';
            $pos += 2;
        }
        // "CHAMPION units here have +1 [M]." (Packed Amphitheater rad-164-167/rad-184-167, task-215) - rule
        // 133.7.a: "Champion is a supertype that applies exclusively to units". A supertype is a THIRD
        // classification beside the card type and the tags (the corpus' `superTypes`), so it gets its own
        // filter field rather than a tag or a named state: `superTypeIds` (schema 2.184). Read only in front
        // of a unit noun - "your Chosen Champion" (103.3.a.3) is the status just above, and a bare
        // "Champion" names nothing.
        $superTypeIds = [];
        if (!$isChosenChampion && ($canonicalWords[$pos] ?? null) === 'champion'
            && rtrim($canonicalWords[$pos + 1] ?? '', 's') === 'unit'
        ) {
            $superTypeIds[] = 'champion';
            $pos++;
        }
        if ($pos < $count && isset(self::ADJECTIVE_CONDITIONS[$canonicalWords[$pos]])) {
            // "Your tokens enter ready." (Renata Glasc, Industrialist) -
            // "token" used as a bare NOUN (no "unit"/"gear" follows), unlike
            // the far more common "a token unit" (a real adjective-then-noun
            // pair). Consuming it here as an adjective without checking what
            // follows previously left matchedAnyObjectWord false whenever
            // nothing else came after it - found by testing 'your token' in
            // isolation and getting null despite 'token' clearly being
            // consumed, after an EARLIER attempt to handle this inside the
            // object-type-word loop below turned out to be dead code (this
            // adjective check runs first and already consumes 'token' before
            // that loop is ever reached).
            // "Other buffed FRIENDLY UNITS at my battlefield have..." (Lee
            // Sin, Centered) - a CONTROLLER word ("friendly"/"enemy") can
            // sit between the adjective and its real noun, unlike the
            // simpler "a token unit"/"a buffed unit" case with nothing in
            // between - checked one word further out when the immediate
            // next word is a controller word, so "buffed" isn't mistaken
            // for the bare-noun Buff object just because "friendly" (not
            // itself a type word) comes right after it.
            $nextWord = $canonicalWords[$pos + 1] ?? null;
            $nextIsControllerWord = $nextWord !== null && isset(self::CONTROLLER_WORDS[$nextWord]);
            $typeCheckWord = $nextIsControllerWord ? ($canonicalWords[$pos + 2] ?? null) : $nextWord;
            $nextIsType = $typeCheckWord !== null && (in_array(rtrim($typeCheckWord, 's'), self::OBJECT_TYPE_WORDS, true) || in_array($typeCheckWord, self::GENERIC_OBJECT_WORDS, true));
            if ($canonicalWords[$pos] === 'token' && !$nextIsType) {
                $bareTokenAsNoun = true;
            }
            // "spend any number of BUFFS", "for each BUFF you spend" (Kraken
            // Hunter, Albus Ferros) - rule 427.1.a: "A Buff is also an
            // object." A REAL countable game object here, NOT the
            // "is_buffed" adjective this word normally signals (a unit
            // HAVING a buff counter, e.g. "a buffed unit"). Consumed WITHOUT
            // adding namedConditions=[is_buffed] in this bare-noun position
            // - that would wrongly describe "a [something] that is buffed"
            // instead of the buff counter object itself - and without a
            // cardTypeId (Buff isn't one of the 6 CardTypeId values; same
            // unencoded category GENERIC_OBJECT_WORDS already leaves open
            // for "a card"/"a permanent", just for a non-card object here).
            // Excludes !$viaControllerPrefix specifically: "When YOU BUFF a
            // friendly unit..." (Mistfall) hits the SAME "bare CONTROLLER-
            // word prefix" branch above ('you' canonicalizes identically to
            // 'friendly', and 'buff' is ALSO a valid VERB, not just this
            // noun) - a REAL regression found by testing this exact trigger
            // clause after the addition above, not a hypothetical. Without
            // this guard, "you buff X" wrongly matches as an object target
            // (a phantom "friendly buff"), starving TriggerSubjectParser's
            // OWN correct fallback reading ('you' = role 'controller',
            // 'buff' = the trigger verb) of the chance to run at all - the
            // object-match branch is tried FIRST there. "ready"/"stun"/
            // "exhaust" never had this problem only because they have no
            // bare-noun escape hatch of their own to begin with.
            $isBareBuffNoun = $canonicalWords[$pos] === 'buff' && !$nextIsType && !$viaControllerPrefix;
            if ($isBareBuffNoun) {
                $bareTokenAsNoun = true;
            } else {
                $namedConditions[] = self::ADJECTIVE_CONDITIONS[$canonicalWords[$pos]];
            }
            $pos++;
        }

        if ($pos < $count && isset(self::CONTROLLER_WORDS[$canonicalWords[$pos]])) {
            $controller = self::CONTROLLER_WORDS[$canonicalWords[$pos]];
            $pos++;

            // "each battlefield YOU OR ALLIES CONTROL" (Right of Conquest unl-015-219,
            // Seat of Power sfd-217-221) - "allies" canonicalises to the Player token
            // 'ally', which stopped the phrase dead and cost both cards their whole
            // filter.
            //
            // Collapsed onto the 'friendly' this branch already assigned, not given a
            // value of its own. This project is scoped to 2-player 1v1 Duel
            // (CLAUDE.md), where a player has no allies and "you or allies" is exactly
            // "you" - the same simplification already applied and documented for "the
            // attacker and defender each" and for "each opponent". A Team mode would
            // need a real third controller value, and would need it in the schema
            // first; inventing one here for a game mode that does not exist would be
            // an unverifiable claim in every artifact that carried it.
            if (($canonicalWords[$pos] ?? null) === 'or' && ($canonicalWords[$pos + 1] ?? null) === 'ally') {
                $pos += 2;
            }
        }

        // "Give an enemy BODY (:rb_rune_body:) unit -5 [Might] this turn."
        // (Decree of Insight ven-061-166 and its 5 cycle siblings - Decrees
        // of Discord/Focus/Rage/Strength/Unity) - the object's DOMAIN as a
        // filter qualifier, written as the domain's name immediately
        // followed by its own rune symbol in parentheses. The parentheses
        // are already stripped by the caller's punctuation filter, so the
        // shape reaching here is exactly <domain word> <rune_DOMAIN symbol>.
        // Requiring BOTH halves, and requiring them to name the SAME domain,
        // is what keeps this away from ordinary capitalized words: "Body"
        // and "Order" are also everyday English, but never followed by their
        // matching rune symbol unless this construction is meant.
        if ($pos + 1 < $count && in_array($canonicalWords[$pos], self::DOMAIN_WORDS, true)
            && $canonicalWords[$pos + 1] === 'rune_' . $canonicalWords[$pos]
        ) {
            $domainIds[] = $canonicalWords[$pos];
            $pos += 2;
        }

        // "a friendly Mighty unit" (Sacrifice, unl-173-219) - a predicate
        // adjective can ALSO follow the controller word, not only precede it.
        // The pre-controller position ("Mighty friendly unit") is handled by
        // the adjective check above; this mirror covers controller-then-
        // adjective, which otherwise left the adjective ("mighty") blocking
        // the type word ("unit") and failed the WHOLE parse (returned null,
        // dropping the entire target into _unparsedContext - the exact
        // double-broken state Sacrifice was in: its kill target unparsed AND
        // its play-time cost mis-phased). Purely additive: a controller word
        // followed by an adjective previously ALWAYS failed here, so this can
        // only convert a former null into a resolved target, never change an
        // already-resolved one. Excludes 'token'/'buff', whose bare-noun
        // readings (is_token object, Buff counter object) only make sense in
        // the pre-controller position handled above; here a real type word is
        // expected to follow.
        if ($pos < $count && isset(self::ADJECTIVE_CONDITIONS[$canonicalWords[$pos]])
            && !in_array($canonicalWords[$pos], ['token', 'buff'], true)
        ) {
            $namedConditions[] = self::ADJECTIVE_CONDITIONS[$canonicalWords[$pos]];
            $pos++;
        }

        // Tag list: "Mech" (bare, no type-word follows - "Your Mechs have
        // Deflect"), or "Bird, Cat, Dog, and Poro units" (a comma/and-joined
        // list before a type-word). Commas are already gone by this point
        // (the caller filters punctuation before calling parse()), so "and"/
        // "or" is the only separator left to skip. Tries a 2-word tag first
        // ("Bandle City") before falling back to 1-word, and stops as soon as
        // a word doesn't match any known tag - not guessed at, since ordinary
        // capitalized words (sentence starts, unrelated proper nouns) must
        // not be misread as tags (see TagDictionary.json's $comment).
        $tags = [];
        if ($this->tagLookup !== null) {
            while ($pos < $count) {
                $skipConnector = $tags !== [] && in_array($canonicalWords[$pos], ['and', 'or'], true);
                $checkPos = $skipConnector ? $pos + 1 : $pos;
                if ($checkPos >= $count) {
                    break;
                }

                $tag = null;
                $consumedTo = null;
                if ($checkPos + 1 < $count) {
                    $twoWord = $this->tagLookup->lookupTag($canonicalWords[$checkPos] . ' ' . $canonicalWords[$checkPos + 1]);
                    if ($twoWord === null) {
                        // "Your Sand Soldiers have [Weaponmaster]." (Emperor
                        // of the Sands, sfd-197-221/sfd-247-221) - unlike
                        // every two-word tag evidenced before this (proper
                        // nouns like "Miss Fortune"/"Mount Targon", never
                        // naturally pluralized in card text), "Sand Soldier"
                        // is a creature-type tag that DOES pluralize. The
                        // dictionary stores the singular; only the SECOND
                        // word needs the plural stripped (mirrors the
                        // one-word branch's own "s'" rtrim just below, same
                        // apostrophe-possessive reasoning).
                        $twoWord = $this->tagLookup->lookupTag($canonicalWords[$checkPos] . ' ' . rtrim($canonicalWords[$checkPos + 1], "s'"));
                    }
                    if ($twoWord !== null) {
                        $tag = $twoWord;
                        $consumedTo = $checkPos + 2;
                    }
                }
                if ($tag === null) {
                    // "Your Dragons' Energy costs are reduced by..." (Herald
                    // of Scales) - the raw lexeme regex keeps a trailing
                    // possessive apostrophe attached to the word ("Dragons'"
                    // stays one token, canonical=null so this stays the raw
                    // string lowercased), unlike a plain plural ("Dragons").
                    // Stripping only 's' left "dragons'" un-rtrimmed (the
                    // apostrophe sits AFTER the 's'), so the tag lookup never
                    // matched at all - trim both, in either order.
                    $oneWord = $this->tagLookup->lookupTag(rtrim($canonicalWords[$checkPos], "s'"));
                    if ($oneWord !== null) {
                        $tag = $oneWord;
                        $consumedTo = $checkPos + 1;
                    }
                }

                if ($tag === null) {
                    break;
                }
                $tags[] = $tag;
                $pos = $consumedTo;
            }
        }
        // "Kill any number of friendly BOMB TOKENS." (Hexplosive Minefield rad-142-167, task-228) - a tag then the
        // bare noun "tokens": the object is a token carrying that tag (rule 186; 187.12's Bomb is a gear token), the
        // same `is_token` the prenominal "token units" writes. It was left in `_unparsedContext`, and a Bomb that is a
        // CARD (none is printed) would have been read as killable.
        // The state is appended where the filter is built (`$tokenNoun`), after every later reader of the list.
        $tokenNoun = false;
        if ($tags !== [] && rtrim($canonicalWords[$pos] ?? '', 's') === 'token') {
            $tokenNoun = true;
            $bareTokenAsNoun = true;
            $pos++;
        }

        $cardTypeIds = [];
        $hasKeywordIds = [];
        $lacksKeywordIds = [];
        /** Schema 2.164 — a keyword-defined population in UNION with the type list (`or [Hidden] card`). */
        $alternativeKeywordIds = [];
        /** Keyword words spliced out of the working list mid-loop; added back to `consumed`. */
        $keywordAfterConnectorWords = 0;
        // "[Hidden] cards" - a keyword NAME used adjectivally before a noun,
        // distinct from the fixed ADJECTIVE_CONDITIONS list (stun/buff/ready/
        // token/mighty/exhaust are STATE words with their own NamedConditionId;
        // an arbitrary keyword like Hidden/Deflect has no such id, it belongs
        // in hasKeywordIds instead). Reuses the SAME normalizeKeywordWord +
        // isKnownKeywordId lookup already used for the "with [Keyword]"
        // trailing form below, just checked before the noun instead of after.
        if ($this->keywordLookup !== null && $pos + 1 < $count) {
            $keywordWord = $this->normalizeKeywordWord($canonicalWords[$pos]);
            $nextWord = $canonicalWords[$pos + 1] === 'battlefield zone' ? 'battlefield' : rtrim($canonicalWords[$pos + 1], 's');
            $nextIsNoun = in_array($nextWord, self::OBJECT_TYPE_WORDS, true) || in_array($nextWord, self::GENERIC_OBJECT_WORDS, true);
            if ($nextIsNoun && $this->keywordLookup->isKnownKeywordId($keywordWord)) {
                $hasKeywordIds[] = $keywordWord;
                $pos++;
            }
        }
        // `$isChosenChampion` joins the three flags below rather than setting the head
        // words itself: both this variable and `$cardTypeIds` are (re)initialised between
        // that branch and here, so writing them there was dead by the time it mattered.
        $matchedAnyObjectWord = $tags !== [] || $bareTokenAsNoun || $headIsAnyObject || $isChosenChampion;
        if ($isChosenChampion) {
            $cardTypeIds[] = 'unit';
        }
        while ($pos < $count) {
            $word = $canonicalWords[$pos] === 'battlefield zone' ? 'battlefield' : rtrim($canonicalWords[$pos], 's');
            // "battlefield" ALWAYS canonicalizes to 'battlefield zone', not
            // just after "at a" (found while debugging "an opponent controls
            // a battlefield" - the SAME canonical form appears here, a bare
            // target-type position, as in the already-handled "at a
            // battlefield" location-skip). Translated back to the cardTypeId
            // 'battlefield' here rather than added to OBJECT_TYPE_WORDS
            // directly, which would incorrectly store the literal string
            // 'battlefield zone' as a cardTypeId value.
            $isGeneric = in_array($word, self::GENERIC_OBJECT_WORDS, true);
            if (!$isGeneric && !in_array($word, self::OBJECT_TYPE_WORDS, true)) {
                break;
            }
            if (!$isGeneric) {
                $cardTypeIds[] = $word;
            }
            $matchedAnyObjectWord = true;
            $pos++;

            // "all friendly legends, units, and gear" (Heimerdinger,
            // Inventor) - a 3+-item Oxford-comma list. Commas are already
            // stripped by the caller before this parser ever sees the
            // tokens, so list items sit ADJACENT with no connector at all
            // except right before the LAST one ("and gear") - unlike the
            // simpler 2-item "X or/and Y" case handled just below, which
            // always has an explicit connector between the two words. If
            // the very next word is ALSO a recognized type word on its
            // own, just continue the loop instead of stopping after the
            // first item.
            if ($pos < $count) {
                $bareNextWord = $canonicalWords[$pos] === 'battlefield zone' ? 'battlefield' : rtrim($canonicalWords[$pos], 's');
                if (in_array($bareNextWord, self::OBJECT_TYPE_WORDS, true) || in_array($bareNextWord, self::GENERIC_OBJECT_WORDS, true)) {
                    continue;
                }
            }

            // "Ready 2 units AND/OR runes." (Acceleration Gate ven-150-166) - the slash is
            // its own punctuation token and is already filtered out by the caller, so the
            // two connectors arrive adjacent and the single-connector test below broke on
            // the second one. Skipping the first is enough: this list is inclusive-or in
            // effect whichever connector is printed (a card has one type at a time), which
            // is what the comment below already says for the plain "and" case.
            if ($pos + 1 < $count
                && in_array($canonicalWords[$pos], ['or', 'and'], true)
                && in_array($canonicalWords[$pos + 1], ['or', 'and'], true)
            ) {
                $pos++;
            }

            // "Return a unit or [HIDDEN] CARD to its owner's hand" (Pack of Wonders
            // ogn-181-298) - a keyword qualifying the SECOND type in the list. The prenominal
            // keyword check above runs once, before this loop, so a keyword after the
            // connector broke the continuation and the rest of the sentence was stranded.
            // Same lookup, one word further on.
            if ($this->keywordLookup !== null && $pos + 2 < $count
                && in_array($canonicalWords[$pos], ['or', 'and'], true)
            ) {
                $secondKeyword = $this->normalizeKeywordWord($canonicalWords[$pos + 1]);
                $afterKeyword = rtrim($canonicalWords[$pos + 2], 's');
                if ($this->keywordLookup->isKnownKeywordId($secondKeyword)
                    && (in_array($afterKeyword, self::OBJECT_TYPE_WORDS, true)
                        || in_array($afterKeyword, self::GENERIC_OBJECT_WORDS, true))
                ) {
                    // Schema 2.164: the keyword qualifies the SECOND member of an inclusive-or
                    // list, never the first. Storing it in hasKeywordIds made the filter read
                    // "(gear or unit) WITH [Hidden]" - narrower than the card, and wrong on every
                    // face-down [Hidden] card it names. It is an ALTERNATIVE population instead.
                    $alternativeKeywordIds[] = $secondKeyword;
                    array_splice($canonicalWords, $pos + 1, 1);
                    $count--;
                    $keywordAfterConnectorWords++;
                }
            }

            $nextWord = $pos + 1 < $count ? rtrim($canonicalWords[$pos + 1], 's') : null;
            if ($pos + 1 < $count && in_array($canonicalWords[$pos], ['or', 'and'], true)
                && ($nextWord !== null && (in_array($nextWord, self::OBJECT_TYPE_WORDS, true) || in_array($nextWord, self::GENERIC_OBJECT_WORDS, true)))
            ) {
                // "enemy units AND gear" (Mageseeker Warden) - "and" lists
                // multiple eligible types the same way "or" already does (a
                // card can only be one type at a time, so listing several
                // types is inclusive-or in effect regardless of the English
                // connector used).
                $pos++;
            } else {
                break;
            }
        }

        if (!$matchedAnyObjectWord) {
            return null;
        }

        // "Disempower a unit THAT'S [EMPOWERED]" (Sanction ven-035-166) - the relative-clause
        // spelling of a postnominal adjective. "that's" carries nothing of its own: it only
        // attaches the adjective that follows, which the ADJECTIVE_CONDITIONS pass above
        // already reads in the bare form ("an exhausted unit"). Skipped here rather than in
        // the "something" branch alone, where it was first needed.
        if (($canonicalWords[$pos] ?? null) === "that's"
            && isset(self::ADJECTIVE_CONDITIONS[$canonicalWords[$pos + 1] ?? ''])
        ) {
            $namedConditions[] = self::ADJECTIVE_CONDITIONS[$canonicalWords[$pos + 1]];
            $pos += 2;
        }

        // "move a friendly unit AT A DIFFERENT LOCATION to my battlefield" (Evelynn,
        // Entrancing unl-141-219) - the subject-side twin of the "to a DIFFERENT battlefield"
        // destination qualifier, which `is_different_location` was added for. Same predicate,
        // read here rather than in the zone trailer because it narrows WHICH unit may be
        // moved, not where it goes: the card wants a unit that is somewhere else.
        if (array_slice($canonicalWords, $pos, 4) === ['at', 'a', 'different', 'location']) {
            $namedConditions[] = 'is_different_location';
            $pos += 4;
        }

        // "[Stun] a unit AT ITS LOCATION" (Heroic Charge unl-155-219) - the place another
        // object occupies, which is `location_of_binding` (schema 2.135) rather than a
        // battlefield the sentence named. "its" is left dangling for the antecedent pass.
        if (array_slice($canonicalWords, $pos, 3) === ['at', 'its', 'location']) {
            $zone = [
                'zoneId' => 'battlefield', 'owner' => null,
                'location' => TargetNodeFactory::forReference(
                    ['role' => 'location_of_binding', 'targetBindingId' => null],
                ),
            ];
            $pos += 3;
        }

        // "Deal 2 to all enemy units IN COMBAT" (Cannon Barrage ogn-127-298) and "Play a unit
        // BANISHED WITH THIS" (Cursed Sarcophagus unl-148-219, The Zero Drive sfd-090-221) -
        // two postnominal qualifiers whose NamedConditionIds (`is_in_combat`,
        // `is_banished_with_me`) have been in the enum all along with no position to be
        // reached from, so all three cards dropped the phrase and selected every enemy unit /
        // every banished unit rather than the ones the card names.
        //
        // "banished" canonicalises to the Action `banish`, not to a distinct participle -
        // checked at the tokenizer, since assuming a separate past-participle form is the
        // mistake this file's own history records twice.
        if (($canonicalWords[$pos] ?? null) === 'in' && ($canonicalWords[$pos + 1] ?? null) === 'combat') {
            $namedConditions[] = 'is_in_combat';
            $pos += 2;
        }
        // "Move an enemy unit IN A SHOWDOWN to base…" (Rogue Assassin ven-139-166/ven-189-166)
        // - the showdown twin of the combat qualifier just above, and `is_in_showdown` has
        // been in the enum with nothing able to reach it for the same reason. Both cards lost
        // the qualifier AND the destination behind it, so they moved any enemy unit anywhere.
        if (($canonicalWords[$pos] ?? null) === 'in' && ($canonicalWords[$pos + 1] ?? null) === 'a'
            && ($canonicalWords[$pos + 2] ?? null) === 'showdown'
        ) {
            $namedConditions[] = 'is_in_showdown';
            $pos += 3;
        }
        if (array_slice($canonicalWords, $pos, 3) === ['banish', 'with', 'this']) {
            $namedConditions[] = 'is_banished_with_me';
            $pos += 3;
        }

        // "Deal 2 to it for each Equipment ATTACHED TO ME" (Riven, Shattered ven-041-166 and
        // ven-171-166) - the postnominal twin of the qualifiers above, and the one whose
        // absence did more than lose a restriction.
        //
        // Losing it cost these two cards TWICE over. The count kept only `tags: [Equipment]`,
        // so the damage scaled with every Equipment on the board instead of the ones on Riven;
        // and the three unread words did not land in `_unparsedContext` either — the sequence
        // grammar read them as a NEW sentence and built an `attach` action, so the artifact
        // also had Riven attaching herself to herself after dealing damage. An invented action
        // is worse than a dropped clause, and neither `report-unparsed` nor `report-gaps` can
        // see it: both artifacts resolved with zero diagnostics.
        //
        // `is_attached_to_me` (schema 2.73) already existed for Gearhead's own "Each Equipment
        // attached to me", read there by a literal word-sequence branch in StaticAbilityParser
        // rather than through this parser. Same phrase, same NamedConditionId, reachable from
        // any target position now. "attached" canonicalises to the Action `attach`, verified
        // at the tokenizer rather than assumed — the mistake this file's history records twice.
        if (array_slice($canonicalWords, $pos, 3) === ['attach', 'to', 'me']) {
            $namedConditions[] = 'is_attached_to_me';
            $pos += 3;
        }

        // "the unit YOU EXHAUSTED TO PAY FOR THIS ABILITY" (Forgotten Signpost unl-045-219,
        // the only corpus card with this shape) - a relative clause that does not narrow a
        // selection but IDENTIFIES one already made: the object paid as this ability's
        // exhaust cost (rule 356's payment step). There is nothing left to choose, so the
        // phrase resolves to a reference rather than to a filter, and the binding is left
        // dangling for the antecedent pass - which mints one on a cost's own target for
        // exactly this reason.
        if (array_slice($canonicalWords, $pos, 7) === ['you', 'exhaust', 'to', 'pay', 'for', 'this', 'ability']) {
            $boundReference ??= ['role' => 'target_binding', 'targetBindingId' => null];
            $pos += 7;
        }

        // "each battlefield YOU OR ALLIES CONTROL" (Right of Conquest unl-015-219, Seat of
        // Power sfd-217-221) - "allies" canonicalises to the Player token 'ally', which broke
        // the "you control" qualifier below in two and left both cards' filters empty.
        //
        // Collapsed onto the 'friendly' that qualifier already assigns, rather than given a
        // controller value of its own. This project is scoped to 2-player 1v1 Duel
        // (CLAUDE.md): a player has no allies, so "you or allies" is exactly "you". The same
        // simplification is already applied and documented for "the attacker and defender
        // each" and for "each opponent". Team mode would need a real third controller value,
        // and would need it in the SCHEMA first - inventing one here for a mode that does not
        // exist would put an unverifiable claim in every artifact carrying it.
        // Dropped from the LIST, and the two words are added back to `consumed` at the return
        // so the caller still advances over them - a splice alone would leave every caller
        // two words behind and strand the rest of the clause.
        $alliesWords = 0;
        if ($pos + 2 < $count && $canonicalWords[$pos] === 'you'
            && $canonicalWords[$pos + 1] === 'or' && $canonicalWords[$pos + 2] === 'ally'
        ) {
            array_splice($canonicalWords, $pos + 1, 2);
            $count -= 2;
            $alliesWords = 2;
        }

        // "Put a Teemo unit YOU OWN into your hand" (Swift Scout ogn-263-298 and two
        // reprints) - ownership, not control. Rules 183 and 189 keep them apart on purpose:
        // control changes hands, ownership never does, so this card reaches a Teemo an
        // opponent has taken. Reading it as controller='friendly' would quietly exclude
        // exactly the case the card exists for, which is why it gets its own field rather
        // than being folded onto the "you control" branch below.
        if ($pos + 1 < $count && $canonicalWords[$pos] === 'you' && $canonicalWords[$pos + 1] === 'own') {
            $ownedBy = ['role' => 'controller'];
            $pos += 2;
        }

        if ($pos + 1 < $count && $canonicalWords[$pos] === 'you'
            && in_array($canonicalWords[$pos + 1], ['control', 'play'], true)
        ) {
            // "you play" (Emperor of the Sands, sfd-247-221: "Sand Soldiers
            // YOU PLAY have [Weaponmaster].") - the SAME controller-implying
            // qualifier as "you control" just consumed above, just
            // describing how the object arrived rather than its current
            // state; both mean controller='friendly' for a static ability
            // subject filter.
            $controller ??= 'friendly';
            $pos += 2;
        }

        // "a unit THEY CONTROL here" (Abandoned Hall, unl-205-219: "When a
        // player plays a spell, they may give a unit they control here +1
        // Might this turn.") - the SAME "you control"/"you play" qualifier
        // just above, but "they" instead of the fixed "you" (the acting
        // player is a TRIGGER-bound player, e.g. any_player, not
        // necessarily this ability's own controller) - the ordinary
        // friendly/enemy 'controller' enum can't express this (relative to
        // the ABILITY's controller, not the referenced player), so this
        // uses controllerRef (SelectorFilterNode's own field, schema 2.115)
        // instead, left dangling like every other bare pronoun in this
        // pipeline (target_binding, targetBindingId: null) for a later
        // antecedent-fill pass (AstAssembler::buildTriggeredAbility's
        // fillDanglingReferencesWithFixedRole, for a fixed-role trigger
        // subject like any_player) to resolve.
        if ($controllerRef === null && $pos + 1 < $count && $canonicalWords[$pos] === 'they'
            && in_array($canonicalWords[$pos + 1], ['control', 'play'], true)
        ) {
            $controllerRef = ['role' => 'target_binding', 'targetBindingId' => null];
            $pos += 2;
        }

        // "in your trash" (Dr. Mundo, Expert: "the number of cards in your
        // trash") - unlike "here"/"at a battlefield" (a coarse
        // LocationQualifier gap, skipped without being represented),
        // "in your/the ZONE" maps directly onto TargetNode's own 'zone'
        // field, which already exists and was simply never populated from
        // this specific phrasing before.
        // "a card WITH MY NAME in your trash" (Shadowblade Lurker ven-096-166, Shadow Assassin
        // ven-013-166) and "each other unit you control here WITH MY NAME" (Spiderling
        // ven-097-166) - the name identity relation of rule 132 (Name is a card element) and
        // rule 103.3.b (the deckbuilding limit counts "copies of the same named card"), which
        // SelectorFilterNode.sharesNameWithSource already models. It was reachable from exactly
        // one hand-built site (EffectWrapperParser's Consuming Curse branch, "with this name"),
        // so the three cards phrasing it "my" got a filter with no name restriction at all and
        // counted every card in the zone. Two of them are outside the cost grammar entirely;
        // the qualifier is dropped here, in the shared parser, so it is fixed here.
        //
        // This is NOT a card-id match, and the corpus is why it cannot be: 179 names are borne
        // by more than one id (424 cards - alternative arts and reprints across sets, e.g.
        // Kai'Sa, Survivor as ogn-039-298, ogn-039a-298 and ven-sp1-006). Same name, same
        // rules, three ids. A reader resolving this field by id would miss two thirds of them.
        // The `$pos !== null` test is not decoration: at THIS point in the method it is a
        // reachable state (the neighbouring branches all index past it under a frozen
        // static-analysis exemption, and adding an eighteenth to that list is not free).
        //
        // **Tested at two positions, because the corpus writes it at two.** Here, before the
        // zone trailer, for "a card with my name IN YOUR TRASH" - the zone is read a few lines
        // down and would be missed if the qualifier still stood in front of it. And again
        // further below, after the location qualifier, for "each other unit you control HERE
        // with my name" (Spiderling), where `$pos` is nowhere near this point yet. One position
        // only was tried first and silently cost the other card its filter.
        $sharesNameWithSource = null;
        if ($pos !== null && $pos + 2 < $count && $canonicalWords[$pos] === 'with'
            && in_array($canonicalWords[$pos + 1], ['my', 'this'], true) && $canonicalWords[$pos + 2] === 'name'
        ) {
            $sharesNameWithSource = true;
            $pos += 3;
        }

        // "in your/the ZONE" seulement, jamais "from" : la démonstration est dans le docblock
        // de `matchOwnZoneTrailer()`, et elle a coûté un diff de 20 cartes pour être obtenue.
        $zoneWords = self::ZONE_WORDS;
        $ownZone = $pos === null ? null : $this->matchOwnZoneTrailer($canonicalWords, $pos);
        if ($ownZone !== null) {
            $zone = $ownZone['zone'];
            if ($ownZone['friendly']) {
                $controller ??= 'friendly';
            }
            $pos += 3;
        }

        // "up to 3 cards FROM OPPONENTS' TRASHES" (Disposal Order,
        // unl-103-219, the only corpus card with this shape) - the SAME
        // zone-trailer idea as "in your/the ZONE" just above, but "from"
        // instead of "in" and a possessive-plural owner instead of
        // "your"/"the". 'all_opponents' (ReferenceNode's own role for a
        // multi-owner zone spanning every opponent at once) rather than a
        // single 'opponent', since "opponents'" here is genuinely plural -
        // this ability can recycle cards from MULTIPLE opponents' trashes
        // in one resolution (relevant in Team/multiplayer modes; harmless
        // in 1v1 where there is only one).
        if ($pos + 2 < $count && $canonicalWords[$pos] === 'from'
            && $canonicalWords[$pos + 1] === "opponents'"
            && in_array($canonicalWords[$pos + 2], $zoneWords, true)
        ) {
            $zoneWord = $canonicalWords[$pos + 2];
            $zone = ['zoneId' => str_replace(' ', '_', $zoneWord), 'owner' => ['role' => 'all_opponents']];
            $pos += 3;
        }

        // "a card FROM THEIR HAND" (Insightful Investigator, unl-135-219,
        // the only corpus card with this shape) - "their" here refers back
        // to a SPECIFIC already-chosen player from an earlier step ("Choose
        // an opponent. They reveal their hand..."), unlike "opponents'"
        // just above (every opponent at once) - a dangling target_binding
        // (targetBindingId: null), the same "leave it dangling, a LATER
        // antecedent-fill pass resolves it" convention already used
        // everywhere else a bare pronoun possessive appears mid-target.
        // "Choose a unit IN THEIR TRASH and play it..." (Kharox ven-114-166)
        // uses "in" where Insightful Investigator uses "from"; both name the
        // zone the object is selected from, and the preposition carries no
        // distinction the schema records (ZoneRefNode has no direction).
        if ($pos + 2 < $count && in_array($canonicalWords[$pos], ['from', 'in'], true)
            && $canonicalWords[$pos + 1] === 'their'
            && in_array($canonicalWords[$pos + 2], $zoneWords, true)
        ) {
            $zoneWord = $canonicalWords[$pos + 2];
            $zone = ['zoneId' => str_replace(' ', '_', $zoneWord), 'owner' => ['role' => 'target_binding', 'targetBindingId' => null]];
            $pos += 3;
        }

        // "an enemy unit ATTACKING here" (Shadow, unl-194-219, the only
        // corpus card with this shape) - "attacking"/"defending" as a
        // TRAILING adjective on a target filter (distinct from
        // InEffectConditionParser's own 'attacking'->is_attacker mapping,
        // which applies to an embedded-if condition on an ALREADY-BOUND
        // reference - same NamedConditionId, different grammatical
        // position: a filter qualifier on a fresh selection here, not a
        // check on a pronoun).
        if ($pos < $count && in_array($canonicalWords[$pos], ['attacking', 'attacker', 'defending', 'defender'], true)) {
            $namedConditions[] = in_array($canonicalWords[$pos], ['attacking', 'attacker'], true) ? 'is_attacker' : 'is_defender';
            $pos++;
        }

        // "Move an enemy unit THAT MOVED THIS TURN." (Siren's Song rad-098-167) - a relative clause
        // naming a fact of the turn about the CANDIDATE itself (rule 421's Move, recorded per object),
        // the filter-side counterpart of "if I moved this turn" on the source. "moved" canonicalises
        // to the Action `move`, so the clause is matched on canonicals.
        // Kept apart from `$namedConditions` until the node is built: a fact of the TURN is not one of the states the
        // checks below compare.
        if (($canonicalWords[$pos] ?? null) === 'that' && ($canonicalWords[$pos + 1] ?? null) === 'move'
            && ($canonicalWords[$pos + 2] ?? null) === 'this turn'
        ) {
            $historyConditions[] = self::MOVED_THIS_TURN;
            $pos += 3;
        }

        // "here" - the ability source's own location (rule 464.2.b treats a
        // reference to "here" as the place the object actually ended up), so
        // it narrows WHICH candidates qualify: "an enemy unit here" is not
        // "an enemy unit".
        //
        // **This used to be consumed and dropped**, described in this very
        // spot as "a deliberate, long-standing simplification affecting many
        // cards with no real cost". Instrumenting the branch
        // (AstDiscardJournal, in the run journal) priced that claim: **77
        // cards of 1 180**, every one of them silently widened from "at this
        // battlefield" to "anywhere on the board" - more cards than any single
        // effect group left in _unparsedContext.
        //
        // is_at_my_battlefield is not a new vocabulary entry, and this is not
        // a new reading: "at my battlefield" below already maps to it with the
        // comment "'my' narrows to the SAME location as the ability's own
        // source specifically", the nested-filter branch further down says
        // "'here' is load-bearing... so it becomes is_at_my_battlefield rather
        // than being consumed and dropped the way a bare 'here' is elsewhere
        // in this method", and StaticAbilityParser does the same for Void
        // Gate. Three sites had already reached this conclusion and pointed at
        // this one as the odd exception; this closes it.
        //
        // "attacking HERE" (Shadow, unl-194-219) went through the old
        // load-bearing branch and lands on exactly the same condition, so that
        // special case is gone rather than kept as a duplicate.
        if ($pos < $count && $canonicalWords[$pos] === 'here') {
            if (!in_array('is_at_my_battlefield', $namedConditions, true)) {
                $namedConditions[] = 'is_at_my_battlefield';
            }
            $pos++;
        }

        // "give enemy units THERE -2 Might this turn." (Moonfall, unl-198-219,
        // the only corpus card with this shape) - unlike "here" (self's OWN
        // location, silently dropped above as a deliberate, long-standing
        // simplification), "there" refers to an ALREADY-ESTABLISHED
        // battlefield from earlier in the same ability (a Choose step's own
        // target, or a trigger's own destination) and is genuinely
        // load-bearing - dropping it would apply the grant to EVERY enemy
        // unit on the board instead of just the ones at that one battlefield.
        // Represented via TargetNode.zone (zoneId='battlefield', a specific
        // Location narrowing which UNITS qualify - the same convention
        // Isolate/Kha'Zix's own "at that battlefield"/"here" existence
        // checks already use), location left as a DANGLING target_binding
        // (targetBindingId: null) for a later antecedent-fill pass to
        // resolve, same convention as every other bare pronoun here.
        // "Stun a friendly unit and an enemy unit AT THE SAME BATTLEFIELD." (Facebreaker
        // ogn-220-298), "deal 2 to each unit AT THE SAME LOCATION" (Bellows Breath
        // sfd-080-221), "Swap the Might of two units AT THE SAME BATTLEFIELD this turn"
        // (Switcheroo sfd-145-221) - the same already-established battlefield "there" names
        // just below, spelt out. `matchZoneTrailer` has folded "the same" onto its "that"
        // determiner for a while; the postnominal position had no such handling, so all three
        // cards dropped the qualifier and applied to the whole board.
        //
        // "location" and "battlefield zone" are both accepted: the Lexer gives them different
        // token types, and the cards use them interchangeably for this qualifier.
        //
        // The referent is `location_of_binding`, NOT a bare `target_binding`, and the
        // difference is the whole point. "The same battlefield" is not a battlefield the
        // sentence named earlier — none of these cards names one — it is *the battlefield the
        // other object is at*, which rule 152.1 makes a property of that object. Written as a
        // bare binding it produced a reference the place-pronoun guard then had to refuse
        // (leaving it dangling) or fill with the unit itself, which is how a location slot
        // ends up holding a unit. Naming the derivation makes it fillable and correct.
        // "Move all enemy units AT THAT BATTLEFIELD with less Might than the chosen unit to
        // their base." (Stare Down unl-107-219) - a battlefield the sentence named earlier
        // ("Choose a friendly unit and a battlefield"), the postnominal twin of the "that
        // battlefield" determiner matchZoneTrailer already reads on the destination side.
        // Unread, it stranded the Might comparison AND the destination behind it, so the card
        // moved every enemy unit on the board.
        //
        // A plain dangling `target_binding`, not `location_of_binding`: this points at a
        // battlefield the card chose, not at the place some object occupies.
        if (($canonicalWords[$pos] ?? null) === 'at' && ($canonicalWords[$pos + 1] ?? null) === 'that'
            && in_array($canonicalWords[$pos + 2] ?? null, ['battlefield zone', 'location'], true)
        ) {
            $zone = [
                'zoneId' => 'battlefield', 'owner' => null,
                'location' => TargetNodeFactory::forReference(['role' => 'target_binding', 'targetBindingId' => null]),
            ];
            $pos += 3;
        }

        if ($pos + 2 < $count && $canonicalWords[$pos] === 'at' && $canonicalWords[$pos + 1] === 'the'
            && ($canonicalWords[$pos + 2] ?? null) === 'same'
            && in_array($canonicalWords[$pos + 3] ?? null, ['battlefield zone', 'location'], true)
        ) {
            // "Swap the Might of TWO UNITS AT THE SAME BATTLEFIELD this turn." (Switcheroo
            // sfd-145-221) - when the phrase selects a GROUP, "the same battlefield" is not a
            // place named elsewhere in the sentence: it is a constraint the members place on
            // EACH OTHER, and there is no antecedent to point at because none is meant. Left
            // as the dangling `location_of_binding` below it stayed unresolved forever, on a
            // card where nothing was missing from the text at all.
            //
            // The group is what licenses the reading, so the count is the test: a singular
            // "at the same battlefield" does mean somewhere already named, and keeps pointing
            // there.
            $isGroup = ($quantity['amount'] ?? 0) >= 2
                || in_array($determinerWord, ['each', 'every', 'all'], true);
            if ($isGroup) {
                if (!in_array('is_at_same_location', $namedConditions, true)) {
                    $namedConditions[] = 'is_at_same_location';
                }
                $zone = ['zoneId' => 'battlefield', 'owner' => null, 'location' => null];
            } else {
                $zone = [
                    'zoneId' => 'battlefield', 'owner' => null,
                    'location' => TargetNodeFactory::forReference(
                        ['role' => 'location_of_binding', 'targetBindingId' => null],
                    ),
                ];
            }
            $pos += 4;
        }

        if ($pos < $count && $canonicalWords[$pos] === 'there') {
            $zone = [
                'zoneId' => 'battlefield', 'owner' => null,
                'location' => TargetNodeFactory::forReference(['role' => 'target_binding', 'targetBindingId' => null]),
            ];
            $pos++;
        }

        // "at a battlefield" / "in a base" / "at battlefields" - a WHERE, not
        // a WHAT: which of the candidates already described qualify, by where
        // they stand.
        //
        // This branch used to CONSUME AND DISCARD, to unblock whatever
        // followed (e.g. Curtain Call: "Give a unit at a battlefield 4
        // Might"). It now records the qualifier on TargetNode.zone, whose own
        // $comment is "Where the target is drawn from... Null defaults to the
        // board" - so a null zone was actively claiming "anywhere on the
        // board", i.e. a STRICTLY WIDER set than the card describes. The
        // "there" branch just above already used exactly this representation
        // for the same kind of narrowing, so filling it here is closing an
        // inconsistency rather than inventing a shape.
        //
        // Discarding was only ever defensible because something followed and
        // was being unblocked. `report-unparsed` turned up six deal_damage
        // nodes where the qualifier is the LAST thing in the clause (Flurry of
        // Blades, Unchecked Power, Tibbers, Rocket Barrage, Yone) - there,
        // consuming it would unblock nothing and would only turn a VISIBLE
        // loss into an invisible one. That is the one thing the unparsed
        // metric exists to stop, hence a real representation instead.
        //
        // Three surface forms, and the plural is why the corpus nodes stayed
        // unparsed - verified through the real tokenizer, never traced by
        // hand (which missed the singular twice, per the note this comment
        // replaces):
        //   "at a battlefield" -> at | a | 'battlefield zone' (ZONE token)
        //   "in a base"        -> in | a | 'base'             (ZONE token)
        //   "at battlefields"  -> at | 'battlefield'          (OBJECT token!)
        // The plural sheds its determiner AND lexes as the card-type Object,
        // not as a Zone - a different token type for the same idea, which is
        // why a check written against the singular could never match it.
        $zoneByWord = ['battlefield zone' => 'battlefield', 'base' => 'base'];
        if ($pos + 2 < $count && in_array($canonicalWords[$pos], ['at', 'in'], true)
            && in_array($canonicalWords[$pos + 1], ['a', 'an'], true)
            && isset($zoneByWord[$canonicalWords[$pos + 2]])
        ) {
            $zone ??= ['zoneId' => $zoneByWord[$canonicalWords[$pos + 2]], 'owner' => null, 'location' => null];
            $pos += 3;
        } elseif ($pos + 1 < $count && in_array($canonicalWords[$pos], ['at', 'in'], true)
            && (in_array($canonicalWords[$pos + 1], ['battlefield', 'bases'], true)
                // "Deal 3 to all units IN BASES." (Avalanche rad-079-167) - the plural lexes as the
                // ZONE canonical `base`, the singular's own token, so it is recognised by having NO
                // determiner: the corpus never writes a bare "in base". Rule 107.1: each player's
                // Base, i.e. every Base at once - the same `allLocations` reading as "at battlefields".
                || ($canonicalWords[$pos] === 'in' && $canonicalWords[$pos + 1] === 'base'))
        ) {
            // Bare plural: "all units AT BATTLEFIELDS", "a unit IN BASES".
            //
            // Schema 2.162: the plural is RECORDED, and it is the only thing that separates rule
            // 355.10.d ("Kill all units at battlefields" doesn't target anything) from rule
            // 355.10.b ("Kill all units at a battlefield" TARGETS a battlefield). The two
            // branches were already distinct HERE - the singular is at|a|'battlefield zone', a
            // ZONE token, and this one is at|'battlefield', an OBJECT token - and both wrote the
            // same node, so the compiler could only refuse both (RiftboundEffectCompiler
            // #each-sans-zone: applying the plural reading to Firestorm would hit the WHOLE board,
            // i.e. MORE than the card). Writing the qualifier is what lets Flurry of Blades,
            // Tibbers and Unchecked Power in and lets Firestorm ask WHICH battlefield.
            //
            // Emitted only on the plural, so the 63 singular artifacts do not grow a key: the
            // discipline `window` and `replacesPrevious` already follow.
            $zone ??= [
                'zoneId' => $canonicalWords[$pos + 1] === 'battlefield' ? 'battlefield' : 'base',
                'owner' => null,
                'location' => null,
                'allLocations' => true,
            ];
            $pos += 2;
        }

        // "deal 1 to a unit at a battlefield I MOVED TO OR FROM." (Akali, Deadly Weapon
        // ven-021-166 and its variant) - a relative clause naming the battlefield by the
        // triggering event's own parameters. `move_completed` declares `to_location` and
        // `from_location` separately, correctly, and the card accepts EITHER: a disjunction,
        // which is what `eventParams` (schema 2.142) exists to write. Left unread, the whole
        // clause sat in the deal node's _unparsedContext and the damage could land at any
        // battlefield on the board.
        //
        // "moved" canonicalises to the Action `move`, so the tail is matched on canonicals -
        // the surface spelling would match nothing, as it did not for "exhausted"/'exhaust'.
        // "I" stays an uncanonicalised Word.
        if ($zone !== null && ($zone['location'] ?? null) === null
            && ($canonicalWords[$pos] ?? null) === 'i' && ($canonicalWords[$pos + 1] ?? null) === 'move'
        ) {
            $directions = [];
            $at = $pos + 2;
            while (in_array($canonicalWords[$at] ?? null, ['to', 'from', 'or', 'and'], true)) {
                if (in_array($canonicalWords[$at], ['to', 'from'], true)) {
                    $directions[] = $canonicalWords[$at] . '_location';
                }
                $at++;
            }
            if ($directions !== []) {
                $zone['location'] = TargetNodeFactory::forReference(
                    count($directions) === 1
                        ? ['role' => 'event_param', 'eventParam' => $directions[0]]
                        : ['role' => 'event_param', 'eventParams' => $directions],
                );
                $pos = $at;
            }
        }

        // "a unit AT A BATTLEFIELD or a gear" (Fading Memories ogn-180-298,
        // the only corpus card with this shape) - a second TYPE alternative
        // can follow the location qualifier consumed just above, which the
        // type-merge loop earlier in this method cannot see (it stopped as
        // soon as "at" broke its own "or"/"and" check, well before this "or").
        //
        // The qualifier governs the FIRST alternative only: read as English
        // the card offers [a unit at a battlefield] or [a gear], and rule
        // 152.2 settles that this is not a quibble - non-unit gear "cannot
        // normally become located at a Battlefield", so keeping the zone over
        // the merged pair would say "a unit or gear at a battlefield" and
        // select the gear branch away entirely.
        //
        // Schema 2.193 (task-231, ADR 0154): the union of differently filtered
        // alternatives this comment used to say SelectorFilterNode lacked is
        // `anyOfFilters`, so the qualifier is now WRITTEN on the first
        // alternative (`#une-alternative-de-filtres` below) instead of being
        // dropped - until then the zone was dropped and the selection widened
        // to "a unit or a gear", units at base included (more than the card).
        // The widening survives only for a zone shape the alternative does
        // not read (an owner, a reference, the plural), which no corpus card
        // writes after a type alternative.
        //
        // Conditioned on a location qualifier HAVING been consumed just above ($zone), which
        // is the situation the whole branch is named for. Without that test it also fired on
        // "Choose A BATTLEFIELD you control AND A UNIT you control at a different location"
        // (Resonating Strike ven-034-166), merging two separate selections into one
        // impossible filter (cardTypeIds ['battlefield','unit'] - nothing is both) and hiding
        // the sentence's second Choose from the two-target split that would otherwise have
        // produced it. A determiner after the connector is not on its own evidence of a type
        // ALTERNATIVE; it is far more often the start of a second object.
        if ($pos + 1 < $count && in_array($canonicalWords[$pos], ['or', 'and'], true)) {
            $afterConnectorPos = $pos + 1;
            if (in_array($canonicalWords[$afterConnectorPos] ?? null, ['a', 'an', 'the'], true)) {
                $afterConnectorPos++;
            }
            $afterConnectorWord = $afterConnectorPos < $count ? rtrim($canonicalWords[$afterConnectorPos], 's') : null;
            if ($zone !== null && $afterConnectorWord !== null && in_array($afterConnectorWord, self::OBJECT_TYPE_WORDS, true)) {
                // <a id="une-alternative-de-filtres"></a>
                // Schema 2.193 (task-231, ADR 0154): the qualifier is no longer dropped. A plain
                // singular "at a battlefield" on a single type becomes the FIRST alternative of
                // an `anyOfFilters` disjunction ([unit ∧ is_at_battlefield] ∨ [gear]), the very
                // union the comment above said SelectorFilterNode lacked; the outer cardTypeIds
                // keeps both types so every type-reading consumer still sees the population.
                // Any other zone shape (an owner, a reference, the plural) keeps the old widening.
                $plainBattlefield = $zone['zoneId'] === 'battlefield' && ($zone['owner'] ?? null) === null
                    && ($zone['location'] ?? null) === null && !isset($zone['allLocations']);
                if ($plainBattlefield && count($cardTypeIds) === 1 && !in_array($afterConnectorWord, $cardTypeIds, true)) {
                    $anyOfFilters = [
                        ['cardTypeIds' => $cardTypeIds, 'namedConditions' => ['is_at_battlefield']],
                        ['cardTypeIds' => [$afterConnectorWord]],
                    ];
                }
                $cardTypeIds[] = $afterConnectorWord;
                $zone = null;
                $pos = $afterConnectorPos + 1;
            }
            // "YOUR SPELLS AND ABILITIES can't be countered." / "if A SPELL
            // OR ABILITY YOU CONTROL would give..." (Mel, Newly Awakened
            // ven-069-166/ven-069a-166) - an Ability is NOT a card (it has no
            // CardTypeId and never will), so it cannot join cardTypeIds; the
            // separate includesAbilities flag (schema 2.130) records that the
            // selection spans both. Same connector position as the second
            // type word just above, checked only if that did not match.
            //
            // Deliberately OUTSIDE the $zone gate that now guards the type merge: an Ability
            // is not a second object anyone could Choose, so "spell or ability" is never the
            // two-selection shape that gate exists to protect. Gating it too broke both Mel
            // printings into UNRESOLVED_NODE - caught by report-unresolved, which is exactly
            // the regression guard it is kept silent for.
            if ($afterConnectorWord === 'ability') {
                $includesAbilities = true;
                $pos = $afterConnectorPos + 1;
            }
        }

        // "at MY battlefield" (Lee Sin, Centered: "Other buffed friendly
        // units at my battlefield have +2 Might."; Kog'Maw, Caustic: "Deal 4
        // to all units at my battlefield.") - unlike the generic "at a
        // battlefield" above (a coarse, deliberately-unrepresented "is at
        // SOME battlefield" qualifier), "my" narrows to the SAME location as
        // the ability's own source specifically - a real, load-bearing
        // restriction (8 corpus cards), not the same "not worth a field"
        // case. Represented via the new is_at_my_battlefield NamedConditionId
        // rather than silently folded into the generic skip above.
        if ($pos + 2 < $count && $canonicalWords[$pos] === 'at' && $canonicalWords[$pos + 1] === 'my'
            && $canonicalWords[$pos + 2] === 'battlefield zone'
        ) {
            $namedConditions[] = 'is_at_my_battlefield';
            $pos += 3;
        }

        // "Friendly units PLAYED FROM ANYWHERE OTHER THAN A PLAYER'S HAND
        // have [Accelerate]." (Rek'Sai, Breacher - sfd-029-221/sfd-029a-221,
        // the only corpus card with this shape) - a negated "other than
        // <zone>" qualifier on how the object entered the board, not its
        // CURRENT zone (which is 'board', not 'hand', by the time this
        // static ability would ever check it) - was_played_from_hand
        // (schema 2.69) via lacksNamedConditions, the same has/lacks
        // pairing every other derived predicate here already uses, per the
        // schema's own long-standing "other than <zone>" note on
        // SelectorFilterNode.excludes.
        if ($pos + 7 < $count
            && array_slice($canonicalWords, $pos, 6) === ['play', 'from', 'anywhere', 'other', 'than', 'a']
            && $canonicalWords[$pos + 6] === "player's" && $canonicalWords[$pos + 7] === 'hand'
        ) {
            $lacksNamedConditions[] = 'was_played_from_hand';
            $pos += 8;
        }

        // "Your spells THAT CHOOSE ME cost [Energy]1 or [Rainbow] less."
        // (Irelia, Graceful - sfd-141-221/sfd-141a-221, the only corpus card
        // with this shape) - rule 355.10's own 'target' terminology ("choose"
        // is the game's formal verb for what makes an object a target) as a
        // relative-clause filter qualifier, not a bound reference or a
        // separate condition - targets_me (schema 2.78).
        if ($pos + 2 < $count && $canonicalWords[$pos] === 'that' && $canonicalWords[$pos + 1] === 'chosen'
            && $canonicalWords[$pos + 2] === 'me'
        ) {
            $namedConditions[] = 'targets_me';
            $pos += 3;
        }

        // "Each spell THAT CHOOSES ONE OR MORE UNITS HERE THAT ARE FRIENDLY
        // TO IT costs [Rainbow] less." (Sandswept Tomb, ven-164-166, the only
        // corpus card with this shape) - the same rule 355.10 "chooses"
        // relative clause as targets_me just above, but describing a CLASS of
        // chosen object rather than self, so it needs a nested filter
        // (targetsFilter, schema 2.131) instead of a fixed predicate.
        //
        // Matched as one exact skeleton, like targets_me, rather than by
        // recursing into a nested target-phrase parse: nothing else in the
        // corpus nests a relative clause inside a relative clause, and the
        // two halves here each mean something this scan cannot express
        // generically anyway -
        //  - "here" is load-bearing (this is a Battlefield: without it the
        //    discount would apply to friendly units anywhere), so it becomes
        //    is_at_my_battlefield rather than being consumed and dropped the
        //    way a bare "here" is elsewhere in this method.
        //  - "friendly TO IT" is friendly to the SPELL's controller, who need
        //    not be this battlefield's controller - so controller='friendly'
        //    (which is always relative to the ability's own controller) would
        //    be wrong, and controllerRef points at the spell being filtered.
        // "one or more" adds nothing to encode: a nested filter is satisfied
        // by at least one match by construction.
        //
        // NOTE the canonical is 'choose', NOT the 'chosen' targets_me matches
        // on: the third-person "chooses" is an Action token canonicalizing to
        // 'choose', while the bare "choose" Irelia prints is a Target token
        // canonicalizing to 'chosen'. Verified against real tokenizer output,
        // not assumed - the two forms of the same English verb land on two
        // different canonicals.
        $targetsFilter = null;
        if (array_slice($canonicalWords, $pos, 12) === [
            'that', 'choose', 'one', 'or', 'more', 'unit', 'here', 'that', 'are', 'you', 'to', 'it',
        ]) {
            $targetsFilter = [
                'cardTypeIds' => ['unit'], 'tags' => [], 'lacksTags' => [],
                'controller' => null, 'namedConditions' => ['is_at_my_battlefield'], 'lacksNamedConditions' => [],
                'hasKeywordIds' => [], 'excludes' => null, 'statComparisons' => [], 'hasNamedTag' => null,
                'controllerRef' => ['role' => 'controller_of_filtered_object'],
            ];
            $pos += 12;
        }

        // "Counter an enemy spell or ability THAT CHOOSES A FRIENDLY UNIT OR GEAR" (Not So
        // Fast sfd-045-221) / "…THAT CHOOSES IT and no other friendly unit" (Repulse
        // unl-106-219) - the same rule 355.10 "chooses" relative clause as the skeleton just
        // above, with an ORDINARY target phrase after it rather than that one card's fixed
        // wording. Both cards lost the entire clause and read as countering any enemy spell.
        //
        // Parsed by RECURSING into this method, which the skeleton above deliberately does
        // not do: its inner phrase carries two things ("here", "friendly to it") that mean
        // something different nested than they do at top level, so a generic parse would get
        // them wrong. Nothing of that kind appears here - "a friendly unit or gear" means the
        // same thing wherever it sits - so the general path is both safe and shorter.
        //
        // Guarded on the inner parse consuming everything it was handed: a partial match
        // would leave half a clause behind and claim the other half, which is worse than not
        // matching.
        $lacksTargetsFilter = null;
        if ($targetsFilter === null && array_slice($canonicalWords, $pos, 2) === ['that', 'choose']) {
            $chosenWords = array_slice($canonicalWords, $pos + 2);
            $chosenMatch = $chosenWords === [] ? null : $this->parse($chosenWords);
            if ($chosenMatch !== null && $chosenMatch['consumed'] === count($chosenWords)
                && is_array($chosenMatch['target']['filter'] ?? null)
            ) {
                $targetsFilter = $chosenMatch['target']['filter'];
                $pos += 2 + $chosenMatch['consumed'];
            }

            // "Counter an enemy spell or ability that chooses IT AND NO OTHER FRIENDLY UNIT."
            // (Repulse unl-106-219) - the chosen object is named by a PRONOUN, which the
            // recursion above cannot turn into a filter (a SelectorFilterNode has no way to
            // say "is the object bound to X"), so the whole relative clause was dropped and
            // the card countered any enemy spell at all.
            //
            // Written as the pair the sentence is: at least one friendly unit is chosen
            // (`targetsFilter`), and no friendly unit OTHER than the bound one is
            // (`lacksTargetsFilter`, schema 2.145, with the exclusion carrying the binding).
            // Together those say the chosen friendly units are exactly that one. The pronoun
            // itself never becomes a filter - it becomes the exclusion, which is a slot that
            // CAN hold a binding.
            if ($targetsFilter === null
                // "friendly" canonicalises to the Player token 'you', not to 'friendly' - the
                // trap this file records for "enemy"/'opponent' and "exhausted"/'exhaust',
                // sprung here once more. Written against the surface spelling this matched
                // nothing at all.
                && array_slice($canonicalWords, $pos + 2) === ['it', 'and', 'no', 'other', 'you', 'unit']
            ) {
                $friendlyUnits = [
                    'cardTypeIds' => ['unit'],
                    'tags' => [],
                    'lacksTags' => [],
                    'controller' => 'friendly',
                    'namedConditions' => [],
                    'lacksNamedConditions' => [],
                    'hasKeywordIds' => [],
                    'excludes' => null,
                    'statComparisons' => [],
                    'hasNamedTag' => null,
                ];
                $targetsFilter = $friendlyUnits;
                $lacksTargetsFilter = [
                    ...$friendlyUnits,
                    'excludes' => ['role' => 'target_binding', 'targetBindingId' => null],
                ];
                $pos = $count;
            }
        }

        // "a unit WITH LESS MIGHT THAN ME" (Alpha Wildclaw unl-057-219,
        // Imposing Challenger unl-105-219, Vilemaw unl-060-219/unl-060a-219)
        // / "WITH 3 MIGHT OR LESS" (Windsinger sfd-138-221, Angler Beast
        // unl-132-219, Blood Money sfd-162-221, Conscription unl-140-219,
        // Gust ogn-169-298, Sandshifter sfd-158-221, Soul Harvest
        // unl-159-219 - 12 corpus cards total for both phrasings combined)
        // - SelectorFilterNode.statComparisons existed in the schema since
        // before this session but was never wired anywhere in the pipeline
        // (no corpus card was resolvable through it) - first real
        // construction here (schema 2.97). Checked BEFORE the "with
        // KEYWORD" grant-keyword check just below (also starts with
        // "with") since "less"/a bare number are never valid KeywordIds,
        // but checking the more specific comparison shape first keeps the
        // two readable as alternatives rather than relying on that
        // check failing safely by accident.
        // "attach an Equipment WITH THE SAME CONTROLLER to it" (Relentless Pursuit
        // sfd-184-221), "choose a unit and an Equipment WITH THE SAME CONTROLLER" (Angle Shot
        // sfd-011-221), "move any number of units WITH THE SAME CONTROLLER…" (Tricksy
        // Tentacles unl-054-219) - the candidate must share a controller with the object the
        // sentence already named, which the fixed friendly/enemy `controller` enum cannot say
        // (it is relative to the ABILITY's controller, not to another object).
        //
        // `controllerRef` is that field, added for Safety Inspector's "each player must kill
        // one of THEIR units" and unused since. Left as a dangling target_binding, resolved by
        // the antecedent pass like every other back-reference. `controller` stays null, as
        // that field's own $comment requires.
        if (($canonicalWords[$pos] ?? null) === 'with'
            && ($canonicalWords[$pos + 1] ?? null) === 'the'
            && ($canonicalWords[$pos + 2] ?? null) === 'same'
            && ($canonicalWords[$pos + 3] ?? null) === 'controller'
        ) {
            // "move ANY NUMBER OF enemy units WITH THE SAME CONTROLLER…" (Tricksy Tentacles
            // unl-054-219) - on a GROUP there is no object to point at: the constraint is one
            // the members put on each other, exactly as "at the same battlefield" is on the
            // same card family. Left as a dangling reference it could never resolve, because
            // the antecedent it wanted does not exist in the sentence.
            //
            // The other two cards keep `controllerRef`: "an Equipment with the same
            // controller" (Relentless Pursuit) and "a unit AND an Equipment with the same
            // controller" (Angle Shot) both name a singular candidate sharing with something
            // the sentence already picked. Same test as `is_at_same_location`: the group is
            // what changes the meaning.
            //
            // ON A GROUP THE friendly/enemy `controller` STAYS (task-181): "ENEMY units with the same
            // controller" says two things - each member is an enemy, AND they share one controller -
            // and wiping the first left Tricksy Tentacles moving ANY units, friendly included.
            if (in_array($determinerWord, ['any', 'each', 'all', 'at_least'], true)) {
                if (!in_array('is_same_controller', $namedConditions, true)) {
                    $namedConditions[] = 'is_same_controller';
                }
            } else {
                $controller = null;
                $controllerRef = ['role' => 'target_binding', 'targetBindingId' => null];
            }
            $pos += 4;
        }

        $statComparisons = [];

        // "kill a unit WITH TOTAL MIGHT 4 OR LESS" (Fox-Fire ogn-256-298), "return any number
        // of enemy Order units WITH TOTAL MIGHT 5 OR LESS" (Decree of Discord ven-107-166),
        // "...AND A TOTAL MIGHT OF 8 OR LESS" (Tricksy Tentacles unl-054-219), "...WITH LESS
        // MIGHT THAN IT" (Public Execution ven-154-166).
        //
        // The same comparison the branch below already builds, in the OTHER printed word
        // order: that one reads "with 4 Might or less" (amount, then stat), these read "with
        // total Might 4 or less" (stat, then amount). Neither order is more correct; the
        // corpus simply prints both, and only one was wired, so four cards lost their whole
        // filter.
        //
        // "total" decides the AGGREGATION, and the distinction is load-bearing. On a singular
        // selection ("a unit with total Might 4 or less" - Public Execution's sibling shape)
        // it is a synonym for the candidate's own Might, and aggregation stays null. On a
        // plural one ("ANY NUMBER OF units ... with total Might 4 or less" - Fox-Fire) it is
        // the sum ACROSS the selection: four 1 [M] units satisfy a total of 4, and reading it
        // per-candidate would be strictly stricter than the card. `determiner` is what tells
        // the two apart, and 'sum' (schema 2.135) is what says which one is meant.
        // Three spellings of the one phrase, and the comment above named Tricksy Tentacles as
        // covered while only the first was wired - so that card kept losing its filter AND
        // its destination behind it:
        //   "WITH TOTAL MIGHT 4 or less"        (Fox-Fire, Decree of Discord)
        //   "AND A TOTAL MIGHT OF 8 or less"    (Tricksy Tentacles unl-054-219)
        // The connector may be "and" because the phrase can follow another qualifier ("with
        // the same controller AND a total Might of 8 or less"); "a" and "of" are optional
        // filler either way. Requiring the word "total" immediately after is what keeps the
        // "and" opening from swallowing an ordinary coordination.
        $totalMightAt = null;
        if (in_array($canonicalWords[$pos] ?? null, ['with', 'and'], true)) {
            $afterConnector = ($canonicalWords[$pos + 1] ?? null) === 'a' ? $pos + 2 : $pos + 1;
            if (($canonicalWords[$afterConnector] ?? null) === 'total') {
                $totalMightAt = $afterConnector + 1;
            }
        }
        $totalAmountAt = null;
        if ($totalMightAt !== null && ($canonicalWords[$totalMightAt] ?? null) === 'might') {
            $totalAmountAt = ($canonicalWords[$totalMightAt + 1] ?? null) === 'of'
                ? $totalMightAt + 2
                : $totalMightAt + 1;
        }
        if ($totalAmountAt !== null
            && ctype_digit($canonicalWords[$totalAmountAt] ?? '')
            && ($canonicalWords[$totalAmountAt + 1] ?? null) === 'or'
            && in_array($canonicalWords[$totalAmountAt + 2] ?? null, ['less', 'more'], true)
        ) {
            $isGroup = in_array($determinerWord, ['any', 'each', 'all', 'at_least'], true);
            $statComparisons[] = [
                'kind' => 'comparison',
                'operator' => $canonicalWords[$totalAmountAt + 2] === 'less' ? 'less_than_or_equal' : 'greater_than_or_equal',
                'left' => [
                    'kind' => 'stat_ref', 'stat' => 'might',
                    'of' => TargetNodeFactory::forReference(['role' => 'filtered_object']),
                    'aggregation' => $isGroup ? 'sum' : null,
                ],
                'right' => ['kind' => 'constant', 'amount' => (int) $canonicalWords[$totalAmountAt]],
            ];
            $pos = $totalAmountAt + 3;
        }

        // "any number of enemy units here EACH WITH 5 [M] OR LESS" (Corrupted Dragon
        // ven-091-166) - a distributive "each" in front of the comparison, saying the
        // threshold applies per candidate rather than to the group. That is what this filter
        // means anyway (a SelectorFilterNode tests one candidate at a time), so the word is
        // consumed and adds nothing - unlike "TOTAL Might" above, which says the opposite and
        // does need recording.
        if (($canonicalWords[$pos] ?? null) === 'each' && ($canonicalWords[$pos + 1] ?? null) === 'with') {
            $pos++;
        }

        if ($statComparisons === [] && $pos + 2 < $count && $canonicalWords[$pos] === 'with' && $canonicalWords[$pos + 2] === 'might') {
            $filteredObjectMight = ['kind' => 'stat_ref', 'stat' => 'might', 'of' => TargetNodeFactory::forReference(['role' => 'filtered_object']), 'aggregation' => null];
            if (in_array($canonicalWords[$pos + 1], ['less', 'more'], true) && array_slice($canonicalWords, $pos + 3, 1) === ['than']) {
                // "with less/more Might THAN ME" / "...than the chosen
                // unit" - a DYNAMIC comparison to another object's current
                // Might, not a fixed threshold.
                $comparedTo = null;
                $consumed = null;
                if (($canonicalWords[$pos + 4] ?? null) === 'me') {
                    $comparedTo = ['role' => 'self'];
                    $consumed = 5;
                } elseif (($canonicalWords[$pos + 4] ?? null) === 'it') {
                    // "kill a unit WITH LESS MIGHT THAN IT" (Public Execution ven-154-166) -
                    // the same dynamic comparison as "than the chosen unit" just below, with
                    // the pronoun instead of the noun phrase. Left as a dangling
                    // target_binding for the antecedent pass, exactly as that branch does.
                    $comparedTo = ['role' => 'target_binding', 'targetBindingId' => null];
                    $consumed = 5;
                } elseif (array_slice($canonicalWords, $pos + 4, 3) === ['the', 'chosen', 'unit']) {
                    $comparedTo = ['role' => 'target_binding', 'targetBindingId' => null];
                    $consumed = 7;
                } elseif (array_slice($canonicalWords, $pos + 4, 3) === ['that', 'unit', 'had']) {
                    // "You may play a unit WITH LESS MIGHT THAN THAT UNIT HAD" (Transpositionist rad-115-167,
                    // task-218) - the same dangling target_binding as "than it", the antecedent being the unit
                    // an earlier step of the sequence moved off the board. "had" is the past of that object's
                    // Might, which the engine reads as NOTED before its departure (rule 711 would otherwise
                    // give its printed Might in hand) - the reading Death from Below's "if it had 3 [M] or
                    // less" already gets, with no field of its own.
                    $comparedTo = ['role' => 'target_binding', 'targetBindingId' => null];
                    $consumed = 7;
                }
                if ($comparedTo !== null) {
                    $statComparisons[] = [
                        'kind' => 'comparison', 'operator' => $canonicalWords[$pos + 1] === 'less' ? 'less_than' : 'greater_than',
                        'left' => $filteredObjectMight,
                        'right' => ['kind' => 'stat_ref', 'stat' => 'might', 'of' => TargetNodeFactory::forReference($comparedTo), 'aggregation' => null],
                    ];
                    $pos += $consumed;
                }
            } elseif (ctype_digit($canonicalWords[$pos + 1]) && array_slice($canonicalWords, $pos + 3, 2) === ['or', 'less']) {
                $statComparisons[] = [
                    'kind' => 'comparison', 'operator' => 'less_than_or_equal',
                    'left' => $filteredObjectMight,
                    'right' => ['kind' => 'constant', 'amount' => (int) $canonicalWords[$pos + 1]],
                ];
                $pos += 5;
            } elseif (ctype_digit($canonicalWords[$pos + 1]) && array_slice($canonicalWords, $pos + 3, 2) === ['or', 'more']) {
                $statComparisons[] = [
                    'kind' => 'comparison', 'operator' => 'greater_than_or_equal',
                    'left' => $filteredObjectMight,
                    'right' => ['kind' => 'constant', 'amount' => (int) $canonicalWords[$pos + 1]],
                ];
                $pos += 5;
            }
        }

        // "Banish a unit WITH 3 [M] OR LESS OR A GEAR." (Burn Away rad-124-167, task-231, schema
        // 2.193, ADR 0154) - a second TYPE alternative after a constant Might bound. The bound
        // governs the first alternative only (a gear has no Might to bound, rule 143 gives Might to
        // units), so the clause is a disjunction of FILTERS - [unit ∧ might ≤ 3] ∨ [gear] - written
        // in `anyOfFilters`; the outer filter keeps both types and drops the comparison, which
        // now lives in the first alternative. Same shape as Fading Memories just above
        // (`#une-alternative-de-filtres`); a third alternative is not written by the corpus.
        if ($anyOfFilters === null && count($statComparisons) === 1 && count($cardTypeIds) === 1
            && $statComparisons[0]['right']['kind'] === 'constant'
            && ($canonicalWords[$pos] ?? null) === 'or'
        ) {
            $alternativeAt = $pos + 1;
            if (in_array($canonicalWords[$alternativeAt] ?? null, ['a', 'an'], true)) {
                $alternativeAt++;
            }
            $alternative = $canonicalWords[$alternativeAt] ?? null;
            if ($alternative !== null && in_array($alternative, self::OBJECT_TYPE_WORDS, true)
                && !in_array($alternative, $cardTypeIds, true)
            ) {
                $anyOfFilters = [
                    ['cardTypeIds' => $cardTypeIds, 'statComparisons' => $statComparisons],
                    ['cardTypeIds' => [$alternative]],
                ];
                $cardTypeIds[] = $alternative;
                $statComparisons = [];
                $pos = $alternativeAt + 1;
            }
        }

        // "a unit WITH THE NAMED TAG" (The List, unl-138-219, the only
        // corpus card with this shape) - see SelectorFilterNode.hasNamedTag's
        // own $comment (schema 2.108, no rule citation available).
        $hasNamedTag = null;
        if ($pos + 3 < $count && $canonicalWords[$pos] === 'with' && $canonicalWords[$pos + 1] === 'the'
            && $canonicalWords[$pos + 2] === 'named' && $canonicalWords[$pos + 3] === 'tag'
        ) {
            $hasNamedTag = true;
            $pos += 4;
        }

        // The second of the two positions described above ("...you control here with my name").
        if ($sharesNameWithSource === null && $pos !== null && $pos + 2 < $count
            && $canonicalWords[$pos] === 'with'
            && in_array($canonicalWords[$pos + 1], ['my', 'this'], true) && $canonicalWords[$pos + 2] === 'name'
        ) {
            $sharesNameWithSource = true;
            $pos += 3;
        }

        if ($this->keywordLookup !== null && $pos + 1 < $count && $canonicalWords[$pos] === 'with') {
            $keywordWord = $this->normalizeKeywordWord($canonicalWords[$pos + 1]);
            if ($this->keywordLookup->isKnownKeywordId($keywordWord)) {
                $hasKeywordIds[] = $keywordWord;
                $pos += 2;

                // "a friendly gear with [Deploy] HERE" (Jarvan IV, Martial Paragon, rad-091-167) and "... with [Deploy]
                // AT MY BATTLEFIELD" (Overloaded Traveler, rad-072-167) - task-222: the location qualifier FOLLOWS the
                // keyword, so the two branches above that read it (the bare 'here' and "at my battlefield") had
                // already passed, and the phrase stopped one word short, failing the whole existence condition. Same
                // reading as those two branches, rule 359.3.f.1: the source's own location.
                if ($pos < $count && $canonicalWords[$pos] === 'here') {
                    $namedConditions[] = 'is_at_my_battlefield';
                    ++$pos;
                } elseif ($pos + 2 < $count && $canonicalWords[$pos] === 'at' && $canonicalWords[$pos + 1] === 'my'
                    && $canonicalWords[$pos + 2] === 'battlefield zone'
                ) {
                    $namedConditions[] = 'is_at_my_battlefield';
                    $pos += 3;
                }
            }
        }

        // "a friendly unit WITHOUT [Temporary]" (`Shadow's Call`, unl-165-219) - the exact
        // mirror of the branch above, and the reason it had to be written is what its absence
        // produced: `without` is no qualifier this parser knows, so $pos stopped in front of
        // it and the two words fell off the end of the phrase. The artifact then said "any
        // friendly unit", which is WIDER than the card - the unsafe direction - with zero
        // diagnostic and an empty `_unparsedContext`, the trap `docs/CARDAST.md` §2 names.
        // `lacksKeywordIds` is at the schema and had NO producer anywhere in `src/`; it is
        // the has/lacks pairing `lacksTags` and `lacksNamedConditions` already carry, so
        // nothing moves but this parser.
        if ($this->keywordLookup !== null && $pos !== null && $pos + 1 < $count && $canonicalWords[$pos] === 'without') {
            $keywordWord = $this->normalizeKeywordWord($canonicalWords[$pos + 1]);
            if ($this->keywordLookup->isKnownKeywordId($keywordWord)) {
                $lacksKeywordIds[] = $keywordWord;
                $pos += 2;
            }
        }

        // "Spells with [Flow] YOU PLAY FROM YOUR TRASH cost [E]2 less..."
        // (Stargazer, ven-098-166) - a relative clause naming both WHO plays
        // the object and the zone it is played from. Without it the subject
        // parse stopped at "[Flow]", leaving "you play from your trash" where
        // StaticAbilityParser expected the verb, so the whole ability failed.
        // The object is in that zone at the moment it is played, so this is
        // the ordinary TargetNode.zone, not a separate origin concept.
        if ($pos + 4 < $count && $canonicalWords[$pos] === 'you' && $canonicalWords[$pos + 1] === 'play'
            && $canonicalWords[$pos + 2] === 'from' && $canonicalWords[$pos + 3] === 'your'
            && in_array($canonicalWords[$pos + 4], $zoneWords, true)
        ) {
            $controller ??= 'friendly';
            $zone = ['zoneId' => str_replace(' ', '_', $canonicalWords[$pos + 4]), 'owner' => ['role' => 'controller']];
            $pos += 5;
        }

        // "YOUR UNITS THAT ARE [EMPOWERED] have +2 [Might] (including me)."
        // (Aurok General, ven-130-166, the only corpus card with this shape)
        // - a relative clause instead of the usual attributive adjective
        // ("your Empowered units"). Same NamedConditionId either way, so this
        // just consumes the extra "that are"/"that is" wrapper.
        //
        // "(including me)" is consumed by the caller's punctuation handling
        // and carries no meaning of its own: "your units" already includes
        // this card, so the parenthetical only forestalls a misreading.
        if ($pos + 2 < $count && $canonicalWords[$pos] === 'that'
            && in_array($canonicalWords[$pos + 1], ['are', 'is'], true)
            && isset(self::ADJECTIVE_CONDITIONS[$canonicalWords[$pos + 2]])
        ) {
            $namedConditions[] = self::ADJECTIVE_CONDITIONS[$canonicalWords[$pos + 2]];
            $pos += 3;
        }

        // "choose a card FROM AMONG THEM and draw it." (Lightning Rush
        // ven-156-166 + 11 other printings) - the candidate pool is the set
        // established by an earlier step ("Look at the top 3 cards..."), not
        // a whole zone. Every one of those cards silently dropped the phrase
        // before: 'zone' says WHERE to look and 'filter' says WHAT qualifies,
        // and neither can say "only these ones". Left as a dangling
        // target_binding for the usual antecedent pass, like any other
        // plural pronoun.
        $fromAmong = null;
        if ($pos + 2 < $count && $canonicalWords[$pos] === 'from'
            && $canonicalWords[$pos + 1] === 'among'
            && in_array($canonicalWords[$pos + 2], ['them', 'these'], true)
        ) {
            $fromAmong = ['role' => 'target_binding', 'targetBindingId' => null];
            $pos += 3;
        }

        // Placed AFTER the `from among` consumption above, not before it: Baited Hook writes
        // "a unit FROM AMONG THEM that has Might up to 1 more...", so the pool phrase sits
        // between the noun and this clause. Read earlier, $pos was still on "from" and the
        // branch matched nothing at all despite being correct in isolation.
        // "banish a unit THAT HAS MIGHT UP TO 1 MORE THAN THE KILLED UNIT" (Baited Hook
        // ogn-242-298) - a ceiling defined relative to another object plus a margin, which no
        // existing comparison shape could express: the "than me"/"than it" branch below reads
        // a bare stat with no offset, and the constant branches read no object at all.
        //
        // The margin becomes a BinaryValueNode add on the right-hand side - the same node the
        // "for each" scaling uses for multiply - rather than a new field: "1 more than X's
        // Might" IS X's Might plus one, and the schema already has arithmetic for that.
        //
        // "the killed unit" is a back-reference to an object an earlier step killed (Baited
        // Hook's own "Kill a friendly unit" step), left dangling for the antecedent pass like
        // any other. "killed" canonicalises to the Action 'kill', not to a participle -
        // checked at the tokenizer.
        if (($canonicalWords[$pos] ?? null) === 'that' && ($canonicalWords[$pos + 1] ?? null) === 'have'
            && ($canonicalWords[$pos + 2] ?? null) === 'might'
            && ($canonicalWords[$pos + 3] ?? null) === 'up to'
            && ctype_digit($canonicalWords[$pos + 4] ?? '')
            && ($canonicalWords[$pos + 5] ?? null) === 'more'
            && ($canonicalWords[$pos + 6] ?? null) === 'than'
            && array_slice($canonicalWords, $pos + 7, 3) === ['the', 'kill', 'unit']
        ) {
            $statComparisons[] = [
                'kind' => 'comparison',
                'operator' => 'less_than_or_equal',
                'left' => [
                    'kind' => 'stat_ref', 'stat' => 'might',
                    'of' => TargetNodeFactory::forReference(['role' => 'filtered_object']),
                    'aggregation' => null,
                ],
                'right' => [
                    'kind' => 'binary', 'op' => 'add',
                    'left' => [
                        'kind' => 'stat_ref', 'stat' => 'might',
                        // "the KILLED unit" names the object a previous KILL step acted on, and no
                        // other: the sequence resolves this marker to that step's binding
                        // (SequenceEffectParser::resolveKilledUnitReferences). Left to the
                        // generic antecedent pass, it bound to the banished card itself - the
                        // selection this very filter describes (task-158).
                        'of' => TargetNodeFactory::forReference(['role' => 'target_binding', 'targetBindingId' => self::KILLED_UNIT]),
                        'aggregation' => null,
                    ],
                    'right' => ['kind' => 'constant', 'amount' => (int) $canonicalWords[$pos + 4]],
                ],
            ];
            $pos += 10;
        }

        $determiner = in_array($determinerWord, ['each', 'every', 'all', 'other'], true) ? 'each'
            : (in_array($determinerWord, ['target', 'any', 'exactly', 'at_least', 'at_most', 'the'], true) ? $determinerWord
                : ($quantity !== null ? 'up_to' : 'a'));

        // "Choose an EQUIPPED friendly unit" (Strike Down sfd-107-221, task-167) - 'equipped'
        // canonicalizes to the SAME Action token 'attach' as 'attached' (the shared-canonical-token
        // ambiguity InEffectConditionParser names for "If it's equipped"), so the adjective pass
        // writes is_attached. Rule 818.3 makes the two different states of two different objects:
        // a card is Attached (718), the Top-Most card it is attached to is EQUIPPED. Disambiguated
        // here by the head noun's own card type, as that comment asked: a UNIT population is never
        // the attached card in this corpus ("an attached unit" is printed nowhere), so on a filter
        // whose only type is 'unit' the state is is_equipped. A gear population ("an attached
        // Equipment", Grandmaster at Arms) keeps is_attached.
        if ($cardTypeIds === ['unit'] && in_array('is_attached', $namedConditions, true)) {
            $namedConditions = array_map(
                static fn (string $condition): string => $condition === 'is_attached' ? 'is_equipped' : $condition,
                $namedConditions,
            );
        }

        $filter = [
            'cardTypeIds' => $cardTypeIds,
            'tags' => $tags,
            'lacksTags' => $lacksTags,
            'controller' => $controller,
            'namedConditions' => [
                ...$namedConditions,
                ...($tokenNoun ? [self::ADJECTIVE_CONDITIONS['token']] : []),
                ...$historyConditions,
            ],
            'lacksNamedConditions' => $lacksNamedConditions,
            'hasKeywordIds' => $hasKeywordIds,
            'excludes' => $excludesSelf ? ['role' => 'self'] : $excludesRef,
            'statComparisons' => $statComparisons,
            'hasNamedTag' => $hasNamedTag,
        ];
        // Same "only when actually matched" convention as controllerRef
        // below - a domain qualifier appears on 6 corpus cards, so an
        // unconditional empty array here would churn every other target
        // node in the corpus for nothing.
        if ($domainIds !== []) {
            $filter['domainIds'] = $domainIds;
        }
        // Schema 2.184 - two printings of one card (Packed Amphitheater), so the key stays off every other selector.
        if ($superTypeIds !== []) {
            $filter['superTypeIds'] = $superTypeIds;
        }
        // One corpus card states it, so the key stays off the other ~1000 selectors rather
        // than carrying an unconditional empty array - same convention as domainIds above,
        // and the reason the corpus diff of this repair is one line on one artifact.
        if ($lacksKeywordIds !== []) {
            $filter['lacksKeywordIds'] = $lacksKeywordIds;
        }
        // Schema 2.164 - one corpus card (Pack of Wonders), so the key stays off every other selector.
        if ($alternativeKeywordIds !== []) {
            $filter['alternativeKeywordIds'] = $alternativeKeywordIds;
        }
        // Schema 2.163 - one corpus card (Sabotage), so the key stays off every other selector.
        if ($lacksCardTypeIds !== []) {
            $filter['lacksCardTypeIds'] = $lacksCardTypeIds;
        }
        if ($includesAbilities) {
            $filter['includesAbilities'] = true;
        }
        // Three corpus cards, so the key stays off every other selector - same convention as
        // domainIds above.
        if ($sharesNameWithSource !== null) {
            $filter['sharesNameWithSource'] = $sharesNameWithSource;
        }
        // Three corpus cards state ownership; the key stays off the other ~1000 selectors
        // rather than carrying an unconditional null, same convention as the two above.
        if ($ownedBy !== null) {
            $filter['ownedBy'] = $ownedBy;
        }
        // Added only when actually matched ("they control"/"they play",
        // Abandoned Hall unl-205-219) - omitted otherwise rather than
        // carrying an unconditional null, per this project's established
        // convention for optional fields on a heavily-shared node (see the
        // handoff doc's own note on the 541-file alternateCost incident).
        if ($controllerRef !== null) {
            $filter['controllerRef'] = $controllerRef;
        }
        // Same conditional-key convention as controllerRef above: one corpus
        // card sets it (Sandswept Tomb, ven-164-166).
        if ($targetsFilter !== null) {
            $filter['targetsFilter'] = $targetsFilter;
        }
        if ($lacksTargetsFilter !== null) {
            $filter['lacksTargetsFilter'] = $lacksTargetsFilter;
        }
        if ($anyOfFilters !== null) {
            $filter['anyOfFilters'] = $anyOfFilters;
        }

        $target = [
            'bindingId' => null,
            'determiner' => $determiner,
            'quantity' => $quantity,
            'filter' => $filter,
            'zone' => $zone,
            'reference' => $boundReference,
        ];
        if ($fromAmong !== null) {
            $target['fromAmong'] = $fromAmong;
        }

        return [
            'target' => $target,
            // Plus any words spliced OUT of the working list above ("or allies", a leading
            // "each of"), which the caller still has in front of it and must step over.
            'consumed' => $pos + $alliesWords + $eachOfWords + $keywordAfterConnectorWords,
        ];
    }

    /** "Temporary" -> temporary ; "Quick-Draw" -> quick_draw */
    private function normalizeKeywordWord(string $word): string
    {
        return mb_strtolower(str_replace('-', '_', $word));
    }
}
