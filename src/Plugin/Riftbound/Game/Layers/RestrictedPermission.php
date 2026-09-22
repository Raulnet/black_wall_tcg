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
 * ## TROIS valeurs, et les quatre autres `permissionId` du corpus restent refusées par leur nom
 *
 * Mesuré sur les 1 180 artefacts : **7 nœuds** `modifier: {operation: restrict_permission}` dans un
 * effet. La task-76 en lisait **un** (`move`), la task-100 en ajoute **deux** — et ce qui les fait
 * entrer ensemble est qu'aucune des deux ne demande de machinerie : leur lecteur est déjà écrit
 * pour la passive qui dit la même chose (757 pour `chosen_by_enemy_spells`, 425 pour
 * `be_countered`), et ce qui manquait était la valeur.
 *
 * `play_cards`, `play_spells` et `activate_this_ability` (×2) gardent leur refus nommé
 * (`modifier:permission:{id}`) : les deux premiers retirent un droit à un **JOUEUR**, or un
 * `ActiveEffect` vit sur un objet — ce qui les débloquerait est un état par siège, à cadrer avec
 * `Tianna Crownguard` (`src/Plugin/Riftbound/.agent/moteur/13-permissions.md#la-permission-retiree`).
 *
 * <a id="une-question-deux-sources"></a>
 * ## Une question, deux sources — et un seul `forbid()`
 *
 * `chosen_by_enemy_spells` est écrit **des deux côtés** : par une passive (`Ruin Runner`, 757) et
 * par un effet à durée (`Twilight Shroud`, ven-031-166, « *this turn* »). Les deux énumérations
 * restent séparées pour la raison que {@see PassivePermission} `#pas-restrictedpermission` donne —
 * l'une est stockée et relue par un `from()` qui lève, l'autre se relit de l'artefact —, mais
 * **la QUESTION est unique** : {@see PermissionRestrictions::forbid()} consulte les deux, donc
 * `RiftboundTargetView::admits()` n'a pas une ligne de plus à écrire, et un défaut de lecture ne
 * peut pas naître d'un côté seulement.
 */
enum RestrictedPermission: string
{
    /** 144 — le Standard Move, et lui seul (`#pas-le-move-par-effet`). */
    case Move = 'move';

    /**
     * 757-758 — l'Untargetability posée par un EFFET : « *It can't be chosen by enemy spells and
     * abilities this turn* » (`Twilight Shroud`, ven-031-166). Le jumeau d'une passive, à une
     * **durée** près — 317.2.c la retire, là où une passive cesse en perdant sa source (363).
     */
    case ChosenByEnemySpells = 'chosen_by_enemy_spells';

    /**
     * 425.1 — « *This can't be countered* » (`Decree of Rage`, ven-015-166), lu au site unique du
     * contre ({@see \App\Plugin\Riftbound\Game\Action\Counter} `#un-droit-retire`).
     *
     * Sa `duration` est `permanent` et cela ne dit rien de plus qu'un « *this turn* » : l'effet
     * porte sur un item de la **Chain**, qui la quitte en résolvant (359.3.d) — et son
     * `targetInstanceId` avec lui.
     */
    case BeCountered = 'be_countered';

    /** La règle dont le droit est retiré. */
    public function rule(): string
    {
        return match ($this) {
            self::Move => '144',
            self::ChosenByEnemySpells => '758',
            self::BeCountered => '425.1',
        };
    }
}
