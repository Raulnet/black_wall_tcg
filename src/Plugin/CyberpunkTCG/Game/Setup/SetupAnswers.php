<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Setup;

use App\Plugin\CyberpunkTCG\Game\Fact\Fact;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * What an accepted answer of the setup does to the state, and nothing more: no chance, no imposed step — those follow
 * (`SetupSteps`). The fact is legal: `Engine\Referee` judged it against the offer of this state.
 *
 * - `go_first` / `go_second` (7.5.2) — the first player is set; nobody is asked until the opening hands are drawn.
 * - `keep_hand` (7.9.2) — the first player's keep asks the second player; the second player's ends the questions.
 * - `use_mulligan` (7.9.3.1, 7.9.3.2) — the whole opening hand goes back on TOP of the deck, in its order, and nobody
 *   is asked: the shuffle and the six new cards are the next imposed step (`mulligan_redraw`). That hand back in the
 *   deck is what tells that step whose mulligan it is — the state keeps no marker (fiche 1.2).
 */
final class SetupAnswers
{
    public static function consequence(GameState $state, Fact $fact): GameState
    {
        $seat = $fact->seat;

        return match ($fact->action->kind) {
            ActionKind::GoFirst => $state->withFirstPlayer($seat)->withRequest(null),
            ActionKind::GoSecond => $state->withFirstPlayer(1 - $seat)->withRequest(null),
            ActionKind::KeepHand => $state->withRequest(
                $seat === $state->firstPlayer ? new PendingRequest(1 - $seat, RequestKind::Mulligan) : null,
            ),
            ActionKind::UseMulligan => self::handBack($state, $seat)->withRequest(null),
            default => throw new \LogicException(sprintf(
                '`%s` answers no request of the setup.',
                $fact->action->kind->value,
            )),
        };
    }

    private static function handBack(GameState $state, int $seat): GameState
    {
        $current = $state->seat($seat);
        $deck = [...$current->cards(ZoneKind::Hand), ...$current->cards(ZoneKind::Deck)];

        return $state->withSeat($current->withCards(ZoneKind::Hand, [])->withCards(ZoneKind::Deck, $deck));
    }
}
