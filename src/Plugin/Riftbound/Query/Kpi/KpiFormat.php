<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Query\Kpi;

/**
 * Les quelques conversions que les sept lectures de famille partagent.
 *
 * Statique et sans état : ce sont des mises en forme, pas des décisions de calcul — aucune
 * ne doit jamais arrondir autrement qu'à l'affichage, la valeur stockée restant la seule
 * source. Les probabilités sont **toujours** des fractions `[0, 1]` en base (voir
 * `DeckAnalyse`) et **toujours** des pourcentages à l'écran ; c'est la seule frontière où la
 * conversion a lieu, pour qu'aucun gabarit n'ait à multiplier par cent de son côté.
 */
final class KpiFormat
{
    /** Une fraction en pourcentage à une décimale. */
    public static function percent(?float $fraction): ?string
    {
        return $fraction === null ? null : number_format(round($fraction * 100, 1), 1, ',', ' ');
    }

    /**
     * Un tour.
     *
     * `null` ne devient jamais « T0 » ni « — » silencieux : un tour absent signifie que la
     * fenêtre analysée n'y arrive pas, ce qui est une réponse et pas une lacune. Les
     * appelants passent donc leur propre phrase en `$never`.
     */
    public static function turn(?int $turn, string $never = 'hors fenêtre'): string
    {
        return $turn === null ? $never : 'T'.$turn;
    }

    /** Un nombre décimal court, virgule française. */
    public static function decimal(?float $value, int $precision = 2): ?string
    {
        return $value === null ? null : number_format(round($value, $precision), $precision, ',', ' ');
    }

    /** Un entier avec son signe, pour un apport (« +6 ») qui n'est pas un total. */
    public static function added(int $value): string
    {
        return ($value > 0 ? '+' : '').$value;
    }

    /**
     * Un nombre de copies, accordé.
     *
     * Ces notes se lisent des dizaines de fois sur une même page — le bloc de borne d'usage
     * en aligne une par carte du deck — et « 1 copies » à chaque ligne finit par faire douter
     * du reste. L'accord se fait ici plutôt qu'à chaque appelant, sinon il se perdra au
     * prochain.
     */
    public static function copies(int $count): string
    {
        return sprintf('%d %s', $count, $count > 1 ? 'copies' : 'copie');
    }

    /**
     * L'entrée d'une carte dont la valeur est la plus haute, avec sa clef.
     *
     * Beaucoup de charges utiles sont indexées **par carte** : elles n'ont donc pas de valeur
     * unique au niveau du deck. Plutôt que d'inventer une moyenne — qui mélangerait un 3-of
     * et un 1-of dans un nombre que rien ne définit — la page affiche un **extremum nommé**,
     * exactement comme `DeckAnalysisSummary` retient la *pire* consistance de domaine et
     * l'annonce comme telle. La carte est toujours citée à côté de la valeur, sans quoi le
     * nombre serait invérifiable.
     *
     * @param array<string, array<string, mixed>> $entries
     * @param callable(array<string, mixed>): ?float $read
     *
     * @return array{0: array<string, mixed>, 1: float}|null
     */
    public static function highest(array $entries, callable $read): ?array
    {
        $best = null;
        $bestValue = null;

        foreach ($entries as $entry) {
            $value = $read($entry);
            if ($value === null || ($bestValue !== null && $value <= $bestValue)) {
                continue;
            }

            $best = $entry;
            $bestValue = $value;
        }

        return $best === null ? null : [$best, (float) $bestValue];
    }

    /**
     * La dernière valeur d'une série par tour, et le tour où elle est lue.
     *
     * @param array<int|string, float> $byTurn
     *
     * @return array{0: int, 1: float}|null
     */
    public static function lastTurn(array $byTurn): ?array
    {
        if ($byTurn === []) {
            return null;
        }

        $normalized = [];
        foreach ($byTurn as $turn => $value) {
            $normalized[(int) $turn] = (float) $value;
        }

        ksort($normalized);
        $last = array_key_last($normalized);

        return [$last, $normalized[$last]];
    }

    /**
     * Une série par tour normalisée en `tour => valeur` avec des clefs entières.
     *
     * Les colonnes JSON reviennent de PostgreSQL avec des clefs **texte** — `"1"` et non `1`.
     * Comparer un numéro de tour à l'horizon sans cette normalisation compare une chaîne à un
     * entier, ce qui passe en PHP mais casse dès qu'un tour à deux chiffres apparaît.
     *
     * @param array<int|string, mixed>       $byTurn
     * @param callable(mixed): (float|null)  $read
     *
     * @return array<int, float>
     */
    public static function series(array $byTurn, callable $read): array
    {
        $series = [];

        foreach ($byTurn as $turn => $entry) {
            $value = $read($entry);
            if ($value !== null) {
                $series[(int) $turn] = $value;
            }
        }

        return $series;
    }
}
