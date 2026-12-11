<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;

/**
 * <a id="montrer"></a>
 * Looking at, searching or revealing cards — cyberpunk E8/2.14, the three verbs that move nothing (11.17.3, 11.18.2,
 * FAQ A98, A258): the cards stay where they lie, in the order they lie, and the instruction writes them in its binding
 * — what a later instruction of the line chooses among (`source`, ADR 0537) or designates (« add it »). **Who sees
 * them** is not stored: `Effect\Sights` reads it from that binding while the effect resolves; the step serves
 * `shown`, the cards and the seats that see them.
 */
final class Shown
{
    /** @param list<int> $seats who sees the cards: the actor for a look or a search, both seats for a reveal */
    public static function resolve(Resolving $context, Effect $node, string $at, array $seats): Resolved
    {
        $cards = (new Designated($context))->cards($context, $node, $at);
        if ([] === $cards) {
            return new Resolved($context->state, null);
        }

        return new Resolved($context->state, new Binding($at, $cards), ['shown' => [
            'cards' => $cards,
            'seats' => $seats,
        ]]);
    }
}
