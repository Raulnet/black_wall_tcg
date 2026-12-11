<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;

/**
 * The actor of an instruction a verb of the hand and the deck reads — cyberpunk E8/2.14, the forms `Request\Effect\
 * Chooser` turns into seats (10.1.6, 10.2.2): none or « you » (the controller), « a Rival » and « that Rival » (the
 * other seat), « each player » (both, the turn player first). Any other actor — a piece — is named unread.
 */
final class Actor
{
    public static function unread(Effect $node): ?string
    {
        $actor = Designated::role($node, 'actor');
        if (null === $actor || 'you' === ($actor['ref'] ?? null)) {
            return null;
        }
        $players = $actor['players'] ?? null;
        $rival = ['rival'] === $players && \in_array($actor['quantifier'] ?? $actor['ref'] ?? null, ['a', 'that'], true);
        $each = ['player'] === $players && 'each' === ($actor['quantifier'] ?? null);

        return $rival || $each ? null : sprintf('%s: its actor « %s »', $node->verb, (string) ($actor['text'] ?? '?'));
    }
}
