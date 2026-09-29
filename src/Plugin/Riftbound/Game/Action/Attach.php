<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Zone;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **434 — Attach**, la Game Action qui lie deux cartes du Board.
 *
 * ```
 * 434.1.     Attaching is the act of linking two cards on the board together to combine their
 *            effects in some way. This causes one or more cards to become Attached and at least
 *            one card to become a Top-Most Card.
 * 434.1.a.1. One card will be designated as the one being Attached, and thus become Attached. The
 *            other will become the Top-Most Card.
 * 434.1.f.   Attaching a card to a new Top-Most Card will cause it to Detach from the card to
 *            which it is currently Attached.
 * 434.1.g.   Attaching a card to its current Top-Most Card will not have any effect.
 * 434.1.h.   If a Game Effect instructs a player to Attach a card to its current Top-Most Card,
 *            nothing additional happens.
 * 434.2.     Attaching is a Limited Action.
 * 434.2.a.   Players may only Attach cards when directed to by Game Effects.
 * 434.4.     When a card Attaches to a card, its location becomes the same as the new Top-Most
 *            Card.
 * 434.4.a.   This is not a Move.
 * 434.5.     Attaching a card to another card does not modify either card's state except in making
 *            those cards Attached and the Top-Most Card, and causing the Attached card to change
 *            locations.
 * ```
 *
 * <a id="rien-est-un-fait"></a>
 * ## « Ne rien faire » est une ISSUE de la règle, et c'est le SECOND geste de ce moteur à en avoir
 *
 * La 434.1.g et la 434.1.h disent la même chose deux fois, ce qui est rare et donc voulu :
 * attacher une carte à son Top-Most **courant** « *will not have any effect* », et un Game Effect
 * qui l'ordonne ne produit « *nothing additional* ». Cette méthode rend donc un **booléen**, et
 * `attached` ne part que si le lien a réellement changé.
 *
 * C'est le précédent de `Buff::place()` `#rien-est-un-fait` appliqué une seconde fois, et les deux
 * règles se ressemblent jusque dans leur forme — la 426.1.b.1 (« *it does not get another one* »)
 * et la 434.1.g (« *will not have any effect* ») sont toutes deux des issues et non des refus. Un
 * cri inconditionnel produirait ici un plateau strictement conforme (le lien est déjà celui qu'on
 * demande) et une partie **fausse** : un « *when you equip me* » partirait une seconde fois sans
 * qu'aucune attache ait bougé.
 *
 * <a id="pas-de-refus"></a>
 * ## Elle ne lève JAMAIS, et la 434.2.a est ce qui l'autorise
 *
 * « *Players may only Attach cards when directed to by Game Effects* » : le geste n'est pas
 * discrétionnaire, donc il n'y a aucun siège à qui le refuser. Le contrôle de ce qui est
 * **attachable** est fait plus haut, par la cible que la 355.8 a choisie et que le compilateur a
 * bornée (`RiftboundEffectCompiler` `#attach-to`) — le filtre `unit`/`friendly` de la 818.1.c.2
 * vit là-bas, où une liste de candidates se construit, et non ici, où il n'y a plus qu'à agir.
 *
 * <a id="la-location"></a>
 * ## La 434.4 déplace l'attaché, et la 434.4.a interdit d'appeler ça un Move
 *
 * « *When a card Attaches to a card, its location becomes the same as the new Top-Most Card* »,
 * suivi immédiatement de « *This is not a Move.* » Les deux phrases ensemble décident du code
 * écrit ici : la carte change de zone, et **rien** ne passe par `StandardMove` — donc aucun
 * `move_completed` (453), aucun Contested (450), aucun coût de la 144.2. La 719.3.a fera le reste
 * ensuite, quand le porteur bougera pour de bon.
 *
 * **Elle ne touche à RIEN d'autre**, ce que la 434.5 impose avec un exemple qui ne laisse pas de
 * place à l'interprétation : « *An exhausted equipment being attached to a unit does not ready the
 * equipment.* » L'épuisement, les dégâts, le compteur de Buff et le contrôle sont donc laissés
 * exactement où ils sont — et `CardInstance::moveTo()` ne les efface pas non plus, Base et
 * Battlefield étant deux zones du Board.
 */
