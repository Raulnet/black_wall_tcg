<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **355.9.b (task-208) — les deux RELATIONS qu'une clause de cible peut exiger entre la candidate et un AUTRE objet**
 * ({@see TargetRelation}).
 *
 * Un vocabulaire fermé : chaque valeur est une relation que le règlement définit et que le plateau sait lire. Une
 * troisième relation est une valeur de plus ici et une lecture de plus dans `RiftboundTargetView`
 * `#une-relation-tient`, jamais un booléen ailleurs.
 */
enum TargetRelationKind: string
{
    /**
     * 461 / 466.2.c.3 / 464 — « *in combat with an enemy Fury unit* » : la candidate est dans le Combat en cours, et
     * une unité du camp OPPOSÉ de ce Combat (l'autre désignation, Attacker contre Defender) admet la relation.
     */
    case InCombatWith = 'in_combat_with';

    /**
     * 355.6 / 355.15 / 359.3.e.9.a — « *being chosen by an enemy Fury spell* » : un sort sur la Chain que la relation
     * admet a désigné la candidate (ses cibles figées).
     */
    case ChosenBy = 'chosen_by';
}
