<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

/**
 * Parses the subject of a trigger clause into whichever shape
 * TriggerNode.reference (CardAst.schema.json) actually needs - discovered
 * empirically, not assumed: a fixed player/self ReferenceNode-shaped array
 * ("I", "you", "a player"...) for most cases, or a filtered TargetNode-shaped
 * array ("a friendly unit", "an enemy unit", "one or more enemy units",
 * "another friendly unit"...) for the rest. See TriggerClauseParser's docblock
 * for the corpus validation numbers.
 *
 * Tries the TargetNode (object) reading FIRST, falling back to the ReferenceNode
 * (role) reading - the same longest-match-first principle as LexiconIndex,
 * needed because e.g. "an enemy unit attacks" must not let the shorter "an
 * enemy" -> opponent role reading win over the fuller "an enemy unit" object
 * reading.
 *
 * UNIFIED with TargetPhraseParser (2nd revision): this class used to keep its
 * own copy of the object-matching logic (determiner/controller/type-word/
 * "with keyword" matching), duplicated from TargetPhraseParser and flagged
 * as such in both classes' docblocks ("revisit once the shapes stabilize").
 * That duplication caused a real, measured bug: TargetPhraseParser later
 * gained "your"/"with <keyword>"/"up to N" handling (built for Static
 * abilities) that this class never received, so real corpus runs resolved
 * FEWER trigger subjects than the Python validation script predicted (which
 * only ever had one shared parse_target_phrase and could not diverge this
 * way). Now delegates the object-match branch to TargetPhraseParser directly
 * instead of re-diverging a second time.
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

    public function __construct(
        private readonly TargetPhraseParser $targetParser,
    ) {
    }

    /**
     * @param list<string> $canonicalWords the trigger clause's words, in CANONICAL form
     *     (i.e. already resolved by the Lexer/LexiconIndex - "plays"->"play", "friendly"->"you", etc.)
     * @param list<string> $rawWords the same span's original surface words, same length/order
     * @return array{kind: 'role'|'object', value: array, consumed: int}|null
     */
    public function parse(array $canonicalWords, array $rawWords): ?array
    {
        $objectMatch = $this->targetParser->parse($canonicalWords);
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
}
