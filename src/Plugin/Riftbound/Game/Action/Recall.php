<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Zone;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **456-460 — Recall**, la Game Action qui renvoie un objet à la Base de son contrôleur.
 *
 * ```
 * 457.   A Recall is when a Permanent is relocated from anywhere to its Base without it being a
 *        Move.
 * 458.   Recalls are not Moves.
 * 458.1. They do not cause Triggered Abilities to trigger that are triggered by Move actions.
 * 458.2. A Recall causes a Permanent to change locations.
 * 460.   Recalls do not affect the state of the Permanent being recalled.
 * ```
 *
 * <a id="pourquoi-une-classe-maintenant"></a>
 * ## Elle n'existait pas, et deux routines l'écrivaient déjà à la main
 *
 * Le geste était écrit **deux fois en ligne** avant la task-120 — la 323.6 (`Cleanup::
 * recallMisplaced()`, un objet à la Base du mauvais siège et le gear orphelin de la 149.3) et la
 * 468.1.a.2 (`Cleanup::recallRepelledAttackers()`) — et aucune des deux ne s'appelait Recall. Ce
 * qui manquait n'était donc pas la règle mais un **nom** : la 370 en a besoin pour mettre un
 * Recall à la place d'une mort, et un troisième `remove()` / `moveTo()` / `add()` recopié aurait
 * été le défaut que {@see ZoneTransfer} `#pourquoi-un-point-de-passage` a payé une fois.
 *
 * **Les deux routines de Cleanup ne sont PAS réécrites par-dessus**, et c'est délibéré : elles
 * traversent des zones que ce geste ne connaît pas (une Facedown Zone qui part au Trash, 107.3.d)
 * et elles rendent la liste de ce qu'elles ont déplacé, que `CleanupReport` publie. Les faire
 * passer ici demanderait de leur rendre ce compte d'une autre façon, pour une tranche qui ne
 * mesure pas ça.
 *
 * <a id="ce-nest-pas-un-move"></a>
 * ## Ce n'est PAS un Move, et c'est la seule chose à ne pas perdre
 *
 * La 458 l'écrit en un mot, et la conséquence est observable : **aucun `move_completed` n'est
 * crié** (455), donc un « *when a unit moves* » ne voit rien, et aucune des lectures que
 * {@see StandardMove} fait après un déplacement — Contested (452), le Showdown (453), le Combat
 * (454) — ne s'applique. Passer par `StandardMove::byInstruction()` pour aller à la Base, ce que
 * le handler `move` de la 451 fait légitimement, aurait crié un fait que la règle dit ne pas se
 * produire.
 *
 * **Aucun événement propre non plus** : `GameEvent` n'en porte aucun pour la 456, et aucune carte
 * du corpus n'écoute un recall. En inventer un ici serait un émetteur sans écouteur, ce que
 * `UnemittedEvent` mesure dans l'autre sens.
 *
 * <a id="anywhere-borne-au-board"></a>
 * ## La 457 dit « *from anywhere* », ce geste ne lit que le BOARD — un écart NOMMÉ
 *
 * Un Recall depuis une zone hors Board franchirait la frontière de la 124.1 et ferait de l'objet un
 * **nouvel** objet, ce que la 460 refuse en toutes lettres (« *Recalls do not affect the state of
 * the Permanent being recalled* »). Son unique appelant aujourd'hui est un Replacement de mort, qui
 * ne recalle jamais qu'un objet du Board ; la borne applique donc **moins** que la règle — le côté
 * sûr —, et elle se lève le jour où une carte recallera depuis ailleurs.
 *
 * <a id="rien-ne-tombe"></a>
 * ## Les dégâts, le compteur et le statut RESTENT
 *
 * La Base est une Location du Board (141.1.a.1), donc la 124.1 ne franchit aucune frontière et
 * `CardInstance::moveTo()` ne remet rien à zéro. Une unité recallée avec des Lethal Damage marqués
 * les garde et **meurt au ménage suivant** (323.4) — ce qui est exactement ce que le corpus
 * suppose, puisque les cartes qui veulent la sauver écrivent « *heal it* » à côté du recall
 * (`Soraka, Wanderer`, `Altar of Blood`, `Tactical Retreat`) et que celles qui ne l'écrivent pas
 * ne la sauvent pas.
 */
final readonly class Recall
{
    public function __construct(
        private ZoneTransfer $zones,
    ) {
    }

    /**
     * **457 — l'objet va à la Base de son CONTRÔLEUR**, et rien n'est crié.
     *
     * Le contrôleur et non le propriétaire : la 457 écrit « *its Base* », là où la 429.2 envoie un mort au
     * Trash de son **propriétaire** (127.1). La distinction est vide tant que rien ne change de
     * contrôleur (189) et l'écrire juste coûte un appel.
     *
     * @return bool `false` quand l'objet n'était sur aucune zone du Board — il n'y a alors rien à
     *              renvoyer à une Base, et la 359.3.e.6 fait ignorer l'instruction
     */
    public function toBase(Boardgame $game, CardInstance $card): bool
    {
        // 457 / 124.1 — la borne au Board (`#anywhere-borne-au-board`), et elle porte sur la zone
        // que l'objet déclare
        // (106/107/108, `ZoneId::isOnBoard()`) et non sur le balayage, qui traverse aussi la Chain
        // et les zones privées d'un siège (`Boardgame::allZones()`).
        $zone = $card->zone()->isOnBoard() ? $this->zoneHolding($game, $card) : null;

        if ($zone === null) {
            return false;
        }

        $zone->remove($card->instanceId);
        $this->zones->into($game, $card, ZoneId::Base, $game->player($card->controllerIndex())->base);

        return true;
    }

    /**
     * La zone du Board qui tient cette carte, ou `null` si aucune — `allZones()`, la stance de
     * `Kill::zoneHolding()` : la règle dit « un Game Object », pas une liste de zones que chaque
     * appelant tiendrait à jour.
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
