<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast;

use App\Plugin\CyberpunkTCG\Ast\Grammar\ClauseReader;
use App\Plugin\CyberpunkTCG\Ast\Grammar\TriggerReader;

/**
 * **One printed line → a `Line` node** (cyberpunk E2/2.1): a line is a paragraph, so one effect (10.1.2, 10.1.3).
 * It reads, in order: an ambiance line, a line wholly between parentheses (the Gear's equip reminder, 4.10, or a
 * rules reminder), the braced terms and the cost at its head (trigger keywords, `{Quick}`, `{Spend}`, `N €$`, effect
 * keywords — each looked up in `keywords.json`), the parentheses within it (kept, never compiled — ADR 0524,
 * ADR 0532), the `//` options of a choice, a trigger in plain text, then its sentences. Its genre is the one the
 * rulebook gives it.
 *
 * @phpstan-type Head array{
 *     triggers: list<array<string, mixed>>,
 *     quick: bool,
 *     cost: array<string, mixed>|null,
 *     keywords: list<string>,
 * }
 */
final class LineReader
{
    /** The rule that defines each genre; null for what is no effect. */
    public const GENRES = [
        'triggered' => '10.16', 'activated' => '10.18', 'persistent' => '10.22', 'replacement' => '10.24',
        'program_effect' => '4.14', 'keyword' => '11.26', 'choice_options' => '10.31', 'equip_reminder' => '4.10',
        'rules_reminder' => null, 'flavour' => null,
    ];

    /** How a keyword at the head of a line is read: as a trigger, as `{Quick}`, as a cost, or as an effect keyword. */
    private const HEAD = [
        'play' => 'trigger', 'attack' => 'trigger', 'call' => 'trigger', 'defeated' => 'trigger',
        'quick' => 'quick', 'spend' => 'cost', 'adrenaline' => 'keyword', 'blocker' => 'keyword',
        'go_solo' => 'keyword',
    ];

    public function __construct(
        private readonly CyberpunkAstVocabulary $vocabulary,
        private readonly ClauseReader $clauses,
        private readonly TriggerReader $triggers,
    ) {
    }

    /** @return array<string, mixed> */
    public function read(int $index, string $text, AstCard $card): array
    {
        $line = ['index' => $index, 'text' => $text];
        $norm = str_replace(['’', '“', '”'], ["'", '"', '"'], $text);
        if (preg_match('/^\[Flavou?r(?: Text)?\]|^"[^"]*"$/i', $norm) === 1) {
            return self::line($line, 'flavour', 'not_ability');
        }
        if (preg_match('/^\((.+)\)$/', $norm, $m) === 1 && !str_contains($m[1], ')')) {
            $genre = preg_match('/^Equip to /i', $m[1]) === 1 ? 'equip_reminder' : 'rules_reminder';

            return self::line($line + ['reminders' => [$m[1]]], $genre, 'not_ability');
        }
        [$head, $body] = $this->head($norm);
        [$body, $reminders] = self::reminders($body);
        if ($reminders !== []) {
            $line['reminders'] = $reminders;
        }
        if ($head['keywords'] !== []) {
            $line['keywords'] = $head['keywords'];
            if ($body === '') {
                return self::line($line, 'keyword', 'read');
            }
        }
        if (str_contains($body, ' // ')) {
            return $this->options($line, $body, $card);
        }

        return $this->ability($line, $head, $body, $card);
    }

