<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

/**
 * Maps a leaf effect clause's verb (canonical form) to an EffectDictionary id.
 * Covers direct, executable actions only - NOT "give" (introduces a
 * ModifierEffectNode, not an action - see EffectClauseParser) and NOT
 * "choose"/"chosen" (establishes a target binding for a later sentence to
 * reference, not an action in itself).
 *
 * Built from the leading-verb frequency of all 961 single-sentence effect
 * clauses (Triggered-after-comma, Activated-after-colon, and full Spell texts)
 * in the 952-card corpus.
 */
final class EffectVerbMap
{
    /** @var array<string, string> */
    private const VERBS = [
        'play' => 'play',
        'deal' => 'deal_damage',
        'draw' => 'draw',
        'move' => 'move',
        'buff' => 'buff',
        'kill' => 'kill',
        'recall' => 'recall',
        // "Return a friendly unit to its owner's hand." - a DIFFERENT
        // Lexicon canonical from 'recall' as of this fix (was wrongly
        // aliased together before - see Lexicon.json's own comment on the
        // 'return' entry: rule 451-455's Recall always goes to Base, but
        // every corpus 'return' card goes to HAND instead).
        'return' => 'return',
        'reveal' => 'reveal',
        'predict' => 'predict',
        'discard' => 'discard',
        'recycle' => 'recycle',
        'stun' => 'stun',
        'banish' => 'banish',
        'counter' => 'counter',
        'attach' => 'attach',
        'detach' => 'detach',
        'double' => 'double',
        'channel' => 'channel',
        'add' => 'add_resource',
        'ready' => 'ready',
        // "Take control of it, EXHAUST it, and recall it." (Conscription,
        // unl-140-219) - 'exhaust' was already a valid EffectId (entry-state
        // overrides already build it by hand, e.g. ReplacementAbilityParser's
        // "enters exhausted") but never wired as a general leaf-effect verb
        // here, unlike its sibling 'ready' just above.
        'exhaust' => 'exhaust',
        'put' => 'place_in_zone',
        // "Its owner PLACES it on the top or bottom of their Main Deck."
        // (Keeper's Verdict, unl-204-219, the only corpus card with this
        // shape) - "places" has no Lexicon canonical at all (stays the raw
        // word), a SEPARATE key from 'put' rather than a stemming rule since
        // this map is a flat lookup with no normalization step.
        'places' => 'place_in_zone',
        'heal' => 'heal',
        'swap' => 'swap_values',
        'replace' => 'replace',
        'hide' => 'hide',
        // "score"/"scores"/"scored" not in Lexicon.json at all (same reason as
        // TriggerVerbMap's copy: two different rule concepts share the word -
        // rule 466's Score action vs rule 468.1's Gain a Point, and card text
        // uses "score" for the latter when phrased as a direct effect
        // instruction, e.g. "score 1 point" - Draven, Audacious).
        'score' => 'gain_point',
        // "you win the game." (The Grand Plaza, unl-088-219) - 'win' is a
        // plain unmatched Word (no Lexicon entry), so the raw word IS the
        // canonical this map receives. ActionEffectParser consumes the
        // trailing 'the game'.
        'win' => 'win_game',
        // "Gain control" / "Take control" both canonicalize to the single
        // ACTION token 'control' already (a pre-existing multi-word Lexicon
        // entry) - just never wired to an effectId before (rule 189, rule
        // 359.3.f.4, rule 464.1.b for battlefields).
        'control' => 'gain_control',
        // "Lose control of that unit..." (sfd-202-221, rule 189) - a
        // SEPARATE Lexicon canonical from bare 'lose' (which means "spend a
        // buff", rule 702.2.b, mapped below) precisely so this doesn't
        // collide with it - see Lexicon.json's own comment on the
        // 'lose_control' entry for why it needed a distinct multi-word token.
        'lose_control' => 'lose_control',
        'prevent' => 'prevent_damage',
        'scores' => 'gain_point',
        'scored' => 'gain_point',
        // "Take a turn after this one." (Time Warp) - "take a turn"/"take an
        // additional turn" collapses to one Lexicon ACTION token
        // ('take_turn') the same way "gain control" already does above.
        'take_turn' => 'take_additional_turn',
        // "spend"/"lose" both canonicalize to the single Lexicon ACTION
        // token 'lose' - as a bare LEAF EFFECT verb (not a cost, which
        // CostClauseParser already handles separately via the SAME
        // canonical), the only corpus shape evidenced is "spend any number
        // of buffs" (Albus Ferros, rule 702.2.b) - no other object ever
        // follows 'lose' in effect position, so mapped unconditionally
        // rather than needing a matchLose() disambiguator the way 'gain'
        // does for XP vs other objects.
        'lose' => 'spend_buff',
        // The three Vendetta action verbs (rules 441/442/443). All three were
        // ALREADY Lexicon ACTION canonicals and already EffectDictionary
        // entries (burn since v1.x, with its own "Distinct from Burn Out"
        // note) - only this map and the EffectId enum were missing, which is
        // why every one of them surfaced as "unrecognized leaf effect" rather
        // than as a dictionary gap.
        //
        // 'burn' takes an amount and no target ("[Burn 3]." - move 3 cards
        // from the top of a Main Deck to its trash), the same generic shape as
        // 'draw'/'discard'. 'empower'/'disempower' take a target and no amount
        // ("Disempower it.", "Empower another gear."), the same generic shape
        // as 'stun'/'ready'. Both fall out of the parser's existing
        // number-then-target-phrase path with no special-casing here.
        //
        // 'burn' must NOT be aliased to the pre-existing 'burn_out': rule 432's
        // Burn Out is the REPLACEMENT effect for drawing from an empty deck,
        // rule 441's Burn is a deliberate mill. EffectDictionary.json keeps
        // them as two entries for exactly that reason.
        'burn' => 'burn',
        'empower' => 'empower',
        'disempower' => 'disempower',
    ];

    public function match(string $canonicalVerb): ?string
    {
        return self::VERBS[$canonicalVerb] ?? null;
    }

    /** "gain 1 XP" is the one verb needing its object to disambiguate the id. */
    public function matchGain(array $canonicalWordsAfterGain): ?string
    {
        // Real corpus order is "gain N XP" (number then the word XP), not
        // "gain XP N" - found only by executing "gain 1 XP" and seeing it
        // fail entirely, despite gain_xp having existed in EffectDictionary
        // since much earlier. Checks index 2 (after "gain"+number) as the
        // primary case, index 1 (bare "gain XP", no number) as a fallback.
        if (($canonicalWordsAfterGain[2] ?? null) === 'xp' && ctype_digit($canonicalWordsAfterGain[1] ?? '')) {
            return 'gain_xp';
        }

        // "that player GAINS 1 POINT." (The Arena's Greatest ogn-290-298) -
        // the same gain_point effect 'score'/'scores' already map to, just
        // phrased with "gain" (points, like XP, follow the "gain N NOUN"
        // order).
        if (in_array($canonicalWordsAfterGain[2] ?? null, ['point', 'points'], true) && ctype_digit($canonicalWordsAfterGain[1] ?? '')) {
            return 'gain_point';
        }

        return ($canonicalWordsAfterGain[1] ?? null) === 'xp' ? 'gain_xp' : null;
    }
}
