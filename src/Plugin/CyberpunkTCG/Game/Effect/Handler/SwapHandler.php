<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\Event\Occurrence;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\TargetForms;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;

/**
 * <a id="swap"></a>
 * The verb `swap` — cyberpunk E8/2.16, 6.7: « You may swap a friendly Gig with a rival Gig » (MaxTac AV). The friendly
 * die is chosen, then the rival one (10.32, FAQ A115: the player chooses both); both move **at the same time**, each
 * to the end of the other Gig area, each keeping its value (6.7.1) and its owner (1.7.3) — its controller is the seat
 * whose area now holds it, and both Street Creds follow. **A swap is not a steal** (6.7.2, FAQ A114): it triggers
 * nothing a steal triggers. With no die on one side there is no swap (FAQ A113): a « may » is not offered
 * (`EffectOffer::possible()`), a mandatory one does nothing.
 */
final readonly class SwapHandler implements VerbHandler
{
    public function verb(): string
    {
        return 'swap';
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
        $one = GigTarget::die($context, $node, $at, 'target');
        $other = GigTarget::die($context, $node, $at, 'object');
        if (null === $one || null === $other || $one[0] === $other[0]) {
            return new Resolved($context->state, null); // FAQ A113: no swap without a die on each side
        }
        [$from, $die] = $one;
        [$to, $theirs] = $other;
        $state = GigMoves::moved(GigMoves::moved($context->state, $from, $to, $die), $to, $from, $theirs);
        $dice = [
            ['die' => GigMoves::identity($die), 'value' => $die->value, 'seat' => $from],
            ['die' => GigMoves::identity($theirs), 'value' => $theirs->value, 'seat' => $to],
        ];
        $event = new Occurrence('swap', $context->effect()->controller, dice: $dice);
        $heard = $context->triggering?->heard($state, $event);

        return new Resolved(
            $heard->state ?? $state,
            new Binding($at, dice: [GigMoves::identity($die), GigMoves::identity($theirs)]),
            ['gigs' => [
                GigMoves::seen($die, $from, $to, $die->value),
                GigMoves::seen($theirs, $to, $from, $theirs->value),
            ], ...(null === $heard ? [] : ['pending' => $heard->count])],
            $heard->skipped ?? [],
        );
    }
}
