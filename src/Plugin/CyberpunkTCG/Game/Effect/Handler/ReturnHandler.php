<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="return"></a>
 * The verb `return … to its owner's hand` — cyberpunk E8/2.14, the one line of the corpus (Modded Kusanagi): the
 * source, while it still lies in the field, moved to its owner's hand with its equipped Gears, which are no longer
 * equipped there (4.12, 4.12.1 and their example). A source that already left the field returns nothing (10.6.1).
 */
final readonly class ReturnHandler implements VerbHandler
{
    public function verb(): string
    {
        return 'return';
    }

    public function unread(Effect $node): ?string
    {
        if ('hand' !== ($node->fields['to'] ?? null) || 'owner' !== ($node->fields['zoneOwner'] ?? 'owner')) {
            return 'return: where to';
        }

        return NodeForm::unread($node, ['target', 'to', 'zoneOwner']);
    }

    public function roles(Effect $node): array
    {
        return NodeForm::chosen($node);
    }

    public function resolve(Resolving $context, Effect $node, string $at): Resolved
    {
        $cards = array_values(array_filter(
            (new Designated($context))->cards($context, $node, $at),
            static fn (string $id): bool => ZoneKind::Field === $context->state->seat(
                (int) $context->state->controllerOf($id),
            )->zoneOf($id),
        ));
        [$state, $moved] = Moves::move($context->state, $cards, 'hand', null, $context->cards);

        return new Resolved($state, [] === $cards ? null : new Binding($at, $cards), ['moved' => $moved]);
    }
}
