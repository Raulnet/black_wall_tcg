<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast\Grammar;

use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstVocabulary;

/**
 * **A noun phrase → a `Target` node** (cyberpunk E2/2.1): its determiner (quantifier, count, owner, renvoi), its head
 * — allegiance, states, colours, dice, tags and types, in alternative (« a Blue Unit or Blue Gear », « a friendly
 * CORPO or GANGER Unit ») —, its `with` filters and its zone. The whole phrase must be read, or the answer is `null`:
 * a phrase half read is not a target.
 *
 * Every word of the head is looked up in the `targets` vocabulary ; the only words written here are the determiners,
 * which are the grammar of a noun phrase, not a vocabulary of the game.
 */
final class NounPhraseReader
{
    /** Determiners, tried in this order on the lowercase phrase: [pattern, fields]. `N` is the count. */
    private const DETERMINERS = [
        ['up to (\d+) ', ['quantifier' => 'up_to']],
        ['(\d+) or more ', ['quantifier' => 'at_least']],
        ['any number of ', ['quantifier' => 'any_number']],
        ['one of their ', ['quantifier' => 'one_of', 'owner' => 'their']],
        ['each of its ', ['quantifier' => 'each', 'ref' => 'its']],
        ['each of a rival\'s ', ['quantifier' => 'each', 'owner' => 'rival']],
        ['all other ', ['quantifier' => 'all', 'other' => true]],
        ['another player\'s ', ['quantifier' => 'a', 'owner' => 'another_player']],
        ['a player\'s ', ['quantifier' => 'a', 'owner' => 'player']],
        ['a rival\'s ', ['quantifier' => 'a', 'owner' => 'rival']],
        ['your first ', ['quantifier' => 'first', 'owner' => 'you']],
        ['your next ', ['quantifier' => 'next', 'owner' => 'you']],
        ['the opposing ', ['ref' => 'opposing']],
        ['the chosen ', ['ref' => 'chosen']],
        ['these ', ['ref' => 'this']],
        ['this ', ['ref' => 'this']],
        ['that ', ['ref' => 'that']],
        ['its ', ['ref' => 'its']],
        ['their ', ['ref' => 'their']],
        ['your ', ['owner' => 'you']],
        ['the ', ['quantifier' => 'the']],
        ['each ', ['quantifier' => 'each']],
        ['all ', ['quantifier' => 'all']],
        ['any ', ['quantifier' => 'any']],
        ['another ', ['quantifier' => 'another']],
        ['other ', ['other' => true]],
        ['an? ', ['quantifier' => 'a']],
        ['(\d+) ', []],
    ];

    /** Whole phrases that are a renvoi and nothing else. */
    private const PRONOUNS = [
        'it' => 'it', 'them' => 'them', 'they' => 'they', 'you' => 'you', 'the rest' => 'the_rest',
        'among them' => 'among_them',
    ];

    /** The fields of a `Target` the head fills, by `targets` category. */
    private const HEAD_FIELDS = [
        'targets:allegiance' => 'allegiance', 'targets:state' => 'states', 'targets:color' => 'colors',
        'targets:die' => 'dice', 'targets:type' => 'types', 'targets:player' => 'players',
    ];

    private readonly TargetFilterReader $filters;

    public function __construct(private readonly CyberpunkAstVocabulary $vocabulary)
    {
        $this->filters = new TargetFilterReader($vocabulary, $this);
    }

    /** @return array<string, mixed>|null */
    public function read(string $phrase): ?array
    {
        $text = trim($phrase);
        $lower = mb_strtolower($text);
        if ($text === '') {
            return null;
        }
        if (isset(self::PRONOUNS[$lower])) {
            return ['ref' => self::PRONOUNS[$lower], 'text' => $text];
        }
        if (preg_match('/^(\d+)$/', $lower, $m) === 1) {
            return ['count' => (int) $m[1], 'text' => $text];
        }
        if (preg_match('/^the top (?:(\d+) )?cards? of your deck$/', $lower, $m) === 1) {
            return [
                'quantifier' => 'the', 'count' => (int) ($m[1] ?? '' ?: 1), 'types' => ['card'],
                'zone' => 'deck', 'owner' => 'you', 'position' => 'top', 'text' => $text,
            ];
        }
        [$target, $rest] = $this->determiner($text);
        $target = $this->tail($target, $rest);

        return $target === null ? null : $target + ['text' => $text];
    }

    /**
     * @return array{0: array<string, mixed>, 1: string} the determiner's fields, and what follows it
     */
    private function determiner(string $text): array
    {
        foreach (self::DETERMINERS as [$pattern, $fields]) {
            if (preg_match('/^'.$pattern.'/i', $text, $m) === 1) {
                if (isset($m[1])) {
                    $fields['count'] = (int) $m[1];
                }

                return [$fields, substr($text, \strlen($m[0]))];
            }
        }

        return [[], $text];
    }

