<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Query\Kpi;

/**
 * Une série par tour, réduite aux coordonnées SVG que le gabarit imprime tel quel.
 *
 * La mise à l'échelle est ici et non dans Twig pour une raison simple : elle demande le
 * minimum et le maximum de la série, et un gabarit qui les calcule les recalcule à chaque
 * point. Le viewBox est fixe (`0 0 200 40`, celui de `.rb-spark` dans le thème), donc les
 * coordonnées sont des nombres, pas des pourcentages.
 *
 * **Le tracé au-delà de l'horizon est un second polyline, pas une option de style.**
 * §12.7 : « les colonnes au-delà de l'horizon sont hachurées, jamais masquées » — masquer
 * mentirait par omission sur ce que le calcul continue de produire. Le thème donne
 * `.rb-spark__beyond` (la zone) et `.rb-spark__linebeyond` (le tracé atténué) ; il faut
 * donc les deux moitiés séparées, et le point terminal se pose sur la **dernière valeur
 * encore valide**, pas sur la dernière tout court.
 */
final readonly class KpiSparkline
{
    private const WIDTH = 200.0;

    private const HEIGHT = 40.0;

    /** Marge haute et basse, pour qu'un maximum ne se colle pas au bord du viewBox. */
    private const PADDING = 3.0;

    private function __construct(
        public string $points,
        public ?string $beyondPoints,
        public ?float $dotX,
        public ?float $dotY,
        public ?float $beyondX,
    ) {
    }

    /**
     * @param array<int, float> $series      valeur par tour, clefs = numéros de tour
     * @param int|null          $validThrough dernier tour où la série dit encore vrai
     */
    public static function fromSeries(array $series, ?int $validThrough): ?self
    {
        // Un point unique ne fait pas une courbe : deux valeurs sont le minimum pour qu'une
        // pente existe, et une sparkline sans pente n'apprend rien qu'un nombre ne dise.
        if (count($series) < 2) {
            return null;
        }

        ksort($series);
        $turns = array_keys($series);
        $values = array_values($series);

        [$low, $high] = self::bounds($values);
        $step = self::WIDTH / (count($values) - 1);

        $inside = [];
        $beyond = [];
        $lastValidIndex = null;

        foreach ($values as $index => $value) {
            $x = round($index * $step, 2);
            $y = round(self::HEIGHT - self::PADDING - ($value - $low) / ($high - $low)
                * (self::HEIGHT - 2 * self::PADDING), 2);

            $isBeyond = $validThrough !== null && $turns[$index] > $validThrough;
            if ($isBeyond) {
                $beyond[] = "{$x},{$y}";

                continue;
            }

            $inside[] = "{$x},{$y}";
            $lastValidIndex = $index;
        }

        // Le tracé atténué reprend au dernier point valide, sinon les deux moitiés seraient
        // séparées par un trou d'un segment et la courbe paraîtrait interrompue.
        if ($beyond !== [] && $inside !== []) {
            array_unshift($beyond, $inside[count($inside) - 1]);
        }

        return new self(
            implode(' ', $inside),
            $beyond === [] ? null : implode(' ', $beyond),
            $lastValidIndex === null ? null : round($lastValidIndex * $step, 2),
            $lastValidIndex === null ? null : self::coordinate($values[$lastValidIndex], $low, $high),
            $lastValidIndex === null || $beyond === [] ? null : round($lastValidIndex * $step, 2),
        );
    }

    /**
     * Les bornes verticales.
     *
     * Une série plate ferait une division par zéro, et la traiter comme telle est plus juste
     * que de l'étirer : une probabilité constante à 100 % doit se lire comme une ligne haute,
     * pas comme une pente inventée entre deux valeurs identiques.
     *
     * @param list<float> $values
     *
     * @return array{float, float}
     */
    private static function bounds(array $values): array
    {
        $low = min($values);
        $high = max($values);

        return $low === $high ? [$low - 1.0, $high + 1.0] : [$low, $high];
    }

    private static function coordinate(float $value, float $low, float $high): float
    {
        return round(
            self::HEIGHT - self::PADDING - ($value - $low) / ($high - $low) * (self::HEIGHT - 2 * self::PADDING),
            2,
        );
    }
}
