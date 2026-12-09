<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request;

use App\Plugin\CyberpunkTCG\Game\State\DieIdentity;
use App\Plugin\CyberpunkTCG\Game\State\DieShape;

/**
 * How an action of the turn names what is not a card — cyberpunk E8/1.5: a Gig die and a Gig area.
 *
 * - **a die** is named by its owner's seat and its shape, `s0-d6`: its identity (7.2, `State\DieIdentity`), whatever
 *   area holds it and whatever value it shows (11.5.1.2);
 * - **a Gig area** is named by the seat that has it, `s1-gig`: the target of an attack that is not a Unit (9.3.2.2).
 *
 * Neither can be taken for a card: a card instance is `s{seat}-l{n}` or `s{seat}-m{n}` (fiche 2.2, `Setup\GameOrigin`).
 */
final class Designation
{
    public static function die(DieIdentity $die): string
    {
        return sprintf('s%d-%s', $die->owner, $die->shape->value);
    }

    /** The die this designation names, null when it names none. */
    public static function dieOf(string $designation): ?DieIdentity
    {
        if (1 !== preg_match('/^s([01])-(d\d+)$/', $designation, $match)) {
            return null;
        }
        $shape = DieShape::tryFrom($match[2]);

        return null === $shape ? null : new DieIdentity((int) $match[1], $shape);
    }

    public static function gigArea(int $seat): string
    {
        return sprintf('s%d-gig', $seat);
    }

    /** The seat whose Gig area this designation names, null when it names none. */
    public static function gigAreaOf(string $designation): ?int
    {
        return 1 === preg_match('/^s([01])-gig$/', $designation, $match) ? (int) $match[1] : null;
    }
}
