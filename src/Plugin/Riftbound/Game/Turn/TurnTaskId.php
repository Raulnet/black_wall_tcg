<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Turn;

use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Step;

/**
 * The **Outstanding Tasks** of a turn (rules 315-317), as a closed vocabulary — one case per
 * position of the turn that the rules make something outstanding at.
 *
 * It is an enum for the reason every vocabulary in this project is one: these identifiers cross
 * an HTTP boundary and end up in a browser, which must not receive a name it can be surprised by.
 * A `kind` the front does not know is a loud error there (`AwaitingKind`), and the same has to
 * hold for what the engine says it just did.
 *
 * **Seven cases for eight positions**, and the missing one is the point: the Main Phase (316) has
 * no Outstanding Task, it has a player. `at()` therefore returns `null` there rather than a
 * "do nothing" case, so that "nobody has to act" and "somebody has to decide" cannot be confused
 * by a caller matching on this enum.
 *
 * **Two cases do nothing today and are still cases.** 315.2.a.1 and 317.1.a say game effects take
 * place, and there is no `EffectExecutor` for them to take place in. Naming them costs a snapshot
 * each and buys the thing this project keeps paying for elsewhere: a loss that is visible. A
 * turn that skipped straight from Awaken to Scoring would look complete, and the day triggered
 * abilities arrive nobody would know where they were supposed to go.
 */
enum TurnTaskId: string
{
    /** 315.1.b — the Turn Player readies everything they control (415.3.a). */
    case AwakenReady = 'awaken:ready';

    /** 315.2.a.1 — at the start of Beginning Phase game effects take place. No producer. */
    case BeginningEffects = 'beginning:effects';

    /** 315.2.b.2 — the Turn Player Holds all Battlefields they Control (469.2). */
    case BeginningHold = 'beginning:hold';

    /** 315.3.b — the Turn Player channels 2 runes from their Rune Deck (430). */
    case ChannelRunes = 'channel:runes';

    /** 315.4.b — the Turn Player draws 1, Burning Out if they cannot (431). */
    case DrawCard = 'draw:card';

    /** 317.1.a — at the end of the turn game effects take place. No producer. */
    case EndingEffects = 'ending:effects';

    /** 317.2 — the Expiration Step, then 317.3 hands the turn over. */
    case EndingExpiration = 'ending:expiration';

    public function phase(): Phase
    {
        return match ($this) {
            self::AwakenReady => Phase::Awaken,
            self::BeginningEffects, self::BeginningHold => Phase::Beginning,
            self::ChannelRunes => Phase::Channel,
            self::DrawCard => Phase::Draw,
            self::EndingEffects, self::EndingExpiration => Phase::Ending,
        };
    }

    public function step(): ?Step
    {
        return match ($this) {
            self::BeginningEffects => Step::Beginning,
            self::BeginningHold => Step::Scoring,
            self::EndingEffects => Step::Ending,
            self::EndingExpiration => Step::Expiration,
            default => null,
        };
    }

    /** The rule that makes this task Outstanding — what the screen prints in its `.rb-ruleref` chip. */
    public function rule(): string
    {
        return match ($this) {
            self::AwakenReady => '315.1.b',
            self::BeginningEffects => '315.2.a.1',
            self::BeginningHold => '315.2.b.2',
            self::ChannelRunes => '315.3.b',
            self::DrawCard => '315.4.b',
            self::EndingEffects => '317.1.a',
            self::EndingExpiration => '317.2',
        };
    }

    /**
     * Whether this task has anything to act on in this engine.
     *
     * **`false` is a measurement, not a shrug.** It is the same discipline `AwaitingKind::
     * hasProducer()` applies to the other side of the contract, and it is what lets a caller —
     * or a test — count how much of a turn is real without reading seven docblocks.
     */
    public function hasProducer(): bool
    {
        return match ($this) {
            self::BeginningEffects, self::EndingEffects => false,
            default => true,
        };
    }

    /**
     * The task Outstanding at a position of the turn, or `null` where the rules put a player
     * instead — which today is the Main Phase alone (316.5.a, Discretionary Actions).
     */
    public static function at(Phase $phase, ?Step $step): ?self
    {
        foreach (self::cases() as $task) {
            if ($task->phase() === $phase && $task->step() === $step) {
                return $task;
            }
        }

        return null;
    }
}
