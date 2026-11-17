<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\EffectResolution;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\PendingKnockOut;
use App\Plugin\OnePieceCardGame\Game\State\StateResolution;

/**
 * 8.1.3.4 — the answer to a K.O. that waits for its replacement, a `respond_to_effect` fact (`EffectAnswerApplier`
 * hands it here while `EffectResolution::$knockOut` is set):
 * - **applied** (option `t{n}`, the replacement's effect; cards: its card, then the DON!! it returns): the replacement
 *   is written executed (window `replacement`), its action is done (`KoReplacements::applied()`), and the K.O. does NOT
 *   happen — no window opens, the Character stays where it is, in its state (8.1.3.4.3: nothing else replaces it);
 * - **declined** (option `decline`, 8.1.3.4.1): each replacement the seat could apply is written not activated, with
 *   that rule, and the K.O. is tried again (`KnockOut::attempt()`): the other seat is asked if it has one (8.1.3.4.2),
 *   else the K.O. happens.
 * Then the Characters the same instruction K.O.s after this one (`PendingKnockOut::$then`).
 *
 * An answer that is not one of the choices of the seat asked is refused (`\DomainException`, with the rule).
 */
#[Draft]
final readonly class ReplacementAnswer
{
    public function __construct(private KoReplacements $replacements, private KnockOut $knockOut)
    {
    }

    public function answered(GameState $state, Fact $fact, PendingKnockOut $ko): GameState
    {
        $choices = $this->replacements->choices($state, $ko, $fact->seat);
        $cleared = StateResolution::replaced($state->withPending(null), self::without($state->resolution));
        if (EffectAnswerApplier::DECLINE === $fact->option && [] === $fact->cards) {
            $resolution = $cleared->resolution;
            $noted = [];
            foreach ($choices as [$queued]) {
                if (!in_array($queued->effect . $queued->card, $noted, true)) {
                    $resolution = $resolution->noting(EffectOutcome::notActivated($queued, '8.1.3.4.1'));
                    $noted[] = $queued->effect . $queued->card;
                }
            }

            $declined = StateResolution::replaced($cleared, $resolution);

            return $this->knockOut->attempt($declined, $ko->declinedBy($fact->seat));
        }
        foreach ($choices as [$queued, $effect, $designates]) {
            if ($fact->option === $queued->effect && $fact->cards === $designates) {
                $executed = $cleared->resolution->noting(EffectOutcome::executed($queued));
                $noted = StateResolution::replaced($cleared, $executed);
                $replaced = $this->replacements->applied($noted, $queued, $effect, $designates, $this->knockOut);

                return null === $replaced->resolution->knockOut ? $this->knockOut->after($replaced, $ko) : $replaced;
            }
        }

        throw new \DomainException(sprintf(
            'Seat %d cannot replace the K.O. of %s that way (8.1.3.4, 8.1.3.4.5).',
            $fact->seat,
            $ko->card,
        ));
    }

    private static function without(EffectResolution $resolution): EffectResolution
    {
        return new EffectResolution(
            $resolution->queue,
            $resolution->current,
            $resolution->outcomes,
            $resolution->outside,
            $resolution->activated,
        );
    }
}
