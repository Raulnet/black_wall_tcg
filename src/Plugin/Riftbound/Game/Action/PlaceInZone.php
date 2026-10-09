<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\PlacementDestination;
use App\Plugin\Riftbound\Game\Zone;

/**
 * **Une carte CHANGE DE ZONE parce qu'une instruction le demande** (108, 124, 127.1 — task-129).
 *
 * <a id="aucune-game-action"></a>
 * ## La deuxième classe de ce dossier dont le règlement ne nomme pas le verbe
 *
 * {@see ReturnToHand} `#aucune-game-action` a payé la question une première fois : le corpus écrit
 * « *return it to its owner's hand* » et le règlement ne définit ce mot nulle part. Celle-ci est
 * dans le même cas et pour douze textes de plus — « *return a unit from your trash to your hand* »,
 * « *put a card from your hand on the top or bottom of your Main Deck* », « *put it in your
 * trash* », « *its owner places it on the top or bottom of their Main Deck* ». Aucun de ces gestes
 * n'est une Game Action numérotée : ce ne sont ni un Recycle (417, qui va toujours au FOND et
 * toujours au Main Deck), ni une défausse (423.1, « *from their hand* » — la carte de
 * `Pakaa Protector` n'a jamais été en main), ni un Recall (457, qui va à la Base et n'est pas un
 * Move), ni un Banish (428, qui vise le Bannissement).
 *
 * Ce que ce moteur cite est donc la règle du **fait** plutôt que celle du verbe :
 *
 * ```
 * 124.   A Game Object that changes zones to or from a Non-Board Zone becomes a new object for
 *        the purposes of tracking that object.
 * 124.1. Whenever a Game Object changes zones to or from a Non-Board Zone, all Temporary
 *        Modifications of all kinds cease to be tracked on it in all capacities.
 * 127.1. A card's owner is the player who started the game with that card in their deck.
 * ```
 *
 * <a id="le-proprietaire-et-jamais-le-controleur"></a>
 * ## La zone d'arrivée est TOUJOURS celle du propriétaire
 *
 * `ownerIndex()` et non `controllerIndex()`, la stance de {@see ReturnToHand} `#le-proprietaire` et
 * de `Kill::toTrash()`. Ici la distinction n'est pas vide : `Keeper's Verdict` (unl-204-219) prend
 * une unité **ennemie** et la fait poser par « *its owner … on their Main Deck* » — le contrôleur
 * de la résolution n'y a rien à voir, et l'y envoyer mettrait une carte dans le deck de quelqu'un
 * qui ne la possède pas. Aucun texte du corpus n'écrit l'inverse, et la 127.1 ne le permettrait
 * pas : un `toZone` qui nommerait un autre propriétaire est refusé par son nom à la compilation
 * ({@see \App\Plugin\Riftbound\Service\GameSetup\PlacementShape}).
 *
 * <a id="rien-nest-crie"></a>
 * ## Ce geste ne crie RIEN, et c'est mesuré plutôt que oublié
 *
 * {@see ReturnToHand} crie `GameEvent::Returned` (124) et {@see Recycle} crie `GameEvent::Recycle`
 * (417.1) parce que leur verbe est celui qu'un texte du corpus écoute. Aucun événement de ce
 * moteur ne nomme « une carte a changé de zone » : `Discarded` (423) dit une défausse, `Recycle`
 * dit un recyclage, et crier l'un des deux ici affirmerait un fait que la carte n'écrit pas — la
 * faute exacte que la 428.2.a et la 428.2.b interdisent au Banish. Un `GameEvent` de plus
 * s'ajoutera avec la carte qui l'écoute, jamais avant : `UnemittedEventTest` tient sa table fermée
 * **sur les artefacts**, donc un émetteur sans écouteur n'aurait rien à annoncer.
 *
 * <a id="la-124-1-est-gratuite"></a>
 * ## La 124.1 et la 186.1 sont portées par le point de passage
 *
 * Cette classe n'écrit aucune ligne de ménage : `CardInstance::moveTo()` efface les modifications
 * temporaires (124.1) et {@see ZoneTransfer} fait cesser un token (186.1). `Keeper's Verdict` est
 * le premier texte du corpus à faire quitter le **Board** à une carte par cette porte, donc le
 * premier où les deux règles ont réellement quelque chose à faire.
 */
final readonly class PlaceInZone
{
    public function __construct(
        // 124.1 / 186.1 — le point de passage d'un changement de zone (task-55, ⚖️ n°4).
        private ZoneTransfer $zones,
    ) {
    }

    /**
     * **Envoie la carte dans la zone que l'instruction nomme, chez son PROPRIÉTAIRE.**
     *
     * @return bool `false` quand la carte n'est dans aucune zone de la partie — la 359.3.e.2 traite
     *              une cible qui a changé de zone comme une instruction qu'on ne peut pas suivre,
     *              et le booléen est rendu plutôt que levé pour la raison qui fait rendre celui de
     *              {@see ReturnToHand::perform()}
     */
    public function perform(Boardgame $game, CardInstance $card, PlacementDestination $destination): bool
    {
        $origin = $this->zoneHolding($game, $card);

        if ($origin === null) {
            return false;
        }

        $owner = $game->player($card->ownerIndex());

        // 108.3.c.1 (task-159) — « *it can only do so if there is not a card already in this zone* » :
        // la carte reste où elle est, et l'instruction n'a rien fait pour elle.
        if ($destination === PlacementDestination::ChampionZone && $owner->championZone->count() > 0) {
            return false;
        }

        $origin->remove($card->instanceId);

        $arrival = match ($destination) {
            PlacementDestination::Hand => $owner->hand,
            PlacementDestination::Trash => $owner->trash,
            PlacementDestination::DeckTop, PlacementDestination::DeckBottom => $owner->mainDeck,
            PlacementDestination::ChampionZone => $owner->championZone,
        };

        // 108.2 — le Main Deck est ORDONNÉ, donc le dessus et le dessous sont deux insertions et
        // non deux zones ({@see PlacementDestination} `#quatre-valeurs-et-pas-trois`). `into()`
        // pose au bout de la liste, c'est-à-dire au DESSUS — la place que la pioche lit (414.1) —
        // et `underneath()` pose dessous, celle que le recyclage atteint (417.1).
        if ($destination->underneath()) {
            $this->zones->underneath($game, $card, $destination->zone(), $arrival);

            return true;
        }

        $this->zones->into($game, $card, $destination->zone(), $arrival);

        return true;
    }

    /**
     * La zone qui tient cette carte, ou `null` si aucune.
     *
     * `allZones()` balaie la partie entière, la stance de `ReturnToHand::zoneHolding()` et de
     * `Kill::zoneHolding()` — et ici elle est nécessaire plutôt que commode : la carte peut venir
     * du Trash (les quatre « *return from your trash* »), de la main (`Altar of Memories`), du
     * dessus du Main Deck (`Pakaa Protector`) ou du Board (`Keeper's Verdict`), et une liste tenue
     * par l'appelant en aurait oublié une.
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
