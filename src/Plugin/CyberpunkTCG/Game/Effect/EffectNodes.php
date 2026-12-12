<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Ability\EffectKind;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\Designated;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\RestrictionHandler;
use App\Plugin\CyberpunkTCG\Game\Engine\StepTaken;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\Chooser;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\EffectOffer;
use App\Plugin\CyberpunkTCG\Game\Request\PendingRequest;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\Effect\DelayedTiming;
use App\Plugin\CyberpunkTCG\Game\State\Effect\DelayedTrigger;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * <a id="les-noeuds"></a>
 * The nodes of an effect that are not instructions — cyberpunk E8/2.17, taken by the executor once they are not passed
 * over (their link, their condition: « If you have less ☆ than a Rival, choose both instead », 10.3.3).
 *
 * - **A choice** (10.31): « Choose one effect » — and « A Rival chooses whether » — asks `choose_option` of its chooser
 *   (`chooser`, else the controller, 10.1.6, 10.2.2), every option offered whether it can do anything or not (FAQ A79,
 *   A194); the answer's binding at the choice's place names the option, whose instructions resolve next. « Choose
 *   both » asks nothing: its options resolve one after the other in printed order (FAQ A215, A269). The step serves
 *   `choice`: the option taken, or `both`.
 * - **A created trigger** (`delayed`, 10.16, 8.16.1): « defeat it at the end of this turn » becomes an entry of
 *   `effects.delayed`, its source, controller and line those of the effect, the turn it was created in, and what the
 *   effect bound so far (« it ») with what bound its own trigger — read when it fires
 *   ([`Delayed`](Delayed.php#les-declencheurs-crees)), a Gear's line binding the holder it has now (`{at}.holder`,
 *   10.10.1). The step serves `created`. « The next time » whose effects are all prohibitions is [a
 *   bound](#une-borne) instead (ADR 0702).
 *
 * Each writes a binding at its place, so that « if you do » after it reads that it took place.
 */
final readonly class EffectNodes
{
    public function taken(Resolving $context, Effect $node, string $at, EffectOffer $offers): StepTaken
    {
        return match ($node->kind) {
            EffectKind::Choice => $this->choice($context, $node, $at, $offers),
            EffectKind::Delayed => $this->delayed($context, $node, $at),
            default => throw new \LogicException(sprintf('« %s » is no choice nor created trigger.', $node->text)),
        };
    }

    private function choice(Resolving $context, Effect $node, string $at, EffectOffer $offers): StepTaken
    {
        $effect = $context->effect();
        if ('both' === ($node->fields['mode'] ?? null)) {
            $state = $context->moved($context->state, $at . '.options.0.effects.0', new Binding($at));

            return self::step($state, $context, $at, ['choice' => 'both']);
        }
        $chosen = $context->bound($at)?->option;
        if (null !== $chosen) {
            $state = $context->moved($context->state, $at . '.options.' . $chosen . '.effects.0');

            return self::step($state, $context, $at, ['choice' => $chosen]);
        }
        $chooser = \is_array($node->fields['chooser'] ?? null) ? $node->fields['chooser'] : null;
        $seat = Chooser::seats($chooser, $effect->controller, $context->turnPlayer())[0];
        $request = new PendingRequest($seat, RequestKind::ChooseOption);
        $asking = $context->state->withRequest($request);
        if (null === $offers->offer($asking, $request)) {
            $state = $context->moved($context->state, Paths::after($at));

            return self::step($state, $context, $at, ['passed' => 'no_choice']);
        }

        return new StepTaken(EffectStep::AskChoice, $seat, $asking, [
            'effect' => $effect->id,
            'at' => $at,
            'request' => RequestKind::ChooseOption->value,
        ]);
    }

    private function delayed(Resolving $context, Effect $node, string $at): StepTaken
    {
        $effect = $context->effect();
        $timing = DelayedTiming::from((string) $node->trigger?->timing);
        if (self::bounding($node)) {
            return $this->bounded($context, $node, $at);
        }
        $holder = null === $context->line->bearer ? null : Designated::holder($context);
        $created = new DelayedTrigger(
            $effect->source,
            $effect->controller,
            $effect->line,
            $at,
            $timing,
            $context->state->turn,
            [
                ...$effect->bound,
                ...$context->resolution->done,
                ...(null === $holder ? [] : [new Binding($at . '.holder', [$holder])]), // 10.10.1, FAQ A87
            ],
        );
        $effects = $context->state->effects;
        $state = $context->state->withEffects($effects->withDelayed([...$effects->delayed, $created]));

        return self::step($context->moved($state, Paths::after($at), new Binding($at)), $context, $at, [
            'created' => [
                'card' => $effect->source->id,
                'printed' => $effect->source->card,
                'at' => $at,
                'timing' => $timing->value,
            ],
        ]);
    }

    /**
     * <a id="une-borne"></a>
     * E8/2.23.3, ADR 0702: « The next time a rival Unit fights this turn, it doesn't defeat the opposing friendly
     * Unit » — a prohibition bounded to that occurrence, applied DURING it, as Gunpoint Diplomacy's permission is (ADR 0543):
     * « the next time » whose effects are all a prohibition, a permission or an obligation.
     */
    private static function bounding(Effect $node): bool
    {
        if (DelayedTiming::NextTimeThisTurn->value !== $node->trigger?->timing || [] === $node->effects) {
            return false;
        }
        foreach ($node->effects as $effect) {
            if (!RestrictionHandler::applies($effect)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Each prohibition written as an effect with a duration, `next_time_this_turn`, naming the piece chosen
     * ([`RestrictionHandler`](Handler/RestrictionHandler.php#interdire)), ended by that occurrence or the turn
     * (`Effect\Lasting::fought()`); the step serves `restricted`.
     */
    private function bounded(Resolving $context, Effect $node, string $at): StepTaken
    {
        $handler = new RestrictionHandler();
        $state = $context->state;
        $restricted = [];
        foreach ($node->effects as $index => $effect) {
            $place = $at . '.effects.' . $index;
            $resolved = $handler->resolve(new Resolving(
                $state,
                $context->resolution,
                $context->line,
                $context->ability,
                $context->cards,
                $context->chance,
                $context->triggering,
                $context->abilities,
            ), $effect, $place);
            $state = $resolved->state;
            $restricted[] = $resolved->revealed['restricted'] ?? null;
        }

        return self::step($context->moved($state, Paths::after($at), new Binding($at)), $context, $at, [
            'restricted' => array_values(array_filter($restricted)),
        ]);
    }

    /** @param array<string, mixed> $revealed */
    private static function step(GameState $state, Resolving $context, string $at, array $revealed): StepTaken
    {
        return new StepTaken(
            EffectStep::ResolveInstruction,
            $context->effect()->controller,
            $state,
            ['effect' => $context->effect()->id, 'at' => $at, ...$revealed],
        );
    }
}