    /**
     * @param array<string, mixed> $line
     * @param Head                 $head
     *
     * @return array<string, mixed>
     */
    private function ability(array $line, array $head, string $body, AstCard $card): array
    {
        $triggers = $head['triggers'];
        // A Program resolves and leaves (4.14): a timing in its text is a trigger its effect creates, read as a
        // `delayed` node, never the trigger of the line.
        $read = $triggers === [] && $head['cost'] === null && $card->type !== 'Program'
            ? $this->triggers->read($body)
            : null;
        if ($read !== null) {
            [$trigger, $body] = $read;
            $triggers[] = $trigger;
        }
        // A trigger in plain text inside the effect is a trigger the effect creates: in a Program's text (4.14), or
        // after a trigger keyword, whose effect the whole paragraph is (10.1.3, ADR 0539).
        $delays = $card->type === 'Program' || \in_array('keyword', array_column($head['triggers'], 'kind'), true);
        $effects = [];
        foreach (self::sentences($body) as $sentence) {
            $effects = [...$effects, ...$this->clauses->read($sentence, $card->slug, $delays)];
        }
        if ($effects === []) {
            $effects = [['kind' => 'unparsed', 'text' => $body === '' ? $line['text'] : $body]];
        }
        $effects = self::discardedCard(self::searchedSources(self::ellipsis($effects)));
        [$condition, $effects] = $triggers === [] ? [null, $effects] : self::intervening($effects, $body);
        [$costChanges, $effects] = self::costChanges($effects);
        $line['ability'] = ['triggers' => $triggers, 'quick' => $head['quick'], 'cost' => $head['cost']]
            + ($costChanges === [] ? [] : ['costChanges' => $costChanges])
            + ['condition' => $condition, 'effects' => $effects];
        $genre = $this->genre($triggers, $head['cost'], $body, $effects, $card);

        return self::line($line, $genre, self::status($line['ability']));
    }

    /**
     * @param list<array<string, mixed>>     $triggers
     * @param array<string, mixed>|null      $cost
     * @param list<array<string, mixed>>     $effects
     */
    private function genre(array $triggers, ?array $cost, string $body, array $effects, AstCard $card): string
    {
        if (preg_match('/\bwould\b/i', $body) === 1 || self::mentionsWould($triggers)) {
            return 'replacement';
        }
        if ($triggers !== []) {
            return 'triggered';
        }
        if ($cost !== null) {
            return 'activated';
        }
        if ($card->type === 'Program' && $effects !== []) {
            return 'program_effect';
        }

        return 'persistent';
    }

    /**
     * The `//` line: the options of the choice the line above poses (10.31), each read as its own sentences.
     *
     * @param array<string, mixed> $line
     *
     * @return array<string, mixed>
     */
    private function options(array $line, string $body, AstCard $card): array
    {
        $options = [];
        foreach (explode(' // ', $body) as $option) {
            $effects = [];
            foreach (self::sentences($option) as $sentence) {
                $effects = [...$effects, ...$this->clauses->read($sentence, $card->slug, $card->type === 'Program')];
            }
            $options[] = ['text' => trim($option), 'effects' => $effects];
        }
        $line['options'] = $options;

        return self::line($line, 'choice_options', self::status($options));
    }

    /**
     * The braced terms and the activation cost at the head of the line, in the printed order (10.19.3).
     *
     * @return array{0: Head, 1: string}
     */
    private function head(string $text): array
    {
        $head = ['triggers' => [], 'quick' => false, 'cost' => null, 'keywords' => []];
        $rest = $text;
        $cost = [];
        while (preg_match('/^(?:(\{[^{}]+\}:?)|(\d+) €\$,?)\s*/u', $rest, $m) === 1) {
            $id = $m[1] !== '' ? $this->vocabulary->keyword($m[1]) : null;
            $role = $id === null ? (($m[2] ?? '') !== '' ? 'eddies' : null) : (self::HEAD[$id] ?? null);
            if ($role === null) {
                break;
            }
            match ($role) {
                'trigger' => $head['triggers'][] = ['kind' => 'keyword', 'keyword' => $id],
                'quick' => $head['quick'] = true,
                'keyword' => $head['keywords'][] = (string) $id,
                default => $cost[] = [$role, trim($m[0]), (int) ($m[2] ?? 0)],
            };
            $rest = substr($rest, \strlen($m[0]));
        }
        if ($cost !== []) {
            $head['cost'] = [
                'eddies' => self::eddies($cost),
                'spend' => \in_array('cost', array_column($cost, 0), true),
                'text' => rtrim(implode(' ', array_column($cost, 1)), ':'),
            ];
        }

        return [$head, trim($rest)];
    }

