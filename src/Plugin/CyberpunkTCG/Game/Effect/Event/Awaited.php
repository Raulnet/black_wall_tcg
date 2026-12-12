<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Event;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\AbilityTrigger;
use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\Handler\EventCondition;
use App\Plugin\CyberpunkTCG\Game\Effect\Paths;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\Effect\DelayedTiming;
use App\Plugin\CyberpunkTCG\Game\State\Effect\DelayedTrigger;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectInstance;
use App\Plugin\CyberpunkTCG\Game\State\Effect\TurnMark;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * What the triggers effects created wait for, heard where the engine emits an event — cyberpunk E8/2.23.3, read by
 * [`Hearing`](Hearing.php#qui-entend) on every event.
 *
 * <a id="la-prochaine-fois"></a>
 * - **« The next time a friendly Unit wins a fight by 3+ power this turn »** (`next_time_this_turn`, 10.16, ADR 0573):
 *   the Unit is chosen when the effect resolves (FAQ A42, A237), bound at `{at}.trigger.event.actor`; the first event
 *   of its verbs that Unit does this turn — by the margin printed, its Power against the opposing Unit's — makes the
 *   trigger's effects pending, the opposing Unit bound at `{at}.trigger.event.target` (« the opposing rival Unit »),
 *   and the trigger is gone (FAQ Q42: it fires once). Unmet, it lapses at the end of the turn (`Effect\Delayed`).
 * <a id="depuis-la-resolution"></a>
 * - **« If that Unit steals or fights, defeat it at the end of this turn »** (`since: resolution`,
 *   [`EventCondition`](../Handler/EventCondition.php#depuis-la-resolution)): an event of its verbs done by the piece
 *   the created trigger bound writes the mark its condition reads when it fires.
 */
final readonly class Awaited
{
    /** The events « the next time » waits for that the engine emits at a fight (11.4.2.2.1). */
    private const array VERBS = ['fight', 'win_fight', 'lose_fight'];

    public function __construct(private Abilities $abilities)
    {
    }

    /** What of « the next time … » no code reads, `null` when all of it is. */
    public static function unread(AbilityTrigger $trigger): ?string
    {
        $event = $trigger->event ?? [];
        $verbs = $trigger->eventVerbs();
        $actor = \is_array($event['actor'] ?? null) ? $event['actor'] : [];
        $margin = $event['margin'] ?? null;
        $read = 'next_time_this_turn' === $trigger->timing && [] !== $verbs && [] === array_diff($verbs, self::VERBS)
            && [] === array_diff(array_keys($event), ['kind', 'verbs', 'actor', 'margin', 'text'])
            && null !== self::chosen($actor)
            && (null === $margin || (\is_array($margin) && \is_int($margin['value'] ?? null)
                && 'power' === ($margin['property'] ?? null) && 'ge' === ($margin['comparison'] ?? null)));

        return $read ? null : sprintf('the moment « %s »', (string) ($trigger->text ?? '?'));
    }

    /**
     * The piece « the next time » awaits, chosen when the effect resolves — its node without `chosenAt`, `null` when
     * the node awaits none.
     *
     * @return array<string, mixed>|null
     */
    public static function awaited(Effect $delayed): ?array
    {
        $trigger = $delayed->trigger;
        $actor = $trigger?->event['actor'] ?? null;

        return null !== $trigger && 'next_time_this_turn' === $trigger->timing && \is_array($actor)
            ? self::chosen($actor) : null;
    }

    /**
     * @return array{0: GameState, 1: int} the state with the effects pending, the triggers fired gone and the marks
     *     written, and how many became pending
     */
    public function heard(GameState $state, Occurrence $event): array
    {
        $effects = $state->effects;
        $pending = $effects->pending;
        $sequence = $effects->sequence;
        $kept = [];
        $marks = [];
        foreach ($effects->delayed as $trigger) {
            $node = $this->node($trigger);
            $mark = null === $node ? null : self::mark($trigger, $node, $event, $state->turn);
            if (null !== $mark) {
                $marks[$mark->key()] = $mark;
            }
            $met = null === $node || DelayedTiming::NextTimeThisTurn !== $trigger->timing
                ? null : self::met($trigger, $node, $event);
            if (null === $met) {
                $kept[] = $trigger;
                continue;
            }
            $source = $trigger->source;
            $bound = [...$trigger->bound, ...$met];
            $line = $trigger->line;
            $pending[] = new EffectInstance(++$sequence, $trigger->controller, $source, $line, null, $trigger->at, $bound);
        }
        $count = \count($pending) - \count($effects->pending);
        if (0 === $count && [] === $marks) {
            return [$state, 0];
        }
        $known = array_map(static fn (TurnMark $one): string => $one->key(), $effects->oncePerTurn);
        $new = array_filter($marks, static fn (TurnMark $one): bool => !\in_array($one->key(), $known, true));
        $effects = $effects->queued($pending, $effects->resolving, $sequence)->withDelayed($kept)
            ->withOncePerTurn([...$effects->oncePerTurn, ...array_values($new)]);

        return [$state->withEffects($effects), $count];
    }

    /**
     * The bindings the event brings when it meets the trigger, `null` when it does not.
     *
     * @return list<Binding>|null
     */
    private static function met(DelayedTrigger $trigger, Effect $node, Occurrence $event): ?array
    {
        $awaited = $node->trigger->event ?? [];
        $actor = $event->actor;
        if (null === $actor || !\in_array($event->verb, $node->trigger?->eventVerbs() ?? [], true)
            || !\in_array($actor->id, self::bound($trigger, $trigger->at . '.trigger.event.actor'), true)) {
            return null;
        }
        $margin = $awaited['margin']['value'] ?? null;
        if (\is_int($margin) && (null === $event->target || $actor->power - $event->target->power < $margin)) {
            return null; // « wins a fight by 3+ power »: its Power against the opposing Unit's, as the fight read them
        }

        $opposing = $event->target;

        return null === $opposing ? [] : [new Binding($trigger->at . '.trigger.event.target', [$opposing->id])];
    }

    private static function mark(DelayedTrigger $trigger, Effect $node, Occurrence $event, int $turn): ?TurnMark
    {
        $condition = $node->fields['condition'] ?? null;
        $since = \is_array($condition) ? EventCondition::since($condition) : null;
        $actor = $event->actor?->id;
        if (null === $since || null === $actor || !\in_array($event->verb, $since[0], true)
            || !\in_array($actor, self::bound($trigger, $since[1]), true)) {
            return null;
        }

        return new TurnMark($trigger->source->card, $trigger->line, $trigger->controller, $actor, $turn);
    }

    /** @return list<string> */
    private static function bound(DelayedTrigger $trigger, string $at): array
    {
        foreach ($trigger->bound as $binding) {
            if ($binding->at === $at) {
                return $binding->cards;
            }
        }

        return [];
    }

    private function node(DelayedTrigger $trigger): ?Effect
    {
        foreach ($this->abilities->abilities($trigger->source->card)->lines as $line) {
            if ($line->index === $trigger->line && null !== $line->ability) {
                return Paths::node($line->ability, $trigger->at);
            }
        }

        return null;
    }

    /**
     * « a friendly Unit » chosen at the resolution: its node without `chosenAt`, `null` for another form.
     *
     * @param array<mixed> $actor
     *
     * @return array<string, mixed>|null
     */
    private static function chosen(array $actor): ?array
    {
        $read = 'resolution' === ($actor['chosenAt'] ?? null) && 'a' === ($actor['quantifier'] ?? null)
            && ['unit'] === ($actor['types'] ?? null)
            && \in_array($actor['allegiance'] ?? null, ['friendly', 'rival'], true)
            && [] === array_diff(array_keys($actor), ['quantifier', 'allegiance', 'types', 'chosenAt', 'text']);
        if (!$read) {
            return null;
        }
        $node = [];
        foreach ($actor as $key => $value) {
            if ('chosenAt' !== $key) {
                $node[(string) $key] = $value;
            }
        }

        return $node;
    }
}
