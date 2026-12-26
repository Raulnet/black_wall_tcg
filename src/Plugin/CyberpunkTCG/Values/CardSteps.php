<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Values;

/**
 * Every {@see CardStep} of a card, in printed order (cyberpunk E16/2.2): the ways to use it, read from its printed
 * fields, then each line of its CardAst — the cost of an effect, the keywords, the instructions, those of an option, of
 * a delayed trigger and of a granted effect included.
 *
 * What the compiler did not read is not a step: {@see unread()} lists it word for word.
 */
final class CardSteps
{
    /** The triggers that can happen during the rival's turn whatever the card says: a reaction, a call, a defeat. */
    private const array RIVAL_TURN = ['call', 'defeated'];

    /** @var list<CardStep> */
    private array $steps = [];

    /** @var list<array{line: int, text: string}> */
    private array $unread = [];

    /** @param array{printed: array<string, mixed>, ast: array<string, mixed>} $card an entry of the tracked export */
    public function __construct(private readonly array $card)
    {
        foreach (PrintedWays::of($card['printed'], $card['ast']['lines']) as $way) {
            $this->steps[] = $way;
        }
        foreach ($card['ast']['lines'] as $line) {
            'not_ability' === $line['status'] || $this->line($line);
            $this->unparsed($line, $line['index']);
        }
    }

    /** @return list<CardStep> */
    public function all(): array
    {
        return $this->steps;
    }

    /** @return list<array{line: int, text: string}> */
    public function unread(): array
    {
        return $this->unread;
    }

    /** @param array<string, mixed> $line */
    private function line(array $line): void
    {
        $context = ['card' => [strtolower($this->card['printed']['card_type'])], 'genre' => [$line['genre']]];
        foreach ($line['keywords'] ?? [] as $keyword) {
            $facts = ['part' => ['keyword'], 'keyword' => [$keyword]] + $context;
            $this->steps[] = new CardStep($line['index'], $line['text'], $facts, [], ['kind' => 'keyword']);
        }
        $ability = $line['ability'] ?? null;
        if (null === $ability) {
            return;
        }
        $triggers = array_map(self::trigger(...), array_values($ability['triggers']));
        $inRivalTurn = $ability['quick'] || [] !== array_intersect($triggers, self::RIVAL_TURN);
        $context += ['trigger' => $triggers, 'rival_turn' => $inRivalTurn ? ['yes'] : []];
        $on = array_filter([
            'kind' => $line['genre'],
            'triggers' => $triggers,
            'text' => implode(' ', array_filter(array_column($ability['triggers'], 'text'))),
            'quick' => $ability['quick'],
            'cost' => $ability['cost']['text'] ?? null,
        ]);
        if (null !== $ability['cost']) {
            $facts = ['part' => ['activation'], 'sell_tag' => [$this->sellTag()]] + $context;
            $this->steps[] = new CardStep($line['index'], $ability['cost']['text'], $facts, $ability['cost'], $on);
        }
        $walk = new CardStep($line['index'], $line['text'], $context, [], $on, self::when($ability['condition']), $ability);
        $this->nodes($ability['costChanges'] ?? [], 'cost_change', $walk);
        $this->nodes($ability['effects'], 'effect', $walk);
    }

    /**
     * @param list<array<string, mixed>> $nodes
     * @param CardStep                   $walk  the line, what makes it happen and what it already depends on
     */
    private function nodes(array $nodes, string $part, CardStep $walk): void
    {
        foreach ($nodes as $node) {
            $contingent = [...$walk->contingent, ...self::contingencies($node)];
            $on = $walk->on;
            $facts = ['part' => [$part]] + $walk->facts;
            if ('delayed' === $node['kind']) {
                $on = ['triggers' => [$node['trigger']['timing']], 'text' => $node['trigger']['text']] + $on;
                $facts = ['trigger' => [$node['trigger']['timing']]] + $facts;
            }
            if ('instruction' === $node['kind']) {
                $read = StepFacts::of($node, $walk->ability, $facts);
                $this->steps[] = new CardStep($walk->line, $node['text'], $read, $node, $on, $contingent, $walk->ability);
            }
            $inner = new CardStep($walk->line, $walk->text, $facts, [], $on, $contingent, $walk->ability);
            $this->nodes($node['effects'] ?? [], $part, $inner);
            $this->options($node, $part, $inner);
        }
    }

    /** @param array<string, mixed> $node */
    private function options(array $node, string $part, CardStep $walk): void
    {
        foreach ($node['options'] ?? [] as $option) {
            $chosen = 'choice' === $node['kind'] && 'both' !== $node['mode'];
            $contingent = $chosen ? [['kind' => 'choice', 'text' => $option['text']]] : [];
            $this->nodes($option['effects'], $part, new CardStep(
                $walk->line,
                $walk->text,
                $walk->facts,
                [],
                $walk->on,
                [...$walk->contingent, ...$contingent],
                $walk->ability,
            ));
        }
    }

    /**
     * What the compiler did not read, at any depth, and the options of a line no choice waits for.
     *
     * @param array<mixed> $node
     */
    private function unparsed(array $node, int $line): void
    {
        if ('unparsed' === ($node['kind'] ?? null)) {
            $this->unread[] = ['line' => $line, 'text' => $node['text']];
        }
        if ('choice_options' === ($node['genre'] ?? null) && !isset($node['ofLine'])) {
            $this->unread[] = ['line' => $line, 'text' => $node['text']];
        }
        foreach ($node as $child) {
            \is_array($child) && $this->unparsed($child, $line);
        }
    }

    /**
     * What a node depends on: its condition, a « may », and the instruction before it (« If you do », « instead »).
     *
     * @param array<string, mixed> $node
     *
     * @return list<array{kind: string, text: string}>
     */
    private static function contingencies(array $node): array
    {
        $contingent = self::when($node['condition'] ?? null);
        if ('may' === ($node['modality'] ?? null)) {
            $contingent[] = ['kind' => 'optional', 'text' => $node['text']];
        }
        if (\in_array($node['link'] ?? null, ['if_you_do', 'otherwise', 'instead'], true)) {
            $contingent[] = ['kind' => $node['link'], 'text' => $node['text']];
        }

        return $contingent;
    }

    /**
     * @param array<string, mixed>|null $condition
     *
     * @return list<array{kind: string, text: string}>
     */
    private static function when(?array $condition): array
    {
        if (null === $condition) {
            return [];
        }

        return [['kind' => ($condition['negated'] ?? false) ? 'unless' : 'condition', 'text' => $condition['text']]];
    }

    /** @param array<string, mixed> $trigger */
    private static function trigger(array $trigger): string
    {
        return $trigger['keyword'] ?? $trigger['timing'] ?? 'unread';
    }

    private function sellTag(): string
    {
        return $this->card['printed']['is_eddiable'] ? 'yes' : 'no';
    }
}
