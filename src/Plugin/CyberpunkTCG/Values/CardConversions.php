<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Values;

/**
 * **The derived part of the values** (cyberpunk E16/2.2, `docs/VALUES.md#contrat`): for each default of
 * `Resources/Values/values.json` the cards that modulate it, and for each card what it consumes and what it brings.
 *
 * A pure function of two tracked files: the export of the CardAst and `Resources/Values/marks.json`, the only place
 * where a mark of the CardAst is tied to a default. What no mark takes is published, never guessed: the cards tied to no
 * default (`unfiled`), the instructions no mark matches (`unmatched`), the lines the compiler did not read (`unread`).
 *
 * @phpstan-import-type Move from Mark
 */
final class CardConversions
{
    public const string TRACKED = 'resources/card-conversions/cyberpunk_tcg.json';
    public const string VERSION = '1.0';

    private const int JSON = \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE;

    /** @var list<Mark> */
    private readonly array $marks;

    /** @var array<string, true> the marks at least one card has met */
    private array $used = [];

    /**
     * @param array<string, mixed> $table    `Resources/Values/marks.json`
     * @param array<string, mixed> $declared `Resources/Values/values.json`
     */
    public function __construct(private readonly array $table, private readonly array $declared)
    {
        $this->marks = array_map(Mark::of(...), array_values($table['marks']));
    }

    /**
     * @param array<string, mixed> $export `native/cyberpunk/data/cards.json`
     *
     * @return array<string, mixed> the artifact
     */
    public function derive(array $export): array
    {
        $this->used = [];
        $cards = array_map($this->card(...), array_values($export['cards']));
        $defaults = array_map(static fn (array $default): array => [
            'default' => $default['id'],
            'cards' => self::modulating($cards, $default['id']),
        ], $this->declared['defaults']);
        $of = static fn (string $status): array => array_column(
            array_filter($cards, static fn (array $card): bool => $card['status'] === $status),
            'card',
        );

        return [
            'schemaVersion' => self::VERSION,
            'game' => 'cyberpunk_tcg',
            'writtenBy' => 'php bin/console cyberpunk:values:cards',
            'computedFrom' => [
                'cards' => $export['header']['schemaVersion'],
                'marks' => $this->table['version'],
                'values' => $this->declared['version'],
            ],
            'counts' => [
                'cards' => \count($cards),
                'filed' => \count($of('filed')),
                'unfiled' => \count($of('unfiled')),
                'withoutText' => \count($of('without_text')),
                'unmatched' => array_sum(array_map(static fn (array $card): int => \count($card['unmatched'] ?? []), $cards)),
                'unread' => array_sum(array_map(static fn (array $card): int => \count($card['unread'] ?? []), $cards)),
            ],
            'idleMarks' => array_values(array_diff(array_column($this->marks, 'id'), array_keys($this->used))),
            'unfiled' => $of('unfiled'),
            'withoutText' => $of('without_text'),
            'defaults' => $defaults,
            'cards' => $cards,
        ];
    }

    /**
     * @param array{printed: array<string, mixed>, ast: array<string, mixed>} $entry
     *
     * @return array<string, mixed>
     */
    private function card(array $entry): array
    {
        $steps = new CardSteps($entry);
        $defaults = $conversions = $unmatched = [];
        foreach ($steps->all() as $step) {
            $matching = array_filter($this->marks, static fn (Mark $mark): bool => $mark->matches($step));
            foreach ($matching as $mark) {
                $this->used[$mark->id] = true;
                if (null !== $mark->default) {
                    $row = ['default' => $mark->default, 'how' => $mark->how] + (null === $step->line ? [] : ['line' => $step->line]);
                    \in_array($row, $defaults, true) || $defaults[] = $row;
                }
            }
            if ([] === $matching) {
                $unmatched[] = ['line' => $step->line, 'verb' => $step->facts['verb'][0] ?? $step->part(), 'text' => $step->text];
            }
            self::convert($conversions, $step, array_merge(...array_column($matching, 'moves')));
        }
        $hasText = [] !== array_filter($entry['ast']['lines'], static fn (array $line): bool => 'not_ability' !== $line['status']);

        return array_filter([
            'card' => $entry['printed']['slug'],
            'type' => $entry['printed']['card_type'],
            'status' => [] !== $defaults ? 'filed' : ($hasText ? 'unfiled' : 'without_text'),
            'defaults' => $defaults,
            'conversions' => array_values($conversions),
            'values' => self::values($conversions),
            'unmatched' => $unmatched,
            'unread' => $steps->unread(),
        ]);
    }

