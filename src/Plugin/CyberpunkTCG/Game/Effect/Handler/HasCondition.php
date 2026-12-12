<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\LineGenre;
use App\Plugin\CyberpunkTCG\Game\Effect\ConditionHandler;
use App\Plugin\CyberpunkTCG\Game\Effect\Handlers;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;

/**
 * <a id="has"></a>
 * « If that Legend is ARASAKA or has {Go Solo} » — cyberpunk E8/2.23.3, 3.3: whether the [piece named](NamedPiece.php)
 * prints the keyword among its keyword lines (« has {Go Solo} », 11.29), read when the condition is checked (10.3.3)
 * — a face-down Legend the effect looked at included (FAQ A45: its controller saw it). A keyword outside the effect
 * keywords the engine applies ({@see Handlers::KEYWORDS}) is named unread.
 */
final readonly class HasCondition implements ConditionHandler
{
    private const array KEYS = ['kind', 'test', 'text', 'subject', 'keyword'];

    public function test(): string
    {
        return 'has';
    }

    public function unread(array $condition): ?string
    {
        $subject = $condition['subject'] ?? null;
        $read = [] === array_diff(array_keys($condition), self::KEYS) && \is_array($subject)
            && NamedPiece::reads($subject) && \in_array($condition['keyword'] ?? null, Handlers::KEYWORDS, true);

        return $read ? null : 'has: its subject or its keyword';
    }

    public function holds(Resolving $context, array $condition): bool
    {
        $ids = NamedPiece::ids($context, (array) $condition['subject']);
        $keyword = (string) $condition['keyword'];
        foreach ($ids as $id) {
            $card = NamedPiece::card($context, $id);
            if (null === $card || !$this->prints($context, $card->card, $keyword)) {
                return false;
            }
        }

        return [] !== $ids;
    }

    private function prints(Resolving $context, string $card, string $keyword): bool
    {
        foreach ($context->abilities?->abilities($card)->lines ?? [] as $line) {
            if (LineGenre::Keyword === $line->genre && \in_array($keyword, $line->keywords, true)) {
                return true;
            }
        }

        return false;
    }
}
