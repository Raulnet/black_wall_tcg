<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Player;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * Rule 430 — "taking one or more Runes from the top of a player's Rune Deck and putting them on
 * the board", the action rule 315.3.b makes outstanding twice per turn.
 *
 * Written as the game action the rulebook defines rather than as a step of the Channel Phase,
 * for the same reason `Draw` and `Recycle` are: 430.4.b says "Players may also Channel runes when
 * Game Effects direct them to do so", so the phase is its first caller and not its owner. That is
 * also why the count is a parameter — 315.3.b asks for 2, a card will ask for 1.
 *
 * **A channeled rune is a card on the board, not Energy in a pool.** The two are separate rules
 * and conflating them is the mistake this docblock exists to prevent: 430.1 moves a *card* to the
 * board, while the Rune Pool (rule 165) is filled by exhausting runes for Energy and Power, which
 * is a Discretionary Action nothing in this engine can take yet. Channeling therefore touches
 * `Player::$base` and never `Player::$powerPool` — which is also why 316.3's "each player's Rune
 * Pool empties" is a no-op today.
 *
 * **430.2.a: runes are channeled readied by default.** 430.2's "channel 1 rune exhausted" variant
 * is a card-effect stipulation with no caller yet, so `$exhausted` is a parameter rather than an
 * assumption — the default is the rule, the argument is the exception the corpus already writes.
 */
final class Channel
{
    /**
     * Rule 430.3 — "If there aren't sufficient runes in the Rune Deck, channel as many as
     * possible." Running short is a legal outcome and not an error, so the caller learns it from
     * the length of what comes back.
     *
     * The top of an ordered Zone is the end of its list, the convention `Zone::add()` documents
     * and `Draw::fromMainDeck()` already reads the same way.
     *
     * @return list<CardInstance> in the order channeled, so the first element was the top rune
     */
    public function fromRuneDeck(Player $player, int $count, bool $exhausted = false): array
    {
        $channeled = [];

        for ($i = 0; $i < $count; $i++) {
            $runes = $player->runeDeck->cards();
            if ($runes === []) {
                break;
            }

            $top = $runes[count($runes) - 1];
            $player->runeDeck->remove($top->instanceId);
            $top->moveTo(ZoneId::Base);
            $top->setExhausted($exhausted);
            $player->base->add($top);
            $channeled[] = $top;
        }

        return $channeled;
    }
}
