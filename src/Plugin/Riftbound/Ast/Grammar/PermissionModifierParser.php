<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

use App\Plugin\Riftbound\Ast\Diagnostics\AstDiscardJournal;
use App\Plugin\Riftbound\Ast\Lexing\LexicalToken;
use App\Plugin\Riftbound\Ast\Lexing\LexicalTokenType;

/**
 * Parses the "can"/"can't"/"must"/"don't" family of Static-shape ability
 * bodies - a DIFFERENT sub-pattern from the "have"/"has" continuous grant
 * StaticAbilityParser already handles (see PermissionId catalog's $comment in
 * CardAst.schema.json for why this is a closed-catalog lookup, not a
 * generative grammar: only 11 distinct sentences exist in the whole corpus).
 *
 * "can"/"may" -> grant_permission (removes a default restriction, e.g. "I can
 * be played to an occupied battlefield" - normally illegal per some other
 * rule). "can't"/"don't"/"must" -> restrict_permission (adds a restriction -
 * "must" is modeled as a restriction on the negation: "must be assigned last"
 * = "restricted from being assigned anywhere but last").
 *
 * "have any number of buffs" (Lee Sin, Ascetic) is a special case: the VERB is
 * "have" (normally StaticAbilityParser's territory), but the object ("any
 * number of buffs") is a permission grant, not an arithmetic/keyword grant -
 * it lifts the default one-Buff-per-unit restriction (rule 701, referenced by
 * the Buff card: "A unit may have no more than one buff at a time"). Checked
 * for explicitly before falling through to ModifierGrantParser.
 */
final class PermissionModifierParser
{
    /** Null in every unit test; only the generator passes one. */
    public function __construct(
        private readonly ?AstDiscardJournal $discardJournal = null,
    ) {
    }

