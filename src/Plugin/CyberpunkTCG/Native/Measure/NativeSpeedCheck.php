<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Measure;

/**
 * What a game timed must be for its duration to count, whether the games were asked one at a time
 * ([`NativeGameSpeed`](NativeGameSpeed.php#le-controle)) or several at once ([`NativeParallelSpeed`](
 * NativeParallelSpeed.php#ce-qui-est-compte)). Each throws {@see NativeGameFailed}, naming the game.
 */
final readonly class NativeSpeedCheck
{
    /**
     * A duration of the header `Server-Timing`, in nanoseconds.
     *
     * @param array<string, int> $timings
     */
    public static function announced(MeasuredPair $pair, array $timings, string $name): int
    {
        return $timings[$name] ?? throw new NativeGameFailed(sprintf(
            '%s : le service n\'annonce pas la durée « %s » (en-tête Server-Timing) ; son image est-elle à jour ? '
                . '`docker compose up -d --build engine`.',
            $pair->name(),
            $name,
        ));
    }

    /** The fingerprint of a game played is the one the tracked report publishes for its pair. */
    public static function fingerprint(MeasuredPair $pair, string $fingerprint, string $report): void
    {
        $games = substr($report, (int) strpos($report, '<a id="parties"></a>'));
        $row = sprintf('/^\| `%s` \| `%s` \| %d \|.*\| `([0-9a-f]{12})` \|/m', $pair->first, $pair->second, $pair->seed);
        $published = 1 === preg_match($row, $games, $found) ? $found[1] : null;
        if (null === $published || $published !== substr($fingerprint, 0, 12)) {
            throw new NativeGameFailed(sprintf(
                '%s : l\'empreinte du moteur natif est « %s », le rapport suivi publie « %s » ; aucune vitesse d\'un '
                    . 'moteur qui joue une autre partie.',
                $pair->name(),
                substr($fingerprint, 0, 12),
                $published ?? 'rien',
            ));
        }
    }

    /**
     * A game asked without its fingerprint carries none; returned, what it is, for {@see witness()}.
     *
     * @param array<string, mixed> $game
     */
    public static function unrecorded(MeasuredPair $pair, array $game): string
    {
        if (null !== ($game['fingerprint'] ?? null)) {
            throw new NativeGameFailed($pair->name() . ' : une empreinte est rendue, la requête la refusait.');
        }

        return self::digest($game);
    }

    /**
     * The same game asked again WITH its fingerprint: the published one, and the origin, facts and end of the game
     * timed without.
     *
     * @param array<string, mixed> $witness
     */
    public static function witness(MeasuredPair $pair, array $witness, string $unrecorded, string $report): void
    {
        self::fingerprint($pair, (string) ($witness['fingerprint'] ?? ''), $report);
        if (self::digest($witness) !== $unrecorded) {
            throw new NativeGameFailed(
                $pair->name() . ' : sans empreinte, le moteur natif ne rend pas les mêmes faits ou la même fin.',
            );
        }
    }

    /**
     * What a game is, whichever way it was asked: its origin, its facts and its end, in one hash.
     *
     * @param array<string, mixed> $game
     */
    private static function digest(array $game): string
    {
        $kept = [$game['origin'] ?? null, $game['facts'] ?? null, $game['end'] ?? null];

        return hash('sha256', json_encode($kept, \JSON_THROW_ON_ERROR));
    }
}