    /**
     * Adds the moves of a step to the conversion of what makes it happen: a way to use the card, or one of its lines.
     *
     * @param array<string, array<string, mixed>> $conversions
     * @param list<Move>                          $moves
     */
    private static function convert(array &$conversions, CardStep $step, array $moves): void
    {
        $played = $conversions['played'] ?? null;
        if ('cost_change' === $step->part() && 'play' === $step->instruction['verb'] && null !== $played) {
            // Son propre prix : le coût imprimé reste, et ce qui le change se lit à côté.
            $conversions['played']['moves'][0]['contingent'][] = ['kind' => 'cost_change', 'text' => $step->text];
        }
        foreach ($moves as $move) {
            $written = CardMove::of($step, $move);
            if (null === $written) {
                continue;
            }
            $contingent = [...$step->contingent, ...$written['contingent'] ?? []];
            unset($written['contingent']);
            $key = null === $step->line ? $step->part() : $step->line.'|'.json_encode($step->on, self::JSON);
            $conversions[$key] ??= (null === $step->line ? [] : ['line' => $step->line]) + ['on' => $step->on, 'moves' => []];
            $conversions[$key]['moves'][] = $written + ([] === $contingent ? [] : ['contingent' => $contingent]);
        }
    }

    /**
     * The values a card moves: whose, which way, and whether every line that does it depends on something. What its
     * printed fields do (`lines` empty) and what its text does are two rows.
     *
     * @param array<string, array<string, mixed>> $conversions
     *
     * @return list<array{value: string, who: string, direction: string, lines: list<int>, contingent: bool}>
     */
    private static function values(array $conversions): array
    {
        $values = [];
        foreach ($conversions as $conversion) {
            $lines = isset($conversion['line']) ? [$conversion['line']] : [];
            foreach ($conversion['moves'] as $move) {
                if (!isset($move['value'])) {
                    continue;
                }
                $direction = \in_array($move['direction'], ['gain', 'counts'], true) ? 'up' : 'down';
                $row = ['value' => $move['value'], 'who' => $move['who'], 'direction' => $direction];
                $key = implode('|', [...$row, [] === $lines ? 'printed' : 'text']);
                $values[$key] ??= $row + ['lines' => [], 'contingent' => true];
                $values[$key]['lines'] = array_values(array_unique([...$values[$key]['lines'], ...$lines]));
                $values[$key]['contingent'] = $values[$key]['contingent'] && isset($move['contingent']);
            }
        }

        return array_values($values);
    }

    /**
     * @param list<array<string, mixed>> $cards
     *
     * @return list<array{card: string, how: list<string>}>
     */
    private static function modulating(array $cards, string $default): array
    {
        $modulating = [];
        foreach ($cards as $card) {
            $rows = array_filter($card['defaults'] ?? [], static fn (array $row): bool => $row['default'] === $default);
            if ([] !== $rows) {
                $modulating[] = [
                    'card' => $card['card'],
                    'how' => array_values(array_unique(array_column($rows, 'how'))),
                ];
            }
        }

        return $modulating;
    }

    /**
     * The tracked bytes: one line per default and per card, so that a diff names the cards that moved.
     *
     * @param array<string, mixed> $artifact
     */
    public static function encode(array $artifact): string
    {
        $parts = [];
        foreach ($artifact as $key => $value) {
            $rows = \in_array($key, ['defaults', 'cards'], true)
                ? "[\n    ".implode(",\n    ", array_map(static fn (array $row): string => json_encode($row, self::JSON), $value))."\n  ]"
                : json_encode($value, self::JSON);
            $parts[] = '  '.json_encode($key, self::JSON).': '.$rows;
        }

        return "{\n".implode(",\n", $parts)."\n}\n";
    }
}