    /** @param list<array{0: string, 1: string, 2: int}> $cost */
    private static function eddies(array $cost): ?int
    {
        foreach ($cost as [$role, , $amount]) {
            if ($role === 'eddies') {
                return $amount;
            }
        }

        return null;
    }

    /**
     * The parentheses of a line, kept word for word and taken out of what is compiled.
     *
     * @return array{0: string, 1: list<string>}
     */
    private static function reminders(string $body): array
    {
        // `☆ (Street Cred)` is the printed form of a general term (11.2, ADR 0533), not a reminder.
        $pattern = '/(?<!☆ )(?<!☆)\s*\(([^()]+)\)/u';
        preg_match_all($pattern, $body, $matches);
        $rest = trim((string) preg_replace($pattern, '', $body));

        return [$rest, array_map('trim', $matches[1])];
    }

    /** @return list<string> */
    private static function sentences(string $body): array
    {
        return array_values(array_filter(
            preg_split('/(?<=\.)\s+(?=\S)/', trim($body)) ?: [],
            static fn (string $sentence): bool => trim($sentence) !== '',
        ));
    }

    /**
     * « When X, if Y, Z » / « {Play} If Y, Z » — a condition beyond the trigger, checked when the effect resolves
     * (10.16.1.1), is the ability's when every node of the first sentence carries it.
     *
     * @param list<array<string, mixed>> $effects
     *
     * @return array{0: array<string, mixed>|null, 1: list<array<string, mixed>>}
     */
    private static function intervening(array $effects, string $body): array
    {
        $condition = $effects[0]['condition'] ?? null;
        if (preg_match('/^if /i', $body) !== 1 || !\is_array($condition) || \count($effects) !== 1) {
            return [null, $effects];
        }
        unset($effects[0]['condition']);

        return [$condition, $effects];
    }

    /**
     * « Defeat a rival Unit with power 4 or less. You may defeat 2 instead … » — a target that is only a number,
     * replacing an instruction of the same verb, counts what that instruction targets.
     *
     * @param list<array<string, mixed>> $effects
     *
     * @return list<array<string, mixed>>
     */
    private static function ellipsis(array $effects): array
    {
        foreach ($effects as $i => $effect) {
            $target = $effect['target'] ?? null;
            $previous = $effects[$i - 1] ?? null;
            if ($i === 0 || ($effect['link'] ?? null) !== 'instead' || !\is_array($target) || !\is_array($previous)
                || array_diff(array_keys($target), ['count', 'text']) !== [] || !isset($target['count'])
                || ($previous['verb'] ?? null) !== ($effect['verb'] ?? false)
                || !\is_array($previous['target'] ?? null)) {
                continue;
            }
            $shape = array_diff_key($previous['target'], ['quantifier' => true, 'count' => true, 'text' => true]);
            $effects[$i]['target'] = ['count' => $target['count']] + $shape + ['text' => $target['text']];
        }

        return $effects;
    }

    /**
     * « Search the top 3 cards of your deck. Reveal a Gear and add it to your hand. » — after a `search`, a `reveal`
     * or an `add` of the same paragraph whose target is described rather than designated (no renvoi, no zone, no
     * source) chooses among the searched cards: its `source` is the search's target, as for River Ward (ADR 0537).
     *
     * @param list<array<string, mixed>> $effects
     *
     * @return list<array<string, mixed>>
     */
    private static function searchedSources(array $effects): array
    {
        $searched = null;
        foreach ($effects as $i => $effect) {
            if (($effect['verb'] ?? null) === 'search' && \is_array($effect['target'] ?? null)) {
                $searched = $effect['target'];
                continue;
            }
            $target = $effect['target'] ?? null;
            if ($searched === null || !\in_array($effect['verb'] ?? null, ['reveal', 'add'], true)
                || !\is_array($target) || isset($target['ref']) || isset($target['zone'])
                || isset($effect['source']) || isset($effect['from'])) {
                continue;
            }
            $effects[$i]['source'] = $searched;
        }

        return $effects;
    }

