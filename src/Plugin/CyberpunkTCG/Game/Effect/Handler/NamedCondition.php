<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Effect\ConditionHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;

/**
 * <a id="named"></a>
 * « if this Unit is named "V" » — cyberpunk E8/2.23.3, 3.9: the printed name of the [piece named](NamedPiece.php),
 * compared without regard to case, never its subtitle (3.10). A Gear's « this Unit » is the holder it had when the
 * trigger was created, even defeated since (10.10.1, FAQ A87).
 */
final readonly class NamedCondition implements ConditionHandler
{
    private const array KEYS = ['kind', 'test', 'text', 'subject', 'name', 'checkedAt'];

    public function test(): string
    {
        return 'named';
    }

    public function unread(array $condition): ?string
    {
        $subject = $condition['subject'] ?? null;
        $read = [] === array_diff(array_keys($condition), self::KEYS) && \is_array($subject)
            && NamedPiece::reads($subject) && \is_string($condition['name'] ?? null);

        return $read ? null : 'named: its subject';
    }

    public function holds(Resolving $context, array $condition): bool
    {
        $ids = NamedPiece::ids($context, (array) $condition['subject']);
        $name = mb_strtolower((string) $condition['name']);
        foreach ($ids as $id) {
            $card = NamedPiece::card($context, $id);
            $printed = null === $card ? null : $context->cards->characteristics($card->card)->name;
            if (null === $printed || mb_strtolower($printed) !== $name) {
                return false;
            }
        }

        return [] !== $ids;
    }
}
