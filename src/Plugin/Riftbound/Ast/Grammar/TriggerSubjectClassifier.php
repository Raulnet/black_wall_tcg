<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Diagnostics\AstDiscardJournal;

/**
 * Decides the `TriggerNode.subject` of `TriggerSubject` (schema 2.150) from the two
 * places a trigger clause can put the event's object: the clause's own SUBJECT, and
 * whatever words the verb left behind.
 *
 * WHAT THE LEFTOVER ACTUALLY IS. Measured, not assumed: `TriggerClauseParser` was
 * instrumented and the whole corpus regenerated, giving 491 clauses through its general
 * path. What remains after subject+verb are consumed:
 *
 *     178  (nothing)                          "When I attack", "When you conquer"
 *     128  me            + 9  this            the Play Effects of 383.4.a.1
 *      30  here          + 2  variants        the locality of 359.3.f.1
 *      13  to a battlefield                   a move destination
 *      10  a spell, 4 a unit, 2 a gear, ...   a typed object
 *       5  a friendly unit, 3 a mighty unit   a filtered object
 *       1  a card with power cost [R][R] or more   (Yordle Explorer sfd-100-221)
 *
 * NONE OF IT REACHED THE ARTIFACT, WHICH IS WHY NO REPORT SAW IT.
 * `TriggerClauseParser` does put the leftover in `_unparsedContext`, but `AstAssembler`
 * rebuilds the emitted node from four keys (`events`, `logic`, `reference`, `filters`)
 * and the field never survives. `report-unparsed` reads `_unparsedContext` in artifacts,
 * so it read zero over a corpus dropping a restriction on 300-odd triggers. Re-emitting
 * `_unparsedContext` was considered and rejected: it converts a silent loss into a loud
 * one without representing anything, and both regression guards are required to stay
 * silent. The loss is REPRESENTED where it can be and PRICED where it cannot.
 *
 * THE EMPTY LEFTOVER IS NOT THE EMPTY CASE, and getting that wrong is the trap here.
 * When nothing trails the verb, the event's object is usually the clause's own subject -
 * "When another friendly unit dies" names the dying unit as its subject, "When I attack"
 * names the attacker. Rule 383.4.c.2 and 383.4.d.2 draw exactly this line for Conquer and
 * Hold effects: a trigger carried by "Units that were present during the action" is a
 * different thing from one that merely "references the player that performed" it. So an
 * empty leftover reads the SUBJECT, and only a player-role subject ("When you conquer")
 * yields `any` - the battlefield conquered is genuinely unnamed there.
 *
 * ORDER MATTERS, AND ONLY ONE ORDER WORKS. Locality is stripped before the object is
 * read, because "a friendly unit here" is one object and one place, and letting
 * `TargetPhraseParser` swallow the place would either fail the whole phrase or silently
 * widen it - the mistake that parser's own bare-`here` skip already made once, at a
 * measured cost of 77 cards.
 *
 * THE OBJECT IS READ WITH `TargetPhraseParser` AND NOTHING ELSE. Not a second table of
 * noun phrases: `TriggerSubjectParser` learned that lesson already - it kept its own copy
 * of the object-matching logic, the copy fell behind, and real corpus runs resolved fewer
 * subjects than the validation predicted. The parser must consume the leftover ENTIRELY
 * for the result to count as `filtered`; a partial match asserts a restriction narrower
 * than the card's, which is worse than admitting ignorance.
 */
final class TriggerSubjectClassifier
{
    /**
     * "me", "this" and "I'm" as the verb's object: the source itself, 383.4.a.1's two printed
     * shapes plus the passive one `tryParsePassiveMultiVerb` reaches.
     */
    private const SELF_WORDS = ['me', 'this', "i'm", 'i'];

    /**
     * "an activated ability" as the lexer writes it - the NOUN of `ability_activated` itself
     * (rule 377.2: "Card text will refer to activating Activated Abilities with the word use").
     * The event IS the use of an activated ability, so naming it again restricts nothing: the
     * object is `any`, and what the clause adds ("of a gear") is the qualifier peeled before it.
     * Task-171, Prize of Progress (sfd-075-221) - the one card the journal priced as "an object
     * this grammar cannot say".
     */
    private const ACTIVATED_ABILITY_WORDS = ['a', 'activate', 'ability'];

