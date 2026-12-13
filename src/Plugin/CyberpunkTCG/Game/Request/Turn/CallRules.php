<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request\Turn;

use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\Gestures;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\ActionVerdict;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * Call a Legend (11.14) — `call_legend` in the Main Phase (8.12, 11.14.2.1) or `react_call_legend` in the React Step
 * (8.12.2, 11.14.2.2, 9.8), the same conditions under the two rules: once per turn for the seat (11.14.2, 8.12.1 —
 * each seat counts its own, `SeatState::$calledThisTurn`), one friendly face-down Legend of its Legends area
 * (11.14.1.1), and 1 €$ paid in full (11.14.1, 11.1.2) — none in its turn under « you may Call a Legend for free »
 * (E8/2.23.4, [`Gestures`](../../Effect/Persistent/Gestures.php#les-gestes)).
 *
 * The Legend called may pay for its own call: a face-down Legend pays 1 €$ (5.7.2) and nothing in 11.14 excludes it —
 * a doubt of rule, named in the fiche.
 */
final readonly class CallRules implements ActionRules
{
    /** 11.14.1: « you pay 1 €$ to flip a face-down Legend face-up ». */
    public const int COST = 1;

    public function __construct(
        private Payment $payment,
        private ActionKind $kind,
        private ?Gestures $gestures = null,
    ) {
        if (ActionKind::CallLegend !== $kind && ActionKind::ReactCallLegend !== $kind) {
            throw new \InvalidArgumentException(sprintf('`%s` is not a call of a Legend.', $kind->value));
        }
    }

    public function kinds(): array
    {
        return [$this->kind];
    }

    public function candidates(GameState $state, int $seat): array
    {
        return array_map(
            fn (CardInstance $card): LegalAction => new LegalAction($this->kind, [$card->id]),
            Board::bodies($state->seat($seat), ZoneKind::Legends),
        );
    }

    public function refusal(GameState $state, int $seat, LegalAction $action): ?ActionVerdict
    {
        $arity = Board::arity($action, 1);
        if (null !== $arity) {
            return $arity;
        }
        $owner = $state->seat($seat);
        if (null !== $owner->calledThisTurn) {
            return ActionVerdict::refuse('11.14.2', sprintf(
                'A Legend is called once per turn: seat %d called %s this turn.',
                $seat,
                $owner->calledThisTurn,
            ));
        }
        $legend = Board::card($owner, ZoneKind::Legends, $action->designates[0]);
        if (null === $legend || null !== $legend->equippedTo || $legend->faceUp) {
            return ActionVerdict::refuse('11.14.1.1', sprintf(
                '%s is not a face-down Legend of the Legends area of seat %d.',
                $action->designates[0],
                $seat,
            ));
        }

        // E8/2.23.4: « Call a Legend for free »
        $cost = $this->gestures?->callCost($state, $seat, self::COST) ?? self::COST;

        return $this->payment->shortfall($owner, $cost, 'Call a Legend');
    }
}
