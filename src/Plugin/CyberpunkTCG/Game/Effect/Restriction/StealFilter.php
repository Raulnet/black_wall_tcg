<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Restriction;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;

/**
 * <a id="les-gigs-interdits"></a>
 * Which Gigs a « can't steal » forbids — cyberpunk E8/2.23.2, Chrome Fang, Westbrook Netrunner: « friendly Gigs with
 * value higher than their power », « … less than their power » — a die's value compared with the power of the actor
 * that steals it (« their »), read when the Gigs are selected (11.5.1.3) and never frozen: a value equal to the power
 * stays stealable (FAQ A59).
 */
final class StealFilter
{
    private const array COMPARISONS = ['gt', 'ge', 'lt', 'le', 'eq'];

    /** What of the target of `steal` it does not read, `null` when it reads every filter. */
    public static function unread(Effect $node): ?string
    {
        $target = $node->fields['target'] ?? null;
        if (!\is_array($target) || ['gig'] !== ($target['types'] ?? null)
            || 'friendly' !== ($target['allegiance'] ?? null)
            || [] !== array_diff(array_keys($target), ['filters', 'allegiance', 'types', 'text'])) {
            return 'steal: its Gigs';
        }
        foreach ((array) ($target['filters'] ?? []) as $filter) {
            $reference = \is_array($filter) ? ($filter['reference'] ?? null) : null;
            $read = \is_array($filter) && 'value' === ($filter['property'] ?? null)
                && \in_array($filter['comparison'] ?? null, self::COMPARISONS, true)
                && \is_array($reference) && 'power' === ($reference['property'] ?? null)
                && 'their' === ($reference['of']['ref'] ?? null);
            if (!$read) {
                return 'steal: a filter of its Gigs';
            }
        }

        return null;
    }

    /** Whether `$die` is a Gig the instruction forbids an actor of power `$power` to steal. */
    public static function matches(Effect $node, GigDie $die, int $power): bool
    {
        foreach ((array) ($node->fields['target']['filters'] ?? []) as $filter) {
            $holds = match ($filter['comparison'] ?? null) {
                'gt' => $die->value > $power,
                'ge' => $die->value >= $power,
                'lt' => $die->value < $power,
                'le' => $die->value <= $power,
                default => $die->value === $power,
            };
            if (!$holds) {
                return false;
            }
        }

        return true;
    }
}
