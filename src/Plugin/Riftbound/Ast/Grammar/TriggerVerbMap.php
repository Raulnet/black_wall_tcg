<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

/**
 * Maps a trigger clause's verb (already in CANONICAL form, i.e. the Lexer's
 * resolved form - "plays"/"played"/"playing" all arrive here as "play") to one
 * or more event ids.
 *
 * The authority for that vocabulary is `Resources/Schema/CardAst.schema.json`,
 * `$defs.EventId` - the enum every generated artifact is validated against.
 * `Resources/Knowledge/EventDictionary.json` describes those same 48 ids in
 * prose (rule anchor, aliases, trigger parameters) and is kept identical to the
 * enum, in the same order, so the two read side by side. It drifted badly once:
 * a refactor overwrote its contents with EffectDictionary's, leaving 33 of the
 * 39 event ids the corpus actually emits with no entry at all, and nothing
 * caught it because the schema enum kept working. Restored and realigned
 * 2026-08-02 - if the two ever disagree again, the schema wins and the
 * dictionary is the thing to fix.
 *
 * Deliberately independent of LexicalTokenType:
 * some verbs the Lexer tags as ACTION (e.g. "move", "kill") are trigger events
 * here, and vice versa - this table is the single place that resolves that
 * polysemy for trigger-clause parsing specifically.
 *
 * Two entries are NOT canonicalized by Lexicon at all and are matched on raw
 * lowercased surface form instead, noted inline below.
 *
 * Built and validated against all 401 Triggered-shape ContentAbility groups in
 * the 952-card corpus (97.2% - 378/389 non-duplicate groups - resolve with this
 * table; see TriggerClauseParser's docblock for the documented remainder).
 */
final class TriggerVerbMap
{
    /** @var array<string, list<string>> multi-word phrases, checked before single words */
    private const PHRASES = [
        'win a combat' => ['combat_won'], 'wins a combat' => ['combat_won'], 'won a combat' => ['combat_won'],
        'lose a combat' => ['combat_lost'], 'loses a combat' => ['combat_lost'], 'lost a combat' => ['combat_lost'],
        'lose a buff' => ['buff_spent'], 'loses a buff' => ['buff_spent'], 'lost a buff' => ['buff_spent'],
        // ^ "spend/spends/spent a buff" in card text - Lexicon canonicalizes
        // spend->lose (see Lexicon.json ACTION "lose" aliases), so the phrase
        // must be matched in that canonical form, not the card's literal wording.
        'become mighty' => ['became_mighty'],
        // ^ "becomes/became Mighty" (Fiora, Worthy sfd-180-221/sfd-180a-221;
        // Grand Duelist sfd-205-221/sfd-251-221) - rule 709's own formal
        // definition of the transition. "become(s)" canonicalizes to
        // 'become' (a MODIFIER-type token, the same layer-identifying verb
        // family as give/have/lose); "Mighty" carries no canonical form of
        // its own here (bare WORD, matched lowercased).
        'become ready' => ['unit_readied'],
        // ^ "When I become ready, ..." (Fretful Feline ven-071-166, Jayce
        // Hammer in Hand ven-088-166/ven-088a-166) - the SAME 'unit_readied'
        // event the single verb "ready" already maps to (rule 420's Ready
        // action), just written as a become-a-state transition rather than
        // as the action done TO the unit. Needed as a phrase because
        // "become" is its own MODIFIER token, so the bare-verb table below
        // never sees "ready" at the subject-adjacent position.
        'become exhaust' => ['unit_exhausted'],
        // ^ "When I become exhausted, ..." (Riven, Broken Blade rad-043-167/rad-043a-167, Resplendent
        // Rostrum rad-046-167, task-211) - rule 415.2 makes "Exhausted" a state other effects reference,
        // and 415.3.a writes that most Exhaust actions are COSTS (an activated ability's, a Standard
        // Move's): the transition is the event, whatever exhausted the object. "exhausted" canonicalizes
        // to the Action 'exhaust' (verified at the tokenizer), hence the phrase in that form - the exact
        // sibling of 'become ready' above. Schema 2.180 adds the 'unit_exhausted' EventId.
        'is exhaust' => ['unit_exhausted'],
        // ^ "When another friendly unit IS exhausted, ..." (Riven, Deserter rad-114a-167) - the same
        // transition in the passive voice, printed on the alternate art of a card whose other printing
        // (rad-114-167) says "becomes exhausted": one card, one event.
        'leave the play area' => ['left_board'],
        // ^ "When this LEAVES THE BOARD" (Treasure Trove ogn-186-298, the only corpus listener).
        // "the board" canonicalizes to "the play area"; read as the single verb 'leave' below,
        // the two words stayed in the leftover and the subject came out `unrecorded` although
        // "this" names the source. The object of "leave" is the Board itself (rule 319.6), never
        // a restriction on what left.
        'become empowered' => ['became_empowered'],
        // 479.4 (task-223) - "When you REDUCE THE MIGHT OF an enemy unit here by 1 or more" (Ahri, Confident): the
        // four-word phrase is the event, its object follows "of".
        'reduce the might of' => ['might_reduced'],
        // ^ "When I become [Empowered], ..." - 13 Vendetta cards. Rule
        // 442.2.a states outright that this transition IS a referenceable
        // event ("When a Game Object becomes Empowered as a result of the
        // Empower game action, that is an event that can similarly be
        // referenced by game effects and abilities"), so it belongs here as
        // the exact sibling of 'become mighty' above rather than being read
        // as a state check. "Empowered" has no Lexicon entry and stays a
        // bare WORD token (verified against real tokenizer output).
    ];

