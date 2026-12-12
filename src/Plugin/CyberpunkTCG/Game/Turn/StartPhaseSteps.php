<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Effect\Lasting;
use App\Plugin\CyberpunkTCG\Game\Effect\Restriction\Restrictions;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectDuration;
use App\Plugin\CyberpunkTCG\Game\State\GameEnd;
use App\Plugin\CyberpunkTCG\Game\State\GameResult;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\PhaseStep;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * The imposed steps of the Start Phase (8.6), in the order 8.6 takes them — cyberpunk E8/2.6. No chance: the « roll
 * in » is the turn player's answer (`RollIn`), the one draw of the phase.
 *
 * <a id="le-pas-suivant"></a>
 * **The state alone names the next step**: `GameState::$phaseStep`, the last step taken — none → `check_seven_gigs`,
 * then `start_of_turn_effects`, `ready`, `draw`; after `draw`, nobody asked (the « roll in » answered, or an empty
 * fixer area) → `open_main_phase`. The caller (`TurnSteps`) takes none while a request is open or the game has ended.
 *
 * <a id="le-tour-1"></a>
 * **Turn 1 is a whole Start Phase** (ADR 0691): the first player checks, readies, draws one and rolls a Gig in. Its
 * one exception is 7.7.4: « *These two Legends don't ready on the starting turn* » — on turn 1 the Legends area is not
 * readied, and its spent cards are exactly those two (`document/engine/state.md#legendes-7-7-4`).
 */
final readonly class StartPhaseSteps
{
    /** 1.10: seven Gig dice or more at the start of the turn. */
    private const int WINNING_GIGS = 7;

    public function __construct(private ?Triggering $triggering = null, private ?Restrictions $restrictions = null)
    {
    }

    /** The next step, the state standing in its Start Phase with nobody asked (`TurnSteps`). */
    public function next(GameState $state): StepTaken
    {
        $seat = (int) $state->activeSeat;

        return match ($state->phaseStep) {
            null => $this->checkSevenGigs($state, $seat),
            PhaseStep::CheckSevenGigs => $this->startOfTurnEffects($state, $seat),
            PhaseStep::StartOfTurnEffects => $this->ready($state, $seat),
            PhaseStep::Ready => $this->draw($state, $seat),
            PhaseStep::Draw => new StepTaken(
                TurnStep::OpenMainPhase,
                $seat,
                $state->withTurn($state->turn, $seat, Phase::Main)
                    ->withRequest(new PendingRequest($seat, RequestKind::MainPhase)),
            ),
            default => throw new \LogicException(sprintf(
                'The step `%s` is not one of the Start Phase (8.6).',
                $state->phaseStep->value,
            )),
        };
    }

    /**
     * 1.11.1: the turn begins — both fixer areas empty, one more such turn in a row, else none; 8.6.1, 1.10.1: seven
     * Gigs or more in the turn player's Gig area win, before anything else of the phase.
     */
    private function checkSevenGigs(GameState $state, int $seat): StepTaken
    {
        $empty = [] === $state->seat(0)->dice(ZoneKind::Fixer) && [] === $state->seat(1)->dice(ZoneKind::Fixer);
        $state = $state->withOvertime($empty ? $state->emptyFixerTurns + 1 : 0, $state->overtime);
        $gigs = count($state->seat($seat)->dice(ZoneKind::Gig));
        if ($gigs >= self::WINNING_GIGS) {
            $state = $state->withResult(new GameResult($seat, GameEnd::SevenGigs));
        }

        return $this->taken(TurnStep::CheckSevenGigs, $seat, $state, ['gigs' => $gigs]);
    }

    /**
     * 8.6.2.1 (E8/2.15): the effects that last « *until your next turn* » end, those of the turn player begun before
     * this turn ([`Effect\Lasting`](../Effect/Lasting.php#les-durees)), `expired` served only when one did; then
     * 8.6.2.2 (E8/2.18): the lines « At the start of your turn » of the turn player's pieces in play become pending
     * ([`Triggering::moment()`](Triggering.php#les-evenements)), resolved before `ready` (10.11.1).
     */
    private function startOfTurnEffects(GameState $state, int $seat): StepTaken
    {
        [$state, $ended] = Lasting::ended($state, EffectDuration::UntilYourNextTurn, $seat);
        $reached = $this->triggering?->moment($state, 'start_of_your_turn', $seat);
        $state = $reached->state ?? $state;

        return new StepTaken(
            TurnStep::StartOfTurnEffects,
            $seat,
            $state->withPhaseStep(PhaseStep::StartOfTurnEffects),
            [] === $ended ? [] : ['expired' => $ended],
            [],
            $reached->skipped ?? [],
        );
    }

    /**
     * 8.6.3: every spent card of the Legends area, the field and the Eddies area readied — [but on turn
     * 1](#le-tour-1) — and but a card an effect says « can't ready » (E8/2.23.2, 2.6: Pacifica Netrunner, Memory
     * Relapse, [`Restrictions`](../Effect/Restriction/Restrictions.php#le-lecteur)), which stays spent; `revealed.kept`
     * names it.
     */
    private function ready(GameState $state, int $seat): StepTaken
    {
        $current = $state->seat($seat);
        $kept = [];
        foreach ([ZoneKind::Legends, ZoneKind::Field, ZoneKind::Eddies] as $zone) {
            if (ZoneKind::Legends === $zone && 1 === $state->turn) {
                continue;
            }
            $current = $current->withCards($zone, array_map(
                function (CardInstance $card) use ($state, $seat, &$kept): CardInstance {
                    if (Readiness::Spent !== $card->readiness) {
                        return $card;
                    }
                    if (null !== $this->restrictions?->forbids($state, 'ready', $card->id, $seat)) {
                        $kept[] = $card->id;

                        return $card;
                    }

                    return $card->withReadiness(Readiness::Ready);
                },
                $current->cards($zone),
            ));
        }

        return $this->taken(TurnStep::Ready, $seat, $state->withSeat($current), [] === $kept ? [] : ['kept' => $kept]);
    }

    /**
     * 8.6.4: the top card of the deck to the hand; 8.6.4.1, 1.14: from an empty deck, the turn player loses at once
     * (1.17) and nothing more is asked. 8.6.5.1: a Gig left in the fixer area, the turn player is asked to roll one in.
     */
    private function draw(GameState $state, int $seat): StepTaken
    {
        $current = $state->seat($seat);
        $deck = $current->cards(ZoneKind::Deck);
        if ([] === $deck) {
            $lost = $state->withResult(new GameResult(1 - $seat, GameEnd::EmptyDeck));

            return $this->taken(TurnStep::Draw, $seat, $lost);
        }
        $current = $current
            ->withCards(ZoneKind::Deck, array_slice($deck, 1))
            ->withCards(ZoneKind::Hand, [...$current->cards(ZoneKind::Hand), $deck[0]]);
        $state = $state->withSeat($current);
        if ([] !== $current->dice(ZoneKind::Fixer)) {
            $state = $state->withRequest(new PendingRequest($seat, RequestKind::RollIn));
        }

        return $this->taken(TurnStep::Draw, $seat, $state);
    }

    /** @param array<string, mixed> $revealed */
    private function taken(TurnStep $step, int $seat, GameState $state, array $revealed = []): StepTaken
    {
        return new StepTaken($step, $seat, $state->withPhaseStep($step->leaves()), $revealed);
    }
}
