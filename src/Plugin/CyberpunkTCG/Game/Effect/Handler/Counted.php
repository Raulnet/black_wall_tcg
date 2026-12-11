<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\GigValues;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\PrintedTargets;

/**
 * <a id="pour-chaque"></a>
 * « for each … » counted at the resolution (`forEach`, `countedAt: resolution`) — cyberpunk E8/2.14, E8/2.15, gathered
 * here by E8/2.16: the pieces the node designates (« each friendly Gig with an odd value », `PrintedTargets`), or the
 * value-pairs of a side (« each friendly value-pair of Gigs », 6.6, 6.6.1, [`GigValues::pairs()`](../../Request/Effect/GigValues.php#les-valeurs)).
 */
final class Counted
{
    public static function times(Resolving $context, Effect $node, string $at): int
    {
        $pairs = GigValues::pairForm($node->fields['forEach'] ?? null);
        if (null !== $pairs) {
            return GigValues::pairs($context->state, $context->effect()->controller, $pairs);
        }

        $forEach = Designated::role($node, 'forEach');
        if (isset($forEach['ref'])) { // E8/2.23.1: « for each of its equipped Gear », the Gears its antecedent holds
            return \count(Designated::referredBy($context, $node, $forEach));
        }

        return \count((new PrintedTargets($context->cards))->candidates(
            $context->state,
            Designated::asked($context, $node, $at),
            'forEach',
        )->designations);
    }
}
