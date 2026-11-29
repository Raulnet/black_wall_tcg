<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Turn;

use App\Plugin\OnePieceCardGame\Game\Battle\Battled;
use App\Plugin\OnePieceCardGame\Game\Cost\OncePerTurn;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\End\IdleTurns;
use App\Plugin\OnePieceCardGame\Game\Procedure\Procedure;
use App\Plugin\OnePieceCardGame\Game\State\EndCause;
use App\Plugin\OnePieceCardGame\Game\State\GameOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Phase;

/**
 * 6.6 — the End phase, in the order of 6.6.1, then the next turn.
 *
 * 1. **6.6.1.1** the « Fin de votre tour » effects activate (`TurnEffects::endOfYourTurn()`): the `[End of Your
 *    Turn]` effects of the active seat and the instructions deferred to « the end of this turn » join the queue, and
 *    the phase waits until they are resolved;
 * 2. **6.6.1.2** the active seat's effects « pour tout le tour » / « jusqu'à la fin du tour » end, then **6.6.1.3** the
 *    other seat's — two calls, in that order (`TurnEffects::thisTurnEffectsEnd()`, `EffectDuration::ThisTurn`);
 * 3. **6.6.1.4** « le tour se termine, l'adversaire devient le joueur au tour actif et le jeu progresse à la phase de
 *    Recharge du tour suivant » — the turn number plus one, the other seat active, the Refresh phase; the
 *    `[Une fois par tour]` effects activated this turn are forgotten (10.2.13.1, `Cost/OncePerTurn`), and the cards
 *    that battled a Character this turn (`Battle/Battled`, ADR 0306).
 *
 * **The sixth turn passed in a row ends the game here** (ADR 0462, `End/IdleTurns#quand`): once the « Fin de votre
 * tour » effects are resolved, before anything else of 6.6.1.2 → 6.6.1.4, a draw by `idle_turns`, the turn not moved
 * — a rule of the platform, read where a turn ends.
 *
 * « Quand il n'y a aucun effet "Fin de votre tour" pour lesquels les conditions n'ont pas encore été remplies »
 * (6.6.1.4): once the queue is empty the phase comes back to 6.6.1.1, which opens only what has not opened yet this
 * turn (6.6.1.1.1, `EndOfYourTurn#une-seule-fois`); with nothing new, the turn ends.
 */
#[Draft]
final readonly class EndPhase implements Procedure
{
    public function __construct(private TurnEffects $effects)
    {
    }

    public function rule(): string
    {
        return '6.6';
    }

    public function next(GameState $state): ?GameState
    {
        $active = $state->activeSeat;
        if (Phase::End !== $state->phase || null === $active || null !== $state->pending
            || !$state->resolution->isIdle()) {
            return null; // 6.6.1.4: an effect of 6.6.1.1 still resolving, the turn does not end
        }
        $deferred = $this->effects->endOfYourTurn($state);
        if (!$deferred->resolution->isIdle()) {
            return $deferred; // 6.6.1.1: resolved first (8.6), then this phase goes on
        }
        $state = $deferred;
        if (IdleTurns::endsTheGame($state)) {
            return $state->withOutcome(GameOutcome::draw(EndCause::IdleTurns)); // ADR 0462
        }
        $state = $this->effects->thisTurnEffectsEnd($state, $active);
        $state = $this->effects->thisTurnEffectsEnd($state, 1 - $active);

        $state = Battled::turnEnds(OncePerTurn::turnEnds($state));

        return $state->withTurn($state->turn + 1, 1 - $active, Phase::Refresh);
    }
}