    /**
     * Words that name a place. Only the bare "here" is REPRESENTED (359.3.f.1); the rest are
     * recognised solely so a place is reported as an unrecorded LOCATION rather than being
     * read as part of the object phrase - "When I move TO A BATTLEFIELD" restricts where, not
     * what, and a filter built from those words would restrict the wrong thing.
     */
    private const PLACE_WORDS = ['here', 'battlefield zone', 'location', 'the play area'];

    /**
     * The place phrases this grammar READS, canonical token by canonical token, longest first.
     *
     * EVERY ENTRY IS A MEASURED LEFTOVER, NEVER A GUESS. The corpus was regenerated with the
     * discard site keyed by phrase, giving 46 distinct leftovers over 94 cards; these are the
     * six that name a Location and nothing else. The canonical forms are the tokenizer's own
     * and could not have been written from the printed text: "a battlefield" lexes as the TWO
     * tokens `a` + `battlefield zone`, "face down" as `facedown zone`, "the board" as
     * `the play area` - docs/CARDAST.md §2's first rule, paid for again here.
     *
     * ORDER IS SIGNIFICANT AND THE LONGEST MUST COME FIRST: "to a battlefield other than mine"
     * ends with "to a battlefield", so testing the short form first would answer `battlefield`
     * to a card that says the opposite (Volibear, Imposing ogn-158-298 draws on a move to a
     * battlefield that is NOT its own).
     *
     * WHAT IS NOT HERE IS AS MEASURED AS WHAT IS. `the play area` (Treasure Trove) and `to a
     * player's` (Ripper's Bay) each name a place this vocabulary cannot say (`a battlefield you control`, Nine-Tailed Fox ×3, is read since schema
     * 2.165 as `controlled_battlefield`), so they stay
     * `unrecorded` and stay journaled - §2's "consuming without representing is worse than
     * leaving it visible" is the whole reason this table is short.
     *
     * @var list<array{0: list<string>, 1: string, 2: string|null}> phrase, location, direction
     */
    private const PLACE_PHRASES = [
        [['to', 'a', 'battlefield zone', 'other', 'than', 'mine'],
            TriggerSubject::LOCATION_OTHER_BATTLEFIELD, TriggerSubject::DIRECTION_TO],
        // "attacks a battlefield you control" (Nine-Tailed Fox ×3) - the attacked Battlefield is the
        // event's place (466.2.c.1: the Attacker applied Contested there), no preposition in front.
        [['a', 'battlefield zone', 'you', 'control'], TriggerSubject::LOCATION_CONTROLLED_BATTLEFIELD, null],
        [['to', 'a', 'battlefield zone'], TriggerSubject::LOCATION_BATTLEFIELD, TriggerSubject::DIRECTION_TO],
        [['from', 'a', 'battlefield zone'], TriggerSubject::LOCATION_BATTLEFIELD, TriggerSubject::DIRECTION_FROM],
        [['at', 'a', 'battlefield zone'], TriggerSubject::LOCATION_BATTLEFIELD, null],
        [['from', 'my', 'location'], TriggerSubject::LOCATION_HERE, TriggerSubject::DIRECTION_FROM],
        [['from', 'here'], TriggerSubject::LOCATION_HERE, TriggerSubject::DIRECTION_FROM],
        // "When I move from a location" (Lillia, Fae Fawn unl-082-219, task-181): 197 makes a Base
        // and a Battlefield both Locations, so the phrase restricts nothing a Move does not already
        // say - every Move leaves one (421.1). `any` with `from` is that statement, and it keeps the
        // direction so the effect's "there" (`event_param: from`) still has an origin to read.
        [['from', 'a', 'location'], TriggerSubject::LOCATION_ANY, TriggerSubject::DIRECTION_FROM],
        // "When a unit here is returned TO A PLAYER'S HAND" (Ripper's Bay unl-214-219, task-187): a
        // returned card always goes to its owner's hand (108.7 / 127.1), so the phrase restricts
        // nothing `returned` does not already say - `any`, the stance of "from a location" above.
        [['to', 'a', "player's"], TriggerSubject::LOCATION_ANY, null],
    ];

