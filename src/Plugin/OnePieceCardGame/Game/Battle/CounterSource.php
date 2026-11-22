<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\LegalActionSource;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;

/**
 * 7.1.3.1 — the answers of the `counter` request, posed to the attacked seat (`Battle/CounterStep`):
 *
 * - **« Contrer avec ce Personnage »** (`counter_character:{card},{receiver}`, 7.1.3.1.1) — one per Character of the
 *   hand with a Counter AND per card that may receive it (`CounterValues`: the Leader, then each Character). The
 *   receiver is the player's choice, so it is in the answer: an action that left it to the engine would choose for
 *   him (ADR 0065). At worst — seven such cards in hand, a Leader and five Characters — 42 actions;
 * - **« Contrer avec cet Événement »** (`counter_event:{card}`, 7.1.3.1.2) — one per Event with `[Contre]` the seat
 *   may activate (`CounterEvents`); chosen, it opens the payment buffer (`Cost/CostGestures`), never a fact by itself;
 * - **« Ne pas contrer »** (`no_counter`) — the step ends, the refusal named by what it refuses.
 */
#[Draft]
final readonly class CounterSource implements LegalActionSource
{
    public function __construct(private CounterValues $values, private CounterEvents $events)
    {
    }

    public function answers(): RequestKind
    {
        return RequestKind::Counter;
    }

    public function actions(LiveGame $game): array
    {
        $state = $game->state;
        $seat = $state->pending?->seat;
        if (null === $seat) {
            return [];
        }
        $actions = [];
        $receivers = CounterValues::receivers($state, $seat);
        foreach ($this->values->inHand($state, $seat) as $card) {
            foreach ($receivers as $receiver) {
                $actions[] = new LegalAction(ActionKind::CounterCharacter, [$card, $receiver]);
            }
        }
        $hand = $state->seat($seat)->cardsById();
        foreach ($this->events->offered($state, $seat) as $card) { // ADR 0309: a false head « si » said idle
            $idle = $this->events->idle($state, $seat, $hand[$card]);
            $actions[] = new LegalAction(ActionKind::CounterEvent, [$card], null, $idle);
        }

        return [...$actions, new LegalAction(ActionKind::NoCounter)];
    }
}
