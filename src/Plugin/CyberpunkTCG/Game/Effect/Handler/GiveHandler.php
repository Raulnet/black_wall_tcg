<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\GivenEffects;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\TargetSpan;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;

/**
 * <a id="give"></a>
 * The verb `give` of a power — cyberpunk E8/2.15: « Give a friendly Unit +2 power this turn », « Give this Unit +2
 * power this turn for each friendly Gig with an even value » — `power.value` signed (« -1 power »), times the pieces
 * `forEach` counts at the resolution (`countedAt: resolution`), [given for its duration](PowerGift.php).
 *
 * **A keyword given** (E8/2.22, 11.26): « Give a friendly Unit with cost 4 or less {Blocker} this turn », « Give
 * another friendly Unit … {Adrenaline} this turn » — {Adrenaline} or {Blocker}, no power, written as an effect with a
 * duration whose `amount` is `null` ([`PowerGift::keyword()`](PowerGift.php#un-mot-clef-donne)); the reader of a
 * piece's keywords reads it from the node at `at` (`Effect\Persistent\Persistents::hasKeyword()`).
 *
 * **These effects** (E8/2.23.2): « Give a friendly Unit these effects » binds the Unit chosen; the executor resolves
 * the options ([`GivenEffects`](../GivenEffects.php#ces-effets)).
 *
 * What it does not read, each named so that its line stays skipped: another keyword, a duration the engine does not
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
            $given = \in_array($node->fields['keyword'], ['adrenaline', 'blocker'], true)
                && null !== PowerGift::duration($node);

            return $given ? NodeForm::unread($node, ['target', 'keyword', 'duration']) : 'give: a keyword';
        }
        if (GivenEffects::is($node)) { // E8/2.23.2: its options are read by `Effect\Handlers`
            return null === TargetSpan::of(Designated::role($node, 'target')) ? 'give: these effects, to what'
                : NodeForm::unread($node, ['target', 'object', 'options']);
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
        if (GivenEffects::is($node)) { // E8/2.23.2: the Unit chosen; the executor walks its options
            $ids = (new Designated($context))->cards($context, $node, $at);

            return new Resolved($context->state, [] === $ids ? null : new Binding($at, $ids));
        }
        if (isset($node->fields['keyword'])) {
            return PowerGift::keyword($context, $node, $at, (new Designated($context))->cards($context, $node, $at));
        }
        $amount = (int) ($node->fields['power']['value'] ?? 0);
        if (isset($node->fields['forEach'])) {
            $amount *= Counted::times($context, $node, $at);
        }
        $ids = (new Designated($context))->cards($context, $node, $at);

        return PowerGift::given($context, $node, $at, $ids, $amount);
    }
}
