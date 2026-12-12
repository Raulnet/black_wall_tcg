<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\AbilityLine;
use App\Plugin\CyberpunkTCG\Game\Ability\AbilityTrigger;
use App\Plugin\CyberpunkTCG\Game\Effect\ConditionHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Event\EventMatch;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;

/**
 * <a id="un-evenement-de-ce-tour"></a>
 * The test `event` of a condition that looks back over this turn — cyberpunk E8/2.23.2, 10.3.3, 10.22: « This Unit
 * can't attack unless you played a Program this turn » (Jacked-In Voodoo Boy, negated), « if this Unit stole a Gig this
 * turn » (Delamain Cab). Its event (`duration: this_turn`) is one a trigger written in words could wait for
 * ([`EventMatch::unread()`](../Event/EventMatch.php#ce-qui-n-est-pas-lu)), and **its first occurrence of the turn
 * writes the line's mark** — the very [mark](../../State/Effect/TurnMark.php) of « the first time … each turn »,
 * written by [`Event\Hearing`](../Event/Hearing.php#qui-entend) for every copy of the game, in play or not (FAQ A121: a
 * Program played before the Unit counts). The condition holds when the mark of this turn is there — or, `negated`, when
 * it is not. Nothing new is stored: the mark is what « the first time each turn » already keeps.
 *
 * Another event condition (« If you trash them », « If that Unit steals or fights ») is named unread.
 */
final readonly class EventCondition implements ConditionHandler
{
    private const array KEYS = ['kind', 'test', 'event', 'negated', 'text'];

    public function test(): string
    {
        return 'event';
    }

    public function unread(array $condition): ?string
    {
        $trigger = self::trigger($condition);
        $read = [] === array_diff(array_keys($condition), self::KEYS) && null !== $trigger
            && null === EventMatch::unread($trigger);

        return $read ? null : 'event: an event not looked back over this turn';
    }

    public function holds(Resolving $context, array $condition): bool
    {
        $trigger = self::trigger($condition) ?? throw new \LogicException('event: not read.');
        $source = $context->effect()->source;
        $self = null === $context->line->bearer ? $source->id : Designated::holder($context);
        $event = $trigger->event ?? [];
        $named = 'this' === ($event['actor']['ref'] ?? null) || 'this' === ($event['target']['ref'] ?? null);
        $about = $named ? $self : null; // the piece « this » names, as `EventMatch::about()` keeps it
        $marked = false;
        foreach ($context->state->effects->oncePerTurn as $mark) {
            $marked = $marked || ($mark->card === $source->card && $mark->line === $context->line->index
                && $mark->seat === $context->effect()->controller && $mark->about === $about
                && $mark->turn === $context->state->turn);
        }

        return $marked !== (true === ($condition['negated'] ?? null));
    }

    /**
     * The events a line's conditions look back over this turn, each as the trigger « the first time … each turn » that
     * would wait for it — what `Event\Hearing` marks.
     *
     * @return list<AbilityTrigger>
     */
    public static function lookedBack(AbilityLine $line): array
    {
        $ability = $line->ability;
        $conditions = [$ability?->condition];
        foreach ($ability->effects ?? [] as $effect) {
            $conditions[] = $effect->fields['condition'] ?? null;
        }
        $triggers = [];
        foreach ($conditions as $condition) {
            $event = \is_array($condition) && 'event' === ($condition['test'] ?? null);
            $trigger = $event ? self::trigger($condition) : null;
            if (null !== $trigger && null === EventMatch::unread($trigger)) {
                $triggers[] = $trigger;
            }
        }

        return $triggers;
    }

    /** @param array<mixed> $condition */
    private static function trigger(array $condition): ?AbilityTrigger
    {
        $event = $condition['event'] ?? null;
        if (!\is_array($event) || 'this_turn' !== ($event['duration'] ?? null)) {
            return null;
        }
        unset($event['duration']);

        return new AbilityTrigger(null, 'first_time_each_turn', $event, (string) ($condition['text'] ?? ''));
    }
}
