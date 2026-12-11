<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;

/**
 * <a id="un-role-plus-tard"></a>
 * A role a verb handler asks only once an earlier one is bound — cyberpunk E8/2.23: the card an effect plays is chosen
 * first, and only a Gear asks then for its holder (`holder`, 4.10.2). The executor asks each of them as it asks
 * `VerbHandler::roles()` (`choose_targets`, 10.32), after them, and writes the answer at `{at}.{role}`.
 */
interface LaterRoles
{
    /** @return list<string> the roles still to choose now that the earlier ones are bound, in that order */
    public function later(Resolving $context, Effect $node, string $at): array;
}
