<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;

/**
 * <a id="choose"></a>
 * The verb `choose` of a card type — cyberpunk E8/2.23.1, 10.31: « At the end of your turn, choose a card type »
 * (Misty Olszewski). The choice is made when the effect says so (10.31): `choose_option` asked to its controller
 * (`Request\Effect\EffectOffer`, the four types in `CardType` order — FAQ A176: Legend is one), its answer bound at
 * `{at}.target` by its rank. Resolving does nothing more: its binding at `{at}` repeats the type chosen, which « the
 * chosen type » reads (`IsCondition`). Any other choice (a choice of options is a node, `choice`, E8/2.17) is named
 * unread.
 */
final readonly class ChooseHandler implements VerbHandler
{
    public function verb(): string
    {
        return 'choose';
    }

    /** Whether the instruction asks its choice as an option (`choose_option`) rather than a target. */
    public static function asksOption(Effect $node): bool
    {
        $target = Designated::role($node, 'target');

        return 'choose' === $node->verb && ['card_type'] === ($target['types'] ?? null)
            && 'a' === ($target['quantifier'] ?? null);
    }

    public function unread(Effect $node): ?string
    {
        if (!self::asksOption($node)) {
            return 'choose: its target';
        }
        $extra = array_diff(array_keys($node->fields), ['kind', 'verb', 'text', 'modality', 'link', 'target']);

        return [] === $extra ? null : sprintf('choose: « %s »', implode(', ', $extra));
    }

    public function roles(Effect $node): array
    {
        return ['target'];
    }

    public function resolve(Resolving $context, Effect $node, string $at): Resolved
    {
        $option = $context->bound($at . '.target')?->option;
        $type = null === $option ? null : (CardType::cases()[$option] ?? null);

        return new Resolved(
            $context->state,
            null === $type ? null : new Binding($at, option: $option),
            ['chosen' => $type?->value],
        );
    }
}
