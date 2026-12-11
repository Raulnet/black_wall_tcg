<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Card\CurrentPower;
use App\Plugin\CyberpunkTCG\Game\Effect\ConditionHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\StreetCred;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="compare"></a>
 * The `compare` condition — cyberpunk E8/2.12: a number of the game against a printed number or another, read when
 * its part resolves (10.3.3).
 *
 * **What it reads**, the forms the corpus prints that need no antecedent: on the left, the Street Cred of « you »
 * (`street_cred` of `ref: you`, 11.2) or the Power of « this » (`power` of `ref: this`, 10.1.4: the source — its
 * current Power while it stands in the field or the Legends area it was seen in, else the Power `EffectSource::$power`
 * kept, 10.10.1, 11.23.3 — a {DEFEATED} source's is the field's); on the right, a printed `value`, the Street Cred
 * of « a Rival », or nothing for `even` and `odd`. **A Null Street Cred is no number** (11.2.3, 2.10.2): every comparison with it is
 * false, `even` and `odd` included. Any other form — a cost, a value or a count of an antecedent, `difference` — is
 * named unread, and its line stays skipped.
 */
final readonly class CompareCondition implements ConditionHandler
{
    private const array KEYS = ['kind', 'test', 'text', 'left', 'right', 'comparison', 'value'];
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
        if (!\in_array($comparison, self::COMPARISONS, true)) {
            return sprintf('compare: the comparison « %s »', \is_string($comparison) ? $comparison : '?');
        }
        if (!\in_array(self::side($condition['left'] ?? null), ['you', 'this'], true)) {
            return 'compare: its left side';
        }
        $right = $condition['right'] ?? null;
        $parity = 'even' === $comparison || 'odd' === $comparison;
        if ($parity !== (null === $right && !isset($condition['value']))) {
            return 'compare: its right side';
        }
        if (null !== $right && 'rival' !== self::side($right)) {
            return 'compare: its right side';
        }

        return isset($condition['value']) && !\is_int($condition['value']) ? 'compare: its value' : null;
    }

    public function holds(Resolving $context, array $condition): bool
    {
        $left = $this->number($context, self::side($condition['left'] ?? null));
        $right = null === ($condition['right'] ?? null)
            ? ($condition['value'] ?? null)
            : StreetCred::of($context->state, 1 - $context->effect()->controller);
        if (null === $left) {
            return false; // 11.2.3, 2.10.2: Null is no number — neither even nor odd, nor more nor less
        }

        return match ($condition['comparison'] ?? null) {
            'even' => 0 === $left % 2,
            'odd' => 0 !== $left % 2,
            default => \is_int($right) && self::compared($left, (string) $condition['comparison'], $right),
        };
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

    /** `you`, `this` or `rival` — the side read —, `null` for a form not read. */
    private static function side(mixed $side): ?string
    {
        if (!\is_array($side) || !\is_array($side['of'] ?? null)) {
            return null;
        }
        $of = $side['of'];
        $property = $side['property'] ?? null;

        return match (true) {
            'street_cred' === $property && 'you' === ($of['ref'] ?? null) => 'you',
            'power' === $property && 'this' === ($of['ref'] ?? null) => 'this',
            'street_cred' === $property && ['rival'] === ($of['players'] ?? null) => 'rival',
            default => null,
        };
    }

    private function number(Resolving $context, ?string $side): ?int
    {
        $source = $context->effect()->source;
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
}