    /**
     * The CIRCUMSTANCES a trigger clause restricts, canonical token by canonical token —
     * `TriggerSubjectNode.restrictions` (schema 2.156), stripped from the END of the span and
     * repeatedly, because a clause carries more than one ("When you play me FROM FACE DOWN ON
     * YOUR TURN", Rebel Rouser unl-141-219).
     *
     * EVERY ENTRY IS A MEASURED LEFTOVER, exactly like `PLACE_PHRASES`, and the canonical forms
     * are the tokenizer's own: "face down" lexes as `facedown zone`, "an attack" as `a attack`,
     * "[Mighty] units" as `mighty unit`, "an activated ability" as `a activate ability`.
     *
     * WHY THEY ARE NOT `object` AND NOT `location`. A circumstance is neither WHAT the event
     * happened to nor WHERE: "in combat" (Draven, Audacious sfd-148-221) says nothing about the
     * dying unit and names no place. Widening `object` to hold them would make two questions one
     * field - and adding an `unrecorded` per family would be the thing this change replaces.
     *
     * WHAT REMAINS JOURNALED AFTER THIS TABLE IS 13 CARDS, MEASURED, and it decomposes into three
     * things this grammar deliberately does not do:
     *
     *      7  a place outside the vocabulary   "a battlefield you control" (3), "from a
     *                                          location" (2), "the board", "to a player's"
     *      5  a condition on the SOURCE        "while I'm at a battlefield" (4),
     *                                          "while your units have all 4 tags"
     *      1  an object this grammar could not say "an activated ability of a gear" -
     *                                          read since task-171 (ACTIVATED_ABILITY_WORDS)
     *
     * IT WAS 38 UNTIL SCHEMA 2.159, and the two families that left are the two this class named
     * as out of its reach:
     *
     *   - the COMPOUND clause (20 cards, 8 phrasings) - "a split and not a subject", and the
     *     split is where it belongs, in `TriggerClauseParser::splitAlternatives()`. What that
     *     paragraph got wrong was the DESTINATION: 383.3.a.3 quotes Ornn as ONE ability whose
     *     Condition holds two clauses, so the answer is `TriggerNode.alternatives` and not two
     *     `TriggerNode`s - which would have moved the RANK of every later ability of the card;
     *   - the event PARTICIPANT (5 cards) - "an Equipment TO ME", now the seventh kind of this
     *     very table, `participant`. See `participantRestriction()` and rule 435.1.a.1.
     *
     * @var list<array{0: list<string>, 1: array<string, mixed>}> phrase, restriction node
     */
    private const RESTRICTION_PHRASES = [
        // C - whose turn it is. 304 makes the Turn Player a fact the board carries.
        [['on', 'a', "opponent's", 'turn'], ['kind' => 'turn_owner', 'player' => 'opponent']],
        [['on', 'your', 'turn'], ['kind' => 'turn_owner', 'player' => 'self']],
        // C - an open window. 308.1 (Showdown) and 466 (Combat) are two different ones.
        [['during', 'a', 'showdown'], ['kind' => 'window', 'window' => 'showdown']],
        [['in', 'combat'], ['kind' => 'window', 'window' => 'combat']],
        // D - where the played card came from. 420.1.a's origin, read on the EVENT.
        [['from', 'anywhere', 'other', 'than', 'your', 'hand'], ['kind' => 'origin', 'origin' => 'not_hand']],
        [['from', 'facedown zone'], ['kind' => 'origin', 'origin' => 'facedown']],
        [['from', 'hidden'], ['kind' => 'origin', 'origin' => 'hidden']],
        // E - how the unit was designated. 466.2.c's Attacker/Defender, counted.
        [['one', 'on', 'one'], ['kind' => 'designation', 'designation' => 'one_on_one']],
        [['alone'], ['kind' => 'designation', 'designation' => 'alone']],
        // F - a parameter of the event itself: what caused it, what it was done with, what state
        // the place was in. Each is a reading the event's own payload would have to carry.
        [['after', 'a', 'attack'], ['kind' => 'event_qualifier', 'qualifier' => 'after_attack']],
        [['with', 'a', 'spell'], ['kind' => 'event_qualifier', 'qualifier' => 'with_spell']],
        [['of', 'a', 'gear'], ['kind' => 'event_qualifier', 'qualifier' => 'of_gear']],
        [['with', 'one', 'or', 'more', 'mighty', 'unit'],
            ['kind' => 'event_qualifier', 'qualifier' => 'with_mighty_units']],
        [['a', 'open', 'battlefield zone'], ['kind' => 'event_qualifier', 'qualifier' => 'open_battlefield']],
        // 170.11.b - "a battlefield THAT WAS UNCONTROLLED" (Yone, Blademaster rad-181-167, task-214): the state of the
        // place BEFORE the conquer, which control changes (348.2.a) - only the event can carry it.
        [['a', 'battlefield zone', 'that', 'was', 'uncontrolled'],
            ['kind' => 'event_qualifier', 'qualifier' => 'was_uncontrolled']],
        // B - an ordinal, in the one shape that trails the whole clause.
        [['for', 'the', 'first', 'time', 'each', 'turn'], ['kind' => 'ordinal', 'n' => 1, 'scope' => 'turn']],
    ];

