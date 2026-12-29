<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation;

/**
 * The sums a synthesis holds by construction (cyberpunk E14/1.2, `document/engine/synthesis.md#sommes`): the same
 * games are counted several ways, and every way gives the same number. A synthesis that breaks one was miscounted.
 *
 * It reads a synthesis its schema accepts, and yields a path and what is wrong there.
 */
final class SynthesisSums
{
    private const array DEALT = ['kept', 'mulliganed'];

    private const array PLAYED = ['kept', 'received'];

    /**
     * @param array<string, mixed> $synthesis
     *
     * @return iterable<string, string>
     */
    public static function violations(array $synthesis): iterable
    {
        $games = 0;
        foreach ($synthesis['opponents'] as $opponent) {
            $path = \sprintf('$.opponents[%s]', $opponent['signature']);
            foreach (['first', 'second'] as $position) {
                $games += $opponent[$position]['games'];
                yield from self::position($opponent[$position], $path.'.'.$position);
            }
            if (null !== $opponent['variants']) {
                yield from self::variants($opponent, $path.'.variants');
            }
            if (isset($opponent['values'])) {
                yield from self::seated(array_column($opponent['values'], 'variant'), $path.'.values');
                yield from SynthesisValues::violations($opponent, $path.'.values');
            }
        }
        yield from SynthesisUnits::violations($synthesis);
        if ($games !== $synthesis['games']) {
            yield '$.games' => \sprintf('%d, mais ses positions en comptent %d', $synthesis['games'], $games);
        }
    }

    /**
     * @param array<string, mixed> $position
     *
     * @return iterable<string, string>
     */
    private static function position(array $position, string $path): iterable
    {
        if ($position['wins'] + $position['draws'] > $position['games']) {
            yield $path => 'plus de victoires et d\'égalités que de parties';
        }
        yield from self::turns($position, $path.'.actions');
        foreach ($position['measures'] ?? [] as $measure => $sum) {
            if ($sum['inWins'] > $sum['total']) {
                yield $path.'.measures.'.$measure => 'plus dans les victoires que dans toutes les parties';
            }
        }
        if (null !== $position['openingHand']) {
            yield from self::openingHand($position, $path.'.openingHand');
        }
        if (isset($position['search'])) {
            yield from SynthesisSearch::violations($position, $path.'.search');
        }
        if (isset($position['combos'])) {
            yield from SynthesisCombos::violations($position, $path.'.combos');
        }
    }

    /**
     * Every turn from 0 to the last one reached, by fewer and fewer games.
     *
     * @param array<string, mixed> $position
     *
     * @return iterable<string, string>
     */
    private static function turns(array $position, string $path): iterable
    {
        $before = $position;
        foreach ($position['actions'] ?? [] as $rank => $turn) {
            $at = \sprintf('%s[%d]', $path, $turn['turn']);
            if ($turn['turn'] !== $rank) {
                yield $at => \sprintf('le tour %d manque', $rank);
            }
            if (0 === $rank && self::outcome($turn) !== self::outcome($position)) {
                yield $at => 'la mise en place ne compte pas toutes les parties de la position';
            }
            if ($turn['games'] > $before['games'] || $turn['wins'] > min($before['wins'], $turn['games'])) {
                yield $at => 'plus de parties ou de victoires que le tour d\'avant, ou de victoires que de parties';
            }
            foreach ($turn['kinds'] as $kind) {
                yield from self::kind($kind, $turn, \sprintf('%s.kinds[%s]', $at, $kind['kind']));
            }
            $before = $turn;
        }
        if ([] === ($position['actions'] ?? null) && $position['games'] > 0) {
            yield $path => 'aucun tour pour des parties jouées';
        }
    }

