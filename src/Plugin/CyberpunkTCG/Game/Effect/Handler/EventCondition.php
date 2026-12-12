<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\AbilityLine;
use App\Plugin\CyberpunkTCG\Game\Ability\AbilityTrigger;
use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\ConditionHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Event\EventMatch;
use App\Plugin\CyberpunkTCG\Game\Effect\Event\Occurrence;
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
 * <a id="dans-cet-effet"></a>
 * **Within this effect** (E8/2.23.3, no duration: « If you trash them, draw 2 », Fool on the Hill): an instruction of
 * the line of one of the event's verbs ({@see DONE}) took place — its binding at its own place —, an option of a
 * choice included (« A Rival chooses whether you add them to your hand or trash them »).
 *
 * <a id="depuis-la-resolution"></a>
 * **Since the resolution** (E8/2.23.3, `since: resolution`: « If that Unit steals or fights, defeat it at the end of
 * this turn », Cyberpsychosis): the condition of a created trigger, checked when it fires (10.16.1.1) and true when
 * it is created. Each event of its verbs the piece its antecedent names does after that writes a mark
 * ([`Event\Awaited`](../Event/Awaited.php#depuis-la-resolution)) — the card, the line, the controller, that piece —,
 * so that what it did before is not counted (FAQ A71) and an attack that neither fights nor steals is not (A70).
 */
final readonly class EventCondition implements ConditionHandler
{
    private const array KEYS = ['kind', 'test', 'event', 'negated', 'since', 'text'];

    /** E8/2.23.3: the verbs of an instruction a condition looks for among those this effect did. */
    public const array DONE = ['trash'];

    public function test(): string
    {
        return 'event';
    }

    public function unread(array $condition): ?string
    {
        $trigger = self::trigger($condition);
        $read = [] === array_diff(array_keys($condition), self::KEYS) && (null !== self::within($condition)
            || null !== self::since($condition) || (null !== $trigger && null === EventMatch::unread($trigger)));

        return $read ? null : 'event: an event not looked back over this turn';
    }

    public function holds(Resolving $context, array $condition): bool
    {
        $within = self::within($condition);
        if (null !== $within) {
            return self::did($context, $context->ability->effects, 'effects', $within);
        }
        $since = self::since($condition);
        if (null !== $since) {
            return self::marked($context, $since[1]);
        }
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

    /**
     * [Within this effect](#dans-cet-effet): the verbs looked for, `null` for another form.
     *
     * @param array<mixed> $condition
     *
     * @return list<string>|null
     */
    private static function within(array $condition): ?array
    {
        $event = $condition['event'] ?? null;
        if (!\is_array($event) || isset($condition['since']) || isset($event['duration'])) {
            return null;
        }
        $verbs = array_values(array_filter((array) ($event['verbs'] ?? []), 'is_string'));
        $target = \is_array($event['target'] ?? null) ? $event['target'] : [];
        $read = [] !== $verbs && [] === array_diff($verbs, self::DONE) && 'you' === ($event['actor']['ref'] ?? null)
            && str_starts_with((string) ($target['antecedent']['at'] ?? ''), 'effects.')
            && [] === array_diff(array_keys($event), ['kind', 'verbs', 'actor', 'target', 'text']);

        return $read ? $verbs : null;
    }

    /**
     * [Since the resolution](#depuis-la-resolution): the verbs awaited and the place that names the piece (its actor's
     * antecedent, `effects.0.target`), `null` for another form.
     *
     * @param array<mixed> $condition
     *
     * @return array{0: list<string>, 1: string}|null
     */
    public static function since(array $condition): ?array
    {
        $event = $condition['event'] ?? null;
        if ('event' !== ($condition['test'] ?? null) || 'resolution' !== ($condition['since'] ?? null)
            || !\is_array($event)) {
            return null;
        }
        $verbs = array_values(array_filter((array) ($event['verbs'] ?? []), 'is_string'));
        $actor = \is_array($event['actor'] ?? null) ? $event['actor'] : [];
        $at = $actor['antecedent']['at'] ?? null;
        $read = [] !== $verbs && [] === array_diff($verbs, Occurrence::VERBS)
            && \in_array($actor['ref'] ?? null, ['it', 'that'], true)
            && \is_string($at) && 1 === preg_match('/^effects\.\d+\.target$/', $at)
            && [] === array_diff(array_keys($event), ['kind', 'verbs', 'actor', 'text']);

        return $read ? [$verbs, $at] : null;
    }

    /**
     * Whether an instruction of these verbs, among `$effects` at `$place`, took place in this effect.
     *
     * @param list<Effect> $effects
     * @param list<string> $verbs
     */
    private static function did(Resolving $context, array $effects, string $place, array $verbs): bool
    {
        foreach ($effects as $index => $effect) {
            $at = $place . '.' . $index;
            if (\in_array($effect->verb, $verbs, true) && null !== $context->bound($at)) {
                return true;
            }
            foreach ($effect->options as $option => $optionEffects) {
                if (self::did($context, $optionEffects, sprintf('%s.options.%d.effects', $at, $option), $verbs)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * [Since the resolution](#depuis-la-resolution): true while the trigger is created — the effect is not the one it
     * brings —, then whether the piece its antecedent names did one of the events since.
     */
    private static function marked(Resolving $context, string $at): bool
    {
        $effect = $context->effect();
        if (null === $effect->node) {
            return true;
        }
        $pieces = $context->bound($at)->cards ?? [];
        foreach ($context->state->effects->oncePerTurn as $mark) {
            if ($mark->card === $effect->source->card && $mark->line === $effect->line
                && $mark->seat === $effect->controller && \in_array($mark->about, $pieces, true)
                && $mark->turn === $context->state->turn) {
                return true;
            }
        }

        return false;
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
