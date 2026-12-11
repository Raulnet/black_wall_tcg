<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Effect\Lasting;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectDuration;
use App\Plugin\CyberpunkTCG\Game\State\GameEnd;
use App\Plugin\CyberpunkTCG\Game\State\GameResult;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\PhaseStep;
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * Passing the turn and the End of Turn check (8.9, 8.1.1, 8.16 → 8.18) — cyberpunk E8/2.10, `cp-anim-kit.html` B10.
 *
 * <a id="la-fin-du-tour"></a>
 * **`pass_turn` (8.9) closes the Main Phase**: the phase becomes `end`, no step taken, nobody asked
 * ([`pass()`](#passer)). Then **the state alone names the next step** (`GameState::$phaseStep`), one per thing the
 * screen animates:
 *
 * | Last step | Next step | Rules |
 * |---|---|---|
 * | none | `end_of_turn_effects` — the effects of « this turn » end (E8/2.15) | 8.16.2 |
 * | `end_of_turn_effects` | `lose_lag` — every Unit of BOTH fields, « all Units » | 11.3.2 |
 * | `lose_lag` | `reset_turn_actions` — the card sold turned face down, then the sale and the call of both seats | 8.11.1, 11.14.2 |
 * | `reset_turn_actions` | `begin_overtime` when its conditions are met, else `begin_turn` | 8.17, 1.11 |
 * | `begin_overtime` | `begin_turn`, unless seven Gigs already won (1.11.2) | 8.18 |
 *
 * <a id="une-fois-par-tour"></a>
 * **The call is reset for both seats**: « *once per turn* » (8.12.1, 11.14.2) counts turns, not the turns of a seat,
 * and the defending player may have called during this turn as a reaction (11.14.2.2, 8.12.2); its next turn is
 * another turn. The sale is the turn player's only (8.11), so only its card is turned face down — **before**
 * `soldThisTurn` falls back to `null`, a face-up Eddie being exactly the card sold this turn (ADR 0667).
 */
final class EndOfTurnSteps
{
    /** 1.11, 1.11.2: seven Gig dice or more in the friendly Gig area. */
    private const int WINNING_GIGS = 7;

    /** 1.11.1: overtime begins after two consecutive turns begun with both fixer areas empty. */
    private const int OVERTIME_AFTER = 2;

    /**
     * <a id="passer"></a>
     * 8.9: the turn player passes — « *immediately begin the End of Turn check* » (8.1.1): the `end` phase, no step
     * taken yet, the Main Phase request closed.
     */
    public static function pass(GameState $state): Played
    {
        return new Played($state->withTurn($state->turn, $state->activeSeat, Phase::End)->withRequest(null));
    }

    /** The next step, the state standing in its End of Turn check (`TurnSteps`). */
    public function next(GameState $state): StepTaken
    {
        $seat = (int) $state->activeSeat;

        return match ($state->phaseStep) {
            null => self::endOfTurnEffects($state, $seat),
            PhaseStep::EndOfTurnEffects => self::loseLag($state, $seat),
            PhaseStep::LoseLag => self::resetTurnActions($state, $seat),
            PhaseStep::ResetTurnActions => self::overtimeBegins($state)
                ? self::beginOvertime($state, $seat)
                : self::beginTurn($state, $seat),
            PhaseStep::BeginOvertime => self::beginTurn($state, $seat),
            default => throw new \LogicException(sprintf(
                'The step `%s` is not one of the End of Turn check (8.16 → 8.18).',
                $state->phaseStep->value,
            )),
        };
    }

    /**
     * 8.16.2 (E8/2.15): the effects that last « *this turn* » end ([`Effect\Lasting`](../Effect/Lasting.php#les-durees))
     * — 8.16.1, the effects « *at the end of your turn* », are the fiche 2.18's. `expired` is served only when one did.
     */
    private static function endOfTurnEffects(GameState $state, int $seat): StepTaken
    {
        [$state, $ended] = Lasting::ended($state, EffectDuration::ThisTurn, $seat);

        return self::taken(TurnStep::EndOfTurnEffects, $seat, $state, [] === $ended ? [] : ['expired' => $ended]);
    }

    /** 11.3.2: « *At the end of each turn, all Units lose the "Lag" condition* » — the fields of both seats. */
    private static function loseLag(GameState $state, int $seat): StepTaken
    {
        foreach ($state->seats as $one) {
            $field = array_map(
                static fn (CardInstance $card): CardInstance => $card->lag ? $card->withLag(false) : $card,
                $one->cards(ZoneKind::Field),
            );
            $state = $state->withSeat($one->withCards(ZoneKind::Field, $field));
        }

        return self::taken(TurnStep::LoseLag, $seat, $state);
    }

    /**
     * ADR 0667: the card sold this turn turns face down, still ready or spent; then [the once-per-turn
     * actions](#une-fois-par-tour) fall back for both seats (8.11.1, 11.14.2).
     */
    private static function resetTurnActions(GameState $state, int $seat): StepTaken
    {
        $sold = $state->seat($seat)->soldThisTurn;
        foreach ($state->seats as $one) {
            $eddies = array_map(
                static fn (CardInstance $card): CardInstance => $card->id === $sold ? $card->withFaceUp(false) : $card,
                $one->cards(ZoneKind::Eddies),
            );
            $state = $state->withSeat($one->withCards(ZoneKind::Eddies, $eddies)->withTurnActions(null, null));
        }

        return self::taken(TurnStep::ResetTurnActions, $seat, $state);
    }

    /** 8.17, 1.11.1: overtime has not begun, and the last two turns began with both fixer areas empty. */
    private static function overtimeBegins(GameState $state): bool
    {
        return !$state->overtime && $state->emptyFixerTurns >= self::OVERTIME_AFTER;
    }

    /**
     * 8.17: overtime begins; 1.11.2: a player who already has seven Gigs or more wins at once (1.13). Two players
     * cannot both: a game has twelve Gig dice.
     */
    private static function beginOvertime(GameState $state, int $seat): StepTaken
    {
        $state = $state->withOvertime($state->emptyFixerTurns, true);
        $gigs = array_map(static fn (SeatState $one): int => count($one->dice(ZoneKind::Gig)), $state->seats);
        foreach ($gigs as $index => $count) {
            if ($count >= self::WINNING_GIGS) {
                $state = $state->withResult(new GameResult($index, GameEnd::Overtime));
            }
        }

        return self::taken(TurnStep::BeginOvertime, $seat, $state, ['gigs' => $gigs]);
    }

    /** 8.18: the Rival's turn begins, in its Start Phase, no step taken (`StartPhaseSteps`). */
    private static function beginTurn(GameState $state, int $seat): StepTaken
    {
        $rival = 1 - $seat;

        return new StepTaken(TurnStep::BeginTurn, $rival, $state->withTurn($state->turn + 1, $rival, Phase::Start));
    }

    /** @param array<string, mixed> $revealed */
    private static function taken(TurnStep $step, int $seat, GameState $state, array $revealed = []): StepTaken
    {
        return new StepTaken($step, $seat, $state->withPhaseStep($step->leaves()), $revealed);
    }
}
