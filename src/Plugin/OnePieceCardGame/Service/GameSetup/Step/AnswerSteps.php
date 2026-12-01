<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Request\Arrangement;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\Battle;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\StateEffects;

/**
 * The rank of an ANSWER to an effect that asks (one-piece E5/4.23) — the facts `respond_to_effect` and `order_effects`.
 *
 * <a id="en-entier"></a>
 * **The answer writes its choice INTO the resolution** (`Resolve/EffectAnswerApplier`, `Resolve/OrderApplier`): the
 * instruction applies at the next imposed rank, which stays the admission of the fiches 4.20 to 4.22. A rank of an
 * answer is therefore said in full when the state after equals the state before but for `resolution` and `pending` —
 * and `policyPicks`, the counter a CPU's answer moves, which is no fact of the game (ADR 0372), `lastGestureTurn`, which
 * an answer in its seat's own turn marks (ADR 0469, `Game/End/IdleTurns#geste-qui-compte`), and what an effect
 * poses ([`EffectValues`](EffectValues.php), E5/4.21: effects in progress added, cards of the field turned) —,
 * no K.O. waits for its replacement before or after, no damage waits for one (one-piece E5/4.27), no card is revealed
 * and `outside` is unchanged.
 *
 * <a id="cout"></a>
 * **A « You may … : » cost answered « Yes »** (`apply` to the `choice` of a cost awaiting, 8.3.1.4, one-piece
 * E5/4.24) changes the state by its cost: it is said in full by the cost's moves
 * ([`CostSteps`](CostSteps.php#ordre)) when the effect is noted executed in the rank and nothing else of the
 * resolution waits (`costPaid()`) — the cost's moves FIRST, then its `effect` move (ADR 0484, point 5, one-piece
 * E5/4.24.1: the order an activation reads over two ranks, [`StepMoves`](StepMoves.php#reponses)).
 *
 * <a id="les-mouvements"></a>
 * **Its moves**: `choose {seat, cards}` (each card `{card}`, or its place and `hidden: true`) when the answer
 * designates cards (« Choisir cette cible », « Placer dans cet ordre », 8.4.4, 3.1.7), `top` the number going to the top of a deck when each card goes to a side (ADR 0277); none
 * for « Ne rien choisir », a declined effect or cost, an option, a number announced, an order — then what an effect
 * posed (`rest`, `ready`, `power`, `cost`, `mark`, E5/4.21) — then the `effect` moves
 * of the rank ([`EffectSteps`](EffectSteps.php)): a cost declined keeps its `not_activated`. **An order chosen**
 * (`order_effects`, 8.6.1.1) puts its effect at the head of the queue, where nothing is served (E5/4.19): its `effect`
 * is served at the imposed rank that takes it, so the effects of the group are served one by one in the order chosen.
 */
final class AnswerSteps
{
    private const array ANSWERS = [FactKind::RespondToEffect, FactKind::OrderEffects];
    private const array ASKED = [RequestKind::Target, RequestKind::Choice, RequestKind::Order];

    /** @return list<StepMove>|null [above](#les-mouvements), null for another fact or a rank not said in full */
    public static function fact(GameState $before, GameState $after, StepFact $fact): ?array
    {
        if (!in_array($fact->kind, array_map(static fn (FactKind $kind): string => $kind->value, self::ANSWERS), true)
            || !in_array($before->pending?->kind, self::ASKED, true)) {
            return null;
        }
        if (!self::alone($before, $after)) {
            return self::paid($before, $after, $fact);
        }
        $values = EffectValues::of($before, $after, [], null) ?? [];
        $said = array_map(static fn (StepMove $move): StepMove => null === $move->verb
            ? $move->saying($move->kind->value) : $move, $values);
        if (RequestKind::Target !== $before->pending->kind || [] === $fact->cards) {
            return $said;
        }

        return [StepMove::chosen($fact->seat, $fact->cards, Arrangement::top($fact->option), $before, $after), ...$said];
    }

    /**
     * [Above](#cout) — whether the rank is a « You may … : » cost answered « Yes » and paid: the effect noted executed
     * in it, nothing else of the resolution waiting. Its line is `effect.pay_cost` (`Journal/AnswerLines`).
     */
    public static function costPaid(GameState $before, GameState $after, ?StepFact $fact): bool
    {
        [$was, $is] = [$before->resolution, $after->resolution];
        $outcome = $is->outcomes[count($is->outcomes) - 1] ?? null;

        return null !== $fact && 'respond_to_effect' === $fact->kind && 'apply' === $fact->option
            && RequestKind::Choice === $before->pending?->kind && null !== $was->current
            && $is->outcomes != $was->outcomes && EffectOutcome::EXECUTED === $outcome?->status
            && $outcome->card === $was->current->effect->card && null === $is->knockOut && [] === $is->revealed
            && $was->outside == $is->outside && Battle::ASKED !== $before->battle?->replacement;
    }

    /** @return list<StepMove>|null [above](#cout) — the moves of the cost « Yes » paid, null for another answer */
    private static function paid(GameState $before, GameState $after, StepFact $fact): ?array
    {
        return self::costPaid($before, $after, $fact) ? CostSteps::of($before, $after) : null;
    }

    /** [Above](#en-entier) — whether the answer changed nothing but the resolution and the request. */
    private static function alone(GameState $before, GameState $after): bool
    {
        [$was, $is] = [$before->resolution, $after->resolution];
        if (null !== $was->knockOut || null !== $is->knockOut || Battle::ASKED === $before->battle?->replacement
            || [] !== $is->revealed || $was->outside != $is->outside) {
            return false;
        }

        $posed = EffectValues::posed($before, $after, []);
        if (null === $posed || null === EffectValues::of($before, $after, [], null)) {
            return false;
        }
        $after = StateEffects::replaced(EffectValues::unturned($before, $after), $before->effects);
        // the CPU's own chance (ADR 0372), and the turn of the last gesture that counts — the answer is one (ADR 0469)
        $aside = ['resolution' => true, 'pending' => true, 'policyPicks' => true, 'lastGestureTurn' => true];

        return array_diff_key($before->toArray(), $aside) === array_diff_key($after->toArray(), $aside);
    }
}
