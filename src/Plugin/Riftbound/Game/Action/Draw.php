<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Player;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * Taking cards off the top of a Main Deck and into a hand.
 *
 * Extracted rather than invented: rule 116's opening hand already did this inline inside
 * `RiftboundGameSetup`, and rule 117.2's redraw needs exactly the same move. Two copies of
 * "the top is the end of the list" is one copy too many — the convention lives in
 * `Zone::add()`'s docblock and should be read from one place.
 *
 * **Rule 431.2 is not modelled.** A Main Deck that runs out is recycled from the Trash and
 * costs its owner a point (431.2.c), which is a rule this class deliberately does not
 * implement: nothing in the Setup Process can reach it — 39 cards, four drawn, at most two
 * redrawn — and implementing an unreachable branch would mean inventing behaviour no test
 * could exercise. It draws what it can and says how many that was.
 */
final class Draw
{
    /**
     * @return list<CardInstance> in the order drawn, so the first element is the card that was
     *                            on top
     */
    public function fromMainDeck(Player $player, int $count): array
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

        return $drawn;
    }
}
