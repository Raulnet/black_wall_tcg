<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;

/**
 * Rule 413.4 — drawing **more cards than the Main Deck holds**: draw as many as possible (413.4.a),
 * perform a Burn Out (413.4.b), then draw the rest (413.4.c).
 *
 * The class was written for rule 315.4.b and named after it, and that turned out to be the special
 * case rather than the rule: 315.4.b.1 ("an empty Main Deck means the Turn Player has been Burned
 * Out") and 315.4.b.2 ("after completing the Burn Out the Turn Player still Draws 1") restate
 * 413.4.a-c for the Draw Phase. The sequence is the same either way — attempt, repair the deck,
 * attempt again — which is 431.2.a and 431.2.d seen from whatever asked for the cards.
 *
 * **This class exists because `Draw` refuses to know about it.** `Draw::fromMainDeck()` draws what
 * it can and reports how many, and its docblock used to say rule 431.2 was unreachable — true
 * while the Setup Process was the only caller (39 cards, four drawn, at most two redrawn), and
 * false the moment a turn engine draws every turn. The sequencing lives here rather than there so
 * that the Mulligan's redraw, which must NOT burn out mid-Setup, keeps calling the plain action.
 *
 * **431.3's repeat is a loop and not an error.** A player whose Trash is empty too burns out again
 * on the retry, giving another point away each time, "until an opponent passes the Victory Score
 * and wins the game" (431.3.a). The loop is therefore bounded by the Victory Score and not by a
 * chosen number of attempts: the bound is the rule, and overrunning it means something stopped
 * awarding points, which is a defect worth a loud failure rather than a silent cap.
 */
final class TurnDraw
{
    public function __construct(
        private readonly Draw $draw,
        private readonly BurnOut $burnOut,
    ) {
    }

    /**
     * @return array{drawn: list<string>, burnOuts: list<array{recycled: int, pointTo: int}>} the
     *                                    cardIds drawn (empty only if the game ended mid-Burn-Out)
     *                                    and every Burn Out it took to get them
     */
    public function forTurnPlayer(Boardgame $game, int $count = 1): array
    {
        return $this->forSeat($game, $game->turnPlayerIndex(), $count);
    }

    /**
     * The same sequence for **any** seat, which is what rule 413.4 actually says.
     *
     * 315.4.b.1/2 is a restatement of 413.4.a-c for the Draw Phase, not a rule of its own: "draw as
     * many as possible, perform a Burn Out, draw the remaining cards needed". Every caller outside
     * the Draw Phase therefore wants this method and not `forTurnPlayer()` — and the first of them
     * arrived with the Effect Executor, because a `[Reaction]` spell is played on the *opponent's*
     * turn (813.1.c.1), so the seat drawing is not the Turn Player.
     *
     * @return array{drawn: list<string>, burnOuts: list<array{recycled: int, pointTo: int}>}
     */
    public function forSeat(Boardgame $game, int $seatIndex, int $count = 1): array
    {
        $player = $game->player($seatIndex);
        $drawn = [];
        $burnOuts = [];

        // 431.3.c: the last Burn Out of a losing sequence is the one that hands over the Victory
        // Score, so "one more than the score" is the largest number of them a legal game can need.
        $limit = $this->burnOut->victoryScore($game) + 1;

        while (count($drawn) < $count) {
            $drawn = [...$drawn, ...array_map(
                static fn (CardInstance $card): string => $card->cardId,
                $this->draw->fromMainDeck($game, $player, $count - count($drawn)),
            )];

            if (count($drawn) >= $count) {
                break;
            }

            if (count($burnOuts) >= $limit) {
                throw new \LogicException(sprintf(
                    'Seat %d burned out %d times without the game ending (rule 431.3.a).',
                    $player->index,
                    count($burnOuts),
                ));
            }

            $burnOuts[] = $this->burnOut->forPlayer($game, $player->index);

            if ($game->isGameOver()) {
                // 431.3.c.1 — "The player wins immediately, without needing to wait for a cleanup
                // to occur." Finishing the draw afterwards would be play continuing past a win.
                break;
            }
        }

        return ['drawn' => $drawn, 'burnOuts' => $burnOuts];
    }
}
