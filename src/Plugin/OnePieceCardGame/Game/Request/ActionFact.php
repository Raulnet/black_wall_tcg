<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Request;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;

/**
 * How a legal action CHOSEN becomes the fact that records it — one place, the vocabulary of the answers to that of the
 * facts.
 *
 * <a id="de-l-action-au-fait"></a>
 * The fact carries the seat that answered, the kind and the closed option the answer means, the identities the action
 * designates (in its order), and `answers`: the action's identifier (`LegalAction::$id`), so that a replay can judge
 * again that the answer was in the offer of the state it was recorded on (`Referee::replay()`).
 *
 * A rule fiche that offers a new answer adds its line here; an answer no line translates yet THROWS, naming it — the
 * same stance as an applier no rule writes. A gesture of the payment buffer (`engage_don`, `return_don`) will never
 * have a line: it is not a fact (ADR 0224).
 */
#[Draft]
final class ActionFact
{
    public static function of(int $seat, LegalAction $action): Fact
    {
        [$kind, $option] = match ($action->kind) {
            ActionKind::PlayFirst => [FactKind::ChooseTurnOrder, 'first'],
            ActionKind::PlaySecond => [FactKind::ChooseTurnOrder, 'second'],
            ActionKind::KeepHand => [FactKind::Mulligan, 'keep'],
            ActionKind::RedrawHand => [FactKind::Mulligan, 'redraw'],
            ActionKind::EndMainPhase => [FactKind::EndMainPhase, null],
            default => throw new \LogicException(sprintf(
                'No fact is built from a `%s` answer yet (%s): its rule fiche writes it.',
                $action->kind->value,
                $action->kind->rule(),
            )),
        };

        return new Fact($seat, $kind, $action->designates, $option, answers: $action->id);
    }
}
