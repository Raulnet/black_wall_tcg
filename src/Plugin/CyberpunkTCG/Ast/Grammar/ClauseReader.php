<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast\Grammar;

use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstVocabulary;

/**
 * **A sentence of an effect → its nodes, in order** (cyberpunk E2/2.1). It reads, outside in: a recorded doubt (the
 * sentence stays `unparsed` and names its question), a link to the previous instruction (« Then, », « If you do, »,
 * « Otherwise, »), a condition at its head (« If X, … ») or at its tail (« … if X », « … unless X »), a choice, « you
 * may », the modifiers, and the instruction itself ; two instructions joined by « and » or « , then » are read
 * apart. A sentence no path reads whole is one `unparsed` node with its exact text — never a guess.
 */
final class ClauseReader
{
    /** Links at the head of a sentence, by the field value they set. */
    private const LINKS = ['then' => 'Then, ', 'if_you_do' => 'If you do, ', 'otherwise' => 'Otherwise, '];

    /** What a clause may open on, read off before its modifiers: [field, value]. */
    private const PREFIXES = ['/^(?:you )?may (.+)$/i' => ['modality', 'may'], '/^also (.+)$/i' => ['link', 'also']];

    /** [template, mode, fixed fields] — the choices of effects (10.31). */
    private const CHOICES = [
        ['@choose one effect', 'one', []],
        ['@choose both', 'both', []],
        ['{A} instead @choose one effect for you', 'one', ['link' => 'instead']],
        ['{A} @choose whether {T}', 'whether', []],
    ];

    public function __construct(
        private readonly CyberpunkAstVocabulary $vocabulary,
        private readonly TemplateMatcher $matcher,
        private readonly InstructionReader $instructions,
        private readonly ConditionReader $conditions,
        private readonly ModifierReader $modifiers,
        private readonly NounPhraseReader $phrases,
        private readonly TriggerReader $triggers,
    ) {
    }

    /**
     * @param bool $delays whether a trigger in plain text may open a `delayed` node: in a Program's text (4.14), or
     *                     after a trigger keyword in the same paragraph (10.1.3, ADR 0539) — elsewhere it stays unread
     *
     * @return list<array<string, mixed>> the sentence's nodes; one `unparsed` node when it does not read
     */
    public function read(string $sentence, string $slug, bool $delays = false): array
    {
        $text = rtrim(trim($sentence), '.');
        $question = $this->vocabulary->question($slug, $text);
        if ($question !== null) {
            return [['kind' => 'unparsed', 'text' => $text, 'question' => $question]];
        }
        $nodes = $this->clause($text);
        if ($nodes === null || (!$delays && self::delays($nodes))) {
            return [['kind' => 'unparsed', 'text' => $text]];
        }

        return self::trashAction(self::searched($nodes));
    }

    /**
     * « Trash the top card of your deck » is the Trash action (11.10.2 : reveal the top card of your deck and move it
     * to your trash), said with its target: it is read as `trash N`, the action N times (11.10.2.1, ADR 0536) — a
     * `trash` with a `target` stays the placing in the trash of cards designated otherwise (ADR 0537).
     *
     * @param list<array<string, mixed>> $nodes
     *
     * @return list<array<string, mixed>>
     */
    private static function trashAction(array $nodes): array
    {
        foreach ($nodes as $i => $node) {
            $target = $node['target'] ?? null;
            if (($node['verb'] ?? null) !== 'trash' || !\is_array($target) || isset($node['source'])
                || ($target['position'] ?? null) !== 'top' || ($target['zone'] ?? null) !== 'deck'
                || ($target['owner'] ?? null) !== 'you') {
                continue;
            }
            unset($node['target']);
            $nodes[$i] = ['kind' => 'instruction', 'verb' => 'trash', 'amount' => ['value' => $target['count']]] + $node;
        }

        return $nodes;
    }

    /** @param array<mixed> $nodes */
    private static function delays(array $nodes): bool
    {
        foreach ($nodes as $node) {
            if (\is_array($node) && (($node['kind'] ?? null) === 'delayed' || self::delays($node))) {
                return true;
            }
        }

        return false;
    }

