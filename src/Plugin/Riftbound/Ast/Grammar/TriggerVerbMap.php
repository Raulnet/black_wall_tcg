<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

/**
 * Maps a trigger clause's verb (already in CANONICAL form, i.e. the Lexer's
 * resolved form - "plays"/"played"/"playing" all arrive here as "play") to one
 * or more EventDictionary ids. Deliberately independent of LexicalTokenType:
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
        // SEPARATE Lexicon canonical from 'recall' (rule 449-453's Recall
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
        'choose' => ['chosen'],
        'chosen' => ['chosen'],
        'attach' => ['attach'],
        'banish' => ['banish'],
        'channel' => ['channel'],
        'recycle' => ['recycle'],
        'use' => ['ability_activated'],
        'buff' => ['unit_buffed'],
        'ready' => ['unit_readied'],
        'hide' => ['card_hidden'],
        // "score"/"scores"/"scored" are not in Lexicon.json at all (they map to
        // TWO events depending on how the Battlefield was Scored, rule 466.2 -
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
        for ($window = 3; $window >= 2; $window--) {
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
