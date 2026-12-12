<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\PersistentForms;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\TargetSpan;
use App\Plugin\CyberpunkTCG\Game\State\Effect\EffectWhile;

/**
 * <a id="have"></a>
 * The verb `have` of a power, resolved — cyberpunk E8/2.23.2, 3.17.2, 10.23: « A friendly Unit has +1 power for each
 * friendly face-up Legend while fighting rival Units this turn » (Synapse Burnout), « this Unit has +5 power this turn
 * » (Goro Takemura: Losing His Way) — the piece is its `actor` (chosen, or « this »), the power given for its duration
 * like [`give`](GiveHandler.php#give), its `forEach` counted at the resolution (`countedAt: resolution`, FAQ A252: the
 * face-up Legends of the Legends area and of the field), its `while` the moment it counts (11.4.2.1). « While fighting
 * rival Units »: the opposing Unit of a fight is always a rival one (9.16), so `object` adds nothing.
 *
 * A persistent `have` (« … this Unit has {Adrenaline} ») is no instruction resolved: `Persistent\PersistentForms`.
 */
final readonly class HaveHandler implements VerbHandler
{
    public function verb(): string
    {
        return 'have';
    }

    public function unread(Effect $node): ?string
    {
        $power = $node->fields['power'] ?? null;
        if (!\is_array($power) || !\is_int($power['value'] ?? null) || 1 !== \count($power)) {
            return 'have: its power';
        }
        if (null === PowerGift::duration($node)) {
            return 'have: its duration';
        }
        if (isset($node->fields['forEach']) !== ('resolution' === ($node->fields['countedAt'] ?? null))) {
            return 'have: when it counts';
        }
        $while = $node->fields['while'] ?? null;
        $object = $node->fields['object'] ?? null;
        if ((null !== $while && null === EffectWhile::tryFrom((string) $while))
            || (null !== $object && !('while_fighting' === $while && PersistentForms::rivalUnits($object)))) {
            return 'have: while it applies';
        }
        $actor = Designated::role($node, 'actor');
        if (null === $actor || (!PersistentForms::self($actor) && null === TargetSpan::of($actor))) {
            return 'have: its piece';
        }

        return NodeForm::unread($node, ['actor', 'power', 'duration', 'while', 'object', 'forEach', 'countedAt']);
    }

    public function roles(Effect $node): array
    {
        return null === TargetSpan::of(Designated::role($node, 'actor')) ? [] : ['actor'];
    }

    public function resolve(Resolving $context, Effect $node, string $at): Resolved
    {
        $amount = (int) ($node->fields['power']['value'] ?? 0);
        if (isset($node->fields['forEach'])) {
            $amount *= Counted::times($context, $node, $at);
        }
        $ids = (new Designated($context))->cards($context, $node, $at, 'actor');
        $while = EffectWhile::tryFrom((string) ($node->fields['while'] ?? ''));

        return PowerGift::given($context, $node, $at, $ids, $amount, $while);
    }
}
