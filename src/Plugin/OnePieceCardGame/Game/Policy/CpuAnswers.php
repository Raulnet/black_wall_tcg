<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Policy;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Request\ActionKind;
use App\Plugin\OnePieceCardGame\Game\Request\LegalAction;
use App\Plugin\OnePieceCardGame\Game\Request\Offer;

/**
 * A rule of the CONTRACT of every CPU seat policy, not a preference of one of them (ADR 0224): « un siège CPU ne
 * décide jamais un geste de DON!! : il décide un jeu, avec son paiement ».
 *
 * <a id="pendant-un-paiement"></a>
 * **During a `pay` request, a CPU answers `pay_cost` — which completes the engagement by itself — or declines; it
 * never draws an `engage_don`.** The offer a CPU policy is handed is therefore the engine's offer WITHOUT the gestures
 * of the payment buffer (engage, take back, return a DON!!); the engine's offer itself is unchanged, and a HUMAN seat,
 * served by the screen (E6), makes the gestures one by one. The fact recorded is the same either way (fiche 2.3).
 *
 * An offer left with no answer once the gestures are removed is a defect the caller says (`null`). A `DON!! −X` has its
 * one-answer path: one `pay_cost` per distribution of the DON!! returned over their origins (fiche 3.4,
 * `Cost/ReturnChoices`), among which the policy chooses as it chooses anything.
 */
#[Draft]
final class CpuAnswers
{
    /** The answers of the buffer that are gestures — they move a DON!! in the buffer and record nothing. */
    public const array GESTURES = [ActionKind::EngageDon, ActionKind::DisengageDon, ActionKind::ReturnDon];

    /** The offer as a CPU seat sees it; null when nothing is left for a CPU to answer. */
    public static function of(Offer $offer): ?Offer
    {
        $answers = array_values(array_filter(
            $offer->actions,
            static fn (LegalAction $action): bool => !in_array($action->kind, self::GESTURES, true),
        ));

        return [] === $answers && [] === $offer->arrangements ? null : $offer->withActions($answers);
    }
}
