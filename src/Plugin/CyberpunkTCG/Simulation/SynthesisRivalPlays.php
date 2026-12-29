<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation;

/**
 * The guard of what the rival played during each issue of a start (cyberpunk E17/2.2, `document/engine/combos.md#contre`):
 * written on every issue when it is asked and only then, a game without any of its cards counted as such and never left out,
 * no card in more games than those it played in, and no mark in more games than its card. It reads rows their schema accepts,
 * in an order {@see SynthesisRows} holds.
 */
final class SynthesisRivalPlays
{
    public const string PART = 'rival_plays';

    /** The key of an issue it is written under, the word of the contract (E17/1.1): « le contre », and not a counter. */
    public const string KEY = 'counter';

    /** The issues a start always writes, and those that have a row by branch. */
    private const array ALWAYS = ['interrupted', 'gameOver'];

    /** @param array<string, mixed> $configuration */
    public static function isAsked(array $configuration): bool
    {
        return \in_array(self::PART, $configuration['synthesis'], true);
    }

    /**
     * @param array<string, mixed> $chains        the chains of a seat
     * @param array<string, mixed> $configuration
     *
     * @return iterable<string, string>
     */
    public static function unanswered(array $chains, array $configuration, string $path): iterable
    {
        $asked = self::isAsked($configuration);
        foreach ($chains[SynthesisStarts::PART] ?? [] as $start) {
            foreach (self::issues($start) as $issue) {
                if ($asked !== isset($issue[self::KEY])) {
                    yield $path => 'le contre d\'une issue '.($asked ? 'demandé, pas compté' : 'compté sans être demandé');

                    return;
                }
            }
        }
    }

    /**
     * @param array<string, mixed> $issue
     *
     * @return iterable<string, string>
     */
    public static function violations(array $issue, string $path): iterable
    {
        if (!isset($issue[self::KEY])) {
            return;
        }
        ['none' => $none, 'cards' => $cards] = $issue[self::KEY];
        $path .= '.'.self::KEY;
        $answered = $issue['games'] - $none;
        if ($answered < 0 || array_sum(array_column($cards, 'games')) < $answered) {
            yield $path => '`none` et ses cartes ne font pas les parties de l\'issue';
        }
        foreach ($cards as $card) {
            $at = \sprintf('%s.cards[%s]', $path, $card['card']);
            if ($card['games'] > $answered) {
                yield $at => 'jouée dans plus de parties que celles où l\'adversaire a joué';
            }
            yield from self::marks($card, $at);
        }
    }

    /**
     * One counter a form in a game, and one of each of its targets at least.
     *
     * @param array<string, mixed> $card
     *
     * @return iterable<string, string>
     */
    private static function marks(array $card, string $path): iterable
    {
        $games = [];
        foreach ($card['counters'] ?? [] as $mark) {
            $games[$mark['form']] = ($games[$mark['form']] ?? 0) + $mark['games'];
            foreach ($mark['reduced'] as ['total' => $total]) {
                if ($total < $mark['games']) {
                    yield \sprintf('%s.counters[%s]', $path, $mark['form']) => 'moins d\'un par partie';
                }
            }
        }
        if ([] !== $games && max($games) > $card['games']) {
            yield $path.'.counters' => 'plus de parties que sa carte';
        }
    }

    /**
     * @param array<string, mixed> $start
     *
     * @return list<array<string, mixed>>
     */
    private static function issues(array $start): array
    {
        $issues = array_values($start['followed']);
        foreach (self::ALWAYS as $key) {
            $issues[] = $start[$key];
        }

        return $issues;
    }
}
