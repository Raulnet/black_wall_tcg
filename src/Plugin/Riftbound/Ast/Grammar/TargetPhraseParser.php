<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Grammar;

/**
 * Generalizes CostTargetParser for effect targets: adds "up to N", the
 * exhaust/buff/ready adjective skip (namedConditions, same pattern as
 * TriggerSubjectParser's "buffed" handling), and "it"/"me"/"them" pronoun
 * targets (referencing an earlier binding or the source).
 *
 * NOTE ON DUPLICATION: this, CostTargetParser, and TriggerSubjectParser's
 * object-matcher still do not share one implementation. Unifying them is
 * flagged again (see CostTargetParser's docblock) now that there are three
 * data points instead of two - a real candidate for the next refactor, done
 * deliberately after the shapes stabilize rather than guessing at the
 * abstraction early.
 */
final class TargetPhraseParser
{
    public function __construct(
        private readonly ?\App\Plugin\Riftbound\Ast\Segmentation\KeywordIdLookupInterface $keywordLookup = null,
    ) {
    }

    private const OBJECT_TYPE_WORDS = ['unit', 'gear', 'spell', 'rune', 'battlefield', 'legend'];
    /** Generic terms consumed like a type word but NOT a real CardTypeId - "a card"/"a permanent" means no type restriction at all, not a 7th enum value. */
    private const GENERIC_OBJECT_WORDS = ['card', 'permanent'];
    private const CONTROLLER_WORDS = ['you' => 'friendly', 'opponent' => 'enemy'];
    private const ADJECTIVE_CONDITIONS = ['exhaust' => 'is_exhausted', 'buff' => 'is_buffed', 'ready' => 'is_ready'];
    private const PRONOUNS = ['it' => 'target_binding', 'them' => 'target_binding', 'me' => 'self', 'this' => 'self', 'i' => 'self'];
    private const EXCLUDING_DETERMINERS = ['another', 'other'];

    /**
     * @param list<string> $canonicalWords
     * @return array{target: array, consumed: int}|null
     */
    public function parse(array $canonicalWords): ?array
    {
        if ($canonicalWords === []) {
            return null;
        }

        if (isset(self::PRONOUNS[$canonicalWords[0]])) {
            $role = self::PRONOUNS[$canonicalWords[0]];
            $reference = $role === 'target_binding'
                ? ['role' => 'target_binding', 'targetBindingId' => null]
                : ['role' => 'self'];

            return [
                'target' => ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => [], 'zone' => null, '_reference' => $reference],
                'consumed' => 1,
            ];
        }

        $pos = 0;
        $count = count($canonicalWords);
        $quantity = null;
        $impliedController = null;

        if ($canonicalWords[0] === 'your') {
            // "Your units", "Your other units" - possessive, no article. Implies
            // determiner='each' (bare plural, no "a") and controller='friendly',
            // both overridable by what follows.
            $impliedController = 'friendly';
            $pos = 1;
            $determinerWord = 'each';
            if (($canonicalWords[1] ?? null) === 'other') {
                $pos = 2;
            }
        } elseif ($canonicalWords[0] === 'up' && ($canonicalWords[1] ?? null) === 'to' && isset($canonicalWords[2]) && ctype_digit($canonicalWords[2])) {
            $quantity = ['kind' => 'constant', 'amount' => (int) $canonicalWords[2]];
            $pos = 3;
        } elseif (!in_array($canonicalWords[0], ['a', 'one', 'each', 'every', 'all', 'target', 'another', 'other'], true)) {
            return null;
        } else {
            $pos = 1;
        }

        $determinerWord ??= ($quantity !== null ? 'up_to' : $canonicalWords[0]);
        $controller = $impliedController;
        $excludesSelf = in_array($determinerWord, self::EXCLUDING_DETERMINERS, true)
            || ($canonicalWords[0] === 'your' && ($canonicalWords[1] ?? null) === 'other');

        $namedConditions = [];
        if ($pos < $count && isset(self::ADJECTIVE_CONDITIONS[$canonicalWords[$pos]])) {
            $namedConditions[] = self::ADJECTIVE_CONDITIONS[$canonicalWords[$pos]];
            $pos++;
        }

        if ($pos < $count && isset(self::CONTROLLER_WORDS[$canonicalWords[$pos]])) {
            $controller = self::CONTROLLER_WORDS[$canonicalWords[$pos]];
            $pos++;
        }

        $cardTypeIds = [];
        $matchedAnyObjectWord = false;
        while ($pos < $count) {
            $word = rtrim($canonicalWords[$pos], 's');
            $isGeneric = in_array($word, self::GENERIC_OBJECT_WORDS, true);
            if (!$isGeneric && !in_array($word, self::OBJECT_TYPE_WORDS, true)) {
                break;
            }
            if (!$isGeneric) {
                $cardTypeIds[] = $word;
            }
            $matchedAnyObjectWord = true;
            $pos++;
            $nextWord = $pos + 1 < $count ? rtrim($canonicalWords[$pos + 1], 's') : null;
            if ($pos + 1 < $count && $canonicalWords[$pos] === 'or'
                && ($nextWord !== null && (in_array($nextWord, self::OBJECT_TYPE_WORDS, true) || in_array($nextWord, self::GENERIC_OBJECT_WORDS, true)))
            ) {
                $pos++;
            } else {
                break;
            }
        }

        if (!$matchedAnyObjectWord) {
            return null;
        }

        if ($pos + 1 < $count && $canonicalWords[$pos] === 'you' && $canonicalWords[$pos + 1] === 'control') {
            $controller ??= 'friendly';
            $pos += 2;
        }

        // "here" - a location qualifier, consumed but not yet represented as its
        // own TargetNode field (see LocationQualifier gap noted while building
        // AbilityShapeClassifier's trigger-subject work) - skipped rather than
        // left dangling in the unparsed-context trailer.
        if ($pos < $count && $canonicalWords[$pos] === 'here') {
            $pos++;
        }

        $hasKeywordIds = [];
        if ($this->keywordLookup !== null && $pos + 1 < $count && $canonicalWords[$pos] === 'with') {
            $keywordWord = $this->normalizeKeywordWord($canonicalWords[$pos + 1]);
            if ($this->keywordLookup->isKnownKeywordId($keywordWord)) {
                $hasKeywordIds[] = $keywordWord;
                $pos += 2;
            }
        }

        $determiner = in_array($determinerWord, ['each', 'every', 'all', 'other'], true) ? 'each'
            : ($determinerWord === 'target' ? 'target' : ($quantity !== null ? 'up_to' : 'a'));

        return [
            'target' => [
                'bindingId' => null,
                'determiner' => $determiner,
                'quantity' => $quantity,
                'filter' => [
                    'cardTypeIds' => $cardTypeIds,
                    'controller' => $controller,
                    'namedConditions' => $namedConditions,
                    'hasKeywordIds' => $hasKeywordIds,
                    'excludes' => $excludesSelf ? ['role' => 'self'] : null,
                ],
                'zone' => null,
            ],
            'consumed' => $pos,
        ];
    }

    /** "Temporary" -> temporary ; "Quick-Draw" -> quick_draw */
    private function normalizeKeywordWord(string $word): string
    {
        return mb_strtolower(str_replace('-', '_', $word));
    }
}
