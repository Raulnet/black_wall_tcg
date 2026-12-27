<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation;

/**
 * The guard of the counts of a search (cyberpunk E15/3.2, `document/engine/synthesis.md#recherche`): each seat that
 * searches has them and no other, and its three tables count the same decisions. It reads counts their schema accepts.
 */
final class SynthesisSearch
{
    public const array SEATS = ['deck', 'opponent'];

    /** An estimate of 100%, in the unit of `estimates`. */
    private const int WHOLE = 10_000;

    /** @var array<string, string> the two answers to an optional effect, by the kind of the choice */
    private const array ANSWERS = ['applied' => 'apply_effect', 'declined' => 'decline_effect'];

    private const string SEARCHES = 'mcts';

    /** @param array<string, mixed> $configuration */
    public static function isAsked(array $configuration): bool
    {
        return \in_array(self::SEARCHES, $configuration['behaviours'], true);
    }

    /**
     * @param array<string, mixed> $position
     * @param array<string, mixed> $configuration
     *
     * @return iterable<string, string>
     */
    public static function unanswered(array $position, array $configuration, string $path): iterable
    {
        if (self::isAsked($configuration) !== isset($position['search'])) {
            yield $path => isset($position['search'])
                ? 'compté, aucun siège ne cherche'
                : 'un siège cherche, pas compté';

            return;
        }
        foreach (isset($position['search']) ? self::SEATS : [] as $seat) {
            $searches = self::SEARCHES === $configuration['behaviours'][$seat];
            if ($searches !== (null !== $position['search'][$seat])) {
                yield $path.'.'.$seat => $searches
                    ? 'ce siège cherche, pas compté'
                    : 'compté, ce siège ne cherche pas';
            }
        }
    }

    /**
     * @param array<string, mixed> $position
     *
     * @return iterable<string, string>
     */
    public static function violations(array $position, string $path): iterable
    {
        foreach (self::SEATS as $seat) {
            $counts = $position['search'][$seat] ?? null;
            if (null !== $counts) {
                yield from self::seat($counts, $path.'.'.$seat);
            }
        }
        yield from self::chosen($position, $path.'.deck.choices');
    }

    /**
     * @param array<string, mixed> $counts
     *
     * @return iterable<string, string>
     */
    private static function seat(array $counts, string $path): iterable
    {
        $decisions = array_sum(array_column($counts['requests'], 'decisions'));
        $playouts = array_sum(array_column($counts['requests'], 'playouts'));
        foreach ($counts['requests'] as $row) {
            $at = \sprintf('%s.requests[%s]', $path, $row['request']);
            if ($row['playouts'] * $decisions !== $row['decisions'] * $playouts) {
                yield $at => 'pas le même budget par décision que les autres demandes';
            }
            if ($row['unfinished'] > $row['playouts']) {
                yield $at => 'plus de tirages arrêtés que de tirages';
            }
        }
        $chosen = array_column($counts['choices'], 'chosen');
        if (array_sum(array_column($chosen, 'decisions')) !== $decisions) {
            yield $path.'.choices' => 'pas un choix par décision de `requests`';
        }
        foreach ($counts['choices'] as $row) {
            yield from self::compared($row, \sprintf('%s.choices[%s]', $path, self::named($row)));
        }
        yield from self::optionalEffects($counts, $path.'.optionalEffects');
    }

    /**
     * @param array<string, mixed> $row a chosen action and the best of those it was chosen over
     *
     * @return iterable<string, string>
     */
    private static function compared(array $row, string $path): iterable
    {
        foreach (['chosen', 'rejected'] as $side) {
            $estimate = $row[$side];
            if ($estimate['won'] + $estimate['drawn'] > $estimate['playouts']) {
                yield $path.'.'.$side => 'plus de tirages gagnés et nuls que de tirages';
            }
            if ($estimate['playouts'] < $estimate['decisions']) {
                yield $path.'.'.$side => 'une décision sans tirage';
            }
            if ($estimate['estimates'] > self::WHOLE * $estimate['decisions']) {
                yield $path.'.'.$side => 'une estimation au-dessus de 100 %';
            }
        }
        if (0 === $row['chosen']['decisions'] || $row['rejected']['decisions'] > $row['chosen']['decisions']) {
            yield $path => 'aucune décision, ou plus d\'actions écartées que d\'actions choisies';
        }
    }

    /**
     * The optional effects are the choices of their two kinds, every turn together.
     *
     * @param array<string, mixed> $counts
     *
     * @return iterable<string, string>
     */
    private static function optionalEffects(array $counts, string $path): iterable
    {
        $expected = self::decided($counts['choices']);
        foreach ($counts['optionalEffects'] as $effect) {
            foreach (array_keys(self::ANSWERS) as $answer) {
                foreach (['chosen', 'rejected'] as $side) {
                    $none = array_fill_keys(array_keys($effect[$answer][$side]), 0);
                    if ($effect[$answer][$side] != ($expected[$effect['card']][$answer][$side] ?? $none)) {
                        yield \sprintf('%s[%s].%s.%s', $path, $effect['card'], $answer, $side)
                            => 'n\'est pas la somme de ses choix';
                    }
                }
            }
            unset($expected[$effect['card']]);
        }
        foreach (array_keys($expected) as $card) {
            yield \sprintf('%s[%s]', $path, $card) => 'manque, un choix l\'a décidé';
        }
    }

    /**
     * @param list<array<string, mixed>> $choices
     *
     * @return array<string, array<string, array<string, array<string, int>>>> the sums by card, answer, side and count
     */
    private static function decided(array $choices): array
    {
        $sums = [];
        foreach ($choices as $row) {
            $answer = array_search($row['kind'], self::ANSWERS, true);
            if (false === $answer) {
                continue;
            }
            foreach (['chosen', 'rejected'] as $side) {
                foreach ($row[$side] as $count => $value) {
                    $sum = $sums[$row['card']][$answer][$side][$count] ?? 0;
                    $sums[$row['card']][$answer][$side][$count] = $sum + $value;
                }
            }
        }

        return $sums;
    }

    /**
     * A searched choice of the studied deck is one of its choices, when the campaign counts them.
     *
     * @param array<string, mixed> $position
     *
     * @return iterable<string, string>
     */
    private static function chosen(array $position, string $path): iterable
    {
        $choices = [];
        foreach ($position['actions'] ?? [] as $turn) {
            foreach ($turn['kinds'] as $kind) {
                $rows = [] === $kind['cards'] ? [['card' => null, 'chosen' => $kind['chosen']]] : $kind['cards'];
                foreach ($rows as $row) {
                    $name = self::named(['turn' => $turn['turn'], 'kind' => $kind['kind'], 'card' => $row['card']]);
                    $choices[$name] = $row['chosen'];
                }
            }
        }
        foreach (null === $position['actions'] ? [] : $position['search']['deck']['choices'] ?? [] as $row) {
            if ($row['chosen']['decisions'] > ($choices[self::named($row)] ?? 0)) {
                yield \sprintf('%s[%s]', $path, self::named($row)) => 'plus de choix cherchés que dans `actions`';
            }
        }
    }

    /** @param array<string, mixed> $row */
    private static function named(array $row): string
    {
        return \sprintf('%d/%s/%s', $row['turn'], $row['kind'], $row['card'] ?? 'null');
    }
}