    /** @var list<array{words: list<string>, permissionId: string}> checked longest-first */
    private const PHRASES = [
        ['words' => ['be', 'play', 'to', 'a', 'battlefield zone', "you're", 'attacking'], 'permissionId' => 'play_to_attacking_battlefield'],
        ['words' => ['be', 'play', 'to', 'a', 'battlefield zone', 'where', 'there', 'are', 'opponent', 'unit'], 'permissionId' => 'play_to_battlefield_with_enemies'],
        ['words' => ['be', 'play', 'to', 'a', 'occupied', 'battlefield zone'], 'permissionId' => 'play_to_occupied_battlefield'],
        ['words' => ['be', 'chosen', 'by', 'opponent', 'spell', 'and', 'ability'], 'permissionId' => 'chosen_by_enemy_spells'],
        ['words' => ['be', 'assigned', 'combat', 'damage', 'last'], 'permissionId' => 'assigned_damage_last'],
        ['words' => ['move', 'to', 'base'], 'permissionId' => 'move_to_base'],
        ['words' => ['deal', 'combat', 'damage'], 'permissionId' => 'deal_combat_damage'],
        ['words' => ['take', 'damage'], 'permissionId' => 'take_damage'],
        // This whole table was originally written from the SURFACE English
        // (played/enemy/spells/abilities/units/an/readied/buffs) and never
        // checked against real tokenizer output. Re-verified word-by-word by
        // actually running the tokenizer on all 10 corpus phrases:
        // "played"->"play", "enemy"->"opponent", plurals->singular,
        // "an"->"a" (canonical determiner), "battlefield" ALWAYS
        // canonicalizes to 'battlefield zone' (not only after "at a"),
        // "you're" stays ONE token (not split), "readied"->"ready".
        ['words' => ['be', 'ready'], 'permissionId' => 'be_readied'],
        // "Units don't ready during the Awaken Phase." (Firebrand Raider rad-019-167, task-210) - rule
        // 315.1.b: the Awaken Phase's own Readying task, not readying in general (415.3.b keeps effects free
        // to ready them). Verified against the tokenizer: "Awaken Phase" is ONE Phase token.
        ['words' => ['ready', 'during', 'the', 'awaken phase'], 'permissionId' => 'ready_during_awaken_phase'],
        // "Your spells and abilities can't be countered." (Mel, Newly Awakened
        // ven-069-166/ven-069a-166) and "This can't be countered." (Decree of
        // Rage ven-015-166) - "countered" canonicalizes to the ACTION token
        // 'counter' (verified by running the tokenizer on both card texts, per
        // this table's own history of surface-English bugs), so the phrase is
        // exactly ['be','counter'] with no separate past-participle form.
        ['words' => ['be', 'counter'], 'permissionId' => 'be_countered'],
        ['words' => ['any', 'number', 'of', 'buff'], 'permissionId' => 'multiple_buffs'],
        // All 5 below re-verified word-by-word against real tokenizer output
        // before being added, learning from the earlier permission-table bugs.
        ['words' => ['move', 'here', 'from', 'anywhere'], 'permissionId' => 'move_here_from_anywhere'],
        ['words' => ['be', 'play', 'here'], 'permissionId' => 'played_here'],
        ['words' => ['move', 'from', 'here', 'to', 'base'], 'permissionId' => 'move_from_here_to_base'],
        ['words' => ['play', 'unit', 'to', 'their', 'base'], 'permissionId' => 'play_units_to_base'],
        ['words' => ['score', 'points'], 'permissionId' => 'score_points'],
        // "Players can't score HERE until their third turn." (Forgotten
        // Monument, sfd-209-221) - the rule-462/463 Scoring action, restricted
        // to this battlefield. Listed BEFORE the bare 'score' below, which
        // would otherwise prefix-match it and swallow the location.
        //
        // "here" is carried in the permissionId rather than dropped, which is
        // the convention this table already follows three times over
        // ('played_here', 'revealed_here', 'move_here_from_anywhere'): a
        // permission has no location field, and encoding the location in the
        // id is how the schema's closed permission catalogue expresses one.
        // Until this entry existed, the bare 'score' below matched instead and
        // the ability read "players can't score AT ALL until their third
        // turn", a restriction on the whole game rather than on one
        // battlefield - the difference between an unplayable format and a
        // slow battlefield. The drop was recorded in the discard journal,
        // which is what made a one-card site worth looking at.
        ['words' => ['score', 'here'], 'permissionId' => 'score_here'],
        // The bare Scoring action, for any future card that restricts it
        // without naming a location (checked AFTER 'score points' above, so
        // that phrase's longer match still wins first via matchPhrase()'s
        // first-match-wins scan - matchPhrase does a PREFIX match, so 'score'
        // alone would otherwise also match the start of "score points" text).
        ['words' => ['score'], 'permissionId' => 'score'],
        // "You can look at their facedown cards this turn." (Scuttle Crab,
        // unl-053-219, the only corpus card with this shape) - "look"
        // canonicalizes to the SAME Action 'predict' as the Predict
        // process elsewhere (verified against real tokenizer output), but
        // this is a genuinely different meaning (rule 128, Privacy - a
        // temporary exception to normally-unreadable facedown cards), not
        // an actual Predict resolution - matched here as its own closed
        // phrase rather than confused with 'predict' the effect verb.
        ['words' => ['predict', 'at', 'their', 'facedown zone', 'card'], 'permissionId' => 'look_at_facedown_cards'],
        ['words' => ['be', 'reveal', 'here'], 'permissionId' => 'revealed_here'],
        ['words' => ['play', 'card'], 'permissionId' => 'play_cards'],
        // "Its controller can't play spells this turn." (Lilting Lullaby,
        // unl-190-219, the only corpus card with this shape) - a card-TYPE-
        // scoped sibling of the generic 'play_cards' above (ogn-026-298:
        // "opponents can't play cards this turn", ANY type) - reusing
        // 'play_cards' here would be too broad (units/gear stay playable).
        // Checked AFTER 'play_cards' so the generic phrase's own 2-word
        // ['play','card'] prefix never accidentally matches this instead
        // (it can't - 'card'!='spell' - but keeping the more general phrase
        // first is the established convention throughout this table).
        ['words' => ['play', 'spell'], 'permissionId' => 'play_spells'],
        // "You can hide cards ignoring costs this turn." (Guerilla Warfare,
        // ogn-264-298) - rule 811.1.b: hiding normally costs [A]; this waives
        // it. Verified against real tokenizer output: 'hide'/'ignoring'/
        // 'costs' have no canonical (stay raw), 'cards' -> 'card'. The
        // trailing 'this turn' duration is stripped by the caller
        // (SequenceEffectParser) before the table match, as for play_cards.
        ['words' => ['hide', 'card', 'ignoring', 'costs'], 'permissionId' => 'hide_ignoring_costs'],
        // "Friendly units may be played to open battlefields." (Miss
        // Fortune, Buccaneer) - re-verified against real tokenizer output
        // like the 5 above, and found the EARLIER "battlefield ALWAYS
        // canonicalizes to 'battlefield zone'" comment above was simply
        // wrong for the PLURAL form: "battlefields" canonicalizes to the
        // OBJECT-type 'battlefield' (no ' zone' suffix), not the ZONE-type
        // 'battlefield zone' singular "battlefield" produces - a real
        // Lexer distinction this table never hit before.
        ['words' => ['be', 'play', 'to', 'open', 'battlefield'], 'permissionId' => 'play_to_open_battlefield'],
        // "I can't be played on your first, second, or third turns." (Ol'
        // Poro, ven-029-166, the only corpus card with this shape) - being
        // played AT ALL, with no destination qualifier, unlike every other
        // 'be play ...' phrase above which restricts only WHERE. Kept LAST
        // in the table on purpose: matchPhrase() does a PREFIX match in
        // table order, so this two-word phrase would otherwise shadow every
        // longer 'be play to ...'/'be play here' entry above it.
        ['words' => ['be', 'play'], 'permissionId' => 'be_played'],
        // "I can be [Empowered] up to three times." (Kayle, Justified
        // ven-134-166) - rule 441.1.b forbids re-Empowering by default and
        // rule 441.1.c.1 names this exact exception. "Empowered" has no
        // Lexicon entry and stays a bare WORD (verified against real
        // tokenizer output), so the phrase is ['be','empowered'] with the
        // count read from the trailer below.
        ['words' => ['be', 'empowered'], 'permissionId' => 'be_empowered_again'],
    ];