    /**
     * The head, then its `with` filters and its zone.
     *
     * @param array<string, mixed> $target
     *
     * @return array<string, mixed>|null
     */
    private function tail(array $target, string $rest): ?array
    {
        $zones = $this->vocabulary->alternation('zones');
        if (preg_match('/^(.+?) (?:in|of) (your|their) ('.$zones.')$/i', $rest, $m) === 1) {
            $target['zone'] = $this->vocabulary->idFor('zones', $m[3]);
            $rest = $m[1];
        }
        if (preg_match('/^(.*?)\s*\bwith (.+)$/i', $rest, $m) === 1) {
            $filter = $this->filters->read($m[2]);
            if ($filter === null) {
                return null;
            }
            $target['filters'] = [$filter];
            $rest = $m[1];
            if ($rest === '' && isset($target['count'])) {
                return $target;
            }
        }
        if (preg_match('/^"(.+)"$/', $rest, $m) === 1) {
            return $target + ['name' => $m[1]];
        }
        $zone = $this->vocabulary->idFor('zones', $rest);
        if ($zone !== null) {
            return $target + ['zone' => $zone];
        }
        $head = $this->head($rest);

        return $head === null ? null : $target + $head;
    }

    /**
     * The head words, in alternative: each part of « X, Y, or Z » is read word by word against the `targets`
     * vocabulary, and the parts merge into one set of types, states, tags.
     *
     * @return array<string, mixed>|null
     */
    private function head(string $head): ?array
    {
        $fields = [];
        $parts = preg_split('/\s*,\s*(?:or\s+)?|\s+or\s+|\s+and\/or\s+/i', trim($head)) ?: [];
        foreach ($parts as $part) {
            $words = $this->words(preg_replace('/value-pair of gigs?$/i', 'value-pair', $part) ?? $part);
            if ($words === null) {
                return null;
            }
            foreach ($words as $field => $values) {
                $fields[$field] = array_values(array_unique([...($fields[$field] ?? []), ...$values]));
            }
        }
        if ($fields === []) {
            return null;
        }
        // `rival` is an allegiance before a type, and the player otherwise (« a Rival », « that Rival »).
        $typed = isset($fields['types']) || isset($fields['dice']) || isset($fields['tags']);
        if (isset($fields['allegiance']) && !$typed) {
            $fields['players'] = array_values(array_unique([...($fields['players'] ?? []), ...$fields['allegiance']]));
            unset($fields['allegiance']);
        }
        foreach (['allegiance', 'verb'] as $single) {
            if (isset($fields[$single])) {
                $fields[$single] = $fields[$single][0];
            }
        }

        return $fields;
    }

    /**
     * One part of a head, word by word, the longest vocabulary form first ; a word in capitals is a tag ; a past
     * participle of a vocabulary verb (« the discarded card ») qualifies the head.
     *
     * @return array<string, list<string>>|null
     */
    private function words(string $part): ?array
    {
        $fields = [];
        $rest = trim($part);
        while ($rest !== '') {
            [$field, $value, $length] = $this->word($rest);
            if ($field === null) {
                return null;
            }
            $fields[$field][] = $value;
            $rest = ltrim(substr($rest, $length));
        }
        return $fields;
    }

    /**
     * @return array{0: ?string, 1: string, 2: int} the Target field, its value, and the length read
     */
    private function word(string $rest): array
    {
        foreach (self::HEAD_FIELDS as $vocabulary => $field) {
            if ($vocabulary === 'targets:player' && preg_match('/^rivals?\s+\S/i', $rest) === 1) {
                continue;
            }
            $pattern = '/^('.$this->vocabulary->alternation($vocabulary).')(?![\w-])/i';
            if (preg_match($pattern, $rest, $m) === 1) {
                return [$field, (string) $this->vocabulary->idFor($vocabulary, $m[1]), \strlen($m[1])];
            }
        }
        if (preg_match('/^([A-Z][A-Z-]+)(?![\w-])/', $rest, $m) === 1) {
            return ['tags', $m[1], \strlen($m[1])];
        }
        if (preg_match('/^('.$this->vocabulary->alternation('verbs').')(?![\w-])/i', $rest, $m) === 1
            && str_ends_with(mb_strtolower($m[1]), 'ed')) {
            return ['verb', (string) $this->vocabulary->idFor('verbs', $m[1]), \strlen($m[1])];
        }

        return [null, '', 0];
    }
}