    /**
     * « search the top 2 cards of your deck and trash 1 » — a `trash N` that follows a `search` in the same sentence
     * is not the Trash action (11.10.2.1) but bears on the searched cards: the player chooses N of them for the
     * trash, the others return to the top of the deck (11.17.2, ADR 0536, ADR 0537). Its target is N cards, its
     * source the searched ones.
     *
     * @param list<array<string, mixed>> $nodes
     *
     * @return list<array<string, mixed>>
     */
    private static function searched(array $nodes): array
    {
        $searched = null;
        foreach ($nodes as $i => $node) {
            if (($node['verb'] ?? null) === 'search' && \is_array($node['target'] ?? null)) {
                $searched = $node['target'];
                continue;
            }
            $amount = $node['amount'] ?? null;
            if ($searched === null || ($node['verb'] ?? null) !== 'trash' || isset($node['target'])
                || !\is_array($amount) || array_keys($amount) !== ['value'] || !\is_int($amount['value'])) {
                continue;
            }
            unset($node['amount'], $node['kind'], $node['verb']);
            $nodes[$i] = ['kind' => 'instruction', 'verb' => 'trash',
                'target' => ['count' => $amount['value'], 'text' => (string) $amount['value']],
                'source' => $searched] + $node;
        }

        return $nodes;
    }

    /** @return list<array<string, mixed>>|null */
    private function clause(string $text): ?array
    {
        foreach (self::LINKS as $link => $prefix) {
            if (stripos($text, $prefix) === 0) {
                $nodes = $this->clause(substr($text, \strlen($prefix)));

                return $nodes === null ? null : self::with($nodes, 'link', $link, true);
            }
        }
        if (preg_match('/^if /i', $text) === 1) {
            return $this->headCondition($text);
        }
        $delayed = $this->delayed($text) ?? $this->atMoment($text);
        if ($delayed !== null) {
            return [$delayed];
        }
        $node = $this->single($text);
        if ($node !== null) {
            return [$node];
        }

        return $this->tailCondition($text) ?? $this->compound($text);
    }

    /**
     * « If X, Y » : every comma is tried, left to right, until the condition and what follows both read.
     *
     * @return list<array<string, mixed>>|null
     */
    private function headCondition(string $text): ?array
    {
        $offset = 0;
        while (($comma = strpos($text, ', ', $offset)) !== false) {
            $offset = $comma + 1;
            $condition = $this->conditions->read(substr($text, 3, $comma - 3));
            $nodes = $condition === null ? null : $this->clause(substr($text, $comma + 2));
            if ($condition !== null && $nodes !== null) {
                return self::with($nodes, 'condition', self::forward($condition, $nodes), false);
            }
        }

        return null;
    }

    /**
     * « Y if X », « Y unless X » — the last « if » or « unless » first.
     *
     * @return list<array<string, mixed>>|null
     */
    private function tailCondition(string $text): ?array
    {
        if (preg_match('/^(.+) (if|unless) (.+)$/i', $text, $m) !== 1) {
            return null;
        }
        $condition = $this->conditions->read($m[3]);
        $nodes = $condition === null ? null : $this->clause($m[1]);
        if ($condition === null || $nodes === null) {
            return null;
        }
        if (strtolower($m[2]) === 'unless') {
            $condition = ['negated' => true] + $condition;
        }

        return self::with($nodes, 'condition', self::forward($condition, $nodes), false);
    }

    /**
     * « A, then B », « A and B » — the right half borrows the left's actor when it has none (« Each player discards
     * their hand and may draw 5 »).
     *
     * @return list<array<string, mixed>>|null
     */
    private function compound(string $text): ?array
    {
        foreach ([', then ' => 'then', ' and ' => null, ' to ' => 'if_you_do'] as $joint => $link) {
            $offset = 0;
            while (($at = stripos($text, $joint, $offset)) !== false) {
                $offset = $at + 1;
                $left = $this->clause(substr($text, 0, $at));
                $right = $left === null ? null : $this->clause(substr($text, $at + \strlen($joint)));
                if ($left !== null && $right === null && $link === null) {
                    $right = $this->elided(substr($text, 0, $at), $left, substr($text, $at + \strlen($joint)));
                }
                if ($left !== null && $right !== null) {
                    $actor = $left[\count($left) - 1]['actor'] ?? null;
                    if ($actor !== null && !isset($right[0]['actor'])) {
                        $right[0]['actor'] = $actor;
                    }

                    return [...$left, ...self::joined($left[\count($left) - 1], $right, $link)];
                }
            }
        }

        return null;
    }

