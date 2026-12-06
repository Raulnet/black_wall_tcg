<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Interaction;

/**
 * Whom a demand is about — cyberpunk E5/2.9, `document/deck-analyse/interactions.md#lecture`.
 *
 * - `own`: the deck's cards (« a friendly Unit », « your trash », a card the CardAst does not restrict to a side);
 * - `self`: the card itself (« When this Unit steals a Gig », a `{Call}` or `{Defeated}` trigger);
 * - `rival`: a card or a player the CardAst says is the rival's (ADR 0601: a key without a provider).
 */
enum CyberpunkInteractionSide: string
{
    case Own = 'own';
    case Self = 'self';
    case Rival = 'rival';
}
