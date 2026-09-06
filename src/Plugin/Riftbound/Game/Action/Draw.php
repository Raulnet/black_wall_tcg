<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Player;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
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
 * **Rule 431.2 is not modelled here, and that is now a division of labour rather than a gap.**
 * A Main Deck that runs out is recycled from the Trash and costs its owner a point (431.2.c);
 * this class draws what it can and says how many that was, and `TurnDraw` is what sequences the
 * Burn Out around it for rule 315.4.b's draw. Keeping the two apart is what lets 117.2's redraw
 * call the plain action: a Mulligan must not burn out mid-Setup, and it cannot reach the case
 * anyway — 39 cards, four drawn, at most two redrawn.
 */
final class Draw
{
    /**
     * <a id="un-cri-par-carte"></a>
     * **413.1 — un cri par CARTE** ({@see GameEvent::Draw} `#un-cri-par-carte`), posé ici et donc
     * partagé par les trois sites : la pioche de tour, un « *Draw N* » d'effet et la repioche du
     * Mulligan. Le `Boardgame` est là pour ça et pour rien d'autre — cette action ne lit aucun
     * plateau, elle prend le dessus d'un deck.
     *
     * **Le cri part APRÈS que la carte est en main** (413.1, « *adds it to the player's Hand* ») :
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
            $game->emit(new EmittedEvent(GameEvent::Draw, $player->index, null, [$top->instanceId]));
            $drawn[] = $top;
        }

        return $drawn;
    }
}