    /** @var array<string, list<string>> */
    private const SINGLE_VERBS = [
        'play' => ['card_played'],
        'attack' => ['gains_attacker_designation'],
        'defend' => ['gains_defender_designation'],
        'conquer' => ['conquered'],
        'hold' => ['held'],
        'win' => ['combat_won'],
        'leave' => ['left_board'],
        'recall' => ['recalled'],
        // "a unit here IS RETURNED to a player's hand" (Ripper's Bay,
        // unl-214-219, the only corpus card with this trigger shape) - a
        // SEPARATE Lexicon canonical from 'recall' (rule 451-455's Recall
        // always goes to Base; every corpus 'return' effect goes to HAND
        // instead - see EffectVerbMap's own note on the identical
        // distinction), reached here via tryParsePassiveMultiVerb's generic
        // "SUBJECT is/are VERB" handling (already built for exactly this
        // shape, just missing this one verb entry - see that method's own
        // comment citing this card by name for the "trailing context before
        // the real comma" branch it also needed).
        'return' => ['returned'],
        'move' => ['move_completed'],
        'die' => ['permanent_killed'],
        'kill' => ['permanent_killed'],
        'discard' => ['card_discarded'],
        'draw' => ['draw'],
        'stun' => ['unit_stunned'],
        // "Once each turn, when YOU EXHAUST three or more friendly units at the same time" (Seraphine, Inspiring
        // rad-065-167/rad-065a-167, task-232) - the Exhaust ACTION performed by the controller (rule 415.1), the
        // active-voice sibling of the 'become exhaust' / 'is exhaust' phrases above: the same 'unit_exhausted'
        // transition, only the voice differs (who did it vs what happened), the pairing 'empower' already has.
        'exhaust' => ['unit_exhausted'],
        'choose' => ['chosen'],
        'chosen' => ['chosen'],
        'attach' => ['attach'],
        'banish' => ['banish'],
        'channel' => ['channel'],
        'recycle' => ['recycle'],
        // "When you BURN a unit this way, ..." (Forgotten Relic ven-108-166)
        // - the Vendetta Burn action watched as an event. The EffectId of the
        // same name already existed for the performing side; this is the
        // trigger-side counterpart, the same both-sides pairing
        // channel/recycle/banish already have.
        'burn' => ['burn'],
        // "When you EMPOWER something else, empower me." (Soul's Reflection
        // ven-151-166/ven-195-166, Matriarch of War ven-153-166/ven-196-166)
        // - the Empower ACTION performed by the controller, which produces
        // exactly the transition rule 442.2.a names, so it maps to the same
        // 'became_empowered' EventId the "become Empowered" phrase already
        // uses; only the voice differs (who did it vs what happened).
        'empower' => ['became_empowered'],
        'use' => ['ability_activated'],
        'buff' => ['unit_buffed'],
        'ready' => ['unit_readied'],
        'hide' => ['card_hidden'],
        // "score"/"scores"/"scored" are not in Lexicon.json at all (they map to
        // TWO events depending on how the Battlefield was Scored, rule 468.2 -
        // no single canonical form to alias to), so all three inflections are
        // listed explicitly rather than relying on Lexer canonicalization.
        'score' => ['conquered', 'held'],
        'scores' => ['conquered', 'held'],
        'scored' => ['conquered', 'held'],
    ];

    /**
     * @return array{0: list<string>, 1: int}|null [eventIds, wordsConsumed], or null if no match
     */
    public function match(array $canonicalWords, int $start): ?array
    {
        for ($window = 4; $window >= 2; $window--) {
            if ($start + $window <= count($canonicalWords)) {
                $phrase = implode(' ', array_slice($canonicalWords, $start, $window));
                if (isset(self::PHRASES[$phrase])) {
                    return [self::PHRASES[$phrase], $window];
                }
            }
        }

        if ($start < count($canonicalWords) && isset(self::SINGLE_VERBS[$canonicalWords[$start]])) {
            return [self::SINGLE_VERBS[$canonicalWords[$start]], 1];
        }

        return null;
    }
}
