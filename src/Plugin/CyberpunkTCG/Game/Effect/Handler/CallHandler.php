<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\Board;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;
use App\Plugin\CyberpunkTCG\Game\Turn\CallALegend;

/**
 * <a id="call"></a>
 * The verb `call` — cyberpunk E8/2.23, 11.14: « You may Call a Legend for free » (Tyger's Whisper, T-Bug). It IS the
 * game action Call a Legend (11.14.1), paid nothing, so it is written once, by
 * [`Turn\CallALegend::flipped()`](../../Turn/CallALegend.php#appeler): the Legend flipped face up in its orientation
 * (11.14.1.3), kept as the seat's call of the turn, its {CALL} pending (11.14.1.4). **Once per turn** (11.14.2, FAQ
 * A209, A275): the candidates are the controller's face-down Legends of its Legends area (11.14.1.1), none once it
 * has called this turn (`Request\Effect\PrintedTargets`); a call by effect during the Rival's turn is one (FAQ A274),
 * and a call declined does not make a later one free (FAQ A64, A273).
 *
 * Only « for free » is read: a call by effect that would pay its 1 €$ is named unread (none in the corpus).
 */
final readonly class CallHandler implements VerbHandler
{
    public function verb(): string
    {
        return 'call';
    }

    public function unread(Effect $node): ?string
    {
        if (!\is_array($node->fields['target'] ?? null)) {
            return 'call: its target';
        }
        if (true !== ($node->fields['free'] ?? null)) {
            return 'call: its cost';
        }

        return NodeForm::unread($node, ['target', 'free']);
    }

    public function roles(Effect $node): array
    {
        return NodeForm::chosen($node);
    }

    public function resolve(Resolving $context, Effect $node, string $at): Resolved
    {
        $triggering = $context->triggering ?? throw new \LogicException('A call meets {CALL}: no Triggering.');
        $seat = $context->effect()->controller;
        $owner = $context->state->seat($seat);
        foreach ((new Designated($context))->cards($context, $node, $at) as $id) {
            $legend = Board::card($owner, ZoneKind::Legends, $id);
            if (null === $legend || $legend->faceUp || null !== $owner->calledThisTurn) {
                continue; // 11.14.1.1, 11.14.2: a friendly face-down Legend, once per turn
            }
            $reached = CallALegend::flipped($triggering, $context->state, $seat, $legend);

            return new Resolved(
                $reached->state,
                new Binding($at, [$id]),
                ['called' => ['card' => $id, 'pending' => $reached->count]],
                $reached->skipped,
            );
        }

        return new Resolved($context->state, null);
    }
}
