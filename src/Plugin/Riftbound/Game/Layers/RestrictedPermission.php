<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

/**
 * **Ce qu'un effet RETIRE le droit de faire** — « *They can't move it this turn* » (`Vex,
 * Apathetic`, unl-150-219).
 *
 * <a id="le-miroir-du-ganking"></a>
 * ## Elle est le miroir exact d'une PERMISSION, et la 810.1.c.1 dit lequel
 *
 * ```
 * 810.1.c.1. [Ganking] … It does not restrict or remove options from the Unit's Standard Move.
 * ```
 *
 * `[Ganking]` **ajoute** des destinations au Standard Move (144.4), et la règle prend la peine de
 * dire qu'il n'en retire aucune. Les deux parlent donc de la **même** liste, celle de la 144 — d'où
 * `Move`, le seul membre de cette énumération, lu au seul endroit où cette liste se construit
 * ({@see \App\Plugin\Riftbound\Game\Action\StandardMove::destinations()}).
 *
 * <a id="pas-le-move-par-effet"></a>
 * ## Ce qu'elle n'atteint PAS : un Move par EFFET (449)
 *
 * La carte dit « ***They** can't move it* » — le **joueur**, et la 420.2.a fait du Standard Move une
 * Discretionary Action *d'un joueur*. Un `move` écrit dans la résolution d'une carte n'est pas ce
 * joueur : c'est l'effet qui déplace (446.1), et `destinationsByInstruction()` reste hors d'atteinte
 * (`StandardMove` `#pas-la-144-4`). Étendre la restriction aux deux aurait contredit la task-73 sans
 * qu'aucune carte le demande.
 *
 * <a id="une-seule-valeur"></a>
 * ## UNE valeur, et les six autres `permissionId` du corpus restent refusées par leur nom
 *
 * Mesuré sur les 1 180 artefacts : **7 nœuds** `modifier: {operation: restrict_permission}` dans un
 * effet, et `move` n'en est **qu'un** — `play_cards`, `play_spells`, `be_countered`,
 * `activate_this_ability` (×2) et `chosen_by_enemy_spells` sont les six autres. Chacun demande un
 * lecteur différent, qu'aucune de ces énumérations ne remplacerait, donc ils gardent leur refus
 * nommé (`modifier:permission:{id}`) plutôt que d'entrer dans un enum qui promettrait de les lire.
 *
 * Les **20 passives** `static: {operation: restrict_permission}` (« *can't be chosen by enemy
 * spells* », 756) sont hors périmètre pour une raison plus forte : ce n'est pas la même règle, ni
 * la même durée, ni le même lecteur.
 */
enum RestrictedPermission: string
{
    /** 144 — le Standard Move, et lui seul (`#pas-le-move-par-effet`). */
    case Move = 'move';

    /** La règle dont le droit est retiré. */
    public function rule(): string
    {
        return match ($this) {
            self::Move => '144',
        };
    }
}
