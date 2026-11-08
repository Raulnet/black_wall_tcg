<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Play;

/**
 * **Ce qu'une variable de précondition vaut** — la colonne `Type` de `docs/etude/variables.md`, fermée aux trois
 * formes que la valeur d'un champ servi peut prendre. `ordinal` et `catégoriel` du catalogue sont des sorties
 * d'évaluateur (E3) ; un ensemble de cas d'un enum fermé (l'archétype) est un `set`.
 */
enum VariableType: string
{
    /** Un compte : une taille de zone, un nombre de cartes changées. */
    case Integer = 'integer';

    /** Vrai ou faux — aucun cas en E2 : chaque champ servi est un compte ou une liste. */
    case Boolean = 'boolean';

    /** Une liste d'identifiants (cartes, index de Battlefield, archétypes), lue par appartenance ou par taille. */
    case Set = 'set';
}
