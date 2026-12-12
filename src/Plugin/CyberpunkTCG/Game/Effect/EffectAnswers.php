<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Effect\Replacement\ReplacementOrder;
use App\Plugin\CyberpunkTCG\Game\Fact\Fact;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\Adjustment;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\Asked;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\EffectAsk;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Resolution;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * <a id="les-reponses"></a>
 * What an accepted answer to an effect request does — cyberpunk E8/2.12, the twin of `Turn\TurnAnswers`: the request
 * closed, and the answer kept where the executor reads it; the instruction itself resumes at the next step.
 *
 * - `resolve_effect` `e{id}` (10.12): that pending effect opens (`EffectQueue::open()`, its head condition read);
 * - `apply_replacement` `r{i}` (10.28.1, E8/2.23.4): the replacement met at `effects.replaced[i]` is the one kept, the
 *   others of its kind for the same action unmarked — offered again if it is not applied (10.29);
 * - `apply_effect` (2.1.1): a binding at `{next}.modality` — « applied »; `decline_effect`: `next` moved past the
 *   instruction, which did nothing (an `if_you_do` after it is passed over) — but one seat of « each player … may »
 *   (`{next}.modality.by.{seat}`, E8/2.23.1) binds its refusal there, and the other seat is asked;
 * - `choose_targets`: a binding at the role (`EffectAsk::$at`), the cards, the dice and the Gig areas (by their seat)
 *   chosen; `choose_no_target` (10.31.1): an EMPTY binding at the role — the choice made, of nothing, so it is not
 *   asked again;
 * - `choose_option` `o{i}`: the option at `EffectAsk::$at`; a card type by its rank in `CardType`;
 * - `choose_number` `n{N}`: the amount at `{next}.amount`. **A number chosen is never negative** (10.31.3): `n-1` of an
 *   adjustment (6.4, E8/2.16) is the number 1 and the direction « decrease », written `amount: 1, option: 1`
 *   ([`Adjustment::DECREASE`](../Request/Effect/Adjustment.php#l-ajustement)).
 */
final readonly class EffectAnswers
{
    /**
     * E8/2.17: the option of the binding a « may … instead » declined before the instruction it replaces writes at its
     * modality ([the executor](Executor.php#un-may-instead)) — an applied « may » has none.
     */
    public const int DECLINED = 0;

    public function __construct(private EffectQueue $queue, private ?Abilities $abilities = null)
    {
    }

    public function consequence(GameState $state, Fact $fact, ?EffectAsk $ask): GameState
    {
        $state = $state->withRequest(null);
        $action = $fact->action;
        if (ActionKind::ResolveEffect === $action->kind) {
            return $this->queue->open($state, $this->pending($state, $action->designates[0] ?? ''))[0];
        }
        if (ActionKind::ApplyReplacement === $action->kind) {
            $index = Designation::indexOf('r', $action->designates[0] ?? '')
                ?? throw new \LogicException(sprintf('« %s » names no replacement (10.28.1).', $action->id));

            return ReplacementOrder::chosen($state, $index);
        }
        $resolution = $state->effects->resolving ?? throw new \LogicException(sprintf(
            '« %s » answers an instruction: no effect resolves (10.2).',
            $action->id,
        ));
        $at = ($ask ?? throw new \LogicException('An answer to an instruction has what it asks about.'))->at;
        if (ActionKind::DeclineEffect === $action->kind && $this->ahead($state, $resolution, $at)) {
            return $state->withEffects($state->effects->queued($state->effects->pending, new Resolution(
                $resolution->effect,
                (string) Paths::before($resolution->next),
                [...$resolution->done, new Binding($at, option: self::DECLINED)],
            )));
        }
        $binding = match ($action->kind) {
            ActionKind::ApplyEffect, ActionKind::ChooseNoTarget => new Binding($at),
            // E8/2.23.1: one seat of « each player … may » declines — the other is still asked
            ActionKind::DeclineEffect => str_contains($at, '.by.') ? new Binding($at, option: self::DECLINED) : null,
            ActionKind::ChooseTargets => self::chosen($at, $action->designates),
            ActionKind::ChooseOption => new Binding($at, option: self::option($action->designates[0] ?? '')),
            ActionKind::ChooseNumber => self::number($at, $action->designates[0] ?? ''),
            default => throw new \LogicException(sprintf('« %s » answers no effect request.', $action->id)),
        };
        $next = null === $binding ? Paths::after($resolution->next) : $resolution->next;
        $done = null === $binding ? $resolution->done : [...$resolution->done, $binding];

        return $state->withEffects($state->effects->queued(
            $state->effects->pending,
            new Resolution($resolution->effect, $next, $done),
        ));
    }

    /** E8/2.17: a « may … instead » asked before the instruction it replaces — declined, that one is done. */
    private function ahead(GameState $state, Resolution $resolution, string $at): bool
    {
        if (null === $this->abilities || $at !== $resolution->next . '.modality') {
            return false;
        }
        $node = Asked::of($state, $this->abilities)->node;

        return 'instead' === $node->link && 'may' === $node->modality && null !== Paths::before($resolution->next);
    }

    private function pending(GameState $state, string $designation): EffectInstance
    {
        $id = Designation::indexOf('e', $designation);
        foreach ($state->effects->pending as $effect) {
            if ($effect->id === $id) {
                return $effect;
            }
        }

        throw new \LogicException(sprintf('« %s » names no pending effect (10.12).', $designation));
    }

    /** @param list<string> $designations */
    private static function chosen(string $at, array $designations): Binding
    {
        $cards = [];
        $dice = [];
        $seats = [];
        foreach ($designations as $designation) {
            $die = Designation::dieOf($designation);
            $area = Designation::gigAreaOf($designation);
            match (true) {
                null !== $die => $dice[] = $die,
                null !== $area => $seats[] = $area,
                default => $cards[] = $designation,
            };
        }

        return new Binding($at, $cards, $dice, $seats);
    }

    private static function option(string $designation): int
    {
        $index = Designation::indexOf('o', $designation);
        if (null !== $index) {
            return $index;
        }
        foreach (CardType::cases() as $rank => $type) {
            if (strtolower($type->value) === $designation) {
                return $rank;
            }
        }

        throw new \LogicException(sprintf('« %s » names no option (10.31).', $designation));
    }

    private static function number(string $at, string $designation): Binding
    {
        $number = Designation::indexOf('n', $designation)
            ?? throw new \LogicException(sprintf('« %s » names no number.', $designation));

        return new Binding($at, amount: abs($number), option: $number < 0 ? Adjustment::DECREASE : null);
    }
}
