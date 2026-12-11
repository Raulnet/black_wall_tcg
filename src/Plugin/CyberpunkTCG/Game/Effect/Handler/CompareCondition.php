<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Ability\EffectKind;
use App\Plugin\CyberpunkTCG\Game\Card\CurrentPower;
use App\Plugin\CyberpunkTCG\Game\Effect\ConditionHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Paths;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\StreetCred;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\GigValues;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="compare"></a>
 * The `compare` condition — cyberpunk E8/2.12: a number of the game against a printed number or another, read when
 * its part resolves (10.3.3).
 *
 * **What it reads**: on the left, the Street Cred of « you » (`street_cred` of `ref: you`, 11.2), the Power of « this »
 * (`power` of `ref: this`, 10.1.4: the source — the card a Gear is equipped to for its « this Unit », E8/2.15, nothing
 * once it is not — — its current Power while it stands in the field or the Legends area it
 * was seen in, else the Power `EffectSource::$power` kept, 10.10.1, 11.23.3 — a {DEFEATED} source's is the field's),
 * or the cost of « the card » an earlier `discard` of the line discarded (`cost` of `verb: discard`, E8/2.14: « If the
 * card's cost equals the value of a friendly Gig ») — a card that left no binding compares false (10.6.1); on the
 * right, a printed `value`, the Street Cred of « a Rival », the values of the Gigs of a side (« the value of a friendly
 * Gig », `eq` against any of them, E8/2.14), or nothing for `even` and `odd`. **A Null Street Cred is no number**
 * (11.2.3, 2.10.2): every comparison with it is false, `even` and `odd` included. **The gap between two Street
 * Creds** (`difference`, E8/2.16) compares `|you − Rival|` to the value. The cost of a card an earlier instruction met
 * (`cost` of an `antecedent`, E8/2.23: « its cost », the Gear defeated); the value of a Gig an antecedent names
 * (`value` of an `antecedent`, E8/2.23.1: « if its value is even »); the total number of cards the Program's
 * `discard` discarded (`count` of `verb: discard`, E8/2.23.1). Any other form is named unread, and its line stays
 * skipped.
 */
final readonly class CompareCondition implements ConditionHandler
{
    private const array KEYS = ['kind', 'test', 'text', 'left', 'right', 'comparison', 'value', 'difference'];
    private const array COMPARISONS = ['even', 'odd', 'gt', 'lt', 'ge', 'le', 'eq'];

    public function test(): string
    {
        return 'compare';
    }

    public function unread(array $condition): ?string
    {
        $extra = array_diff(array_keys($condition), self::KEYS);
        if ([] !== $extra) {
            return sprintf('compare: « %s »', implode(', ', $extra));
        }
        $comparison = $condition['comparison'] ?? null;
        if (isset($condition['difference'])) {
            return self::differenceUnread($condition);
        }
        if (!\in_array($comparison, self::COMPARISONS, true)) {
            return sprintf('compare: the comparison « %s »', \is_string($comparison) ? $comparison : '?');
        }
        $sides = ['you', 'this', 'holder', 'discarded', 'referred', 'gig', 'discards'];
        if (!\in_array(self::side($condition['left'] ?? null), $sides, true)) {
            return 'compare: its left side';
        }
        $right = $condition['right'] ?? null;
        $parity = 'even' === $comparison || 'odd' === $comparison;
        if ($parity !== (null === $right && !isset($condition['value']))) {
            return 'compare: its right side';
        }
        $side = null === $right ? null : self::side($right);
        if (null !== $right && 'rival' !== $side && ('gigs' !== $side || 'eq' !== $comparison)) {
            return 'compare: its right side';
        }

        return isset($condition['value']) && !\is_int($condition['value']) ? 'compare: its value' : null;
    }

    public function holds(Resolving $context, array $condition): bool
    {
        if (isset($condition['difference'])) {
            return $this->differs($context, $condition);
        }
        $left = $this->number($context, self::side($condition['left'] ?? null), $condition);
        if (null === $left) {
            return false; // 11.2.3, 2.10.2: Null is no number — neither even nor odd, nor more nor less
        }
        $right = $condition['right'] ?? null;
        if ('gigs' === self::side($right)) {
            return \in_array($left, GigValues::of(
                $context->state,
                $context->effect()->controller,
                (array) GigValues::reference($right),
            ), true);
        }
        $right = null === $right ? ($condition['value'] ?? null) : StreetCred::of(
            $context->state,
            1 - $context->effect()->controller,
        );

        return match ($condition['comparison'] ?? null) {
            'even' => 0 === $left % 2,
            'odd' => 0 !== $left % 2,
            default => \is_int($right) && self::compared($left, (string) $condition['comparison'], $right),
        };
    }

    /**
     * « your ☆ differs from a Rival's by 10+ » (Dexter DeShawn: One Last Chance, E8/2.16): `difference` — the Street
     * Cred of « you » and of « a Rival », the gap between them against the printed value.
     *
     * @param array<string, mixed> $condition
     */
    private static function differenceUnread(array $condition): ?string
    {
        $sides = [self::side($condition['left'] ?? null), self::side($condition['right'] ?? null)];
        $read = true === $condition['difference'] && ['you', 'rival'] === $sides && \is_int($condition['value'] ?? null)
            && \in_array($condition['comparison'] ?? null, ['gt', 'lt', 'ge', 'le', 'eq'], true);

        return $read ? null : 'compare: its difference';
    }

    /**
     * The gap between two Street Creds, never negative; a Null one is no number (11.2.3, 2.10.2) and the comparison
     * is false.
     *
     * @param array<string, mixed> $condition
     */
    private function differs(Resolving $context, array $condition): bool
    {
        $controller = $context->effect()->controller;
        $mine = StreetCred::of($context->state, $controller);
        $theirs = StreetCred::of($context->state, 1 - $controller);
        if (null === $mine || null === $theirs) {
            return false;
        }

        return self::compared(abs($mine - $theirs), (string) $condition['comparison'], (int) $condition['value']);
    }

    private static function compared(int $left, string $comparison, int $right): bool
    {
        return match ($comparison) {
            'gt' => $left > $right,
            'lt' => $left < $right,
            'ge' => $left >= $right,
            'le' => $left <= $right,
            default => $left === $right,
        };
    }

    /** `you`, `this`, `rival`, `discarded` or `gigs` — the side read —, `null` for a form not read. */
    private static function side(mixed $side): ?string
    {
        if (!\is_array($side) || !\is_array($side['of'] ?? null)) {
            return null;
        }
        $of = $side['of'];
        $property = $side['property'] ?? null;

        return match (true) {
            'street_cred' === $property && 'you' === ($of['ref'] ?? null) => 'you',
            'power' === $property && 'this' === ($of['ref'] ?? null)
                => 'equipped_card' === ($of['designates'] ?? null) ? 'holder' : 'this',
            'street_cred' === $property && ['rival'] === ($of['players'] ?? null) => 'rival',
            'cost' === $property && 'discard' === ($of['verb'] ?? null) && 'the' === ($of['quantifier'] ?? null)
                => 'discarded',
            'cost' === $property && \is_string($of['antecedent']['at'] ?? null) => 'referred',
            'value' === $property && \is_string($of['antecedent']['at'] ?? null) => 'gig',
            'count' === $property && 'discard' === ($of['verb'] ?? null) && 'all' === ($of['quantifier'] ?? null)
                => 'discards',
            null !== GigValues::reference($side) => 'gigs',
            default => null,
        };
    }

    /** @param array<string, mixed> $condition */
    private function number(Resolving $context, ?string $side, array $condition = []): ?int
    {
        $source = $context->effect()->source;
        if ('discarded' === $side) {
            return $this->discarded($context);
        }
        if ('referred' === $side) {
            return $this->referred($context, (array) ($condition['left']['of'] ?? []));
        }
        if ('gig' === $side) {
            return self::gig($context, (array) ($condition['left']['of'] ?? []));
        }
        if ('discards' === $side) {
            return self::discards($context);
        }
        if ('holder' === $side) {
            $holder = Designated::holder($context);

            return null === $holder ? null : (new CurrentPower($context->cards))->of($context->state, $holder);
        }
        if ('this' !== $side) {
            return StreetCred::of($context->state, $context->effect()->controller);
        }
        $board = ZoneKind::Field === $source->zone || ZoneKind::Legends === $source->zone;
        $there = null !== $source->seat && $source->zone === $context->state->seat($source->seat)->zoneOf($source->id);
        if (!$board || !$there) {
            return $source->power; // 10.10.1, 11.23.3: the Power it had when it was last there (`EffectSource::$power`)
        }

        return (new CurrentPower($context->cards))->of($context->state, $source->id);
    }

    /**
     * E8/2.23: the printed cost of the card an earlier instruction of the line met — « If its cost equals the value of
     * a friendly Gig » (Heywood Ripperdoc: the Gear defeated, now in the trash), `null` when it met none (10.6.1).
     *
     * @param array<mixed> $of
     */
    private function referred(Resolving $context, array $of): ?int
    {
        $target = ['ref' => 'that', 'antecedent' => $of['antecedent'] ?? null];
        $node = new Effect(EffectKind::Instruction, (string) ($of['text'] ?? ''));
        foreach (Designated::referredBy($context, $node, $target) as $id) {
            foreach ($context->state->seats as $seat) {
                foreach ($seat->allCards() as $instance) {
                    if ($instance->id === $id) {
                        return $context->cards->characteristics($instance->card)->cost;
                    }
                }
            }
        }

        return null;
    }

    /**
     * E8/2.23.1: the value of the Gig an antecedent names — « if its value is even » (Rogue Amendiares: Preem Solo, the
     * Gig its event stole, `triggers.0.event.target`), read where the die is now (11.5.1.2: a stolen Gig keeps its
     * value); `null` when the binding names no die still in a Gig area (10.6.1).
     *
     * @param array<mixed> $of
     */
    private static function gig(Resolving $context, array $of): ?int
    {
        $at = (string) ($of['antecedent']['at'] ?? '');
        $die = $context->bound($at)->dice[0] ?? null;
        $located = null === $die ? null : GigValues::located($context->state, $die);

        return null === $located ? null : $located[1]->value;
    }

    /**
     * E8/2.23.1: « the total number of discarded cards » (Shattered Memories) — the cards every `discard` of the card
     * discarded in this resolution: those of this line, and those of the earlier lines of the same Program, which
     * [its memory](../Held.php#la-memoire-d-un-program) gives at `lines.{L}.effects.{N}`.
     */
    private static function discards(Resolving $context): int
    {
        $count = 0;
        foreach ($context->ability->effects as $index => $effect) {
            $count += 'discard' === $effect->verb ? \count($context->bound('effects.' . $index)->cards ?? []) : 0;
        }
        $abilities = $context->abilities;
        foreach ($context->effect()->bound as $binding) {
            if (null === $abilities || 1 !== preg_match('/^lines\.(\d+)\.(effects\.\d+)$/', $binding->at, $m)) {
                continue;
            }
            foreach ($abilities->abilities($context->effect()->source->card)->lines as $line) {
                $ability = $line->index === (int) $m[1] ? $line->ability : null;
                $node = null === $ability ? null : Paths::node($ability, $m[2]);
                $count += 'discard' === $node?->verb ? \count($binding->cards) : 0;
            }
        }

        return $count;
    }

    /** The cost of the card the nearest earlier `discard` of the line discarded, `null` when it discarded none. */
    private function discarded(Resolving $context): ?int
    {
        $place = Paths::before($context->resolution->next);
        while (null !== $place) {
            $card = $context->bound($place)->cards[0] ?? null;
            if ('discard' === Paths::node($context->ability, $place)?->verb) {
                $id = $card ?? null;
                foreach ($context->state->seats as $seat) {
                    foreach ($seat->allCards() as $instance) {
                        if ($instance->id === $id) {
                            return $context->cards->characteristics($instance->card)->cost;
                        }
                    }
                }

                return null;
            }
            $place = Paths::before($place);
        }

        return null;
    }
}
