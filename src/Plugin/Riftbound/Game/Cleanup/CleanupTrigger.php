<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Cleanup;

/**
 * Ce qui rend un Cleanup **Outstanding** (règle 319) — un `case` par occasion *que ce moteur
 * atteint réellement*, et pas un de plus.
 *
 * ```
 * 319.   A Cleanup will be made an Outstanding Task at the following times:
 * 319.1. After the game transitions to or from an Open or Closed state
 * 319.2. After the game transitions between Phases, unless specified otherwise
 * 319.3. After a Pending Item is added to the Chain
 * 319.4. After a Pending Item becomes a Finalized Item on the Chain
 * 319.5. After a Chain Item is removed from the Chain for any reason
 * 319.6. After any number of Game Objects enter or leave the Board
 * 319.7. After the status of any number of Game Objects changes for any reason
 * 319.8. After a Move is completed
 * ```
 *
 * <a id="huit-sur-huit"></a>
 * **Les huit occasions ont désormais leur producteur.** La 319.8 a été la dernière à l'obtenir :
 * elle suppose le Standard Move (144), écrit par la task-06, et c'est la 453 qui la formule depuis
 * l'autre bout — « *When a Move action is complete, perform a Cleanup.* ». Avant elle, une valeur
 * sans producteur aurait été une promesse que rien ne tient, ce que `CleanupTimingTest` refuse
 * dans les deux sens, comme `AwaitingKind::producers()` et `RefusalCode`.
 *
 * <a id="ce-qu-il-ne-dit-pas"></a>
 * **Le déclencheur ne change pas ce que le Cleanup fait**, et c'est pour ça qu'il n'y a qu'une
 * classe `Cleanup` : la 323 décrit *un* Cleanup, dont les étapes ne dépendent pas de ce qui l'a
 * rendu Outstanding. Il sert à dire d'où l'on vient — ce qui compte pour un journal — et à
 * distinguer un Cleanup ordinaire d'un **Special Cleanup** (324), qui, lui, en ajoute
 * (`SpecialCleanup`).
 *
 * @see Cleanup pour ce que le Cleanup fait
 */
enum CleanupTrigger: string
{
    /** 319.1 — la Chain vient d'exister, ou vient de cesser d'exister (331). */
    case StateChanged = 'state_changed';

    /** 319.2 — le tour vient de changer de Phase (315-317). */
    case PhaseChanged = 'phase_changed';

    /** 319.3 — un Pending Item de plus sur la Chain (354). */
    case PendingItemAdded = 'pending_item_added';

    /** 319.4 — un Pending Item est devenu Finalized (329.3, 359.1). */
    case ItemFinalized = 'item_finalized';

    /** 319.5 — un item a quitté la Chain, résolu ou non (340.1, 359.2). */
    case ItemRemoved = 'item_removed';

    /** 319.6 — un Game Object est entré sur le plateau ou en est sorti (359.2.c). */
    case BoardChanged = 'board_changed';

    /** 319.7 — le statut d'un Game Object a changé : épuisé, prêt (415). */
    case StatusChanged = 'status_changed';

    /**
     * 319.8 / 453 — un Move vient de s'achever (144, 446).
     *
     * **Le Cleanup qui suit un Move est celui qui fait tout le reste du jeu de position** : c'est
     * lui qui constate le staging d'un Showdown (323.8) ou d'un Combat (323.9), lui qui retire un
     * Contested devenu sans objet (323.11), et lui qui fera commencer l'un ou l'autre (323.12,
     * 323.13). La 446.3.c dit pourquoi il faut un Cleanup et pas la Chain : « *Moving does not use
     * the Chain, nor is it able to be Reacted to.* »
     */
    case MoveCompleted = 'move_completed';

    /** Le numéro de la règle qui rend le Cleanup Outstanding — ce que l'écran affiche en `.rb-ruleref`. */
    public function rule(): string
    {
        return match ($this) {
            self::StateChanged => '319.1',
            self::PhaseChanged => '319.2',
            self::PendingItemAdded => '319.3',
            self::ItemFinalized => '319.4',
            self::ItemRemoved => '319.5',
            self::BoardChanged => '319.6',
            self::StatusChanged => '319.7',
            self::MoveCompleted => '319.8',
        };
    }
}
