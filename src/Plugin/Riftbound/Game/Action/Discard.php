<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **423 — Discard**, la Game Action qui emmène une carte de la **main** au Trash.
 *
 * ```
 * 423.1.   Discarding a card is moving it from a player's hand directly into their trash without
 *          activating or executing its normal rules text.
 * 423.1.a. The player who is performing the action chooses which cards to send to their Trash, and
 *          may use Private Information to do so.
 * 423.1.b. "When I am discarded" abilities or other Triggered Abilities that trigger on discarding
 *          are executed after discarding has occurred.
 * 423.2.a. A player must Discard cards when instructed to do so by game effects or costs.
 * ```
 *
 * <a id="apres"></a>
 * ## L'annonce vient APRÈS le déplacement, et c'est l'inverse du Kill
 *
 * La 423.1.b est explicite — « *executed **after** discarding has occurred* » — là où la 808.1.d.2
 * fait annoncer une mort **avant** de déplacer la carte (`Kill` `#annoncer-avant`). Les deux ordres
 * sont écrits dans le règlement, chacun pour sa Game Action, et les uniformiser serait une faute de
 * règle qu'aucun test de plateau ne verrait : la carte finirait au même endroit.
 *
 * **Conséquence directe** : `GameEvent::CardDiscarded` ne « regarde pas en arrière »
 * (`GameEvent` `#apres-et-pas-avant`). Ce n'est pas une économie mais la conséquence de la zone —
 * la capacité d'une carte de main n'est active nulle part où le détecteur écoute (383.2.c.1), donc
 * il n'y a aucune note à prendre avant de la bouger.
 *
 * <a id="un-seul-geste"></a>
 * ## Une carte à la fois, et pas « défausse N »
 *
 * Cette classe défausse **une** carte parce que c'est le grain de la 423.1.a : le joueur choisit
 * *quelles* cartes, une désignation à la fois. « Discard 2 » (423.5) est donc deux appels et deux
 * questions, ce que la suspension de résolution porte (`SuspendedResolution` `#combien`) — et
 * jamais une méthode qui prendrait un nombre et choisirait elle-même.
 *
 * <a id="422-4"></a>
 * ## Une main vide n'est pas un refus, c'est une instruction niée
 *
 * 423.4 : « *a player must Discard as many cards as possible from their hand. If instructed to
 * discard more cards than they have in their hand, further discard instructions are negated.* »
 * C'est la 359.3.e.11 écrite pour cette action-là (suivie autant que possible, niée sinon), et le lecteur qui l'applique est celui qui
 * **pose** la question : une main vide n'ouvre aucune attente (`RiftboundDiscardChoice`
 * `#main-vide`). Ce qui reste ici est le refus d'une carte nommée qui n'est pas dans la main, qui
 * n'est pas le même cas — quelqu'un a désigné ce qu'il ne tient pas.
 */
final readonly class Discard
{
    public function __construct(
        // 186.1 (task-55) — voir {@see ZoneTransfer} : la 124.1 était déjà gratuite, la 186.1 ne
        // pouvait pas l'être, et elle vit désormais au même endroit pour les six appelants.
        private ZoneTransfer $zones,
    ) {
    }

    /**
     * **423.1** — la carte quitte la main pour le Trash de son **propriétaire**, puis le fait est
     * crié (423.1.b, `#apres`).
     *
     * Le propriétaire et non le contrôleur, 127.1 en faisant le Trash de celui-là — la même
     * distinction que `Kill::toTrash()`, vide tant que rien ne change de contrôleur (189) et
     * gratuite à écrire juste.
     *
     * **`moveTo()` efface les dégâts au passage** (124.1) : une carte hors du Board est un nouvel
     * objet. Sans objet sur une carte de main, et écrit une fois pour toutes par `CardInstance`.
     *
     * @throws TurnRuleViolationException 423.1 — cette carte n'est pas dans la main de ce siège
     */
    public function fromHand(Boardgame $game, int $seatIndex, string $instanceId): CardInstance
    {
        $hand = $game->player($seatIndex)->hand;
        $card = $hand->find($instanceId);

        if ($card === null) {
            throw new TurnRuleViolationException(sprintf(
                'Rule 423.1: card "%s" is not in seat %d\'s hand, so it cannot be discarded.',
                $instanceId,
                $seatIndex,
            ), '423.1', RefusalCode::NotInHand);
        }

        $hand->remove($instanceId);
        $this->zones->into($game, $card, ZoneId::Trash, $game->player($card->ownerIndex())->trash);

        // 423.1.b — **après**, et c'est la règle qui le dit (`#apres`). L'événement porte l'objet
        // défaussé pour la même raison que celui d'un Kill : un déclenchement qui dit « quand JE
        // suis défaussée » a besoin de savoir laquelle (383.4.a, `EmittedEvent` `#a-quoi`).
        $game->emit(new EmittedEvent(GameEvent::CardDiscarded, $seatIndex, $card->instanceId));

        return $card;
    }
}