    /**
     * The two ways the corpus writes "per turn" after an ordinal that sits INSIDE the noun
     * phrase - "your SECOND card IN A TURN" (Draven, Bloodthirsty ogn-027-298), "your FIRST card
     * EACH TURN" (Astral Heron ven-044-166). The scope trails, the number does not, so the two
     * halves are read separately and only together do they make an `ordinal`.
     *
     * PUBLIC for the reason `ORDINAL_WORDS` is: an alternative that PREFIXES its ordinal
     * ("the first time you play a non-token gear EACH TURN") still trails its scope, and the
     * clause parser strips it with this same table rather than a second one.
     *
     * @var list<list<string>>
     */
    public const ORDINAL_SCOPES = [['each', 'turn'], ['in', 'a', 'turn']];

    /**
     * The ordinals the corpus prints, canonical.
     *
     * PUBLIC because `TriggerClauseParser` reads the SAME three words at the head of an
     * alternative ("me or THE FIRST TIME you play a non-token gear each turn", Jayce
     * ven-068-166): a second copy is the mistake `TriggerSubjectParser` already made against
     * `TargetPhraseParser` once, and it fell behind.
     *
     * @var array<string, int>
     */
    public const ORDINAL_WORDS = ['first' => 1, 'second' => 2, 'third' => 3];

    public function __construct(
        private readonly TargetPhraseParser $targetParser,
        private readonly ?AstDiscardJournal $journal = null,
    ) {
    }

    /**
     * The subject this span states, journaling whatever it could not read.
     *
     * @param array{kind: string, value: array<string, mixed>, consumed: int} $subject as
     *        `TriggerSubjectParser` returns it - the clause's grammatical subject
     * @param list<string> $leftoverCanonical the clause's words after subject+verb, canonical
     * @param list<string> $leftoverRaw       the same span's surface words, for the journal sample
     * @param list<array<string, mixed>> $extraRestrictions circumstances the CALLER read - today
     *        the ordinal an alternative prefixes ("THE FIRST TIME you play a non-token gear each
     *        turn"), whose number sits before the subject and which this class therefore cannot
     *        see (schema 2.159)
     * @return array{object: string, filter: array<string, mixed>|null, location: string, direction: string|null}
     */
    public function classify(
        array $subject,
        array $leftoverCanonical,
        array $leftoverRaw,
        array $extraRestrictions = [],
    ): array {
        [$node, $lost] = $this->read($subject, $leftoverCanonical, $leftoverRaw, $extraRestrictions);

        if ($lost) {
            $this->journalDiscard($leftoverRaw);
        }

        return $node;
    }

    /**
     * <a id="strict"></a>
     * **The same reading, and `null` rather than an avowal** - schema 2.159.
     *
     * `TriggerClauseParser` asks this question SPECULATIVELY, twice per compound clause: once of
     * the whole leftover ("does this span already read as one subject?" - if it does, nothing is
     * split, which is what bounds this change to the cards that were already journaled), and once
     * of each candidate alternative ("does this half read on its own?"). A speculative call must
     * not journal: pricing a loss that never happened is exactly the false tariff
     * `AstDiscardJournal` exists not to produce (docs/CARDAST.md §3).
     *
     * It is the same `read()` and not a second reader, for the reason `readObject()` is shared
     * between the two locality paths: two answers to "does this phrase name a subject" would be
     * two things to hold in agreement.
     *
     * @param array{kind: string, value: array<string, mixed>, consumed: int} $subject
     * @param list<string> $leftoverCanonical
     * @param list<string> $leftoverRaw
     * @param list<array<string, mixed>> $extraRestrictions
     * @return array{object: string, filter: array<string, mixed>|null, location: string, direction: string|null}|null
     */
    public function classifyStrict(
        array $subject,
        array $leftoverCanonical,
        array $leftoverRaw,
        array $extraRestrictions = [],
    ): ?array {
        [$node, $lost] = $this->read($subject, $leftoverCanonical, $leftoverRaw, $extraRestrictions);

        return $lost ? null : $node;
    }

