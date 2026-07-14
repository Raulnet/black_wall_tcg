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
        ['words' => ['be', 'played', 'to', 'a', 'battlefield', 'you', 're', 'attacking'], 'permissionId' => 'play_to_attacking_battlefield'],
        ['words' => ['be', 'played', 'to', 'a', 'battlefield', 'where', 'there', 'are', 'enemy', 'units'], 'permissionId' => 'play_to_battlefield_with_enemies'],
        ['words' => ['be', 'played', 'to', 'an', 'occupied', 'battlefield'], 'permissionId' => 'play_to_occupied_battlefield'],
        ['words' => ['be', 'chosen', 'by', 'enemy', 'spells', 'and', 'abilities'], 'permissionId' => 'chosen_by_enemy_spells'],
        ['words' => ['be', 'assigned', 'combat', 'damage', 'last'], 'permissionId' => 'assigned_damage_last'],
        ['words' => ['move', 'to', 'base'], 'permissionId' => 'move_to_base'],
        ['words' => ['deal', 'combat', 'damage'], 'permissionId' => 'deal_combat_damage'],
        ['words' => ['take', 'damage'], 'permissionId' => 'take_damage'],
        ['words' => ['be', 'readied'], 'permissionId' => 'be_readied'],
        ['words' => ['any', 'number', 'of', 'buffs'], 'permissionId' => 'multiple_buffs'],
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
