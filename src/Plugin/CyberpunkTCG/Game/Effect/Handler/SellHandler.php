<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;

/**
 * <a id="sell"></a>
 * The verb `sell` — cyberpunk E8/2.23.5, 11.12.1: « Sell the top card of your deck » (Bootleg Black Sapphire Show).
 * Each card designated becomes an Eddie of its owner: it enters the Eddies area **face down and ready** (11.12.1.1,
 * 11.12.2.1, ADR 0690), last, one card at a time (11.12.1.2), without a Sell Tag needed and without being revealed
 * (FAQ A50, A51). It is not the « Sell for Turn » action (11.12.2.2, ADR 0526, FAQ A52, A53): `soldThisTurn` is not
 * touched. Its binding lists the cards sold; none, none (10.6.1).
 */
final readonly class SellHandler implements VerbHandler
{
    public function verb(): string
    {
        return 'sell';
    }

    public function unread(Effect $node): ?string
    {
        return isset($node->fields['target']) ? NodeForm::unread($node, ['target']) : 'sell: its target';
    }

    public function roles(Effect $node): array
    {
        return NodeForm::chosen($node);
    }

    public function resolve(Resolving $context, Effect $node, string $at): Resolved
    {
        $cards = (new Designated($context))->cards($context, $node, $at);
        [$state, $moved] = Moves::move($context->state, $cards, 'eddies', null, $context->cards);

        return new Resolved($state, [] === $cards ? null : new Binding($at, $cards), ['moved' => $moved]);
    }
}
