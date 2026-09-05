<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;

/**
 * **425 — Counter** : nier l'exécution d'un sort posé sur la Chain (task-72).
 *
 * ```
 * 425.1.     Countering is the act of negating the execution, activation, or otherwise playing of
 *            a card or ability by a player.
 * 425.1.a.   A card or ability that is Countered does nothing and is cleared from the chain.
 * 425.1.a.1. Cards that are cleared from the chain in this way are placed in the trash.
 * 425.1.b.   A card that is Countered is not considered to have been played for abilities that
 *            trigger on cards being played.
 * 425.1.c.   Countering does not refund any costs paid to play a card, activate an ability, or
 *            trigger an ability.
 * 425.2.     Countering is a Limited Action.
 * ```
 *
 * <a id="trois-choses-quil-ne-fait-pas"></a>
 * ## Ce que la règle lui demande de NE PAS faire, et qui est gratuit ici
 *
 * | Ce que la règle dit | Pourquoi rien n'est écrit pour ça |
 * |---|---|
 * | 425.1.b — le sort n'a pas été « joué » | un sort ne crie `card_played` qu'à sa **résolution** (419.4.a), et un item contré ne résout pas : rien n'a été crié (`PlayCard` `#419-4-a`) |
 * | 425.1.c — les coûts ne sont pas rendus | rien ne les rend jamais : la seule reprise est `unplay:` (444.2.a), qui défait un item **Pending** |
 * | ses cibles et ses choix sont oubliés | ils vivent dans `ChainItem::$choices` (355.15), et l'item quitte la Chain avec eux |
 *
 * <a id="un-item-pending-ne-se-contre-pas"></a>
 * **Un item PENDING n'est pas contrable**, et ce n'est pas une prudence : la 337.1 le décrit comme
 * « *being finished being played by its controller* », donc il n'a pas fini d'être joué. C'est
 * aussi ce qui écarte la source elle-même par un second chemin que la 355.9.c (`RiftboundTargetView`
 * `#sur-la-chain`).
 *
 * **Une cible disparue est IGNORÉE et jamais une erreur** (359.3.e.6) : entre l'étape 2 qui l'a
 * figée (355.15) et la résolution, l'item visé peut avoir résolu. Le geste rend `false` et
 * l'exécution continue, la stance de toutes les cibles de ce moteur depuis la task-16.
 */
final readonly class Counter
{
    public function __construct(private LeaveChain $leaveChain)
    {
    }

    /** Rend `false` quand plus rien de contrable ne porte cet identifiant (359.3.e.6). */
    public function perform(Boardgame $game, string $instanceId): bool
    {
        foreach ($game->chain()->items() as $item) {
            if ($item->instanceId !== $instanceId
                || $item->status() !== ChainItemStatus::Finalized
                || $item->kind === ChainItemKind::Ability
            ) {
                continue;
            }

            // 425.1.a — « *cleared from the chain* », puis la 425.1.a.1 dit où va la carte : le
            // site unique de la sortie de Chain, celui-là même que la résolution emprunte.
            $game->removeChainItem($item);
            $this->leaveChain->perform($game, $item);

            return true;
        }

        return false;
    }
}