    /**
     * « Spend this Unit and a rival Unit » — a second target coordinated to the first: the right half is the left
     * half's verb said again (the printed word, only when it is a form of the left instruction's verb), so that both
     * targets undergo the same instruction, two nodes and never an `object`.
     *
     * @param list<array<string, mixed>> $left
     *
     * @return list<array<string, mixed>>|null
     */
    private function elided(string $leftText, array $left, string $right): ?array
    {
        $verb = strtok(trim($leftText), ' ');
        $last = $left[\count($left) - 1];
        if ($verb === false || ($last['kind'] ?? null) !== 'instruction' || isset($last['actor'])
            || $this->vocabulary->idFor('verbs', $verb) !== ($last['verb'] ?? null)) {
            return null;
        }

        $nodes = $this->clause($verb.' '.trim($right));
        if ($nodes !== null) {
            $nodes[0]['text'] = trim($right);
        }

        return $nodes;
    }

    /**
     * How the right half of a compound links to the left one.
     *
     * - « A, then B » : `then` ; « pay N €$ to B » : `if_you_do`, B happening only if the payment did.
     * - « you may A and B » : the « may » bears on both verbs, one optional choice — B is `if_you_do` of A, so that
     *   both happen or neither (« you may ignore the result and reroll it once », ADR 0522, ADR 0523).
     * - « pay N €$ to B instead » : what B replaces cannot be the payment that allows it, but the action the `would`
     *   event of the replacement effect awaits (10.24) — B is `if_you_do` of the payment, with `insteadOf: event`.
     *
     * @param array<string, mixed>       $left  the last node of the left half
     * @param list<array<string, mixed>> $right
     *
     * @return list<array<string, mixed>>
     */
    private static function joined(array $left, array $right, ?string $link): array
    {
        if ($link === null && ($left['modality'] ?? null) === 'may'
            && !isset($right[0]['modality']) && !isset($right[0]['link'])) {
            $link = 'if_you_do';
        }
        if ($link === 'if_you_do' && ($right[0]['link'] ?? null) === 'instead') {
            $right[0]['link'] = 'if_you_do';
            $right[0]['insteadOf'] = 'event';
        }

        return $link === null ? $right : self::with($right, 'link', $link, true);
    }

    /**
     * « The next time a friendly Unit loses a fight this turn, defeat the opposing rival Unit » inside an effect: a
     * trigger the effect creates, and what it does when it fires — unless what follows is a permission for the very
     * action the trigger awaits ({@see self::permission()}).
     *
     * @return array<string, mixed>|null
     */
    private function delayed(string $text): ?array
    {
        $read = $this->triggers->read($text);
        if ($read === null || ($read[0]['event']['kind'] ?? null) === 'unparsed') {
            return null;
        }
        $effects = $this->clause($read[1]);
        if ($effects === null) {
            return null;
        }

        return self::permission($read[0], $effects, $text)
            ?? ['kind' => 'delayed', 'trigger' => $read[0], 'effects' => $effects, 'text' => $text];
    }

    /**
     * « The next time this Unit attacks this turn, it may attack ready Units » — what follows « the next time X »
     * allows the very action X awaits: an effect that action triggered would become pending only after it is
     * declared (9.5), too late to change it, so the sentence is no delayed trigger but a permission (9.3.2.3) bounded
     * to the next occurrence of that action this turn (ADR 0543). It is said as every permission is (`modality:
     * can`), and `bound` carries the occurrence it is valid for.
     *
     * @param array<string, mixed>       $trigger
     * @param list<array<string, mixed>> $effects
     *
     * @return array<string, mixed>|null
     */
    private static function permission(array $trigger, array $effects, string $text): ?array
    {
        $allowed = $effects[0];
        $event = $trigger['event'] ?? null;
        if (($trigger['timing'] ?? null) !== 'next_time_this_turn' || \count($effects) !== 1 || !\is_array($event)
            || ($allowed['kind'] ?? null) !== 'instruction' || $event['verbs'] !== [$allowed['verb'] ?? null]
            || !\in_array($allowed['modality'] ?? null, ['may', 'can'], true) || isset($allowed['link'])) {
            return null;
        }
        unset($allowed['text']);
        $allowed['modality'] = 'can';

        return $allowed + ['bound' => ['timing' => 'next_time_this_turn', 'event' => $event,
            'text' => $trigger['text']], 'text' => $text];
    }

