<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;

/**
 * <a id="add"></a>
 * The verb `add … to your hand` — cyberpunk E8/2.14: the cards moved from where they lie to their owner's hand
 * (5.4), face down, last; a Unit's Gears with it (4.12). The glossary has no entry for « add »: 5.5.8 and 7.9.1 read it
 * as the move to the hand, and no line of the corpus adds anywhere else (`to: hand`).
 *
 * **What**: a choice among the cards an earlier instruction met — searched (`source`, ADR 0537: « Add 1 to your
 * hand »), trashed (`source: among_them`, « Add a Unit from among them ») —, a choice in an area named (`from:
 * [trash]`, « Add another Unit from your trash », « add 1 BRAINDANCE Program from your trash »: a Tag, 3.13), or the
 * pieces of an antecedent (« Reveal a Gear and add it to your hand »). Its binding lists the cards added.
 *
 * **« You may add 1 more for each friendly min Gig »** (E8/2.23.1, Three Mouths, One Desire): `amount.more` adds to the
 * hand the add before it added to, as many cards as `forEach` counts at the resolution
 * ([`EffectOffer`](../../Request/Effect/EffectOffer.php#l-offre)), among the cards searched still in the deck (the
 * first one added is no longer there, `Request\Effect\PrintedTargets`).
 */
final readonly class AddHandler implements VerbHandler
{
    private const array KEYS = ['target', 'source', 'from', 'to', 'amount', 'forEach', 'countedAt'];

    public function verb(): string
    {
        return 'add';
    }

    public function unread(Effect $node): ?string
    {
        $more = ['more' => true] === ($node->fields['amount'] ?? null);
        if ('hand' !== ($node->fields['to'] ?? ($more ? 'hand' : null))) {
            return 'add: where to';
        }
        if (isset($node->fields['amount']) && !$more
            || isset($node->fields['forEach']) !== ('resolution' === ($node->fields['countedAt'] ?? null))) {
            return 'add: its amount';
        }

        return NodeForm::unread($node, self::KEYS);
    }

    public function roles(Effect $node): array
    {
        return NodeForm::chosen($node);
    }

    public function resolve(Resolving $context, Effect $node, string $at): Resolved
    {
        $cards = (new Designated($context))->cards($context, $node, $at);
        [$state, $moved] = Moves::move($context->state, $cards, 'hand', null, $context->cards);

        return new Resolved($state, [] === $cards ? null : new Binding($at, $cards), ['moved' => $moved]);
    }
}
