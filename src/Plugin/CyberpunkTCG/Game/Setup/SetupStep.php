<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Setup;

use App\Plugin\CyberpunkTCG\Game\Engine\ImposedStep;

/**
 * The imposed steps of the pre-game setup (7.4) — what the engine does with nobody asked, each named after what it
 * does and citing the rules it applies.
 *
 * <a id="le-grain"></a>
 * **One step is what the screen animates in one stroke** (`cp-board-actions-animations.md`, § 1 « Mise en place »),
 * bounded by ONE constraint: the state a step leaves must say, by itself, which step comes next — the fiche 4.2
 * writes a snapshot per step and resumes from the last one, and the state carries neither the seat drawn by 7.5.1 nor
 * a mulligan marker (fiche 1.2). A shuffle changes nothing the state can tell apart from its absence, so the shuffles
 * of 7.6 and 7.7.1 share their step with the opening hands of 7.9.1, which it can. The spending of 7.7.4 comes after
 * the last mulligan, just before the first turn (ADR 0674), in a step of its own — its Legends say whether it is done:
 *
 * - `roll_for_chooser` (7.5.1, ADR 0670) — ONE throw: a d20 for seat 0, then one for seat 1; the higher is asked who
 *   goes first (7.5.2), a tie leaves the state unasked and the next step throws again. Design line 1.2.
 * - `shuffle_and_draw` (7.6, 7.7.1, 7.9.1) — each main deck shuffled, seat 0 then seat 1, then each seat's three
 *   Legends, seat 0 then seat 1; then six cards from the top of each deck, seat 0 then seat 1, and the player going
 *   first is asked about their mulligan (7.9.2). Design lines 1.4, 1.6, 1.7, 1.8, 1.11 (the cut of 1.5 and 1.7 is not
 *   offered, ADR 0671; placing 1.6, 1.8 and 1.10 is the origin, ADR 0669).
 * - `mulligan_redraw` (7.9.3.2, 7.9.3.3) — the deck of the seat whose hand went back shuffled, six cards drawn; the
 *   second player is asked next if this was the first player's. Design line 1.12 (the hand returned by the answer).
 * - `spend_legends` (7.7.4, ADR 0674) — both players kept a hand: the player going first spends their two left-most
 *   Legends. Design line 1.9, which the kit plays before the opening hands: the ADR prevails.
 * - `begin_first_turn` (8.2.1) — the first player's first turn begins, BEFORE any action of its Start Phase (8.6),
 *   whose steps follow (`Turn\TurnStep`, E8/2.6).
 *   Design line 1.14.
 */
enum SetupStep: string implements ImposedStep
{
    case RollForChooser = 'roll_for_chooser';
    case ShuffleAndDraw = 'shuffle_and_draw';
    case MulliganRedraw = 'mulligan_redraw';
    case SpendLegends = 'spend_legends';
    case BeginFirstTurn = 'begin_first_turn';

    /**
     * The rules this step applies, in the order it applies them — numbered rules only: `7.6` is a numbered subtitle
     * of the rulebook, and its shuffle is the rule `7.6.1`.
     *
     * @return non-empty-list<string>
     */
    public function rules(): array
    {
        return match ($this) {
            self::RollForChooser => ['7.5.1'],
            self::ShuffleAndDraw => ['7.6.1', '7.7.1', '7.9.1'],
            self::MulliganRedraw => ['7.9.3.2', '7.9.3.3'],
            self::SpendLegends => ['7.7.4'],
            self::BeginFirstTurn => ['8.2.1'],
        };
    }
}
