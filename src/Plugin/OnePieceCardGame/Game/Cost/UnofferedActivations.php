<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Cost;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 6.5.4.1 — the `[Activation : Principale]` effects a seat's cards on the field print and that the Main phase does NOT
 * offer because the engine could not execute them in full (`ActivatedEffects::gap()`): offering one would record a
 * fact that changes nothing. They are never opened, so never written as skipped; this reading makes that absence
 * VISIBLE — the stance of `Play/UnknownCosts` and `Battle/UnknownPowers`, read beside the offer, nothing added to the
 * state — for the report of what a game did not execute (fiche 4.2).
 *
 * Only the engine's gaps are named: an activation a condition (8.3.2) or an unpayable cost (8.3.1.3) keeps out is the
 * rule's answer, not a gap.
 */
#[Draft]
final readonly class UnofferedActivations
{
    public function __construct(
        private CompiledTexts $texts,
        private ActivatedEffects $effects,
    ) {
    }

    /**
     * The effects left out, keyed `{card} {effect}` (`s0-c12 t1`), in zone order then text order.
     *
     * @return array<string, array{number: string, cause: string, missing: string, node: string|null}>
     */
    public function inPlay(GameState $state, int $seat): array
    {
        $unoffered = [];
        foreach ([ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage] as $zone) {
            foreach ($state->seat($seat)->zone($zone)->cards as $card) {
                foreach ($this->texts->effects($card->cardNumber) as $effect) {
                    $gap = ActivatedEffects::prints($effect) ? $this->effects->gap($state, $seat, $effect) : null;
                    if (null !== $gap) {
                        $unoffered[$card->id . ' ' . $effect->id()] = ['number' => $card->cardNumber,
                            'cause' => $gap->cause, 'missing' => $gap->missing, 'node' => $gap->node];
                    }
                }
            }
        }

        return $unoffered;
    }
}
