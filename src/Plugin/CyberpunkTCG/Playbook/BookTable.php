<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisRows;

/**
 * The tables a person reads of a playbook (cyberpunk E17/4.1, `document/playbook/README.md#lire`), one matchup and
 * one position at a time: the plays somebody played as the trees they are, the branch that follows the line marked,
 * then the counters of one card. It adds nothing up and ranks nothing: every number is one of the file, but the mean
 * value.
 *
 * Each play says its line in `library.json`, which is where its `cards` and `links` are copied from to set it aside.
 *
 * @phpstan-import-type Node from StartWeight
 */
final readonly class BookTable
{
    public const array CHAINS = [
        'Play', 'Liens', 'Parties', 'Victoires', 'Value', 'Par partie', 'Ligne', 'Issues', 'library.json',
    ];

    public const array COUNTERS = [
        'Counter', 'Forme', 'Cibles', 'Parties', 'Victoires', 'Pris', 'Vols retirés', 'library.json',
    ];

    /** What marks the branch the line follows. */
    private const string LINE = '◆';

    /**
     * @param array<string, Node>         $nodes    the chains and their starts, by name
     * @param array<string, list<string>> $children by the name of a start, `''` for the first cards
     * @param array<string, int>          $lines    where each play is in `library.json`, by name
     * @param array<string, mixed>        $playbook
     */
    private function __construct(
        private array $nodes,
        private array $children,
        private array $lines,
        private array $playbook,
    ) {
    }

    /**
     * @param array<string, mixed> $playbook
     * @param string               $library  the text of `library.json`, one play a line ({@see PlayLibrary::text()})
     *
     * @throws \InvalidArgumentException the playbook was not derived from it
     */
    public static function of(array $playbook, string $library): self
    {
        $read = json_decode($library, true, 512, \JSON_THROW_ON_ERROR);
        if ($playbook['library'] !== $read['fingerprint']) {
            throw new \InvalidArgumentException(\sprintf(
                'Le playbook de `%s` ne sort pas de cette bibliothèque : '
                .'`make cyberpunk-playbook-derive` les redérive ensemble.',
                $playbook['deck']['list'],
            ));
        }
        $first = (int) array_search('  "plays": [', explode("\n", $library), true) + 2;
        $lines = [];
        foreach ($read['plays'] as $rank => $play) {
            $lines[ComboLinks::name($play)] = $first + $rank;
        }
        $nodes = self::nodes($playbook);
        $children = [];
        foreach ($nodes as $name => $node) {
            $children[1 === \count($node['cards']) ? '' : ComboLinks::name(ComboLinks::start($node))][] = $name;
        }

        return new self($nodes, $children, $lines, $playbook);
    }

    /**
     * @param array<string, mixed> $playbook
     *
     * @return array<string, Node> its chains and their starts, by name, in the order of the library
     */
    private static function nodes(array $playbook): array
    {
        $nodes = [];
        // A counter of one card is in no tree.
        $chains = array_filter($playbook['plays'], static fn (array $play): bool => 1 !== \count($play['cards']));
        foreach ([...$playbook['starts'], ...$chains] as $row) {
            $nodes[ComboLinks::name($row)] = ['cards' => $row['cards'], 'links' => $row['links']];
        }
        uasort($nodes, static fn (array $one, array $other): int => SynthesisRows::compare(
            SynthesisRows::name($one, ['cards', 'links']),
            SynthesisRows::name($other, ['cards', 'links']),
        ));

        return $nodes;
    }

    /**
     * The chains somebody played in this matchup, each under its start.
     *
     * @return list<list<string>> the rows of {@see CHAINS}
     */
    public function chains(string $signature, string $position): array
    {
        $plays = $this->answers('plays', $signature, $position);
        $starts = $this->answers('starts', $signature, $position);
        $line = [];
        foreach ($starts as $name => $answer) {
            // From the end of its line back to the card that follows the start; none when it is already its whole line.
            for ($next = $answer['line'] ?? null; null !== $next && [] !== $next['cards']; $next = $before) {
                $before = ComboLinks::start($next);
                if (ComboLinks::name($before) === $name) {
                    $line[ComboLinks::name($next)] = true;
                }
            }
        }

        return $this->under('', 0, $plays, $starts, $line);
    }

    /** @return list<list<string>> the rows of {@see COUNTERS}: one a form, whose games are never added */
    public function counters(string $signature, string $position): array
    {
        $rows = [];
        foreach ($this->answers('plays', $signature, $position) as $name => $answer) {
            // A chain has its games; its counters are marks beside its value.
            foreach (isset($answer['games']) ? [] : $answer['counters'] ?? [] as $counter) {
                $rows[] = [
                    explode(' | ', $name)[0],
                    $counter['form'],
                    implode(', ', array_column($counter['reduced'], 'target')),
                    (string) $counter['games'],
                    (string) $counter['wins'],
                    (string) $counter['taken']['total'],
                    (string) ($counter['stealsRemoved']['total'] ?? '—'),
                    'l. '.$this->lines[$name],
                ];
            }
        }

        return $rows;
    }

    /**
     * What each chain {@see chains()} gives a weight brings and costs (`document/playbook/README.md#etiquette`).
     *
     * @return array{labels: list<array{play: string, value: int, brings: string, costs: string}>, without: int} those
     *     whose weight carries the eight sums, in the order of the library, and how many do not
     */
    public function labels(string $signature, string $position): array
    {
        $labels = [];
        $without = 0;
        foreach ($this->answers('plays', $signature, $position) as $name => $answer) {
            // Eight zeros nobody played do not say that it brings nothing.
            if (0 === ($answer['games'] ?? 0)) {
                continue;
            }
            $label = ChainLabel::of($answer, $this->playbook['points']);
            if (null === $label) {
                ++$without;
                continue;
            }
            $labels[] = [
                'play' => \sprintf(
                    '%s (%s)',
                    implode(' → ', $this->nodes[$name]['cards']),
                    ComboLinks::of($this->nodes[$name]['links']),
                ),
                'value' => $answer['value']['total'],
                'brings' => ChainLabel::text($label['brings']),
                'costs' => ChainLabel::text($label['costs']),
            ];
        }

        return ['labels' => $labels, 'without' => $without];
    }

    /** @return array{never: int, unwritten: int} the plays {@see chains()} and {@see counters()} leave out, and why */
    public function silent(string $signature, string $position): array
    {
        $answers = $this->answers('plays', $signature, $position);

        return [
            'never' => \count(array_filter($answers, static fn (array $of): bool => 0 === ($of['games'] ?? null))),
            'unwritten' => \count(array_filter($answers, static fn (array $of): bool => 'unwritten' === $of['answer'])),
        ];
    }

    /**
     * @param array<string, array<string, mixed>> $plays
     * @param array<string, array<string, mixed>> $starts
     * @param array<string, true>                 $line
     *
     * @return list<list<string>>
     */
    private function under(string $start, int $depth, array $plays, array $starts, array $line): array
    {
        $rows = [];
        foreach ($this->children[$start] ?? [] as $name) {
            $below = $this->under($name, $depth + 1, $plays, $starts, $line);
            // One card may be a start and a counter. A play set aside for this list has no weight, but may be a start.
            $answer = (0 === $depth ? $starts[$name] : $plays[$name] ?? $starts[$name] ?? []);
            $games = $answer['games'] ?? 0;
            if (0 === $games && [] === $below) {
                continue;
            }
            $value = $answer['value']['total'] ?? null;
            $card = $this->nodes[$name]['cards'][$depth];
            $rows[] = [
                0 === $depth ? $card : str_repeat('  ', $depth).'→ '.$card,
                ComboLinks::of(ComboLinks::ofLast($this->nodes[$name])),
                (string) $games,
                (string) ($answer['wins'] ?? 0),
                null === $value ? '—' : (string) $value,
                null === $value || 0 === $games ? '—' : number_format($value / $games, 1, ',', ''),
                isset($line[$name]) ? self::LINE : '',
                self::outcomes($starts[$name]['outcomes'] ?? null),
                0 === $depth ? '' : 'l. '.$this->lines[$name],
            ];
            array_push($rows, ...$below);
        }

        return $rows;
    }

    /** @param array<string, mixed>|null $outcomes of a start, `null` when it is already its whole line, or no start */
    private static function outcomes(?array $outcomes): string
    {
        return null === $outcomes ? '' : \sprintf(
            'tenue %d, DRIFT %d, BREAK %d, fin %d',
            $outcomes['held']['games'],
            array_sum(array_column($outcomes['drifts'], 'games')),
            $outcomes['break']['games'],
            $outcomes['gameOver']['games'],
        );
    }

    /** @return array<string, array<string, mixed>> what each row of this key answers there, by name */
    private function answers(string $key, string $signature, string $position): array
    {
        $answers = [];
        foreach ($this->playbook[$key] as $row) {
            $answers[ComboLinks::name($row)] = array_column($row['matchups'], null, 'signature')[$signature][$position];
        }

        return $answers;
    }
}
