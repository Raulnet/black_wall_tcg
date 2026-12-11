<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Effect\ConditionHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\GigValues;
use App\Plugin\CyberpunkTCG\Game\State\GigDie;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="control"></a>
 * « you control … » — cyberpunk E8/2.20: what the controller of the effect has (3.18.2), counted now.
 *
 * - « a Gig with 8+ value », « 2 or more min Gigs », « 3 or more Gigs with 8+ value »: the pieces the object names on
 *   the friendly side ({@see Counting}), at least one (`a`) or at least `count` (`at_least`);
 * - « 2 or more Gigs with different values » (`comparison: different`): the friendly Gigs of distinct values;
 * - « a value-pair of Gigs » (`types: [value_pair]`, 6.6): one pair at least ({@see GigValues::pairs()}).
 *
 * Another subject than « you », another quantifier, a form {@see Counting} does not read: named unread.
 */
final readonly class ControlCondition implements ConditionHandler
{
    private const array KEYS = ['kind', 'test', 'text', 'subject', 'object'];

    public function test(): string
    {
        return 'control';
    }

    public function unread(array $condition): ?string
    {
        $extra = array_diff(array_keys($condition), self::KEYS);
        if ([] !== $extra || 'you' !== ($condition['subject']['ref'] ?? null)) {
            return 'control: its subject';
        }
        $object = $condition['object'] ?? null;
        if (!\is_array($object) || !\in_array($object['quantifier'] ?? null, ['a', 'at_least'], true)
            || isset($object['allegiance']) || isset($object['owner'])) {
            return 'control: its object';
        }
        if (['value_pair'] === ($object['types'] ?? null)) {
            return 'a' === $object['quantifier'] ? null : 'control: its value-pairs';
        }
        if (null !== self::distinct($object)) {
            return ['gig'] === ($object['types'] ?? null) ? null : 'control: « different »';
        }

        return null === Counting::unread($object) ? null : 'control: its object';
    }

    public function holds(Resolving $context, array $condition): bool
    {
        $object = (array) $condition['object'];
        $controller = $context->effect()->controller;
        $least = 'at_least' === ($object['quantifier'] ?? null) ? (int) ($object['count'] ?? 1) : 1;
        if (['value_pair'] === ($object['types'] ?? null)) {
            return GigValues::pairs($context->state, $controller, ['allegiance' => 'friendly']) >= 1;
        }
        if (null !== self::distinct($object)) {
            $values = array_map(
                static fn (GigDie $die): int => $die->value,
                $context->state->seat($controller)->dice(ZoneKind::Gig),
            );

            return \count(array_unique($values)) >= $least;
        }

        return Counting::count($context, ['allegiance' => 'friendly', ...$object]) >= $least;
    }

    /**
     * « with different values »: the filter, `null` when the object has none.
     *
     * @param array<mixed> $object
     *
     * @return array<mixed>|null
     */
    private static function distinct(array $object): ?array
    {
        foreach ((array) ($object['filters'] ?? []) as $filter) {
            if (\is_array($filter) && 'different' === ($filter['comparison'] ?? null)) {
                return $filter;
            }
        }

        return null;
    }
}
