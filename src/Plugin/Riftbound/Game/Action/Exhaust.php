<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;

/**
 * Rule 415 — Exhausting, **le point de passage unique** de la Game Action et de son cri (task-211).
 *
 * ```
 * 415.1.   Exhausting is an action that marks a non-spell Game Object on the board as "spent."
 * 415.1.c. If a Game Object is instructed to be Exhausted while it is already Exhausted, nothing
 *          additional happens.
 * 415.2.   "Exhausted" is a state for Game Objects on the board that other game effects and rules
 *          can reference.
 * 415.3.a. Most Exhaust actions will be costs for Activated Abilities or Discretionary Actions.
 * ```
 *
 * <a id="le-jumeau-de-ready"></a>
 * ## Le jumeau exact de {@see Ready}, et pour la même raison
 *
 * « *When I become exhausted* » (`Riven, Broken Blade`, `Resplendent Rostrum`, `Seraphine, Not Alone`)
 * écoute la TRANSITION, quel que soit ce qui l'a produite : la 415.3.a écrit que la plupart des Exhaust
 * sont des **coûts** — d'une capacité activée (la `[exhaust]` de `Resplendent Rostrum`, qui le fait donc
 * partir elle-même), d'un Standard Move (144.2), d'un coût désigné —, les autres viennent d'un effet
 * ou d'un Replacement. Un cri posé dans un seul de ces sites se tairait pour les autres, sans erreur et
 * sans trace : c'est la leçon de `became_mighty` que `Ready` `#un-seul-point-de-passage` nomme, et
 * chaque site qui épuise un objet du Board passe donc par ici.
 *
 * <a id="pas-un-add"></a>
 * **Un `[Add]` n'y passe PAS, et c'est nommé** : son coût est bien un Exhaust (415.3.a), mais la 445.2.a laisse défaire
 * le paiement qu'il sert (`AddAbilities` `#undo`) — une rune tapée puis rendue n'a pas été épuisée, et crier ferait
 * partir une capacité sur un fait que la règle reprend. C'est la stance de `GameEvent::AbilityActivated`
 * `#pas-un-add`, lue pour l'épuisement : rien du corpus n'écoute l'épuisement d'une rune, et le jour où une carte le
 * fera, c'est ce silence qu'il faudra rouvrir.
 *
 * <a id="la-transition-seule"></a>
 * **Il ne crie que sur la transition** (415.1.c, « *nothing additional happens* ») : épuiser ce qui
 * l'est déjà n'est pas un fait. **Une carte qui ENTRE épuisée n'est pas épuisée** — elle arrive dans
 * cet état (`PlayCard` `#etat-dentree`, `Channel`, `CreateToken`), aucune Game Action ne l'a marquée :
 * ces sites gardent leur `setExhausted()` et ne crient rien.
 *
 * <a id="le-siege-est-le-controleur"></a>
 * **Le siège crié est le CONTRÔLEUR de l'objet** (`Ready` `#le-siege-est-le-controleur`), lu sur
 * l'objet : contrairement au Readying de la 416.3.a, aucun appelant ne boucle par siège.
 */
final class Exhaust
{
    /**
     * Épuise un objet du Board et crie s'il était prêt.
     *
     * @return bool `true` si l'objet a changé d'état — c'est-à-dire si un `unit_exhausted` est parti
     */
    public static function apply(Boardgame $game, CardInstance $card): bool
    {
        // 415.1.c — « *nothing additional happens* » : pas de changement, pas de cri.
        if ($card->isExhausted()) {
            return false;
        }

        $card->setExhausted(true);

        $game->emit(new EmittedEvent(GameEvent::UnitExhausted, $card->controllerIndex(), $card->instanceId));

        return true;
    }
}