    /**
     * @param array{kind: string, value: array<string, mixed>, consumed: int} $subject
     * @param list<string> $leftoverCanonical
     * @param list<string> $leftoverRaw
     * @param list<array<string, mixed>> $extraRestrictions
     * @return array{0: array{object: string, filter: array<string, mixed>|null, location: string, direction: string|null}, 1: bool}
     *         the subject, and whether anything of the span was consumed without being represented
     */
    private function read(
        array $subject,
        array $leftoverCanonical,
        array $leftoverRaw,
        array $extraRestrictions,
    ): array {
        // THE CIRCUMSTANCES COME OFF FIRST, and the order is not free: "a friendly unit here with
        // a spell FOR THE FIRST TIME EACH TURN" (The Dreaming Tree ogn-292-298) is an ordinal, a
        // qualifier, a place and an object stacked in that order, and reading the place before the
        // circumstances would leave "with a spell for the first time each turn" in front of it.
        // Peeling from the OUTSIDE IN is what lets one clause carry four answers.
        [$leftoverCanonical, $restrictions] = $this->stripRestrictions($leftoverCanonical);
        $restrictions = [...$extraRestrictions, ...$restrictions];

        // 435.1.a.1 - "<OBJECT> TO ME": the event reached ME, and what it reached me WITH is a
        // participant of it, not the thing it happened to. See `participantRestriction()`.
        $participant = $this->participantRestriction($leftoverCanonical);
        if ($participant !== null) {
            return [TriggerSubject::self(TriggerSubject::LOCATION_ANY, null, [...$restrictions, $participant]), false];
        }

        // A NAMED PLACE IS ONLY PEELED OFF IF WHAT REMAINS STILL READS AS AN OBJECT, and the
        // corpus taught this the expensive way: `Pyke, Returned` (unl-145-219) says "When an
        // enemy unit dies WHILE I'M AT A BATTLEFIELD", where "at a battlefield" is a condition
        // on the SOURCE (383.2.a.1) and not the place the death happened. Peeled unconditionally,
        // it left "while i'm", which reads as no object at all - so the card lost a subject it
        // already had ("an enemy unit") AND gained a place it never stated. Four artifacts moved
        // that way before this guard, in the direction docs/CARDAST.md §2 calls the worst one:
        // confident and wrong, with the compteur going the right way.
        $named = $this->namedPlace($leftoverCanonical);
        if ($named !== null) {
            $read = $this->readObject($named[0], $named[1], $named[2], $subject, $leftoverRaw, $restrictions);
            if ($read !== null) {
                return [$read, false];
            }
        }

        [$words, $location, $direction] = $this->stripLocality($leftoverCanonical);

        $lost = false;
        if ($this->namesAPlace($words)) {
            // A place this pass cannot read survives inside the span. Say so, and fall back
            // to the subject for the OBJECT rather than lose both halves at once.
            $lost = true;
            $location = TriggerSubject::LOCATION_UNRECORDED;
            $direction = null;
            $words = [];
        }

        $read = $this->readObject($words, $location, $direction, $subject, $leftoverRaw, $restrictions);
        if ($read !== null) {
            return [$read, $lost];
        }

        // STILL PRICED, and this is the half of the change that must not be lost: a circumstance
        // read does not make the OBJECT read - docs/CARDAST.md §2's "consuming without
        // representing is worse than leaving it visible", applied to half a clause. (Prize of
        // Progress, its first occupant, left with task-171: see ACTIVATED_ABILITY_WORDS.)
        return [TriggerSubject::unrecorded($location, $direction, $restrictions), true];
    }