    /**
     * @param array<string, mixed> $kind
     * @param array<string, mixed> $turn
     *
     * @return iterable<string, string>
     */
    private static function kind(array $kind, array $turn, string $path): iterable
    {
        yield from self::chosen($kind, $turn, $path);
        foreach ($kind['cards'] as $card) {
            yield from self::chosen($card, $kind, \sprintf('%s.cards[%s]', $path, $card['card']));
            if ($card['offered'] > $kind['offered']) {
                yield \sprintf('%s.cards[%s]', $path, $card['card']) => 'offerte plus souvent que son genre';
            }
        }
        if ([] !== $kind['cards'] && array_sum(array_column($kind['cards'], 'chosen')) !== $kind['chosen']) {
            yield $path => 'ses cartes ne sont pas choisies autant de fois que lui';
        }
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed> $within what holds the row: its turn, or its kind
     *
     * @return iterable<string, string>
     */
    private static function chosen(array $row, array $within, string $path): iterable
    {
        if ($row['chosen'] > $row['offered']) {
            yield $path => 'choisi plus souvent qu\'offert';
        }
        $tooManyGames = $row['games'] > min($row['chosen'], $within['games']);
        if ($tooManyGames || $row['wins'] > min($row['games'], $within['wins'])) {
            yield $path => 'plus de parties que de choix, ou plus de parties ou de victoires que ce qui le contient';
        }
        if (0 === $row['games'] && $row['chosen'] > 0) {
            yield $path => 'choisi dans aucune partie';
        }
    }

    /**
     * @param array<string, mixed> $position
     *
     * @return iterable<string, string>
     */
    private static function openingHand(array $position, string $path): iterable
    {
        foreach (['hands', 'shapes'] as $grain) {
            foreach ([self::DEALT, self::PLAYED] as $fates) {
                if (self::summed($position['openingHand'][$grain], $fates) !== self::outcome($position)) {
                    $sum = implode(' + ', $fates);
                    yield $path.'.'.$grain => $sum.' ne fait pas les parties et les victoires de la position';
                }
            }
        }
        yield from self::presence($position['openingHand'], $path.'.presence');
    }

    /**
     * The presence of a card is the sum of the hands that hold it.
     *
     * @param array<string, mixed> $grains
     *
     * @return iterable<string, string>
     */
    private static function presence(array $grains, string $path): iterable
    {
        $holding = [];
        foreach ($grains['hands'] as $hand) {
            foreach (array_unique($hand['hand']) as $card) {
                $holding[$card][] = $hand;
            }
        }
        foreach ($grains['presence'] as $row) {
            foreach (['kept', 'mulliganed', 'received'] as $fate) {
                if (self::summed($holding[$row['card']] ?? [], [$fate]) !== self::outcome($row[$fate])) {
                    yield \sprintf('%s[%s]', $path, $row['card']) => 'n\'est pas la somme des mains qui la portent';
                }
            }
            unset($holding[$row['card']]);
        }
        foreach (array_keys($holding) as $card) {
            yield \sprintf('%s[%s]', $path, $card) => 'manque, une main la porte';
        }
    }

    /**
     * @param array<string, mixed> $opponent
     *
     * @return iterable<string, string>
     */
    private static function variants(array $opponent, string $path): iterable
    {
        foreach (['first', 'second'] as $position) {
            $sum = ['games' => 0, 'wins' => 0, 'draws' => 0];
            foreach ($opponent['variants']['results'] as $result) {
                foreach ($result['variant']['position'] === $position ? array_keys($sum) : [] as $count) {
                    $sum[$count] += $result[$count];
                }
            }
            $played = $opponent[$position];
            if ($sum !== ['games' => $played['games'], 'wins' => $played['wins'], 'draws' => $played['draws']]) {
                yield $path.'.results' => \sprintf('ne fait pas les comptes de `%s`', $position);
            }
        }
        yield from self::seated([
            ...array_column($opponent['variants']['results'], 'variant'),
            ...array_column($opponent['variants']['gaps'], 'from'),
            ...array_column($opponent['variants']['gaps'], 'to'),
        ], $path);
        foreach ($opponent['variants']['gaps'] as $rank => $gap) {
            if ($gap['pairs'] !== $gap['bothWon'] + $gap['fromOnly'] + $gap['toOnly'] + $gap['neitherWon']) {
                yield \sprintf('%s.gaps[%d]', $path, $rank) => 'ses quatre issues ne font pas ses départs';
            }
        }
    }

    /**
     * A variant that imposes who plays first gives the studied deck that position.
     *
     * @param list<array<string, string|null>> $sides variants, each with its position
     *
     * @return iterable<string, string>
     */
    private static function seated(array $sides, string $path): iterable
    {
        foreach ($sides as $side) {
            if (null !== $side['first'] && ('deck' === $side['first']) !== ('first' === $side['position'])) {
                yield $path => \sprintf('`first: %s` à la position `%s`', $side['first'], $side['position']);
            }
        }
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param list<string> $fates
     *
     * @return array{games: int, wins: int}
     */
    private static function summed(array $rows, array $fates): array
    {
        $sum = ['games' => 0, 'wins' => 0];
        foreach ($rows as $row) {
            foreach ($fates as $fate) {
                $sum['games'] += $row[$fate]['games'];
                $sum['wins'] += $row[$fate]['wins'];
            }
        }

        return $sum;
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array{games: int, wins: int}
     */
    private static function outcome(array $row): array
    {
        return ['games' => $row['games'], 'wins' => $row['wins']];
    }
}
