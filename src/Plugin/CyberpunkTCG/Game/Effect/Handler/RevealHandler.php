<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;

/**
 * <a id="reveal"></a>
 * The verb `reveal` — cyberpunk E8/2.14, 11.18: the cards shown to the Rival, face up for both (11.18.1, 11.18.3),
 * still in their area (11.18.2, FAQ A98) — « the top X cards of your deck », or a choice among the cards a search met
 * (« Reveal a Gear », « Reveal up to 2 Gears with cost 2 or less », « Reveal any number of cards with cost equal to
 * any friendly Gig values »: the deck is hidden, so the seat may find nothing, 11.17.4.1, FAQ A250, A283). Both seats
 * see them while the effect resolves ([`Shown`](Shown.php#montrer)) — until a later instruction moves them (11.18.4).
 */
final readonly class RevealHandler implements VerbHandler
{
    public function verb(): string
    {
        return 'reveal';
    }

    public function unread(Effect $node): ?string
    {
        return NodeForm::unread($node, ['target', 'source']);
    }

    public function roles(Effect $node): array
    {
        return NodeForm::chosen($node);
    }

    public function resolve(Resolving $context, Effect $node, string $at): Resolved
    {
        return Shown::resolve($context, $node, $at, [0, 1]);
    }
}
