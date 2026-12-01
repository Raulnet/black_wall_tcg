<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Policy;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\End\IdleTurns;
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
 *
 * <a id="remettre-a-zero"></a>
 * **A CPU resets the count of the turns passed when its seat is at the limit and the opposing seat is a CPU, and never
 * otherwise** (ADR 0469, point 3; ADR 0481, points 1 and 2; ADR 0065: a DECISION, apart from the rule
 * `End/IdleTurnsResetSource`). The offer a policy is handed never holds `reset_idle_turns`: a policy that draws a kind
 * at even chances (`random_legal:kind`, `not_for_nothing:kind`) would otherwise take it at random as soon as one turn
 * is passed, and every game where a turn passed would play otherwise. At the limit — the count, read in the state by
 * the caller (`End/IdleTurns::passed()`), is `LIMIT − 1`, five: the turn in progress is the last before the draw, the
 * seat's own share is `SEAT_LIMIT − 1` and the other seat's already `SEAT_LIMIT` — the caller takes it at once
 * (`atTheLimit()`), with no draw: the policy's chance is unchanged, and the turn then plays as it would have.
 *
 * <a id="face-a-un-humain"></a>
 * **Facing a human seat, a CPU never takes it** (ADR 0481, point 2): a human who wants the draw gets it by passing
 * their turns. Who holds the opposing seat is not of the game: the caller says it (`$againstCpu`) — the Draft, where
 * both seats are CPUs (`Run/DraftGame`), and the session, which reads the seats (`Service/GameSetup`, ADR 0065).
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

        $answers = array_values(array_filter(
            $answers,
            static fn (LegalAction $action): bool => ActionKind::ResetIdleTurns !== $action->kind,
        ));

        return [] === $answers && [] === $offer->arrangements ? null : $offer->withActions($answers);
    }

    /**
     * <a id="declaree"></a>
     * The offer as a CPU seat whose answers are DECLARED sees it (one-piece E5/5.4, ADR 0495, point 5): without the
     * gestures of the buffer, as `of()`, but with the reset of the turns passed — a declared answer like any other,
     * never taken at once by the caller; null when nothing is left.
     */
    public static function declared(Offer $offer): ?Offer
    {
        $answers = array_values(array_filter(
            $offer->actions,
            static fn (LegalAction $action): bool => !in_array($action->kind, self::GESTURES, true),
        ));

        return [] === $answers && [] === $offer->arrangements ? null : $offer->withActions($answers);
    }

    /**
     * [Above](#remettre-a-zero) — the identifier of the reset a CPU takes at once, null when it does not: the offer
     * holds no reset, the count `$passed` (`IdleTurns::passed()` of the state the offer is of) is below
     * `IdleTurns::LIMIT − 1`, or the opposing seat is not a CPU ([below](#face-a-un-humain)).
     */
    public static function atTheLimit(Offer $offer, int $passed, bool $againstCpu): ?string
    {
        if (!$againstCpu || $passed < IdleTurns::LIMIT - 1) {
            return null;
        }
        foreach ($offer->actions as $action) {
            if (ActionKind::ResetIdleTurns === $action->kind) {
                return $action->id;
            }
        }

        return null;
    }
}