    /**
     * « defeat it at the end of this turn » — an instruction said at a moment of the turn is a trigger the effect
     * creates for that moment (8.16.1): a `delayed` node, never a duration (ADR 0544).
     *
     * @return array<string, mixed>|null
     */
    private function atMoment(string $text): ?array
    {
        $timings = $this->vocabulary->alternation('durations:timing');
        if (preg_match('/^(.+) ('.$timings.')$/i', $text, $m) !== 1) {
            return null;
        }
        $trigger = $this->triggers->moment($m[2]);
        $effects = $trigger === null ? null : $this->clause($m[1]);

        return $effects === null
            ? null
            : ['kind' => 'delayed', 'trigger' => $trigger, 'effects' => $effects, 'text' => $text];
    }

    /**
     * « If that Unit steals or fights, defeat it at the end of this turn » — an event the condition of a delayed
     * trigger awaits, with no window printed, counts only once the effect that poses it has resolved: an effect
     * follows the chain, it never looks back before its own resolution (ADR 0544). `since: resolution` says it.
     *
     * @param array<string, mixed>       $condition
     * @param list<array<string, mixed>> $nodes     what the condition bears on
     *
     * @return array<string, mixed>
     */
    private static function forward(array $condition, array $nodes): array
    {
        $delayed = array_filter($nodes, static fn (array $node): bool => ($node['kind'] ?? null) === 'delayed');
        if ($delayed === [] || ($condition['test'] ?? null) !== 'event' || isset($condition['event']['duration'])) {
            return $condition;
        }
        $text = $condition['text'];
        unset($condition['text']);

        return $condition + ['since' => 'resolution', 'text' => $text];
    }

    /** @return array<string, mixed>|null one instruction or one choice, its modifiers read */
    private function single(string $text): ?array
    {
        [$core, $modifiers] = $this->modifiers->read($text);
        foreach (self::PREFIXES as $prefix => $field) {
            if (preg_match($prefix, $core, $m) === 1) {
                $core = $m[1];
                $modifiers[$field[0]] = $field[1];
            }
        }
        $node = $this->choice($core) ?? $this->instructions->read($core);
        if ($node === null) {
            return null;
        }
        foreach ($modifiers as $field => $value) {
            if (!isset($node[$field])) {
                $node[$field] = $value;
            }
        }
        $node['text'] = $text;

        return $node;
    }

    /** @return array<string, mixed>|null */
    private function choice(string $core): ?array
    {
        foreach (self::CHOICES as [$template, $mode, $fixed]) {
            foreach ($this->matcher->match($template, $core) as $slots) {
                $node = ['kind' => 'choice', 'mode' => $mode] + $fixed;
                if (isset($slots['A'])) {
                    $chooser = $this->phrases->read($slots['A']);
                    if ($chooser === null) {
                        continue;
                    }
                    $node['chooser'] = $chooser;
                }
                $options = isset($slots['T']) ? $this->options($slots['T']) : [];
                if ($options !== null) {
                    return $node + ['options' => $options];
                }
            }
        }

        return null;
    }

    /**
     * « whether you add them to your hand or trash them » — two imperatives of the player resolving, split at the
     * first « or » both of whose halves read.
     *
     * @return list<array<string, mixed>>|null
     */
    private function options(string $whether): ?array
    {
        $offset = 0;
        while (($at = stripos($whether, ' or ', $offset)) !== false) {
            $offset = $at + 1;
            $options = [];
            foreach ([substr($whether, 0, $at), substr($whether, $at + 4)] as $option) {
                $nodes = $this->clause((string) preg_replace('/^you /i', '', trim($option)));
                if ($nodes !== null) {
                    $options[] = ['text' => trim($option), 'effects' => $nodes];
                }
            }
            if (\count($options) === 2) {
                return $options;
            }
        }

        return null;
    }

    /**
     * @param list<array<string, mixed>> $nodes
     *
     * @return list<array<string, mixed>>
     */
    private static function with(array $nodes, string $field, mixed $value, bool $firstOnly): array
    {
        foreach ($nodes as $i => $node) {
            if (($i === 0 || !$firstOnly) && !isset($node[$field])) {
                $nodes[$i][$field] = $value;
            }
        }

        return $nodes;
    }
}
