<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Handler;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolved;
use App\Plugin\CyberpunkTCG\Game\Effect\Resolving;
use App\Plugin\CyberpunkTCG\Game\Effect\VerbHandler;
use App\Plugin\CyberpunkTCG\Game\State\Effect\Binding;

/**
 * <a id="reroll"></a>
 * The verb `reroll` — cyberpunk E8/2.16: « you may ignore the result and reroll it once » (Kerry Eurodyne: Axe,
 * Attitude, Audience). The rulebook has no glossary entry for it: read as a roll (6.2, 6.2.6, 8.6.5.2) of a die in
 * play, its new value drawn from the game's chance like the roll in of the Start Phase (`Turn\RollIn`, ADR 0688:
 * `between(1, sides)`, ONE draw, so a game replays to the byte), the die kept in its place and with its owner.
 * `frequency: once` is the instruction itself: it rerolls once.
 *
 * The same value rolled again is a reroll all the same (a roll is not an adjustment, 6.4.3 does not apply): the die is
 * bound. An engine composed without its chance cannot roll and throws.
 */
final readonly class RerollHandler implements VerbHandler
{
    public function verb(): string
    {
        return 'reroll';
    }

    public function unread(Effect $node): ?string
    {
        $frequency = $node->fields['frequency'] ?? 'once';
        if ('once' !== $frequency) {
            return 'reroll: its frequency';
        }

        return GigTarget::unread($node, 'target') ?? NodeForm::unread($node, ['target', 'frequency']);
    }

    public function roles(Effect $node): array
    {
        return NodeForm::chosen($node);
    }

    public function resolve(Resolving $context, Effect $node, string $at): Resolved
    {
        $located = GigTarget::die($context, $node, $at, 'target');
        if (null === $located) {
            return new Resolved($context->state, null);
        }
        [$seat, $die] = $located;
        $chance = $context->chance ?? throw new \LogicException('A reroll draws from the chance of the game (6.2).');
        $rolled = $chance->between($context->state, 1, $die->shape->sides());

        return new Resolved(
            GigMoves::valued($rolled->state, $seat, $die, $rolled->value),
            new Binding($at, dice: [GigMoves::identity($die)]),
            ['gigs' => [GigMoves::seen($die, $seat, $seat, $rolled->value)]],
        );
    }
}
