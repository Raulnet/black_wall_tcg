<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Effect\ConditionHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="control-more"></a>
 * « a Rival controls more Gigs than you », « … at least 2 more Gigs than you » — cyberpunk E8/2.20: the dice of the
 * Rival's Gig area against the controller's (every die of the area counts, stolen ones too: the doubt 8 of the 5.2,
 * the reading the engine already holds for 1.10). « more » is a gap of one at least (`comparison: gt`), « at least N
 * more » a gap of N (`margin`).
 */
final readonly class ControlMoreCondition implements ConditionHandler
{
    private const array KEYS = ['kind', 'test', 'text', 'subject', 'object', 'than', 'margin', 'comparison'];

    public function test(): string
    {
        return 'control_more';
    }

    public function unread(array $condition): ?string
    {
        $read = [] === array_diff(array_keys($condition), self::KEYS)
            && ['rival'] === ($condition['subject']['players'] ?? null)
            && 'you' === ($condition['than']['ref'] ?? null)
            && ['gig'] === ($condition['object']['types'] ?? null)
            && [] === array_diff(array_keys((array) $condition['object']), ['types', 'text'])
            && (\is_int($condition['margin'] ?? null) xor 'gt' === ($condition['comparison'] ?? null));

        return $read ? null : 'control_more: its form';
    }

    public function holds(Resolving $context, array $condition): bool
    {
        $controller = $context->effect()->controller;
        $gap = \count($context->state->seat(1 - $controller)->dice(ZoneKind::Gig))
            - \count($context->state->seat($controller)->dice(ZoneKind::Gig));

        return $gap >= (\is_int($condition['margin'] ?? null) ? $condition['margin'] : 1);
    }
}
