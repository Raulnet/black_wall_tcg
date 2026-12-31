<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation;

use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboDefinition;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;

/**
 * The guard of what follows a BREAK (cyberpunk E18/2.2, `document/playbook/README.md#suite-break`): written on every
 * interrupted issue, of a journey and of the start of a chain, when it is asked and only then; each of its two facts makes
 * all the interrupted games by itself; a return says its card when it is `left`, and only then; and the new plan of a
 * journey is the step of its longer row that came too late. It reads rows their schema accepts, in an order
 * {@see SynthesisRows} holds.
 */
final class SynthesisAfter
{
    public const string PART = 'after';

    /** The two facts, each with the games it did not happen in. */
    private const array FACTS = ['opened' => 'notOpened', 'rejoined' => 'notRejoined'];

    /** @param array<string, mixed> $configuration */
    public static function isAsked(array $configuration): bool
    {
        return \in_array(self::PART, $configuration['synthesis'], true);
    }

    /**
     * @param array<string, mixed> $combos        those of a position
     * @param array<string, mixed> $configuration
     *
     * @return iterable<string, string>
     */
    public static function unanswered(array $combos, array $configuration, string $path): iterable
    {
        $asked = self::isAsked($configuration);
        $steps = $asked ? SynthesisJourneys::named($configuration) : [];
        foreach (self::issues($combos, $path) as $at => $issue) {
            if (isset($issue[self::PART]) !== ($asked && $issue['games'] > 0)) {
                yield $at => isset($issue[self::PART])
                    ? 'compté sans être demandé, ou sans partie interrompue'
                    : 'demandé, pas compté';
            }
            foreach ($asked ? $issue[self::PART]['opened'] ?? [] : [] as $step) {
                if (!isset($steps[SynthesisJourneys::name($step)])) {
                    yield $at.'.opened' => 'un pas qu\'aucun play nommé ne fait';
                }
            }
        }
    }

    /**
     * @param array<string, mixed> $combos those of a position
     *
     * @return iterable<string, string>
     */
    public static function violations(array $combos, string $path): iterable
    {
        foreach (self::issues($combos, $path) as $at => $issue) {
            foreach (isset($issue[self::PART]) ? self::FACTS : [] as $did => $not) {
                $after = $issue[self::PART];
                if (self::sum([...$after[$did], $after[$not]]) !== [$issue['games'], $issue['wins']]) {
                    yield \sprintf('%s.%s', $at, $did) => 'avec les parties sans lui, pas toutes les parties interrompues';
                }
                if ($after[$not]['wins'] > $after[$not]['games']) {
                    yield \sprintf('%s.%s', $at, $not) => 'plus de victoires que de parties';
                }
                foreach ($after[$did] as $row) {
                    yield from self::row($row, \sprintf('%s.%s', $at, $did));
                }
            }
        }
        foreach (SynthesisCombos::SEATS as $seat) {
            $rows = $combos[$seat][SynthesisJourneys::PART]['rows'] ?? [];
            yield from self::opened($rows, \sprintf('%s.%s.%s', $path, $seat, SynthesisJourneys::PART));
        }
    }

    /**
     * The new plan of a journey is the step of the row one step longer: its games are those `followed` does not count.
     *
     * @param list<array<string, mixed>> $rows the journeys of a seat
     *
     * @return iterable<string, string>
     */
    private static function opened(array $rows, string $path): iterable
    {
        $longer = [];
        foreach ($rows as $row) {
            $start = \array_slice($row['steps'], 0, -1);
            $last = $row['steps'][\count($start)];
            $longer[SynthesisJourneys::steps($start)][SynthesisJourneys::name($last)] = [$row['games'], $row['wins']];
        }
        foreach ($rows as $row) {
            if (!isset($row['interrupted'][self::PART])) {
                continue;
            }
            $name = SynthesisJourneys::steps($row['steps']);
            $in = [];
            foreach ([...$row['followed'], ...$row['interrupted'][self::PART]['opened']] as $step) {
                $in[SynthesisJourneys::name($step)][] = $step;
            }
            foreach ($longer[$name] ?? [] as $step => $score) {
                if (self::sum($in[$step] ?? []) !== $score) {
                    yield \sprintf('%s.rows[%s].interrupted.after.opened', $path, $name)
                        => 'avec `followed`, pas les parties de la ligne plus longue d\'un pas';
                }
            }
            if ([] !== array_intersect(array_map(SynthesisJourneys::name(...), $row['steps']), array_keys($in))) {
                yield \sprintf('%s.rows[%s].interrupted.after.opened', $path, $name) => 'un pas déjà joué n\'est pas nouveau';
            }
        }
    }

