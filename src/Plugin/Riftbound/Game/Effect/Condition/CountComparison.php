<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

/**
 * **« *two or more* », « *exactly one* », « *4 or fewer* »** — comment un compte se confronte à un
 * nombre, dans le vocabulaire que la grammaire écrit.
 *
 * <a id="trois-et-pas-cinq"></a>
 * ## Trois valeurs, une par déterminant MESURÉ
 *
 * Le corpus n'écrit que ces trois-là sur une condition d'existence : `at_least` (11 nœuds),
 * `exactly` (12), `at_most` (5). Un `greater_than` et un `less_than` stricts seraient les deux
 * voisins évidents, et ils ne sont **pas** ajoutés — aucune carte ne les pose, et un déterminant
 * sans occupant est un chemin que rien n'exerce. C'est la discipline de {@see
 * \App\Plugin\Riftbound\Game\Play\TargetState} `#ce-quil-ny-a-pas` : une valeur par occupant, pas
 * une de plus.
 *
 * <a id="pas-une-regle"></a>
 * ## Il ne cite AUCUNE règle, et c'est exact
 *
 * Compter n'est pas une action du jeu : le règlement définit ce qu'un objet doit **être** (355.9)
 * et ce que « *friendly* » veut dire (740.1.a), jamais l'arithmétique qui les dénombre. Citer un
 * numéro ici en fabriquerait un — {@see CountMatches::rule()} cite donc la contrainte, qui est ce
 * qu'un lecteur de journal doit pouvoir remonter.
 */
enum CountComparison: string
{
    /** « *two or more gear* », « *7 or more runes* ». */
    case AtLeast = 'at_least';

    /** « *exactly one other unit you control here* ». */
    case Exactly = 'exactly';

    /** « *4 or fewer runes* » — le seul des trois dont un Board vide satisfasse la question. */
    case AtMost = 'at_most';

    /** Ce compte satisfait-il la clause ? */
    public function satisfiedBy(int $count, int $quantity): bool
    {
        return match ($this) {
            self::AtLeast => $count >= $quantity,
            self::Exactly => $count === $quantity,
            self::AtMost => $count <= $quantity,
        };
    }
}
