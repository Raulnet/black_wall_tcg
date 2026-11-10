<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Play;

/**
 * **Ce qu'une variable de précondition vaut** — la colonne `Type` de `docs/etude/variables.md`, fermée aux formes
 * que la valeur d'un champ servi ou d'un terme dérivé peut prendre. `ordinal` et `catégoriel` du catalogue sont des
 * sorties d'évaluateur : une dérivée de E3 qui rend une classe d'un vocabulaire fermé (la phase de position, une
 * classe de retard ou d'inévitabilité) est une `named_class` (task E3/1.10) ; un ensemble de cas d'un enum fermé
 * (l'archétype) est un `set`.
 */
enum VariableType: string
{
    /** Un compte : une taille de zone, un nombre de cartes changées. */
    case Integer = 'integer';

    /** Vrai ou faux — aucun cas en E2 : chaque champ servi est un compte ou une liste. */
    case Boolean = 'boolean';

    /** Une liste d'identifiants (cartes, index de Battlefield, archétypes), lue par appartenance ou par taille. */
    case Set = 'set';

    /**
     * Le nom d'UNE classe d'un vocabulaire fermé que rend un lecteur de l'évaluateur (`early`, `2_plus`, `favours_me`),
     * comparé par égalité seulement : une classe n'est ni un compte ni un ensemble (task E3/1.10).
     */
    case NamedClass = 'named_class';
}
