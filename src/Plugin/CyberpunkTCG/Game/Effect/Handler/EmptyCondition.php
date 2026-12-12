<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Effect\ConditionHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="empty"></a>
 * « If your fixer area is empty » — cyberpunk E8/2.23.3, 5.10, FAQ A193: no Gig die left in the fixer area of the
 * effect's controller (a cost change of the hand: the player who plays the card). Another area is named unread.
 */
final readonly class EmptyCondition implements ConditionHandler
{
    private const array KEYS = ['kind', 'test', 'text', 'zone'];

    public function test(): string
    {
        return 'empty';
    }

    public function unread(array $condition): ?string
    {
        $read = [] === array_diff(array_keys($condition), self::KEYS) && 'fixer_area' === ($condition['zone'] ?? null);

        return $read ? null : 'empty: its area';
    }

    public function holds(Resolving $context, array $condition): bool
    {
        return [] === $context->state->seat($context->effect()->controller)->dice(ZoneKind::Fixer);
    }
}
