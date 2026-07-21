<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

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
        ['words' => ['any', 'number', 'of', 'buff'], 'permissionId' => 'multiple_buffs'],
        // All 5 below re-verified word-by-word against real tokenizer output
        // before being added, learning from the earlier permission-table bugs.
        ['words' => ['move', 'here', 'from', 'anywhere'], 'permissionId' => 'move_here_from_anywhere'],
        ['words' => ['be', 'play', 'here'], 'permissionId' => 'played_here'],
        ['words' => ['move', 'from', 'here', 'to', 'base'], 'permissionId' => 'move_from_here_to_base'],
        ['words' => ['play', 'unit', 'to', 'their', 'base'], 'permissionId' => 'play_units_to_base'],
        ['words' => ['score', 'points'], 'permissionId' => 'score_points'],
        ['words' => ['be', 'reveal', 'here'], 'permissionId' => 'revealed_here'],
        ['words' => ['play', 'card'], 'permissionId' => 'play_cards'],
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

        return [
            'kind' => 'modifier',
            'layer' => 'ability',
            'operation' => $isRestrict ? 'restrict_permission' : 'grant_permission',
            'target' => $target,
            'attribute' => null,
            'amount' => null,
            'grantedKeywordId' => null,
            'permissionId' => $match['permissionId'],
            'duration' => ['kind' => 'permanent', 'condition' => null],
        ];
    }

    /**
     * @param list<string> $words
     * @return array{permissionId: string}|null
     */
    private function matchPhrase(array $words): ?array
    {
        foreach (self::PHRASES as $phrase) {
            $n = count($phrase['words']);
            if (array_slice($words, 0, $n) === $phrase['words']) {
                return ['permissionId' => $phrase['permissionId']];
            }
        }

        return null;
    }
}
