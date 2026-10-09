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
 * **Eight cases for eight positions, and one position that is both.** The Main Phase used to be
 * the one position with no Outstanding Task; 316.2 says otherwise, and the correction is the
 * subtlety of this enum:
 *
 * ```
 * 316.2. The following Tasks become Outstanding in the specified order:
 * 316.3. 1. Each player's Rune Pool empties. Any unspent Energy and Power are lost.
 * 316.5. The Main Phase has no defined structure.
 * ```
 *
 * So the Main Phase owes a Task *and then* waits on a player, at the same position of the turn.
 * `at()` cannot tell those two moments apart — they differ by what has happened, not by where the
 * turn is — which is why `MainRunePool` is the one case whose Outstandingness is a question for
 * the **board** (`Boardgame::mainPhaseIsOpen()`) and why `advancesPosition()` exists: carrying it
 * out does not move the turn on, it opens the phase it is already in.
 *
 * **Two cases do nothing today and are still cases.** 315.2.a.1 and 317.1.a say game effects take
 * place, and there is no `EffectExecutor` for them to take place in. Naming them costs a snapshot
 * each and buys the thing this project keeps paying for elsewhere: a loss that is visible. A
 * turn that skipped straight from Awaken to Scoring would look complete, and the day triggered
 * abilities arrive nobody would know where they were supposed to go.
 */
enum TurnTaskId: string
{
    /** 315.1.b — the Turn Player readies everything they control (416.3.a). */
    case AwakenReady = 'awaken:ready';

    /** 315.2.a.1 — at the start of Beginning Phase game effects take place. No producer. */
    case BeginningEffects = 'beginning:effects';

    /** 315.2.b.2 — the Turn Player Holds all Battlefields they Control (471.2). */
    case BeginningHold = 'beginning:hold';

    /** 315.3.b — the Turn Player channels 2 runes from their Rune Deck (431). */
    case ChannelRunes = 'channel:runes';

    /** 315.4.b — the Turn Player draws 1, Burning Out if they cannot (432). */
    case DrawCard = 'draw:card';

    /**
     * 316.3 — every player's Rune Pool empties as the Main Phase opens (167).
     *
     * **Its effect became observable with 164.2 and not before.** Nothing could put a resource
     * into a Rune Pool while the only two emptyings were 317.2.d and this one, so the task
     * would have been an empty case like the two below. The Main Phase now offers two abilities
     * that fill a pool, and this is the bound the rules put on floating Energy across a turn.
     */
    case MainRunePool = 'main:rune_pool';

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
            self::MainRunePool => Phase::Main,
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
            self::MainRunePool => '316.3',
            self::EndingEffects => '317.1.a',
            self::EndingExpiration => '317.2',
        };
    }

    /**
     * Does carrying this out move the turn to its next position?
     *
     * `false` for `MainRunePool` alone, and it is 316.2 read literally: the Task becomes
     * Outstanding *within* the Main Phase, so performing it opens that phase rather than
     * leaving it. A turn that advanced here would skip the Main Phase entirely — the one
     * position of a turn where a player has anything to say.
     */
    public function advancesPosition(): bool
    {
        return $this !== self::MainRunePool;
    }

    /**
     * Whether this task has anything to act on in this engine.
     *
     * **`false` is a measurement, not a shrug.** It is the same discipline `AwaitingKind::
     * hasProducer()` applies to the other side of the contract, and it is what lets a caller —
     * or a test — count how much of a turn is real without reading seven docblocks.
     *
     * <a id="il-nen-reste-quune"></a>
     * **⚠️ And NONE is left since 2026-09-04 (task-60).** `BeginningEffects` (315.2.a.1) emits
     * `beginning_phase_started`, the Trigger Condition of `[Temporary]` (816.1.c, task-57), and
     * `EndingEffects` (317.1.a) emits `ending_step_started` — the moment ten corpus cards name
     * when they say "at the end of your turn", which the grammar filed under rule 318's Cleanup
     * until task-60 (`GameEvent::EndingStepStarted` `#pas-le-cleanup`). Every task of the turn
     * therefore has a producer, and this method answers `true` everywhere.
     *
     * **It is kept rather than deleted**, and the `match` with it: a task added tomorrow without a
     * producer must be able to SAY so, which is the whole point of a method a test can count.
     */
    public function hasProducer(): bool
    {
        return match ($this) {
            default => true,
        };
    }

    /**
     * The task the rules attach to a position of the turn, or `null` where they attach none.
     *
     * **This is a question about the turn's structure and not about the board**, which is why
     * `MainRunePool` comes back from here even once it has been carried out. Whether it is still
     * *Outstanding* is `RiftboundTurnEngine::outstanding()`'s answer, and it needs the board to
     * give it (316.2 puts the Task inside the phase, not before it). Every other case is
     * Outstanding exactly when the turn stands there.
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
