<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Setup;

use App\Plugin\OnePieceCardGame\Game\Card\PrintedCards;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Procedure\Procedure;
use App\Plugin\OnePieceCardGame\Game\State\CardZone;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Phase;
use App\Plugin\OnePieceCardGame\Game\State\SeatState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 5.2.1.7 and 5.2.1.8 — the Life, then the first turn.
 *
 * <a id="l-ordre-de-la-vie"></a>
 * **5.2.1.7** — « Chaque joueur pioche face cachée depuis le dessus de son deck un nombre de cartes égal à la valeur de
 * Vie de sa carte Leader et les place dans sa zone de Vie de manière à ce que la carte du dessus de son deck soit
 * au-dessous de sa zone de Vie. » The N top cards of the deck (`deck[0]` → `deck[N-1]`, index 0 the top) go to the
 * Life face down, in REVERSE: `deck[0]`, the top of the deck, becomes the BOTTOM of the Life (`life[N-1]`), and
 * `deck[N-1]` its top (`life[0]`) — as if each card were taken from the deck and placed on the Life one at a time.
 * The Life value is the Leader's, read in the corpus (`PrintedCards`).
 *
 * **5.2.1.8** — « Le premier joueur lance la partie en commençant son tour » : turn 1, the first player active, in the
 * Refresh phase (6.1.1), from which the turn's procedures take over (`Turn/RefreshPhase`).
 *
 * It starts once both mulligans are answered — a first player, both hands drawn, both Life areas empty, nothing
 * pending.
 */
#[Draft]
final readonly class LifeAndFirstTurn implements Procedure
{
    public function __construct(private PrintedCards $cards)
    {
    }

    public function rule(): string
    {
        return '5.2.1.7';
    }

    public function next(GameState $state): ?GameState
    {
        $first = $state->firstPlayer;
        if (0 !== $state->turn || null === $first || null !== $state->pending) {
            return null;
        }
        foreach ($state->seats as $seat) {
            if (0 === $seat->zone(ZoneKind::Hand)->count() || 0 !== $seat->zone(ZoneKind::Life)->count()) {
                return null;
            }
        }
        foreach ([0, 1] as $index) {
            $state = $state->withSeat($this->life($state->seat($index)));
        }

        return $state->withTurn(1, $first, Phase::Refresh);
    }

    private function life(SeatState $seat): SeatState
    {
        $leader = $seat->zone(ZoneKind::Leader)->cards[0]
            ?? throw new \LogicException(sprintf('Seat %d has no Leader (5.2.1.3).', $seat->seat));
        $value = $this->cards->card($leader->cardNumber)->life
            ?? throw new \LogicException(sprintf('The Leader of seat %d prints no Life value (5.2.1.7).', $seat->seat));
        $deck = $seat->zone(ZoneKind::Deck)->cards;
        if ($value > count($deck)) {
            throw new \LogicException(sprintf('Seat %d cannot place %d Life cards (5.2.1.7).', $seat->seat, $value));
        }

        return $seat
            ->withZone(new CardZone(ZoneKind::Life, array_reverse(array_slice($deck, 0, $value))))
            ->withZone(new CardZone(ZoneKind::Deck, array_slice($deck, $value)));
    }
}
