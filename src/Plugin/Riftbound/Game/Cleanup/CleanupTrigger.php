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
 * 319.3. After a Pending Item is added to the Chain
 * 319.4. After a Pending Item becomes a Finalized Item on the Chain
 * 319.5. After a Chain Item is removed from the Chain for any reason
 * 319.6. After any number of Game Objects enter or leave the Board
 * 319.7. After the status of any number of Game Objects changes for any reason
 * ```
 *
 * **Six occasions sur huit, et les deux absentes le sont pour la raison habituelle** : la 319.2
 * (transition de phase) appartient au moteur de tour, qui ne l'invoque pas encore, et la 319.8
 * (après un Move) suppose le Standard Move (task-06). Une valeur sans producteur est une promesse
 * que rien ne tient — même discipline que `AwaitingKind::producers()` et `RefusalCode`.
 *
 * @see Cleanup pour ce que le Cleanup fait — c'est-à-dire, aujourd'hui, rien
 */
enum CleanupTrigger: string
{
    /** 319.1 — la Chain vient d'exister, ou vient de cesser d'exister (331). */
    case StateChanged = 'state_changed';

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

    /** Le numéro de la règle qui rend le Cleanup Outstanding — ce que l'écran affiche en `.rb-ruleref`. */
    public function rule(): string
    {
        return match ($this) {
            self::StateChanged => '319.1',
            self::PendingItemAdded => '319.3',
            self::ItemFinalized => '319.4',
            self::ItemRemoved => '319.5',
            self::BoardChanged => '319.6',
            self::StatusChanged => '319.7',
        };
    }
}