    /**
     * @param array<string, mixed> $row of one fact or the other
     *
     * @return iterable<string, string>
     */
    private static function row(array $row, string $path): iterable
    {
        ['games' => $games, 'wins' => $wins, 'value' => $value] = $row;
        if (self::sum($row['gaps']) !== [$games, $wins]) {
            yield $path => 'ses écarts ne font pas ses parties et ses victoires';
        }
        foreach ([$row, ...$row['gaps']] as $score) {
            if ($score['wins'] > $score['games']) {
                yield $path => 'plus de victoires que de parties';
            }
        }
        if ((0 === $wins && 0 !== $value['inWins']) || ($wins === $games && $value['inWins'] !== $value['total'])) {
            yield $path.'.value' => 'une value de victoires sans victoire, ou pas toute la value quand toutes en sont';
        }
        if (isset($row['from'])) {
            yield from self::back($row, $path);
        }
    }

    /**
     * @param array<string, mixed> $row the games the old plan was joined again in one way
     *
     * @return iterable<string, string>
     */
    private static function back(array $row, string $path): iterable
    {
        if (isset($row['card']) !== ('left' === $row['from'])) {
            yield $path => '`card` ne s\'écrit qu\'avec `left`, et toujours avec lui';
        }
        ['none' => $none, 'cards' => $cards] = $row['bridge'];
        $crossed = $row['games'] - $none;
        $played = array_column($cards, 'games');
        if ($crossed < 0 || max([0, ...$played]) > $crossed || array_sum($played) < $crossed) {
            yield $path.'.bridge' => 'des cartes ou des parties que le retour n\'a pas';
        }
        ['games' => $games, 'wins' => $wins] = $row['afterOpened'];
        if ($wins > min($games, $row['wins']) || $games - $wins > $row['games'] - $row['wins'] || $games > $crossed) {
            yield $path.'.afterOpened' => 'plus que les parties où il a joué avant ce retour';
        }
    }

    /**
     * @param array<string, mixed> $combos those of a position
     *
     * @return iterable<string, array<string, mixed>> every interrupted issue, by the path of what may follow it
     */
    private static function issues(array $combos, string $path): iterable
    {
        foreach (SynthesisCombos::SEATS as $seat) {
            foreach ($combos[$seat][SynthesisJourneys::PART]['rows'] ?? [] as $row) {
                $name = SynthesisJourneys::steps($row['steps']);
                $at = \sprintf('%s.%s.%s.rows[%s]', $path, $seat, SynthesisJourneys::PART, $name);
                yield $at.'.interrupted.after' => $row['interrupted'];
            }
            $chains = ComboDefinition::Chain->key();
            foreach ($combos[$seat][$chains][SynthesisStarts::PART] ?? [] as $row) {
                $at = \sprintf('%s.%s.%s.starts[%s]', $path, $seat, $chains, ComboLinks::name($row));
                yield $at.'.interrupted.after' => $row['interrupted'];
            }
        }
    }

    /**
     * @param array<array<string, mixed>> $scores
     *
     * @return array{int, int} their games and their wins
     */
    private static function sum(array $scores): array
    {
        return [array_sum(array_column($scores, 'games')), array_sum(array_column($scores, 'wins'))];
    }
}
