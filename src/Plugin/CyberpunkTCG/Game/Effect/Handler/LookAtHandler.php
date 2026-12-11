<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;

/**
 * <a id="look-at"></a>
 * The verb `look at` — cyberpunk E8/2.14: the controller looks at cards no one sees (5.3.1.2, 5.7.4.1), without
 * revealing them (FAQ A256) — « a friendly face-down Legend » chosen (FAQ A151: the look is not optional), « all
 * friendly face-down Legends » every one (FAQ A257). Nothing moves; only the controller sees them, while the effect
 * resolves and never after (5.7.4.3), [`Shown`](Shown.php#montrer). The Legend « known » to its player of 5.7.4.2 is
 * not kept: the state carries no such mark.
 */
final readonly class LookAtHandler implements VerbHandler
{
    public function verb(): string
    {
        return 'look_at';
    }

    public function unread(Effect $node): ?string
    {
        return NodeForm::unread($node, ['target']);
    }

    public function roles(Effect $node): array
    {
        return NodeForm::chosen($node);
    }

    public function resolve(Resolving $context, Effect $node, string $at): Resolved
    {
        return Shown::resolve($context, $node, $at, [$context->effect()->controller]);
    }
}
