<?php

declare(strict_types=1);

namespace App\Tests\Api;

/**
 * <a id="parties"></a>
 * The games of the probe of one-piece E5/5.5 — the pairs and seeds of the probe of E6/4.41 (`#releve`), each played
 * under the three policies of `OnePieceHumanSeat`: a human at seat 0 with the first list, a CPU at seat 1 with the
 * second, behaviour by default. Black Teach, Robin, Koala and Kaido between them:
 *
 * - seeds 1 to 4: Black Teach / Robin, Koala / Robin, Kaido / Robin, Black Teach / Koala, both ways;
 * - seeds 5 to 8: Black Teach / Kaido, Kaido / Robin, Koala / Kaido, both ways.
 *
 * Fifty-six games, a hundred and sixty-eight with the policies. `ONEPIECE_HUMAN_GAMES=1` plays them all; without it,
 * only the first game of each policy — what `make test` keeps of the probe.
 */
final class OnePieceHumanGames
{
    public const array LISTS = [
        'black_teach' => 'black_teach_sabotee_yp_11_08_2026',
        'robin' => 'robin_dalen_11_12_2026',
        'koala' => 'koala_hand_cream_11_10_2026',
        'kaido' => 'purple_kaido_shimomon_11_12_2026',
    ];

    private const array PAIRS = [
        1 => [['black_teach', 'robin'], ['koala', 'robin'], ['kaido', 'robin'], ['black_teach', 'koala']],
        5 => [['black_teach', 'kaido'], ['kaido', 'robin'], ['koala', 'kaido']],
    ];

    /**
     * The games as scalars, keyed by name — `black_teach / robin #1 accept` —, in the order they are played.
     *
     * @return array<string, array{string, string, int, string}>
     */
    public static function all(): array
    {
        $games = [];
        foreach (OnePieceHumanSeat::POLICIES as $policy) {
            foreach (self::PAIRS as $from => $pairs) {
                foreach ($pairs as [$one, $other]) {
                    foreach ([[$one, $other], [$other, $one]] as [$first, $second]) {
                        for ($seed = $from; $seed < $from + 4; ++$seed) {
                            $games[sprintf('%s / %s #%d %s', $first, $second, $seed, $policy)]
                                = [$first, $second, $seed, $policy];
                        }
                    }
                }
            }
        }

        return $games;
    }

    /** @return array<string, array{string, string, int, string}> all, or the first of each policy */
    public static function played(): array
    {
        if ('1' === getenv('ONEPIECE_HUMAN_GAMES')) {
            return self::all();
        }
        $first = [];
        foreach (self::all() as $name => $game) {
            $first[$game[3]] ??= [$name, $game];
        }

        return array_column($first, 1, 0);
    }
}
