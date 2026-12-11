<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;

/**
 * <a id="search"></a>
 * The verb `search` — cyberpunk E8/2.14, 11.17: the controller looks at the top X cards of their deck (11.17.1.1),
 * as many as there are (11.17.3: a deck of 2 searched for 3 shows 2, and no game is lost). They stay in the deck,
 * counted there (11.17.3, FAQ A258, A266); what the line does not move afterwards stays in its place, in its order
 * (11.17.2, 5.3.2.6). Only the controller sees them ([`Shown`](Shown.php#montrer)). The one form the corpus prints is
 * « the top X cards of your deck ».
 */
final readonly class SearchHandler implements VerbHandler
{
    public function verb(): string
    {
        return 'search';
    }

    public function unread(Effect $node): ?string
    {
        $target = Designated::role($node, 'target');
        if ('top' !== ($target['position'] ?? null)) {
            return 'search: its target';
        }

        return NodeForm::unread($node, ['target']);
    }

    public function roles(Effect $node): array
    {
        return [];
    }

    public function resolve(Resolving $context, Effect $node, string $at): Resolved
    {
        return Shown::resolve($context, $node, $at, [$context->effect()->controller]);
    }
}