final readonly class Attach
{
    /**
     * **434.1 — attacher `$attached` à `$topMost`**, et crier **si** le lien a changé.
     *
     * @param int $seatIndex le siège qui exécute — celui qui porte l'événement, comme partout
     *                       ailleurs : un déclenchement qui dit « quand TU équipes » a besoin de
     *                       savoir qui (383.4.a)
     *
     * @return bool `false` quand la 434.1.g s'applique — la carte était **déjà** attachée à ce
     *              Top-Most, donc rien n'a bougé et rien n'est crié (`#rien-est-un-fait`)
     */
    public function perform(
        Boardgame $game,
        int $seatIndex,
        CardInstance $attached,
        CardInstance $topMost,
    ): bool {
        if ($attached->attachedToInstanceId() === $topMost->instanceId) {
            // 434.1.g / 434.1.h — « *will not have any effect* », « *nothing additional happens* ».
            return false;
        }

        // 434.1.f — le détachement du lien précédent n'a pas de ligne à lui : réécrire le champ
        // EST ce détachement (`CardInstance::attachTo()`).
        $attached->attachTo($topMost->instanceId);

        // 434.4 — « *its location becomes the same as the new Top-Most Card* », et 434.4.a :
        // « *This is not a Move.* » (`#la-location`)
        $this->relocate($game, $attached, $topMost);

        // 434 / 818.2.a — « *This is an event other Game Effects and Triggered Abilities can
        // reference.* » L'événement porte l'objet ATTACHÉ et non le porteur, pour la raison de
        // tous les autres : c'est lui qui vient de changer d'état (718).
        // 466.3.c par analogie (task-165) — le Top-Most voyage en PARTICIPANT : « *When you attach an
        // Equipment to ME* » l'écoute depuis le porteur (`EmittedEvent` `#participants`).
        $game->emit(new EmittedEvent(GameEvent::Attached, $seatIndex, $attached->instanceId, [$topMost->instanceId]));

        return true;
    }

    /**
     * **434.4** — l'attaché rejoint la Location du Top-Most, et rien de plus.
     *
     * La Location se lit **sur le porteur** et jamais sur un paramètre : la 719.3 veut les deux
     * cartes au même endroit, donc demander la destination à l'appelant aurait laissé écrire une
     * attache à distance. Un Top-Most qui ne serait ni à une Base ni à un Battlefield — sur la
     * Chain, au Trash — ne fait rien bouger : l'attache est écrite, la carte reste où elle est, et
     * le Cleanup suivant coupe le lien (719.5, `Cleanup` `#detaches`).
     */
    private function relocate(Boardgame $game, CardInstance $attached, CardInstance $topMost): void
    {
        $destination = $this->locationOf($game, $topMost);

        if ($destination === null) {
            return;
        }

        $this->zoneHolding($game, $attached)?->remove($attached->instanceId);

        if ($destination->battlefieldIndex === null) {
            $attached->moveTo(ZoneId::Base);
            // 719.3 — la Base du contrôleur du PORTEUR, jamais celle de l'attaché : la 718.5.e
            // autorise deux contrôleurs différents, et la 719.3 parle de **location**. Le
            // contrôle, lui, ne bouge pas (718.5.f), et rien ici ne le touche.
            $game->player($topMost->controllerIndex())->base->add($attached);

            return;
        }

        $attached->moveTo(ZoneId::Battlefield);
        $game->battlefieldAt($destination->battlefieldIndex)->units->add($attached);
    }

    /** La Location du porteur — sa Base, un Battlefield, ou `null` s'il n'est ni à l'un ni à l'autre. */
    private function locationOf(Boardgame $game, CardInstance $topMost): ?PlayLocation
    {
        if ($topMost->zone() === ZoneId::Base) {
            return PlayLocation::base();
        }

        foreach ($game->battlefields() as $index => $battlefield) {
            if ($battlefield->units->contains($topMost->instanceId)) {
                return PlayLocation::battlefield($index);
            }
        }

        return null;
    }

    private function zoneHolding(Boardgame $game, CardInstance $card): ?Zone
    {
        foreach ($game->allZones() as $zone) {
            if ($zone->contains($card->instanceId)) {
                return $zone;
            }
        }

        return null;
    }
}
