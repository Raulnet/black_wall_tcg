<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\PrintedTargets;

/**
 * <a id="give"></a>
 * The verb `give` of a power — cyberpunk E8/2.15: « Give a friendly Unit +2 power this turn », « Give this Unit +2
 * power this turn for each friendly Gig with an even value » — `power.value` signed (« -1 power »), times the pieces
 * `forEach` counts at the resolution (`countedAt: resolution`), [given for its duration](PowerGift.php).
 *
 * What it does not read, each named so that its line stays skipped: a keyword given (`keyword`, « {Blocker} this
 * turn » — the fiche 2.22), « these effects » (`object`, `options` — the fiche 2.17), a duration the engine does not
 * end, a `forEach` whose form `Request\Effect\TargetForms` does not read (« each of its equipped Gears »).
 */
final readonly class GiveHandler implements VerbHandler
{
    public function verb(): string
    {
        return 'give';
    }

    public function unread(Effect $node): ?string
    {
        if (isset($node->fields['keyword'])) {
            return 'give: a keyword';
        }
        if (isset($node->fields['object']) || isset($node->fields['options'])) {
            return 'give: these effects';
        }
        $power = $node->fields['power'] ?? null;
        if (!\is_array($power) || !\is_int($power['value'] ?? null) || 1 !== \count($power)) {
            return 'give: its power';
        }
        if (null === PowerGift::duration($node)) {
            return 'give: its duration';
        }
        if (isset($node->fields['forEach']) !== ('resolution' === ($node->fields['countedAt'] ?? null))) {
            return 'give: when it counts';
        }

        return NodeForm::unread($node, ['target', 'power', 'duration', 'forEach', 'countedAt']);
    }

    public function roles(Effect $node): array
    {
        return NodeForm::chosen($node);
    }

    public function resolve(Resolving $context, Effect $node, string $at): Resolved
    {
        $amount = (int) ($node->fields['power']['value'] ?? 0);
        if (isset($node->fields['forEach'])) {
            $amount *= \count((new PrintedTargets($context->cards))->candidates(
                $context->state,
                Designated::asked($context, $node, $at),
                'forEach',
            )->designations);
        }
        $ids = (new Designated($context))->cards($context, $node, $at);

        return PowerGift::given($context, $node, $at, $ids, $amount);
    }
}
