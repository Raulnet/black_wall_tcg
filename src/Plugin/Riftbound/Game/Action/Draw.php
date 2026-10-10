<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Player;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * Taking cards off the top of a Main Deck and into a hand.
 *
 * Extracted rather than invented: rule 116's opening hand already did this inline inside
 * `RiftboundGameSetup`, and rule 117.2's redraw needs exactly the same move. Two copies of
 * "the top is the end of the list" is one copy too many — the convention lives in
 * `Zone::add()`'s docblock and should be read from one place.
 *
 * **Rule 432.2 is not modelled here, and that is now a division of labour rather than a gap.**
 * A Main Deck that runs out is recycled from the Trash and costs its owner a point (432.2.c);
 * this class draws what it can and says how many that was, and `TurnDraw` is what sequences the
 * Burn Out around it for rule 315.4.b's draw. Keeping the two apart is what lets 117.2's redraw
 * call the plain action: a Mulligan must not burn out mid-Setup, and it cannot reach the case
 * anyway — 39 cards, four drawn, at most two redrawn.
 */
final class Draw
{
    /**
     * <a id="un-cri-par-carte"></a>
     * **414.1 — un cri par CARTE** ({@see GameEvent::Draw} `#un-cri-par-carte`), posé ici et donc
     * partagé par les trois sites : la pioche de tour, un « *Draw N* » d'effet et la repioche du
     * Mulligan. Le `Boardgame` est là pour ça et pour rien d'autre — cette action ne lit aucun
     * plateau, elle prend le dessus d'un deck.
     *
     * **Le cri part APRÈS que la carte est en main** (414.1, « *adds it to the player's Hand* ») :
     * une écoutante qui compterait la main la trouverait sinon d'une carte trop courte.
     *
     * @return list<CardInstance> in the order drawn, so the first element is the card that was
     *                            on top
     */
    public function fromMainDeck(Boardgame $game, Player $player, int $count): array
    {
        $drawn = [];
        for ($i = 0; $i < $count; $i++) {
            $cards = $player->mainDeck->cards();
            if ($cards === []) {
                break;
            }

            $top = $cards[count($cards) - 1];
            $player->mainDeck->remove($top->instanceId);
            $top->moveTo(ZoneId::Hand);
            $player->hand->add($top);
            $drawn[] = $top;
        }

        // <a id="la-taille-de-lacte"></a>
        // 414.1 (task-218) — les cris partent une fois l'ACTE fini, un par carte et dans l'ordre pioché ; le dernier
        // porte la taille de l'acte (`EventFact::ActSize`), ce que « *When you draw 1 or more cards* » écoute.
        // Chaque carte est en main quand son cri part, comme avant : rien ne détecte entre deux cris d'un acte.
        foreach ($drawn as $rank => $card) {
            $game->emit(new EmittedEvent(
                GameEvent::Draw,
                $player->index,
                null,
                [$card->instanceId],
                $rank === count($drawn) - 1 ? EventFacts::none()->with(EventFact::ActSize, count($drawn)) : new EventFacts(),
            ));
        }

        return $drawn;
    }

    /**
     * <a id="une-carte-nommee"></a>
     * **414.1 — piocher UNE carte NOMMÉE**, celle qu'un « *reveal one from among them and draw it* »
     * vient de désigner (425.4.a).
     *
     * ```
     * 414.1. Drawing a card takes A SINGLE CARD from a zone and adds it to the player's Hand.
     * ```
     *
     * La règle dit « *a single card from a zone* » et jamais « la carte du dessus » : c'est la
     * méthode voisine qui ajoute cette borne, parce qu'une pioche de tour n'a rien d'autre à
     * prendre. Celle-ci vit ici et non chez son appelant pour la raison du `#un-cri-par-carte` : le
     * cri de la 414.1 est posé **une fois**, au seul point de passage de la pioche — un cri écrit
     * chez l'appelant se tairait pour les trois autres sites.
     *
     * Rend `null` quand la carte n'est plus dans le deck, ce que l'appelant traite comme n'importe
     * quelle désignation morte (359.3.e.6). Aucun Burn Out n'est possible ici : on prend une carte
     * dont on vient de vérifier qu'elle est là (432.1, « *a card they cannot draw* »).
     */
    public function named(Boardgame $game, Player $player, string $instanceId): ?CardInstance
    {
        $card = $player->mainDeck->remove($instanceId);

        if ($card === null) {
            return null;
        }

        $card->moveTo(ZoneId::Hand);
        $player->hand->add($card);
        // 414.1 (task-218) — un acte d'une carte (`#la-taille-de-lacte`).
        $game->emit(new EmittedEvent(
            GameEvent::Draw,
            $player->index,
            null,
            [$card->instanceId],
            EventFacts::none()->with(EventFact::ActSize, 1),
        ));

        return $card;
    }
}