    /**
     * « A Rival discards 1. If the card's cost equals … » — « the card », with no other word, in the node that follows
     * a `discard` instruction of the same paragraph is the card that instruction discarded: it is said as « the
     * discarded card » is (`verb: discard`, ADR 0545). Nothing else is resolved: a renvoi (« it », « that card »)
     * stays a `ref`, and « the card » after another verb (reveal, trash, add) or further than the next node is left
     * as printed.
     *
     * @param list<array<string, mixed>> $effects
     *
     * @return list<array<string, mixed>>
     */
    private static function discardedCard(array $effects): array
    {
        foreach ($effects as $i => $effect) {
            if ($i > 0 && ($effects[$i - 1]['kind'] ?? null) === 'instruction'
                && ($effects[$i - 1]['verb'] ?? null) === 'discard') {
                $effects[$i] = self::theDiscardedCard($effect);
            }
        }

        return $effects;
    }

    /**
     * @param array<mixed> $node
     *
     * @return array<mixed>
     */
    private static function theDiscardedCard(array $node): array
    {
        if (array_diff_key($node, ['quantifier' => true, 'types' => true, 'text' => true]) === []
            && ($node['quantifier'] ?? null) === 'the' && ($node['types'] ?? null) === ['card']) {
            return ['quantifier' => 'the', 'verb' => 'discard', 'types' => ['card'], 'text' => $node['text']];
        }
        foreach ($node as $key => $child) {
            if (\is_array($child)) {
                $node[$key] = self::theDiscardedCard($child);
            }
        }

        return $node;
    }

    /** @param list<array<string, mixed>> $triggers */
    private static function mentionsWould(array $triggers): bool
    {
        foreach ($triggers as $trigger) {
            if (($trigger['event']['would'] ?? false) === true) {
                return true;
            }
        }

        return false;
    }

    /**
     * What playing this card or activating this effect costs, modified or replaced (« Play this Unit for -1 €$ for
     * each … », « If your fixer area is empty, play this Program for 1 €$ », « This effect costs -1 €$ for each … »):
     * paid while playing the card or activating the effect (10.19.1, 11.1, 11.1.2.1), never resolved (10.2). Such a
     * sentence leaves the effects for `costChanges`, wherever it stands in its paragraph.
     *
     * @param list<array<string, mixed>> $effects
     *
     * @return array{0: list<array<string, mixed>>, 1: list<array<string, mixed>>} the cost changes, the effects
     */
    private static function costChanges(array $effects): array
    {
        $changes = [];
        $rest = [];
        foreach ($effects as $effect) {
            $self = ($effect['kind'] ?? null) === 'instruction' && match ($effect['verb'] ?? null) {
                'play' => ($effect['target']['ref'] ?? null) === 'this' && !isset($effect['from'])
                    && (isset($effect['amount']) || isset($effect['costChange'])),
                'cost' => ($effect['actor']['ref'] ?? null) === 'this',
                default => false,
            };
            if ($self) {
                $changes[] = $effect;
            } else {
                $rest[] = $effect;
            }
        }

        return [$changes, $rest];
    }

    /** `unparsed` when any node below carries that kind ; `read` otherwise. */
    public static function status(mixed $node): string
    {
        if (!\is_array($node)) {
            return 'read';
        }
        if (($node['kind'] ?? null) === 'unparsed') {
            return 'unparsed';
        }
        foreach ($node as $child) {
            if (self::status($child) === 'unparsed') {
                return 'unparsed';
            }
        }

        return 'read';
    }

    /**
     * @param array<string, mixed> $line
     *
     * @return array<string, mixed>
     */
    private static function line(array $line, string $genre, string $status): array
    {
        return ['index' => $line['index'], 'text' => $line['text'], 'genre' => $genre, 'rule' => self::GENRES[$genre],
            'status' => $status] + $line;
    }
}
