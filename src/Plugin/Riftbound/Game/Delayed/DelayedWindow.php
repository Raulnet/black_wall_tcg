<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Delayed;

/**
 * **390 — la fenêtre d'applicabilité d'une capacité retardée**, en vocabulaire fermé.
 *
 * ```
 * 390.     Delayed Abilities are a type of Ability that specifies a window of applicability during
 *          which they are active.
 * 317.2.c. Insert "3d. All "this turn" effects expire simultaneously."
 * ```
 *
 * <a id="une-seule-valeur"></a>
 * ## Une seule valeur, et l'énumération existe quand même
 *
 * 17 des 19 nœuds `delayed` du corpus écrivent `scope: this_turn` ; les deux autres n'écrivent
 * **rien** (`Fizz, Trickster`, `Astral Heron`), ce qui est une fenêtre non dite et non une fenêtre
 * de plus — elle est refusée par son nom (`delayed:scope:none`) plutôt que rangée ici.
 *
 * L'énumération existe parce que la fenêtre décide **où l'entrée tombe**, et que la 390 en annonce
 * d'autres : « *at the start of your next Main Phase* » (`Iascylla`) en est une, hors périmètre
 * aujourd'hui. Un booléen `expiresThisTurn` aurait dit la même chose et n'aurait pas su en porter
 * une seconde.
 *
 * **`from()` LÈVE sur une valeur inconnue**, la stance de `SuspensionStage::from()` : une fenêtre
 * qu'un moteur plus récent sait tenir ne doit pas se relire comme celle du tour.
 */
enum DelayedWindow: string
{
    /** 317.2.c — elle tombe au 3d du ménage de fin de tour, avec les effets « *this turn* ». */
    case ThisTurn = 'this_turn';
}
