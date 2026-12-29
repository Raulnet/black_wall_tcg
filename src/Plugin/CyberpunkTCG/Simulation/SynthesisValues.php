<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation;

/**
 * The sums the `values` of a synthesis hold by construction (cyberpunk E16/1.1, `document/engine/synthesis.md#values`):
 * at each end of a turn of the game both seats are read at once, so the two rows of that end count the same games and
 * the same Gigs. It reads values their schema accepts.
 */
final class SynthesisValues
{
    public const array SEATS = ['deck', 'opponent'];

    public const array MOMENTS = ['ownTurnEnd', 'rivalTurnEnd'];

    public const array READINGS = ['eddies', 'cardsReceived', 'handSize', 'attackPower', 'gigs', 'gigsInPlay'];

    /**
     * @param array<string, mixed> $opponent the row of `opponents` that carries the values
     *
     * @return iterable<string, string>
     */
    public static function violations(array $opponent, string $path): iterable
    {
        $games = ['first' => 0, 'second' => 0];
        foreach ($opponent['values'] as $row) {
            $variant = $row['variant'];
            $games[$variant['position']] += $row['games'];
            $at = \sprintf('%s[%s]', $path, implode('/', array_map(
                static fn (string $key): string => $variant[$key] ?? 'null',
                ['deckHand', 'opponentHand', 'first', 'position'],
            )));
            yield from self::row($row, $at);
        }
        foreach ($games as $position => $played) {
            if ($played !== $opponent[$position]['games']) {
                yield $path => \sprintf('ne fait pas les parties de `%s`', $position);
            }
        }
    }

    /**
     * <a id="le-tour"></a>
     * The turn of the game, counted for both players, from the turn of ONE player and the moment: the first player
     * plays the odd turns, the second the even ones, and the rival's turn read is the one after the player's own.
     */
    public static function gameTurn(bool $playsFirst, string $moment, int $turn): int
    {
        return 2 * $turn + ('ownTurnEnd' === $moment ? 0 : 1) - ($playsFirst ? 1 : 0);
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return iterable<string, string>
     */
    private static function row(array $row, string $path): iterable
    {
        $ends = ['deck' => [], 'opponent' => []];
        foreach (self::SEATS as $seat) {
            $playsFirst = ('first' === $row['variant']['position']) === ('deck' === $seat);
            foreach (self::MOMENTS as $moment) {
                foreach ($row[$seat][$moment] as $read) {
                    $at = \sprintf('%s.%s.%s[%d]', $path, $seat, $moment, $read['turn']);
                    $ends[$seat][self::gameTurn($playsFirst, $moment, $read['turn'])] = [$at, $read];
                    yield from self::readings($read, $at);
                }
            }
            ksort($ends[$seat]);
            if ([] !== $ends[$seat] && array_keys($ends[$seat]) !== range(1, \count($ends[$seat]))) {
                yield $path.'.'.$seat => 'les fins de tour ne se suivent pas depuis le tour 1 de la partie';
            }
            yield from self::reached($ends[$seat], $row['games']);
        }
        yield from self::facing($ends['deck'], $ends['opponent'], $path);
    }

    /**
     * A sum and a sum of squares that whole numbers, one per game, can make.
     *
     * @param array<string, mixed> $read
     *
     * @return iterable<string, string>
     */
    private static function readings(array $read, string $path): iterable
    {
        $beside = array_filter(SynthesisUnits::TURN, static fn (string $reading): bool => isset($read[$reading]));
        foreach ([...self::READINGS, ...$beside] as $reading) {
            ['sum' => $sum, 'squares' => $squares] = $read[$reading];
            if ($squares < $sum || 0 !== ($squares - $sum) % 2 || $read['games'] * $squares < $sum * $sum) {
                yield $path.'.'.$reading => 'aucun relevé entier par partie ne fait cette somme et ces carrés';
            }
        }
    }

    /**
     * A game that ends stops being read: fewer and fewer games reach the end of a turn.
     *
     * @param array<int, array{string, array<string, mixed>}> $ends by turn of the game
     *
     * @return iterable<string, string>
     */
    private static function reached(array $ends, int $games): iterable
    {
        foreach ($ends as [$at, $read]) {
            if ($read['games'] > $games) {
                yield $at => 'plus de parties que la fin de tour d\'avant, ou que la variante';
            }
            $games = $read['games'];
        }
    }

    /**
     * The two seats at the same end of turn: the same games, the same Gigs in play, which are those of both.
     *
     * @param array<int, array{string, array<string, mixed>}> $deck
     * @param array<int, array{string, array<string, mixed>}> $opponent
     *
     * @return iterable<string, string>
     */
    private static function facing(array $deck, array $opponent, string $path): iterable
    {
        if (array_keys($deck) !== array_keys($opponent)) {
            yield $path => 'les deux sièges ne sont pas relevés aux mêmes fins de tour';
        }
        foreach (array_intersect_key($deck, $opponent) as $turn => [$at, $read]) {
            [, $facing] = $opponent[$turn];
            if ($read['games'] !== $facing['games']) {
                yield $at => 'pas autant de parties que l\'autre siège à la même fin de tour';
            }
            if ($read['gigsInPlay'] != $facing['gigsInPlay']) {
                yield $at.'.gigsInPlay' => 'pas les mêmes Gigs en jeu que l\'autre siège à la même fin de tour';
            }
            if ($read['gigs']['sum'] + $facing['gigs']['sum'] !== $read['gigsInPlay']['sum']) {
                yield $at.'.gigs' => 'avec ceux de l\'autre siège, ne font pas les Gigs en jeu';
            }
        }
    }
}
