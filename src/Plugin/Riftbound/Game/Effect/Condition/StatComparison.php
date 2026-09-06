<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

/**
 * **Comment une statistique se confronte à un nombre** — le vocabulaire fermé d'un `comparison`.
 *
 * <a id="cinq-et-pas-six"></a>
 * ## Cinq valeurs, et l'inégalité stricte des DEUX côtés
 *
 * La grammaire écrit `greater_than_or_equal`, `less_than_or_equal`, `equals`, `less_than` et
 * `greater_than` — les cinq, mesurés sur les 67 conditions `comparison` du corpus. Il n'y a pas de
 * `not_equals` : aucune carte ne l'écrit, et un opérateur sans occupant est un chemin que rien
 * n'exerce (la discipline de {@see CountComparison} `#trois-et-pas-cinq`).
 *
 * <a id="pas-une-regle"></a>
 * ## Il ne cite AUCUNE règle, comme son voisin
 *
 * Comparer deux nombres n'est pas une action du jeu : ce que le règlement définit est la
 * **statistique** — la Might courante (142.4.b), la taille d'une main (108.7) —, jamais
 * l'arithmétique qui la confronte. C'est {@see StatComparisonPredicate::rule()} qui cite, et il cite
 * la statistique lue.
 */
enum StatComparison: string
{
    case GreaterThanOrEqual = 'greater_than_or_equal';

    case LessThanOrEqual = 'less_than_or_equal';

    case Equals = 'equals';

    case LessThan = 'less_than';

    case GreaterThan = 'greater_than';

    /** Ce nombre-ci satisfait-il la clause face à celui-là ? */
    public function satisfiedBy(int $left, int $right): bool
    {
        return match ($this) {
            self::GreaterThanOrEqual => $left >= $right,
            self::LessThanOrEqual => $left <= $right,
            self::Equals => $left === $right,
            self::LessThan => $left < $right,
            self::GreaterThan => $left > $right,
        };
    }
}
