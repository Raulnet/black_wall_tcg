<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Coverage;

use App\Plugin\CyberpunkTCG\Game\Ability\Dimension;

/**
 * <a id="les-causes"></a>
 * Why the engine skips a line of ability — cyberpunk E8/1.6, the closed vocabulary of the register. A line skipped
 * names ONE cause, the first of this order that holds; the register lists everything it misses besides (`missing`):
 *
 * - `unparsed` — a node of the line is not read by the compiler: nothing can execute it until the grammar does;
 * - `bearer_unsaid` — a line of a Gear whose bearer the artifact leaves unsaid, its question recorded;
 * - `genre`, `trigger`, `event`, `keyword`, `node`, `condition`, `verb`, `duration` — a capability of that
 *   {@see Dimension} the line carries and the engine does not execute (`EngineCapabilities`);
 * - `form` — every capability it carries is executed, but a handler does not read one form of it (`Effect\Handlers::
 *   unread()`, E8/2.13): « draw 1 for each … », a comparison by `difference`. The line stays skipped, whole.
 *
 * {@see named()} throws on a value outside the vocabulary.
 */
enum SkipCause: string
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

    public static function of(Dimension $dimension): self
    {
        return self::from($dimension->value);
    }

    /** Its rank: a line names the cause of lowest rank among those that hold. */
    public function rank(): int
    {
        return (int) array_search($this, self::cases(), true);
    }
}
