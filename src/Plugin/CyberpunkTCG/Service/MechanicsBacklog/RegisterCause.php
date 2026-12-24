<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\MechanicsBacklog;

/**
 * <a id="les-causes"></a>
 * Why the engine skips a line of ability, as its tracked register names it — the closed vocabulary the Rust engine
 * writes under `causes` (`native/cyberpunk/src/coverage/mod.rs`, `Cause`), in its order. What this side reads of the
 * register, and no more: which cause a line gets is the engine's to say (cyberpunk E12/3.5).
 *
 * - `unparsed` — a node of the line is not read by the compiler;
 * - `bearer_unsaid` — a line of a Gear whose bearer the CardAst leaves unsaid;
 * - `genre` to `duration` — a capability of that dimension the line carries and the engine does not execute;
 * - `form` — every capability is executed, but a handler does not read one form of it.
 *
 * {@see named()} throws on a value outside the vocabulary.
 */
enum RegisterCause: string
{
    case Unparsed = 'unparsed';
    case BearerUnsaid = 'bearer_unsaid';
    case Genre = 'genre';
    case Trigger = 'trigger';
    case Event = 'event';
    case Keyword = 'keyword';
    case Node = 'node';
    case Condition = 'condition';
    case Verb = 'verb';
    case Duration = 'duration';
    case Form = 'form';

    public static function named(string $cause): self
    {
        return self::tryFrom($cause) ?? throw new \InvalidArgumentException(sprintf(
            '« %s » is not a cause of the register: %s.',
            $cause,
            implode(', ', array_column(self::cases(), 'value')),
        ));
    }
}
