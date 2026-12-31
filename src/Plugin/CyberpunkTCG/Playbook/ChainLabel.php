<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Simulation\SynthesisGains;

/**
 * What a chain brings and what it costs, for a person (cyberpunk E18/2.6, ADR 0966,
 * `document/playbook/README.md#etiquette-regle`): two lists read from the eight sums of a weight, the most points
 * first.
 *
 * **It is computed when it is read and written in no file**: its words and its rule change without deriving anything
 * again. Neither the engine nor a seat reads it: they read the sums.
 *
 * @phpstan-type Entry array{gain: string, points: int, says: string}
 * @phpstan-type Label array{brings: list<Entry>, costs: list<Entry>}
 */
final class ChainLabel
{
    /** What each sum says when it is positive, then when it is negative. */
    private const array SAYS = [
        'eddiesGained' => ['gagne des €$', 'perd des €$'],
        'rivalEddiesGained' => ['laisse l\'adversaire gagner des €$', 'retire des €$ à l\'adversaire'],
        'cardsGained' => ['gagne des cartes', 'perd des cartes'],
        'rivalCardsGained' => ['laisse l\'adversaire gagner des cartes', 'retire des cartes à l\'adversaire'],
        'gigsGained' => ['gagne des Gigs', 'perd des Gigs'],
        'rivalGigsGained' => ['laisse l\'adversaire gagner des Gigs', 'retire des Gigs à l\'adversaire'],
        'powerGained' => ['gagne de la Power', 'perd de la Power'],
        'rivalPowerGained' => ['laisse l\'adversaire gagner de la Power', 'retire de la Power à l\'adversaire'],
    ];

    /**
     * @param array<string, mixed> $weight an answer of a playbook about a play
     * @param array<string, int>   $points the scale of the playbook
     *
     * @return Label|null `null` when it does not carry the sums, which is not an empty label
     */
    public static function of(array $weight, array $points): ?array
    {
        if (!SynthesisGains::isWritten($weight)) {
            return null;
        }
        $label = ['brings' => [], 'costs' => []];
        foreach (SynthesisGains::CHAIN as $reading => [$own, $rival]) {
            foreach ([$own, $rival] as $gain) {
                /** @var int $total */
                $total = $weight[$gain]['total'];
                if (0 !== $total) {
                    $label[($total > 0) === ($gain === $own) ? 'brings' : 'costs'][] = [
                        'gain' => $gain,
                        'points' => abs($total) * $points[$reading],
                        'says' => self::SAYS[$gain][$total > 0 ? 0 : 1],
                    ];
                }
            }
        }
        // Stable: at equal points, the order of the sums.
        $most = static fn (array $one, array $other): int => $other['points'] <=> $one['points'];
        usort($label['brings'], $most);
        usort($label['costs'], $most);

        return $label;
    }

    /**
     * « gagne des cartes (30), gagne de la Power (20) », or « rien ».
     *
     * @param list<Entry> $entries one of the two lists
     */
    public static function text(array $entries): string
    {
        return [] === $entries ? 'rien' : implode(', ', array_map(
            static fn (array $entry): string => \sprintf('%s (%d)', $entry['says'], $entry['points']),
            $entries,
        ));
    }
}
