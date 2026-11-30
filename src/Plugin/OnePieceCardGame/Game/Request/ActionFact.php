<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Request;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Resolve\ChosenValues;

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
 * same stance as an applier no rule writes. A gesture of the payment buffer (`engage_don`, `disengage_don`,
 * `return_don`, `pay_cost`, `decline_play`, `decline_cost`) will never have a line: it is not a fact (ADR 0224,
 * `Play/PaymentGestures`). `activate_effect` names its effect by the action's value (`=1` → `t1`, fiche 3.4). The three
 * answers of `counter` are one `counter` fact (fiche 3.5): a Character and its receiver, an Event (its fact built when
 * the buffer opens, `Cost/CostGestures`), or nothing. A replacement of a K.O. (8.1.3.4, `Resolve/ReplacementAnswer`) is
 * a `respond_to_effect`: applied, it names the replacement's effect (`=0` → `t0`) and designates its card then the
 * DON!! it returns; declined, `decline`. `resolve_first` names the effect chosen by its index in its card's artefact
 * (`=1` → `e1`, `Resolve/EffectOrder`). `place_in_order` carries, when each card goes to the top or the bottom of a
 * deck (ADR 0277), how many go to the top (`=2` → `top2`, `Arrangement::option()`).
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
            ActionKind::ResetIdleTurns => [FactKind::ResetIdleTurns, null],
            ActionKind::GiveDon => [FactKind::GiveDon, null],
            ActionKind::PlayCard => [FactKind::PlayCard, null],
            ActionKind::ActivateEffect => [FactKind::ActivateEffect, sprintf('t%d', $action->value)],
            ActionKind::DiscardCharacter => [FactKind::DiscardCharacter, null],
            ActionKind::DeclareAttack => [FactKind::DeclareAttack, null],
            ActionKind::AttackTarget => [FactKind::ChooseAttackTarget, null],
            ActionKind::Block, ActionKind::NoBlock => [FactKind::Block, null],
            ActionKind::CounterCharacter, ActionKind::CounterEvent, ActionKind::NoCounter => [FactKind::Counter, null],
            ActionKind::RevealTrigger => [FactKind::RespondToTrigger, 'activate'],
            ActionKind::AddToHand => [FactKind::RespondToTrigger, 'decline'],
            ActionKind::ChooseTarget, ActionKind::ChooseNothing => [FactKind::RespondToEffect, null],
            ActionKind::PlaceInOrder => [FactKind::RespondToEffect, Arrangement::option($action->value)],
            ActionKind::ApplyEffect => [FactKind::RespondToEffect, 'apply'],
            ActionKind::ChooseOption => [FactKind::RespondToEffect, sprintf('o%d', $action->value)],
            ActionKind::ChooseValue => [FactKind::RespondToEffect, ChosenValues::option((int) $action->value)],
            ActionKind::DeclineEffect, ActionKind::DeclineReplacement => [FactKind::RespondToEffect, 'decline'],
            ActionKind::ApplyReplacement => [FactKind::RespondToEffect, sprintf('t%d', $action->value)],
            ActionKind::ResolveFirst => [FactKind::OrderEffects, sprintf('e%d', $action->value)],
            default => throw new \LogicException(sprintf(
                'No fact is built from a `%s` answer yet (%s): its rule fiche writes it.',
                $action->kind->value,
                $action->kind->rule(),
            )),
        };

        $count = FactKind::GiveDon === $kind ? $action->value : null; // 6.5.5: the n of « give n DON!! », E5-4

        return new Fact($seat, $kind, $action->designates, $option, $count, answers: $action->id);
    }
}
