<?php

declare(strict_types=1);

namespace App\Core\Evaluation;

/**
 * Le statut d'un {@see Term} : la seule des cinq parties de l'enveloppe que le Core interprète,
 * parce que c'est la seule dont une conséquence se tire sans connaître le jeu — une valeur est
 * là, ou elle ne l'est pas et une raison du plugin dit pourquoi.
 *
 * `unavailable` et `refused` ne disent pas la même chose : le premier est « ce terme ne se mesure
 * pas ici » (l'information manque), le second « ce terme se refuse » (le plugin sait qu'il ne
 * saurait pas le calculer juste). Les confondre ferait d'un refus un manque, et ce dépôt distingue
 * partout ces deux réponses (`.agent/plugin.md`).
 */
enum TermStatus: string
{
    case Measured = 'measured';
    case Unavailable = 'unavailable';
    case Refused = 'refused';
}
