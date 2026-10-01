<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Zone;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **427 — Banish**, la Game Action qui emmène une carte de n'importe quelle zone au Bannissement.
 *
 * ```
 * 427.1.   Banishing is the action of placing a card from any other zone into Banishment.
 * 427.2.   When a card is Banished it is placed directly into the Banishment zone from its origin.
 * 427.2.a. Banish is not a subset of Kill.
 * 427.2.b. Banish is not a subset of Discard.
 * 427.4.   Banishing is a Limited Action.
 * 427.4.a. Players may only Banish cards or permanents when Game Effects direct them to do so.
 * ```
 *
 * <a id="pas-un-kill"></a>
 * ## Ce n'est pas un {@see Kill} vers une autre zone, et le règlement le dit en toutes lettres
 *
 * La 427.2.a et la 427.2.b écartent les deux routes voisines, et la conséquence est concrète :
 * **aucun `permanent_killed` n'est crié**, donc aucun Deathknell (808.1.d) ne part, et la carte ne
 * passe **pas** par le Trash — un « *when a card arrives in your trash* » (`Endless Riches`,
 * ven-022-166) ne voit rien passer. Le réécrire en Kill vers `ZoneId::Banishment` aurait fait
 * exactement les deux fautes que ces deux lignes interdisent.
 *
 * <a id="depuis-nimporte-ou"></a>
 * ## « *from ANY other zone* » — et c'est le seul écart de forme avec le Kill
 *
 * La 428.2.a borne le Kill au Board (« *only considered Killed if its origin was any zone on the
 * board* ») ; la 427.1 ne borne rien. Le balayage est donc `allZones()` **sans filtre** — le Board,
 * la main, le Trash, et la **Chain**, où se trouve la carte d'un « *Banish this* » écrit dans son
 * propre texte (`Arcane Shift`, sfd-200-221).
 *
 * <a id="le-proprietaire"></a>
 * **Le Bannissement du PROPRIÉTAIRE** (108.6), la stance de la 127.1 pour le Trash : la zone est
 * publique, et la distinction contrôleur/propriétaire (189) reste vide tant que rien ne change de
 * contrôle — l'écrire juste coûte un appel.
 *
 * <a id="un-nouvel-objet"></a>
 * **La 124 est gratuite** : `CardInstance::moveTo()` — porté par {@see ZoneTransfer} — efface
 * dégâts, compteurs de Buff, statuts et Might observée au franchissement de la ligne Board /
 * Non-Board, donc la carte qui arrive au Bannissement est bien « *a new object* ». Les attachés
 * d'une unité bannie sont rappelés par le Cleanup (149.3, 323.7) exactement comme pour un Kill, et
 * pour la même raison : leur porteur a quitté le Board.
 *
 * <a id="un-cri-par-carte"></a>
 * ## UN cri par CARTE, la forme du Kill et pas celle du Burn
 *
 * La 427.5 énumère « *one or more* », mais le corpus n'écoute qu'au singulier — les deux écoutantes
 * (`ven-143-166`, `ven-191-166`) décrivent un objet **filtré**, pas un lot —, et un `banish all`
 * est un `each` que la boucle d'exécution répète. Crier par acte ne saurait pas dire *laquelle* a
 * été bannie, ce qui est exactement ce que le registre du tour (383.1) compte en faits.
 */
final readonly class Banish
{
    public function __construct(
        // 186.1 — le point de passage d'un changement de zone, le même que le Kill emprunte : il
        // porte le `moveTo()` de la 124.1 et la cessation d'un token.
        private ZoneTransfer $zones,
    ) {
    }

    /**
     * **427.5 — noter le bannissement**, avec la carte bannie pour objet.
     *
     * Crié **avant** le déplacement, la stance de {@see Kill} `#annoncer-avant` : une capacité qui
     * écouterait sa propre disparition doit être lue là où elle était encore. Aucune du corpus ne
     * le fait aujourd'hui, et c'est l'ordre du Kill plutôt qu'un pari.
     */
    public function announce(Boardgame $game, CardInstance $card): void
    {
        $game->emit(new EmittedEvent(
            GameEvent::Banish,
            $card->controllerIndex(),
            $card->instanceId,
        ));
    }

    /**
     * **427.2 — la carte va DIRECTEMENT au Bannissement de son propriétaire**, depuis sa zone.
     *
     * @return bool `false` quand la carte n'est dans aucune zone — elle a quitté le jeu entre le
     *              choix (355.5) et la résolution (359.3.e.2), ce que la 359.3.e.6 fait ignorer
     */
    public function toBanishment(Boardgame $game, CardInstance $card): bool
    {
        $zone = $this->zoneHolding($game, $card);

        if ($zone === null) {
            return false;
        }

        // 446.1 — la case d'avant, notée AVANT le déplacement : la 124 fait de la carte un nouvel
        // objet, et `Boardgame::locationOf()` ne saurait plus répondre une ligne plus bas. Son
        // unique lecteur est « *then its owner plays it to the same location* » (`Temporal Breach`),
        // au rang SUIVANT de la même résolution ({@see CardInstance} `#la-case-davant`).
        $location = $game->locationOf($card->instanceId);

        $zone->remove($card->instanceId);
        $this->zones->into($game, $card, ZoneId::Banishment, $game->player($card->ownerIndex())->banishment);
        $card->rememberBoardLocation($location);

        return true;
    }

    /**
     * **427.4.a — le geste qu'un Game Effect ordonne**, c'est-à-dire les deux ci-dessus dans
     * l'ordre.
     *
     * L'annonce a lieu même si le déplacement échoue, la stance de {@see Kill::byInstruction()} :
     * les deux réponses viennent de règles différentes, et l'atomicité de la 340.1 interdit qu'autre
     * chose se glisse entre les deux lignes.
     */
    public function byInstruction(Boardgame $game, CardInstance $card, ?string $byInstanceId = null): bool
    {
        $this->announce($game, $card);

        if (!$this->toBanishment($game, $card)) {
            return false;
        }

        // 427.3 / 395 (task-170) — `CardInstance` `#banni-par` : l'objet dont l'instruction bannit.
        $card->markBanishedBy($byInstanceId);

        return true;
    }

    /**
     * La zone qui tient cette carte, ou `null` si aucune.
     *
     * `allZones()` sans filtre, ce que la 427.1 demande — « *from any other zone* » —, là où le Kill
     * y ajoute la borne du Board de la 428.2.a (`#depuis-nimporte-ou`).
     */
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