    /**
     * <a id="participant"></a>
     * **435.1.a.1 - "When you attach an Equipment TO ME"**: the trailing "to me" is not a place
     * and not the object, it names the source as the card the event REACHED.
     *
     * ```
     * 435.1.a.1. One card will be designated as the one being Attached ... The other will become
     *            the Top-Most Card.
     * ```
     *
     * An Attach touches TWO cards, and the printed clause names them both: the Equipment is what
     * moved, "me" is what it was attached to. `object: filtered` on the Equipment would lose the
     * "to me" entirely - the card would fire on any Equipment attached anywhere - so the object is
     * the source (`self`) and the Equipment becomes a CIRCUMSTANCE, the seventh kind of
     * `TriggerSubjectNode.restrictions` (schema 2.159).
     *
     * Two cards, measured: `Aphelios, Exalted` (sfd-049-221) and `Jax, Unrelenting` (sfd-119-221)
     * with their reprints, the only listeners of `attach` in the corpus.
     *
     * The head goes through `TargetPhraseParser` and must be consumed ENTIRELY, the rule
     * `readObject()` states: a partial match would assert a narrower participant than the card's.
     *
     * @param list<string> $words
     * @return array<string, mixed>|null a TriggerRestrictionNode of kind `participant`
     */
    private function participantRestriction(array $words): ?array
    {
        $at = count($words) - 2;
        if ($at < 1 || !in_array(array_slice($words, $at), [['to', 'me'], ['to', 'this']], true)) {
            return null;
        }

        $head = array_slice($words, 0, $at);
        $match = $this->targetParser->parse($head);
        if ($match === null || $match['consumed'] !== count($head)) {
            return null;
        }

        return ['kind' => 'participant', 'filter' => $match['target']];
    }

    /**
     * "When you play a card WITH POWER COST [R][R] OR MORE" (Yordle Explorer sfd-100-221)
     * and "When you play a spell THAT COSTS [E]5 OR MORE" (ogs-021-024 and its reprint) -
     * a threshold on what the event's object cost, which `TargetPhraseParser` does not read
     * and which is the whole difference between those cards and "when you play a card".
     *
     * Deliberately narrow, and built the same way `tryParseExpensiveCardOrAbilityTrigger`
     * already builds its own threshold: a `statComparisons` entry on the object's filter,
     * `energy_cost` or `power_cost` per rule 445's two resources. The HEAD of the phrase
     * ("a spell", "a card") still goes through `TargetPhraseParser` rather than being
     * assembled here, so the emitted TargetNode cannot drift from every other one.
     *
     * The amount is read from the SURFACE symbol, never from the canonical form: the lexer
     * canonicalizes `:rb_energy_5:` to the bare word "energy" and `:rb_rune_rainbow:` to
     * "rune_any", so the canonical stream has lost the number by the time it arrives here.
     * A symbol carrying digits states its own amount; rainbow runes carry none and are
     * COUNTED instead, which is what the printed cost means - two rainbow pips are a cost
     * of two, of any domain.
     *
     * @param list<string> $canon
     * @param list<string> $raw
     * @return array<string, mixed>|null a TargetNode-shaped array
     */
    private function costRestrictedObject(array $canon, array $raw): ?array
    {
        $count = count($canon);
        if ($count < 6 || $canon[$count - 2] !== 'or' || $canon[$count - 1] !== 'more') {
            return null;
        }

        if (array_slice($canon, 2, 2) === ['that', 'costs']) {
            $stat = 'energy_cost';
            $symbolsFrom = 4;
        } elseif (array_slice($canon, 2, 3) === ['with', 'power', 'cost']) {
            $stat = 'power_cost';
            $symbolsFrom = 5;
        } elseif (array_slice($canon, 2, 3) === ['with', 'energy', 'cost']) {
            // "When you play a card WITH ENERGY COST [7] OR MORE" (Meticulous Restorationist
            // rad-120-167) - the Energy sibling of the Power form just above.
            $stat = 'energy_cost';
            $symbolsFrom = 5;
        } else {
            return null;
        }

        $symbols = array_slice($raw, $symbolsFrom, $count - 2 - $symbolsFrom);
        if ($symbols === []) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $symbols[0]) ?? '';
        $amount = $digits !== '' ? (int) $digits : count($symbols);

        $head = $this->targetParser->parse(array_slice($canon, 0, 2));
        if ($head === null || $head['consumed'] !== 2 || !is_array($head['target']['filter'] ?? null)) {
            return null;
        }

        $target = $head['target'];
        $target['filter']['statComparisons'][] = [
            'kind' => 'comparison',
            'operator' => 'greater_than_or_equal',
            'left' => [
                'kind' => 'stat_ref', 'stat' => $stat,
                'of' => TargetNodeFactory::forReference(['role' => 'filtered_object']),
                'aggregation' => null,
            ],
            'right' => ['kind' => 'constant', 'amount' => $amount],
        ];