    private const GRANT_VERBS = ['can', 'may'];
    private const RESTRICT_VERBS = ["can't", 'cannot', "don't", 'must'];

    /**
     * @param list<LexicalToken> $bodyTokens tokens after the subject has
     *     already been consumed by the caller (StaticAbilityParser)
     * @param array $target the already-resolved TargetNode-shaped array
     * @return array|null a ModifierEffectNode-shaped array, or null if the
     *     verb/phrase does not match this parser's territory at all
     */
    public function parse(array $bodyTokens, array $target): ?array
    {
        $words = array_values(array_filter($bodyTokens, static fn (LexicalToken $t): bool => $t->type !== LexicalTokenType::Punctuation));
        $canon = array_map(static fn (LexicalToken $t): string => mb_strtolower($t->canonical ?? $t->raw), $words);

        if ($canon === []) {
            return null;
        }

        $verb = $canon[0];
        $isGrant = in_array($verb, self::GRANT_VERBS, true);
        $isRestrict = in_array($verb, self::RESTRICT_VERBS, true);
        $isHaveSpecialCase = $verb === 'have';

        if (!$isGrant && !$isRestrict && !$isHaveSpecialCase) {
            return null;
        }

        $rest = array_slice($canon, 1);
        if ($isGrant && ($rest[0] ?? null) === 'have') {
            // "I can HAVE any number of buffs" - a modal ("can") stacked on a
            // content verb ("have"), unlike every other phrase which has only
            // one verb word before the phrase content. Found by testing all
            // 10 phrases against real tokenizer output rather than assuming
            // the table was already correct a second time.
            $rest = array_slice($rest, 1);
        }
        if (($rest[0] ?? null) === 'only') {
            // "opponents can ONLY play units to their base." - "only" sits
            // between the modal and the phrase content, same shape as the
            // "can have" case above but for a different word.
            $rest = array_slice($rest, 1);
        }
        $match = $this->matchPhrase($rest);
        if ($match === null) {
            return null;
        }

        if ($isHaveSpecialCase && $match['permissionId'] !== 'multiple_buffs') {
            // "have" followed by something else recognized here (shouldn't
            // happen given the table) - be conservative and defer to the
            // normal grant parser instead.
            return null;
        }

        // "Players can't score here UNTIL THEIR THIRD TURN." (Forgotten
        // Monument, sfd-209-221, the only corpus card with this trailer) -
        // a real DURATION on the restriction (schema 2.88's
        // DurationNode.kind='until_turn'), not the usual silently-dropped
        // LocationQualifier gap "here" trailers elsewhere in this table get
        // away with (a location note is a minor omission; skipping a real
        // temporal expiry would misrepresent the ability as PERMANENT when
        // it is not). "third"/"first"/etc mapped via the same duplicated
        // ORDINALS-word pattern FirstTimeTriggerParser's own constant uses.
        $trailing = array_slice($rest, count($match['words']));
        $duration = ['kind' => 'permanent', 'condition' => null];
        $ordinals = ['first' => 1, 'second' => 2, 'third' => 3, 'fourth' => 4, 'fifth' => 5];
        if ($trailing !== [] && $trailing[0] === 'here') {
            // Reached only when no ..._here entry in the phrase table above
            // claimed the word first. Nothing in the corpus lands here today
            // (Forgotten Monument, the site's only card, now matches
            // 'score_here'); kept so a future card with a location-qualified
            // permission that has no id yet is priced rather than silent.
            $this->discardJournal?->record(
                'PermissionModifierParser::hereTrailer',
                'a permission restricted to the source\'s own battlefield is stored as unrestricted',
                implode(' ', array_slice($trailing, 0, 3)),
            );
            $trailing = array_slice($trailing, 1);
        }

        // "opponents can't play spells WITH THAT NAME." (Fallen Feline,
        // ven-132-166, the only corpus card with this trailer) - the same
        // class of trailer as the durations below, and treated the same
        // way for the same reason: silently dropping it would state a
        // strictly stronger restriction than the card does (banning EVERY
        // spell instead of one named card). "that name" refers back to
        // this same card's own first ability, so the filter is the
        // runtime-resolved SelectorFilterNode.hasNamedCard rather than any
        // literal value - see that field's own $comment.
        $permissionFilter = null;
        if ($trailing === ['with', 'that', 'name']) {
            $permissionFilter = ['hasNamedCard' => true];
            $trailing = [];
        }
        if (count($trailing) === 4 && $trailing[0] === 'until' && in_array($trailing[1], ['their', 'your'], true)
            && isset($ordinals[$trailing[2]]) && $trailing[3] === 'turn'
        ) {
            $duration = ['kind' => 'until_turn', 'condition' => null, 'ordinal' => $ordinals[$trailing[2]]];
        }

        // "I can't be played ON YOUR FIRST, SECOND, OR THIRD TURNS." (Ol'
        // Poro, ven-029-166, the only corpus card with this trailer) - the
        // SAME temporal expiry Forgotten Monument's "until their third turn"
        // above expresses, just enumerated from the other end: listing the
        // turns the restriction COVERS instead of naming the turn it lifts
        // on. Converted to the existing 'until_turn' duration rather than
        // given a parallel "list of turns" vocabulary, since the listed
        // ordinals are always a contiguous run starting at 1 (they have to
        // be - a card cannot be unplayable, playable, then unplayable again
        // by turn count alone), which makes "turns 1..N" and "until turn
        // N+1" the same statement. The +1 is the whole content of the
        // conversion and is deliberately explicit here rather than hidden.
        $listedTurns = $this->matchListedTurnOrdinals($trailing, $ordinals);
        if ($listedTurns !== null) {
            $duration = ['kind' => 'until_turn', 'condition' => null, 'ordinal' => $listedTurns + 1];
        }

        // "...UP TO THREE TIMES." (Kayle, Justified ven-134-166) - a cap on
        // how often the permission may be used. Carried in 'amount', which no
        // other permission modifier populates, rather than in a duration:
        // this is a count, not a window.
        // CARDINALS here, not the ordinals used for turn numbers above:
        // "up to THREE times", not "up to third times".
        $counts = ['once' => 1, 'twice' => 2, 'one' => 1, 'two' => 2, 'three' => 3, 'four' => 4, 'five' => 5];
        $amount = null;
        if (count($trailing) === 3 && $trailing[0] === 'up to'
            && isset($counts[$trailing[1]]) && $trailing[2] === 'times'
        ) {
            $amount = ['kind' => 'constant', 'amount' => $counts[$trailing[1]]];
        }

        $modifier = [
            'kind' => 'modifier',
            'layer' => 'ability',
            'operation' => $isRestrict ? 'restrict_permission' : 'grant_permission',
            'target' => $target,
            'attribute' => null,
            'amount' => $amount,
            'grantedKeywordId' => null,
            'permissionId' => $match['permissionId'],
            'duration' => $duration,
        ];
        // Added conditionally, never as an unconditional null default: this
        // node is built for every permission ability in the corpus, and an
        // always-present key would rewrite all of them for no reason.
        if ($permissionFilter !== null) {
            $modifier['permissionFilter'] = $permissionFilter;
        }

        return $modifier;
    }

