<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **357.2 — laquelle des deux composantes à DÉSIGNATIONS d'un coût d'activation une réponse paie.**
 *
 * ```
 * 417.6.   "Recycle X from [Zone]." … X cards of the instructed player's choice …
 * 423.1.a. The player performing the discard chooses which card(s) are discarded …
 * ```
 *
 * <a id="pourquoi-un-vocabulaire"></a>
 * ## Pourquoi un vocabulaire fermé plutôt qu'un booléen
 *
 * Ces deux composantes décident de **trois** choses en aval — quelle zone est énumérée, si le
 * `detail` de l'attente se masque (108.7 contre 108.2.d), et quel geste paie (défausser au Trash
 * contre recycler sous le deck) —, et les trois sont lues par des sites différents. Un booléen
 * `isRecycle` aurait rendu chacun de ces sites illisible et se serait figé le jour d'une troisième
 * composante ; un `case` de plus ici fait échouer les `match` qui la manqueraient.
 *
 * **Ce n'est PAS un `SuspensionStage`** : l'arrêt est le même pour les deux (schéma 1.44), et c'est
 * tout le ⚖️ n°1 de la task-114 — le `stage` dit qu'un coût attend, ce vocabulaire-ci dit quoi.
 * Rien n'en est **stocké** : il se dérive du coût recompilé et du `remaining` de l'arrêt
 * ({@see ActivationCosts::componentDueAt()}), donc aucun schéma ne monte.
 */
enum ActivationCostComponent: string
{
    /** 423.1.a — une carte de la MAIN, désignée puis défaussée. Information PRIVÉE (108.7). */
    case Discard = 'discard';

    /** 417.6 — une carte du TRASH, désignée puis recyclée. Information PUBLIQUE (108.2.d). */
    case Recycle = 'recycle';

    /** 429.1.a — un objet du BOARD, désigné puis tué (task-149). Information PUBLIQUE (107.1.d). */
    case Kill = 'kill';

    /** 702.2.b — une unité buffée amie, dont le buff est dépensé (task-151). */
    case SpendBuff = 'spend_buff';

    /** 415.4 (task-156) — un objet ami PRÊT, désigné puis épuisé ({@see ActivationExhaust}). */
    case Exhaust = 'exhaust';

    /** 124 / 356.2.a.1 (task-165) — un objet ami du Board, désigné puis rendu à la main de son propriétaire ({@see ActivationReturn}). */
    case Return = 'return';
    /** 428 (task-213) — une carte du Trash du contrôleur, bannie pour payer ({@see ActivationBanish}). */
    case Banish = 'banish';

    /**
     * **108.2.d / 108.7 — le `detail` de cette question voyage-t-il aux DEUX sièges ?**
     *
     * L'unique lecteur du masquage de cet arrêt, et la raison pour laquelle il vit ici : la
     * projection et l'énumérateur doivent répondre la même chose, et un prédicat écrit deux fois
     * finit par diverger.
     */
    public function isPublicInformation(): bool
    {
        return match ($this) {
            self::Recycle, self::Kill, self::SpendBuff, self::Exhaust, self::Return, self::Banish => true,
            self::Discard => false,
        };
    }
}
