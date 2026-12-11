<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;

/**
 * <a id="bottom-deck"></a>
 * The verb `bottom-deck` — cyberpunk E8/2.14, 11.15: the cards put at the bottom of their OWNER's deck (11.15.1.2),
 * face down (11.15.1.1), **in a random order** when two or more go at once (11.15.1, 11.15.1.3), drawn from the game's
 * chance — the order is never a choice: no card of the corpus prints « in any order » (11.15.2), so no request is
 * asked; one card alone draws nothing.
 *
 * **What**: « the rest » — the cards the line searched still in the deck (FAQ A250, A283) —, or a Unit of the field
 * chosen by the controller of the effect (« bottom-deck a rival unequipped Unit », FAQ A155), its Gears with it, in
 * the same random order (4.12, 4.12.3). Its binding lists the cards bottom-decked, Gears aside.
 *
 * **Not read**: « Bottom-deck it after you play it » (the link `after`, the executor's) and « bottom-deck this Unit »
 * of a Gear (`designates: equipped_card`), each named.
 */
final readonly class BottomDeckHandler implements VerbHandler
{
    public function verb(): string
    {
        return 'bottom_deck';
    }

    public function unread(Effect $node): ?string
    {
        if (!\in_array($node->fields['order'] ?? 'random', ['random'], true)) {
            return 'bottom_deck: its order';
        }

        return NodeForm::unread($node, ['target', 'order']);
    }

    public function roles(Effect $node): array
    {
        return NodeForm::chosen($node);
    }

    public function resolve(Resolving $context, Effect $node, string $at): Resolved
    {
        $cards = (new Designated($context))->cards($context, $node, $at);
        [$state, $moved] = Moves::move($context->state, $cards, 'bottom', $context->chance, $context->cards);

        return new Resolved($state, [] === $cards ? null : new Binding($at, $cards), ['moved' => $moved]);
    }
}