    /**
     * "on your first, second, or third turns" -> 3 (the LAST turn covered).
     * Returns null unless the trailer is exactly that shape: "on your",
     * then a run of ordinal words optionally joined by "or", then "turns".
     * The ordinals must form the contiguous run 1..N - anything else is a
     * shape this conversion has no evidence for and is left unmatched
     * rather than guessed at.
     *
     * @param list<string> $trailing
     * @param array<string, int> $ordinals
     */
    private function matchListedTurnOrdinals(array $trailing, array $ordinals): ?int
    {
        if (count($trailing) < 4 || $trailing[0] !== 'on' || !in_array($trailing[1], ['their', 'your'], true)
            || end($trailing) !== 'turns'
        ) {
            return null;
        }

        $listed = [];
        foreach (array_slice($trailing, 2, -1) as $word) {
            if ($word === 'or') {
                continue;
            }
            if (!isset($ordinals[$word])) {
                return null;
            }
            $listed[] = $ordinals[$word];
        }

        return $listed !== [] && $listed === range(1, count($listed)) ? count($listed) : null;
    }

    /**
     * @param list<string> $words
     * @return array{permissionId: string, words: list<string>}|null
     */
    private function matchPhrase(array $words): ?array
    {
        foreach (self::PHRASES as $phrase) {
            $n = count($phrase['words']);
            if (array_slice($words, 0, $n) === $phrase['words']) {
                return ['permissionId' => $phrase['permissionId'], 'words' => $phrase['words']];
            }
        }

        return null;
    }
}