        return $target;
    }

    /**
     * "When you play a unit WITH MIGHT GREATER THAN EACH OTHER UNIT ON THE BOARD" (Titanic Shrine
     * rad-089-167) - a stat of the event's object compared with a POPULATION rather than with a
     * printed number: greater than each other unit is greater than the highest among them (rule
     * 710, the current Might). Written as the same `statComparisons` entry the cost threshold above
     * writes, its right side a `stat_ref` with `aggregation: highest` over every other unit - the
     * shape Sky Splitter's "the highest Might among units you control" already gives an amount.
     * "other" is the event's object itself (`excludes: filtered_object`); "on the board" is the
     * population's default place and adds nothing to the node.
     *
     * @param list<string> $canon
     * @return array<string, mixed>|null a TargetNode-shaped array
     */
    private function statAgainstOthersObject(array $canon): ?array
    {
        $with = array_search('with', $canon, true);
        $operators = ['greater than' => 'greater_than', 'less than' => 'less_than'];
        if (!is_int($with) || $with < 1 || ($canon[$with + 1] ?? null) !== 'might'
            || !isset($operators[$canon[$with + 2] ?? ''])
            || array_slice($canon, $with + 3, 2) !== ['each', 'other']
        ) {
            return null;
        }

        $population = array_slice($canon, $with + 5);
        if (array_slice($population, -3) === ['on', 'the', 'play area']) {
            $population = array_slice($population, 0, -3);
        }

        $head = $this->targetParser->parse(array_slice($canon, 0, $with));
        $others = $this->targetParser->parse(['each', ...$population]);
        if ($head === null || $head['consumed'] !== $with || !is_array($head['target']['filter'] ?? null)
            || $others === null || $others['consumed'] !== count($population) + 1
            || !is_array($others['target']['filter'] ?? null)
        ) {
            return null;
        }

        $of = $others['target'];
        $of['filter']['excludes'] = ['role' => 'filtered_object'];
        $target = $head['target'];
        $target['filter']['statComparisons'][] = [
            'kind' => 'comparison',
            'operator' => $operators[$canon[$with + 2]],
            'left' => [
                'kind' => 'stat_ref', 'stat' => 'might',
                'of' => TargetNodeFactory::forReference(['role' => 'filtered_object']),
                'aggregation' => null,
            ],
            'right' => ['kind' => 'stat_ref', 'stat' => 'might', 'of' => $of, 'aggregation' => 'highest'],
        ];

        return $target;
    }

    /**
     * The clause subject as the event's object - the reading 383.4.c.2/383.4.d.2 describe.
     * A player role is the one subject that is NOT the object: "When you conquer" says who
     * conquered, never which battlefield.
     *
     * @param array{kind: string, value: array<string, mixed>, consumed: int} $subject
     * @param list<array<string, mixed>> $restrictions
     * @return array{object: string, filter: array<string, mixed>|null, location: string, direction: string|null}
     */
    private function fromClauseSubject(
        array $subject,
        string $location,
        ?string $direction,
        array $restrictions = [],
    ): array {
        // Delegated rather than re-implemented: the replacement-ability family asks the very
        // same question of its own `reference`, and a second copy of this rule is precisely
        // the mistake TriggerSubjectParser made against TargetPhraseParser once already.
        return TriggerSubject::fromReference($subject['value'], $location, $direction, $restrictions);
    }

    /**
     * Peels the PLACE off the span, leaving the words that name the object.
     *
     * The bare "here" keeps the two positions it always had (leading and trailing); the named
     * places of `PLACE_PHRASES` are read at the END only, which is where every measured
     * occurrence sits - "When you [Stun] an enemy unit AT A BATTLEFIELD", "When I move TO A
     * BATTLEFIELD". Reading them anywhere would let a place inside an object phrase be torn out
     * of it, which is the widening `TargetPhraseParser`'s bare-`here` skip already paid 77 cards
     * for once.
     *
     * @param list<string> $words
     * @return array{0: list<string>, 1: string, 2: string|null}
     */
    private function stripLocality(array $words): array
    {
        if ($words !== [] && $words[count($words) - 1] === 'here') {
            array_pop($words);

            return [$words, TriggerSubject::LOCATION_HERE, null];
        }

        if (($words[0] ?? null) === 'here') {
            array_shift($words);

            return [$words, TriggerSubject::LOCATION_HERE, null];
        }

        return [$words, TriggerSubject::LOCATION_ANY, null];
    }

    /**
     * The place phrase `PLACE_PHRASES` recognises at the END of the span, with the words left
     * in front of it - or `null` when the span names none of them.
     *
     * @param list<string> $words
     * @return array{0: list<string>, 1: string, 2: string|null}|null
     */
    private function namedPlace(array $words): ?array
    {
        foreach (self::PLACE_PHRASES as [$phrase, $location, $direction]) {
            $at = count($words) - count($phrase);
            if ($at >= 0 && array_slice($words, $at) === $phrase) {
                return [array_slice($words, 0, $at), $location, $direction];
            }
        }

        return null;
    }

    /**
     * The OBJECT half, or `null` when these words name none this grammar can read.
     *
     * Shared by the named-place path and the bare-`here` one so that a place cannot change what
     * counts as a readable object - `#jamais-deux-listes` applied to a predicate: two copies of
     * "does this phrase name an object" would be two answers to hold in agreement, and the whole
     * point of the guard above is that they agree.
     *
     * @param list<string> $words
     * @param array{kind: string, value: array<string, mixed>, consumed: int} $subject
     * @param list<string> $raw
     * @param list<array<string, mixed>> $restrictions
     * @return array{object: string, filter: array<string, mixed>|null, location: string, direction: string|null}|null
     */
    private function readObject(
        array $words,
        string $location,
        ?string $direction,
        array $subject,
        array $raw,
        array $restrictions = [],
    ): ?array {
        if ($words === []) {
            return $this->fromClauseSubject($subject, $location, $direction, $restrictions);
        }

        if (count($words) === 1 && in_array($words[0], self::SELF_WORDS, true)) {
            return TriggerSubject::self($location, $direction, $restrictions);
        }

        if ($words === self::ACTIVATED_ABILITY_WORDS) {
            return TriggerSubject::any($location, $direction, $restrictions);
        }

        $match = $this->targetParser->parse($words);
        if ($match !== null && $match['consumed'] === count($words)) {
            return TriggerSubject::filtered($match['target'], $location, $direction, $restrictions);
        }

        $costRestricted = $this->costRestrictedObject($words, $raw) ?? $this->statAgainstOthersObject($words);

        return $costRestricted !== null
            ? TriggerSubject::filtered($costRestricted, $location, $direction, $restrictions)
            : null;
    }

    /**
     * Peels every CIRCUMSTANCE off the end of the span, outermost first, until none matches.
     *
     * The loop is what lets a clause carry several, and the ordinal is read in two pieces because
     * the corpus writes it in two: the scope trails the whole clause ("...each turn") while the
     * number sits inside the noun phrase ("your SECOND card"). Reading only the trailer would
     * record "once per turn" for a card that says "the second one"; reading only the number would
     * record an ordinal with no period.
     *
     * @param list<string> $words
     * @return array{0: list<string>, 1: list<array<string, mixed>>}
     */
    private function stripRestrictions(array $words): array
    {
        $restrictions = [];

        for ($again = true; $again;) {
            $again = false;
            foreach (self::RESTRICTION_PHRASES as [$phrase, $restriction]) {
                $at = count($words) - count($phrase);
                if ($at >= 0 && array_slice($words, $at) === $phrase) {
                    $words = array_slice($words, 0, $at);
                    $restrictions[] = $restriction;
                    $again = true;
                    break;
                }
            }
        }

        foreach (self::ORDINAL_SCOPES as $scope) {
            $at = count($words) - count($scope);
            if ($at < 1 || array_slice($words, $at) !== $scope) {
                continue;
            }

            $head = array_slice($words, 0, $at);
            $n = self::ORDINAL_WORDS[$head[1] ?? ''] ?? null;
            if ($n === null) {
                // The scope is there and the number is not where this grammar reads it - a
                // compound clause ("me or THE FIRST TIME you play a non-token gear each turn",
                // Zaun Reclaimer ven-068-166). Recording the scope alone would say "once per
                // turn" of a card that says something else, so the whole span stays unread.
                break;
            }

            array_splice($head, 1, 1);
            $words = $head;
            $restrictions[] = ['kind' => 'ordinal', 'n' => $n, 'scope' => 'turn'];
            break;
        }

        return [$words, $restrictions];
    }

    /** @param list<string> $words */
    private function namesAPlace(array $words): bool
    {
        foreach ($words as $word) {
            if (in_array($word, self::PLACE_WORDS, true)) {
                return true;
            }
        }

        return false;
    }

    /** @param list<string> $raw */
    private function journalDiscard(array $raw): void
    {
        $this->journal?->record(
            'TriggerClauseParser::subjectRestriction',
            'the trigger clause restricts which occurrence of the event counts, and the'
            .' restriction is not represented - the trigger reads as firing on every occurrence',
            implode(' ', $raw),
        );
    }
}
