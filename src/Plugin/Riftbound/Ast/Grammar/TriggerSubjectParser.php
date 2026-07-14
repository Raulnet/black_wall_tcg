<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

/**
 * Parses the subject of a trigger clause into whichever shape
 * TriggerNode.reference (CardAst.schema.json) actually needs - discovered
 * empirically, not assumed: a fixed player/self ReferenceNode-shaped array
 * ("I", "you", "a player"...) for 93% of cases, or a filtered TargetNode-shaped
 * array ("a friendly unit", "an enemy unit", "one or more enemy units",
 * "another friendly unit"...) for the rest. See TriggerClauseParser's docblock
 * for the corpus validation numbers.
 *
 * Tries the TargetNode (object) reading FIRST, falling back to the ReferenceNode
 * (role) reading - the same longest-match-first principle as LexiconIndex,
 * needed because e.g. "an enemy unit attacks" must not let the shorter "an
 * enemy" -> opponent role reading win over the fuller "an enemy unit" object
 * reading.
 */
final class TriggerSubjectParser
{
    /** @var array<string, string> canonical player-role phrase -> ReferenceNode role */
    private const ROLE_PATTERNS = [
        'you or a ally' => 'self_or_teammate',
        'you or a teammate' => 'self_or_teammate',
        'each player' => 'each_player',
        'each opponent' => 'all_opponents',
        'a player' => 'any_player',
        'a opponent' => 'opponent',
        'a enemy' => 'opponent',
        'another player' => 'any_player',
        "i'm" => 'self',
        'i' => 'self',
        'this' => 'self',
        'you' => 'controller',
    ];

    private const OBJECT_TYPE_WORDS = ['unit', 'gear', 'spell', 'rune', 'battlefield', 'legend', 'card', 'permanent'];
    private const DETERMINER_START_WORDS = ['a', 'one', 'another', 'each', 'every'];

    /** Keyed by CANONICAL form: Lexicon already resolves "friendly"->"you" and "enemy"->"opponent". */
    private const CONTROLLER_WORDS = ['you' => 'friendly', 'opponent' => 'enemy'];

    /**
     * @param list<string> $canonicalWords the trigger clause's words, in CANONICAL form
     *     (i.e. already resolved by the Lexer/LexiconIndex - "plays"->"play", "friendly"->"you", etc.)
     * @param list<string> $rawWords the same span's original surface words, same length/order
     * @return array{kind: 'role'|'object', value: array, consumed: int}|null
     */
    public function parse(array $canonicalWords, array $rawWords): ?array
    {
        $objectMatch = $this->matchObjectSubject($canonicalWords);
        if ($objectMatch !== null) {
            return ['kind' => 'object', 'value' => $objectMatch['target'], 'consumed' => $objectMatch['consumed']];
        }

        $roleMatch = $this->matchRoleSubject($canonicalWords);
        if ($roleMatch !== null) {
            return [
                'kind' => 'role',
                'value' => ['role' => $roleMatch['role']],
                'consumed' => $roleMatch['consumed'],
            ];
        }

        return null;
    }

    /**
     * @param list<string> $canonicalWords
     * @return array{role: string, consumed: int}|null
     */
    private function matchRoleSubject(array $canonicalWords): ?array
    {
        // Longest phrase first (up to 4 words: "you or a ally").
        for ($window = 4; $window >= 1; $window--) {
            if ($window > count($canonicalWords)) {
                continue;
            }
            $phrase = implode(' ', array_slice($canonicalWords, 0, $window));
            if (isset(self::ROLE_PATTERNS[$phrase])) {
                return ['role' => self::ROLE_PATTERNS[$phrase], 'consumed' => $window];
            }
        }

        return null;
    }

    /**
     * Recognizes: [determiner] ["another"->excludes self] ["buff"->is_buffed] [friendly|enemy] <object type>[s] ["you control"]
     *
     * @param list<string> $canonicalWords
     * @return array{target: array, consumed: int}|null
     */
    private function matchObjectSubject(array $canonicalWords): ?array
    {
        $pos = 0;
        $count = count($canonicalWords);
        if ($pos >= $count) {
            return null;
        }

        $determinerWord = $canonicalWords[$pos];
        if (!in_array($determinerWord, self::DETERMINER_START_WORDS, true)) {
            return null;
        }
        $pos++;

        // "one of your ..." / "one or more ..."
        if ($determinerWord === 'one' && $pos < $count && $canonicalWords[$pos] === 'of') {
            $pos += 2; // skip "of your"
        } elseif ($determinerWord === 'one' && $pos < $count && $canonicalWords[$pos] === 'or') {
            $pos += 2; // skip "or more"
        }

        $excludesSelf = $determinerWord === 'another';

        $namedConditions = [];
        if ($pos < $count && $canonicalWords[$pos] === 'buff') {
            $namedConditions[] = 'is_buffed';
            $pos++;
        }

        $controller = null;
        if ($pos < $count && isset(self::CONTROLLER_WORDS[$canonicalWords[$pos]])) {
            $controller = self::CONTROLLER_WORDS[$canonicalWords[$pos]];
            $pos++;
        }

        if ($pos >= $count || !in_array(rtrim($canonicalWords[$pos], 's'), self::OBJECT_TYPE_WORDS, true)) {
            return null;
        }
        $cardTypeId = rtrim($canonicalWords[$pos], 's');
        $pos++;

        if ($pos + 1 < $count && $canonicalWords[$pos] === 'you' && $canonicalWords[$pos + 1] === 'control') {
            $controller ??= 'friendly';
            $pos += 2;
        }

        $determiner = in_array($determinerWord, ['each', 'every'], true) ? 'each' : 'a';

        return [
            'target' => [
                'bindingId' => null,
                'determiner' => $determiner,
                'quantity' => null,
                'filter' => [
                    'cardTypeIds' => [$cardTypeId],
                    'controller' => $controller,
                    'namedConditions' => $namedConditions,
                    'excludes' => $excludesSelf ? ['role' => 'self'] : null,
                ],
                'zone' => null,
            ],
            'consumed' => $pos,
        ];
    }
}
