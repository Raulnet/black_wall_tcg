<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation;

use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboDefinition;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;

/**
 * The guard of the counters (cyberpunk E17/2.9, `document/engine/counters.md#gardes`): written when they are asked
 * and only then, a line never worth more nor less than what it reduced, a seat with at most `countersLimit` of them
 * and none put aside that took something while a place is left; and a chain that is a counter in no more games than
 * it has. It reads rows their schema accepts, in an order {@see SynthesisRows} holds.
 */
final class SynthesisCounters
{
    public const string PART = 'counters';

    public const string LIMIT = 'countersLimit';

    /** A target, in the order `reduced` says them => the reading whose points it is worth, `null` for a chain: none. */
    public const array TARGETS = [
        'chain' => null,
        'power' => 'power',
        'gigs' => 'gigs',
        'eddies' => 'eddies',
        'cards' => 'cards',
        'tempo' => 'power',
    ];

    /** @param array<string, mixed> $configuration */
    public static function isAsked(array $configuration): bool
    {
        return \in_array(self::PART, $configuration['synthesis'], true);
    }

    /**
     * @param array<string, mixed> $combos        what a position says of its chains
     * @param array<string, mixed> $configuration
     *
     * @return iterable<string, string>
     */
    public static function unanswered(array $combos, array $configuration, string $path): iterable
    {
        $asked = self::isAsked($configuration);
        $written = [$path.'.'.self::LIMIT => isset($combos[self::LIMIT])];
        foreach (SynthesisCombos::SEATS as $seat) {
            $at = $path.'.'.$seat;
            $written[$at.'.'.self::PART] = isset($combos[$seat][self::PART]);
            $key = ComboDefinition::Chain->key();
            if (!$asked && [] !== array_column($combos[$seat][$key]['suites'], self::PART)) {
                yield $at.'.'.$key => 'une chaîne marquée counter sans qu\'ils soient demandés';
            }
        }
        foreach ($written as $at => $is) {
            if ($asked !== $is) {
                yield $at => $asked ? 'demandé, pas compté' : 'compté sans être demandé';
            }
        }
    }

    /**
     * @param array<string, mixed> $combos what a position says of its chains
     * @param int                  $games  the games of the position
     *
     * @return iterable<string, string>
     */
    public static function violations(array $combos, int $games, string $path): iterable
    {
        foreach (SynthesisCombos::SEATS as $seat) {
            $at = $path.'.'.$seat;
            foreach ($combos[$seat][ComboDefinition::Chain->key()]['suites'] ?? [] as $chain) {
                $suite = \sprintf('%s.%s.suites[%s]', $at, ComboDefinition::Chain->key(), ComboLinks::name($chain));
                foreach ($chain[self::PART] ?? [] as $mark) {
                    yield from self::took($mark, $chain, $combos['points'], $suite.'.'.self::PART.self::named($mark));
                }
            }
            if (isset($combos[$seat][self::PART])) {
                yield from self::alone($combos[$seat][self::PART], $combos, $games, $at.'.'.self::PART);
            }
        }
    }

    /**
     * The counters of one card.
     *
     * @param array<string, mixed> $counters
     * @param array<string, mixed> $combos
     *
     * @return iterable<string, string>
     */
    private static function alone(array $counters, array $combos, int $games, string $path): iterable
    {
        ['lines' => $lines, 'others' => $others] = $counters;
        foreach ($lines as $line) {
            $at = $path.'.lines'.self::named($line);
            yield from self::took($line, ['games' => $games, 'wins' => $games], $combos['points'], $at);
            yield from SynthesisCombos::window($line, $at);
            if (0 === $line['taken']['total']) {
                yield $at => 'n\'a rien pris, et n\'a pas de ligne';
            }
        }
        $limit = $combos[self::LIMIT] ?? 0;
        if (\count($lines) > $limit) {
            yield $path.'.lines' => \sprintf('plus de %d lignes', $limit);
        }
        if (\count($lines) < $limit && $others['taken'] > 0) {
            yield $path.'.others' => 'un counter écarté alors qu\'il reste des places';
        }
        $orphan = 0 === $others['distinct'] && 0 !== $others['plays'] + $others['taken'];
        if ($orphan || $others['plays'] < $others['distinct']) {
            yield $path.'.others' => 'des counters écartés sans partie, ou ce qu\'ils ont pris sans eux';
        }
    }

    /**
     * What a counter took is what it reduced at the scale of the values, one of each target a game at least; in no more
     * games than `$whole` has.
     *
     * @param array<string, mixed> $row
     * @param array<string, mixed> $whole
     * @param array<string, int>   $points
     *
     * @return iterable<string, string>
     */
    private static function took(array $row, array $whole, array $points, string $path): iterable
    {
        if ($row['games'] > $whole['games'] || $row['wins'] > min($row['games'], $whole['wins'])) {
            yield $path => 'plus de parties ou de victoires que ce qui le porte';
        }
        $taken = ['total' => 0, 'inWins' => 0];
        foreach ($row['reduced'] as $reduced) {
            $worth = self::TARGETS[$reduced['target']];
            foreach (array_keys($taken) as $sum) {
                $taken[$sum] += null === $worth ? 0 : $points[$worth] * $reduced[$sum];
            }
            $lost = [$reduced['total'] - $reduced['inWins'], $row['games'] - $row['wins']];
            if ($reduced['inWins'] < $row['wins'] || $lost[0] < $lost[1]) {
                yield \sprintf('%s.reduced[%s]', $path, $reduced['target']) => 'moins d\'un par partie';
            }
        }
        if ([$taken['total'], $taken['inWins']] !== [$row['taken']['total'], $row['taken']['inWins']]) {
            yield $path.'.taken' => 'pas ce qu\'il a réduit, à l\'échelle des values';
        }
    }

    /** @param array<string, mixed> $row */
    private static function named(array $row): string
    {
        $name = [$row['card'] ?? null, $row['form'], ...array_column($row['reduced'], 'target')];

        return '['.implode('/', array_filter($name)).']';
    }
}
