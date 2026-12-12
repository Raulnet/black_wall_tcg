<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\State\DieIdentity;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectInstance;

/**
 * <a id="ignore"></a>
 * The verb `ignore` — cyberpunk E8/2.23.3: « When you roll in a Gig from your fixer area, you may ignore the result and
 * reroll it once » (Kerry Eurodyne: Axe, Attitude, Audience). The result of the roll the line's trigger heard (the Gig
 * bound at `triggers.N.event.target`) stops counting: **the effects that roll made pending are removed from pending**
 * (10.11.2: « until it resolves or a rule or effect removes it from pending ») — those whose trigger waits for a
 * `roll` and bound that Gig —, so that a min or max rolled and then rerolled away draws nothing (FAQ A147). Its
 * binding, the Gig, is what « reroll it » after it (`if_you_do`) reads. An effect already resolved is not undone.
 *
 * What it does not read: another object than « the result », a line whose trigger bound no Gig.
 */
final readonly class IgnoreHandler implements VerbHandler
{
    public function verb(): string
    {
        return 'ignore';
    }

    public function unread(Effect $node): ?string
    {
        $target = $node->fields['target'] ?? null;
        $keys = ['kind', 'verb', 'text', 'modality', 'link', 'target'];
        $read = \is_array($target) && ['result'] === ($target['types'] ?? null)
            && [] === array_diff(array_keys($target), ['quantifier', 'types', 'text'])
            && [] === array_diff(array_keys($node->fields), $keys);

        return $read ? null : 'ignore: its object';
    }

    public function roles(Effect $node): array
    {
        return [];
    }

    public function resolve(Resolving $context, Effect $node, string $at): Resolved
    {
        $dice = [];
        foreach ($context->ability->triggers as $index => $trigger) {
            $dice = [...$dice, ...$context->bound(sprintf('triggers.%d.event.target', $index))->dice ?? []];
        }
        if ([] === $dice) {
            return new Resolved($context->state, null); // 10.6.1: no roll to ignore
        }
        $effects = $context->state->effects;
        $kept = array_values(array_filter(
            $effects->pending,
            fn (EffectInstance $one): bool => !$this->rolled($context, $one, $dice),
        ));
        $state = $context->state->withEffects($effects->queued($kept, $effects->resolving));

        $ignored = \count($effects->pending) - \count($kept);

        return new Resolved($state, new Binding($at, dice: $dice), ['ignored' => $ignored]);
    }

    /** @param list<DieIdentity> $dice whether `$pending` was made pending by a roll of one of these Gigs */
    private function rolled(Resolving $context, EffectInstance $pending, array $dice): bool
    {
        if (null === $pending->trigger || null === $context->abilities) {
            return false;
        }
        $place = sprintf('triggers.%d.event.target', $pending->trigger);
        foreach ($context->abilities->abilities($pending->source->card)->lines as $line) {
            $trigger = $line->index === $pending->line ? ($line->ability?->triggers[$pending->trigger] ?? null) : null;
            if (null === $trigger || !\in_array('roll', $trigger->eventVerbs(), true)) {
                continue;
            }
            foreach ($pending->bound as $binding) {
                foreach ($binding->at === $place ? $binding->dice : [] as $die) {
                    foreach ($dice as $ignored) {
                        if ($ignored->owner === $die->owner && $ignored->shape === $die->shape) {
                            return true;
                        }
                    }
                }
            }
        }

        return false;
    }
}
