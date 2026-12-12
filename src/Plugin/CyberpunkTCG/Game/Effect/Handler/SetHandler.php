<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\TargetForms;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;

/**
 * <a id="set"></a>
 * The verb `set` — cyberpunk E8/2.16, 6.5: « You may set a Gig's value to the value of another Gig » (Peace Offering).
 * The die set is chosen, then the die whose value it takes (« another Gig »: not the first, `PieceFilter`); the first
 * shows the second's value, in its place. **A value not on its faces cannot be set** (6.5.1: a d6 to 8): that part
 * fails, as does a die that already shows it — nothing changes, no binding (FAQ A212: the Program plays all the same).
 *
 * « Set a player's Gig to the same value as another player's Gig » (Padre: Man of the Cross, FAQ A206, E8/2.23.5):
 * any player's die, then one of the other side's. What it does not read: a value printed (« set a Gig to 3 ») — no
 * card prints one.
 */
final readonly class SetHandler implements VerbHandler
{
    public function verb(): string
    {
        return 'set';
    }

    public function unread(Effect $node): ?string
    {
        foreach (['target', 'object'] as $role) {
            $unread = GigTarget::unread($node, $role) ?? TargetForms::unread(Designated::role($node, $role));
            if (null !== $unread) {
                return $unread;
            }
        }

        return NodeForm::unread($node, ['target', 'object']);
    }

    public function roles(Effect $node): array
    {
        return ['target', 'object'];
    }

    public function resolve(Resolving $context, Effect $node, string $at): Resolved
    {
        $set = GigTarget::die($context, $node, $at, 'target');
        $from = GigTarget::die($context, $node, $at, 'object');
        if (null === $set || null === $from) {
            return new Resolved($context->state, null);
        }
        [$seat, $die] = $set;
        $value = $from[1]->value;
        if ($value === $die->value || !$die->shape->allows($value)) {
            return new Resolved($context->state, null); // 6.5.1: not on its faces; or nothing to change
        }

        return new Resolved(
            GigMoves::valued($context->state, $seat, $die, $value),
            new Binding($at, dice: [GigMoves::identity($die)]),
            ['gigs' => [GigMoves::seen($die, $seat, $seat, $value)]],
        );
    }
}
