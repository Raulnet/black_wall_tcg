<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;

/**
 * <a id="discard"></a>
 * The verb `discard` — cyberpunk E8/2.14. The glossary has no entry for it (chapter 11): it is read literally, the
 * card moved from its player's hand to its owner's trash, face up, on top (5.9.3, 5.9.4) — the one area a card is
 * discarded from and to in every line the corpus prints.
 *
 * **Who discards** is the actor (10.2.2): the controller (« Discard 1 »), the Rival (« A Rival discards 1 », « that
 * Rival discards 1 more ») — who then chooses the card in their own hand, the request asked to them (`Chooser`) —, or
 * each player (« Each player discards their hand », the turn player first). **What** is a choice of the hand
 * (`target.count`, `types`, `filters`: « discard 2 Programs »), as many as there are (10.2.1, 10.31.2) — a hand is
 * hidden, so a criterion lets the seat find nothing (5.3.2.4.1) —, or a whole hand (`ref: their`). `amount.more`
 * (« 1 more ») is the count of its target. Its binding lists the cards discarded; none, none (10.6.1).
 */
final readonly class DiscardHandler implements VerbHandler
{
    private const array KEYS = ['actor', 'target', 'amount'];

    public function verb(): string
    {
        return 'discard';
    }

    public function unread(Effect $node): ?string
    {
        $amount = $node->fields['amount'] ?? null;
        if (null !== $amount && ['more' => true] !== $amount) {
            return 'discard: its amount';
        }

        return Actor::unread($node) ?? NodeForm::unread($node, self::KEYS);
    }

    public function roles(Effect $node): array
    {
        return NodeForm::chosen($node);
    }

    public function resolve(Resolving $context, Effect $node, string $at): Resolved
    {
        $cards = (new Designated($context))->cards($context, $node, $at);
        [$state, $moved] = Moves::move($context->state, $cards, 'trash', null, $context->cards);

        return new Resolved($state, [] === $cards ? null : new Binding($at, $cards), ['moved' => $moved]);
    }
}
