<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Turn;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Action\Channel;
use App\Plugin\Riftbound\Game\Action\ExpireTurn;
use App\Plugin\Riftbound\Game\Action\ReadyAll;
use App\Plugin\Riftbound\Game\Action\ScoreHolds;
use App\Plugin\Riftbound\Game\Action\TurnDraw;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Cleanup\CleanupTrigger;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;

/**
 * The structure of a turn (rules 314-317), as a **pure function of a `Boardgame`** — rule 118 and
 * everything it starts.
 *
 * <a id="pure"></a>
 * **No repository, no session, no snapshot.** `.agent/roadmap.md` calls the turn engine a pure
 * function rather than a workflow, and this is where that decision is spent: this class reads a
 * board, mutates it, and returns what it did. The seat-by-seat HTTP path and the simulator can
 * therefore cross the *same* object, which is the iso constraint
 * (`document/deck-analyse/limits.md#iso`) that keeps a measurement and a real game comparable.
 *
 * **It answers two questions and performs two things**, and the split between them is the whole
 * contract of `docs/getdesign.md` §12.12:
 *
 * | | |
 * |---|---|
 * | `outstanding()` | what the rules make the engine do, with nobody deciding |
 * | `awaitedSeat()` | who the rules make decide, with the engine waiting |
 * | `perform()` | carry out the former |
 * | `pass()` | carry out the only decision the latter offers today (305) |
 *
 * The two questions are exclusive by construction: a position of the turn either has an
 * Outstanding Task (`TurnTaskId::at()`) or it is the Main Phase, never both. That is why a caller
 * never has to arbitrate between them, and why adding a third possibility means adding a position
 * rather than a flag.
 *
 * **Nothing happens before rule 118.** A board whose seats still owe their Mulligan has no
 * Outstanding Task and awaits nobody *here* — 117 is a step of the Setup Process, answered
 * elsewhere. Saying "no task" rather than "the Awaken Phase's task" is what stops a session from
 * readying a board that has not finished being dealt.
 */
final readonly class RiftboundTurnEngine
{
    /**
     * Rule 305 — "When there are no items on the Chain and the Turn Player cannot or chooses not
     * to perform any Discretionary Actions, the current phase or step of the turn ends."
     *
     * It is the *only* action the Main Phase offers today, and the identifier is deliberately not
     * `main:pass`: 305 ends "the current phase or step", so the day a Showdown or a Closed State
     * has a pass of its own, they are the same action taken at a different position.
     */
    public const PASS = 'pass';

    /**
     * Rule 315.3.b — "The Turn Player channels 2 runes from their Rune Deck." (431.4.a says it again). Public since
     * phase-3/E3 1.5 for ONE reader, `ModeParameters::baseRuneIncome()`: the base income an evaluator reads is this
     * very number, never a second `2` written elsewhere.
     */
    public const RUNES_PER_TURN = 2;

    public function __construct(
        private ReadyAll $readyAll,
        private ScoreHolds $scoreHolds,
        private Channel $channel,
        private TurnDraw $turnDraw,
        private ExpireTurn $expireTurn,
        private Cleanup $cleanup,
        // 369.1 / 315.3.b (task-195) — la tâche de la Channel Phase remplacée par une passive du Board
        // ({@see ProcedureReplacements} `#channeler-moins`). `null` : rien ne la remplace, un plateau monté à la main.
        private ?ProcedureReplacements $procedures = null,
    ) {
    }

    /**
     * The task the rules make Outstanding right now, or `null` when nothing is — because the game
     * is over, because the Setup Process is not finished, or because the Main Phase is waiting on
     * a player.
     */
    public function outstanding(Boardgame $game): ?TurnTaskId
    {
        if (!$this->hasBegun($game)) {
            return null;
        }

        // 336 — a Chain exists, so the FEPR process has the floor and nothing of the turn is
        // Outstanding. 310.2 says the same thing from the other end: a Chain existing IS the Closed
        // State, and 335 only lets the turn "proceed to the next substep, step, phase, or turn"
        // once the Chain has emptied.
        //
        // **It used to read `oldestPending()` and that was the same answer for the wrong reason.**
        // A Pending item is not the only way to hold a Chain: since spells, an item can sit
        // Finalized while the Reactions window of 359.3.c is open. Reading emptiness rather than
        // pendingness is what stops a `[Reaction]` spell played on the opponent's turn (813.1.c.1)
        // from letting that turn draw its card in the middle of a Closed State.
        if (!$game->chainIsEmpty()) {
            return null;
        }

        // **335 — un Showdown ou un Combat en cours GÈLE le tour**, et la règle est écrite pour
        // être lue ainsi : « *If there are no Outstanding Tasks, no pending Chain Items, **no
        // ongoing Showdown or Combat**, and it is the Main Phase, the Turn Player receives
        // priority* ». Tant qu'il y en a un, ce sont les Steps of Combat qui ont le sol
        // (`CombatProcess::outstanding()` `#335`), exactement comme la Chain l'a juste au-dessus.
        if ($game->showdown() !== null) {
            return null;
        }

        $task = TurnPosition::of($game)->task();

        // 316.2/316.3 — the one task whose Outstandingness is a fact about the board rather than
        // about the position: it opens the Main Phase from inside it. See `TurnTaskId::at()`.
        return $task === TurnTaskId::MainRunePool && $game->mainPhaseIsOpen() ? null : $task;
    }

    /**
     * The seat the turn is waiting on, or `null` when the engine is the one who has to move.
     *
     * <a id="ordre"></a>
     * **It reads `Chain → Priority → the turn's task`, in that order** — the change
     * `.agent/roadmap.md` announced, and it is a change of *reading*, not a special case bolted
     * on. This method used to return the Turn Player because 316.5.b and 312.2.a agree in a
     * Neutral Open state, and the whole point of that note was that they stop agreeing the moment
     * a Chain exists.
     *
     * | The board says | Who is awaited | Rule |
     * |---|---|---|
     * | a **resolution is suspended** | the controller of the item that is resolving — see `#suspendue` | 420.3, 423.1.a |
     * | …and it has been answered | nobody: the engine resumes the resolution | 340.1 |
     * | **several abilities of one seat have triggered** | that seat, who orders them — see `#ordre-des-declenchements` | 383.3.d |
     * | …and only one has | nobody: the engine places it | 383.3 |
     * | a **card** is Pending on the Chain | its controller — a duty, not a right | 337.1 |
     * | a **Triggered Ability** is Pending | nobody: it has no steps of play — see `#capacite` | 383.3 |
     * | a Chain exists, all Finalized | whoever holds Priority — the Turn Player has no say in it | 309.1, 312.2.c/d |
     * | …and nobody holds it | nobody: every player has passed, the engine must resolve | 339.1, 340 |
     * | no Chain, an Outstanding Task | nobody: no player decides a task | 303, §12.12 |
     * | no Chain, the Main Phase | the Turn Player, and now *because* 312.2.a says so | 312.2.a, 316.5.b |
     *
     * <a id="capacite"></a>
     * **The second row is the exception this slice added, and it is not a special case bolted on.**
     * 337.1 makes the controller of the oldest Pending item "complete the steps of playing it" —
     * and a Triggered Ability has none. 383.3 puts it on the Chain already made: no cost to pay
     * (383.3.b's cost lives in the ability's own text, which the compiler refuses today), no choice
     * to make (383.3.a's "you may", likewise refused). Asking its controller anything would hang
     * the game on a question nobody has. `ChainItem::awaitsItsController()` carries the answer, so
     * the day an ability DOES owe something — a "you may", a cost — it becomes a property of the
     * item rather than a second branch here.
     *
     * <a id="suspendue"></a>
     * **The first row is read BEFORE the Chain, and rule 340.1 is why.** A suspended resolution is
     * deeper than a Pending item: nothing else happens inside a resolution, so the question it asks
     * outranks every other reading of the board. Reading the Chain first would hand the turn to
     * whoever holds Priority — nobody does (312.1.b) — or, worse, offer the Reactions window of
     * 359.3.c in the middle of an effect executing.
     *
     * <a id="ordre-des-declenchements"></a>
     * **The third row is read AFTER the suspension and BEFORE the Chain**, and both halves are a
     * rule. After, because 340.1 lets nothing happen inside a resolution — including a Cleanup that
     * would make abilities trigger (321), so the two states cannot be open at once and the order is
     * a statement rather than a tie-break. Before, because these abilities are **not on the Chain**
     * (325): reading the Chain first would hand the turn to whoever holds Priority for a Chain that
     * has not yet received what is about to go on it, and 337.2 could even resolve the first item
     * placed before the order was chosen.
     *
     * **The seat is asked only when it has a CHOICE.** 383.3.d says "*multiple Abilities*", so a
     * single one is placed without a step — the same arbitration as a single legal target
     * (355.10.d.2) and as a payment whose pool covers (445). `PendingTriggers::awaitedSeat()`
     * carries that answer, which is why this method has no count in it.
     *
     * <a id="devoir"></a>
     * **The fourth row is a DUTY and not Priority**, and conflating the two is the mistake this
     * ordering exists to prevent. 337.1 says the controller of the oldest Pending item *must*
     * complete the steps of playing it; 312.1.b says nobody holds Priority while that happens. So
     * `priorityIndex()` answers `null` there, correctly, and a reading that stopped at Priority
     * would hand the board back to the engine in the middle of someone paying a cost.
     *
     * The last row is the one that looks unchanged and is not: it goes through
     * `Boardgame::priorityIndex()` now, so the seat is the one the rules grant Priority to rather
     * than the one whose turn it happens to be.
     */
    public function awaitedSeat(Boardgame $game): ?int
    {
        if (!$this->hasBegun($game)) {
            return null;
        }

        // 371.2.a (task-160) — an optional Replacement's controller decides before the step that met
        // it is replayed (`ReplacementChoices` `#rejouer-le-pas`): deeper than anything the replayed
        // step could open. A gesture waiting to be replayed awaits the engine, not a seat.
        $replacement = $game->replacementChoices()->question();
        if ($replacement !== null) {
            return $replacement->seatIndex;
        }

        if ($game->replacementChoices()->hasReplay()) {
            return null;
        }

        // 420.3 / 423.1.a — see `#suspendue`: a resolution that stopped to ask outranks everything
        // else, because 340.1 lets nothing else happen inside one. `null` once it has been answered
        // is the same `null` as 339.1's "everyone has passed": the engine has to move, not a seat.
        $suspended = $game->suspendedResolution();

        // 420.3 / 359.3 (task-161) — une frame PARQUÉE n'attend personne : tant que le sort qu'elle
        // a joué est sur la Chain, la Chain a le sol (lu ci-dessous) ; une fois sorti, le moteur
        // reprend (`Boardgame` `#une-question-ouverte`).
        if ($suspended !== null && $suspended->isParked()) {
            if ($game->parkedResolutionIsReleased()) {
                return null;
            }
        } elseif ($suspended !== null) {
            return $suspended->isAnswered() ? null : $suspended->seatIndex;
        }

        // 383.3.d — see `#ordre-des-declenchements`: abilities that have triggered and are not on
        // the Chain yet outrank the Chain itself, because the Chain has not received them. The
        // queue answers `null` when nobody has a choice to make, which is almost always.
        $order = $game->pendingTriggers()->awaitedSeat();
        if ($order !== null) {
            return $order;
        }

        // 337.1 — see `#devoir`: the controller owes the rest of playing this item.
        $pending = $game->chain()->oldestPending();
        if ($pending !== null) {
            // …unless the item has no steps of play to owe. See `#capacite`.
            return $pending->awaitsItsController() ? $pending->controllerIndex : null;
        }

        // 309.1 — a Chain exists, so the turn is in a Closed State: the question is no longer
        // whose phase it is. `null` here is 339.1's "everyone has passed", which awaits the
        // engine and not a seat.
        if (!$game->chainIsEmpty()) {
            return $game->priorityIndex();
        }

        if ($this->outstanding($game) !== null) {
            return null;
        }

        return $game->priorityIndex();
    }

    /**
     * Carries out one Outstanding Task and moves the turn to the next position.
     *
     * **The task is an argument and is still checked**, which looks redundant next to
     * `outstanding()` and is not: the caller read the state, wrote a snapshot, and came back — the
     * board it hands over may no longer be the one it looked at. Refusing here is the difference
     * between a stale request and a turn quietly performing its Channel Phase twice.
     *
     * @throws TurnRuleViolationException
     */
    public function perform(Boardgame $game, TurnTaskId $task): TurnTaskOutcome
    {
        $position = TurnPosition::of($game);
        $expected = $this->outstanding($game);

        if ($expected !== $task) {
            throw new TurnRuleViolationException(sprintf(
                'This turn is at "%s" and expects %s, not "%s".',
                $position->phase->value,
                $expected === null ? 'a player to act' : sprintf('"%s"', $expected->value),
                $task->value,
            ), '303', RefusalCode::WrongTurnPosition);
        }

        // Read before the task runs: 317.3 changes the Turn Player, so asking afterwards would
        // credit the Expiration Step of one turn to the seat that is about to take the next.
        $seatIndex = $game->turnPlayerIndex();
        $phaseBefore = $game->currentPhase();

        $detail = $this->carryOut($game, $task);

        // `EndingExpiration` has already handed the turn over (317.3), which is why the last
        // position's `next()` is null rather than a ninth position: the wrap belongs to the rule,
        // not to the walk. A game that just ended keeps its pointer where it ended, so the state
        // still says which task the winning point came out of. 316.3 does not advance either, and
        // for its own reason (`TurnTaskId::advancesPosition()`): it opens the phase it is in.
        if (!$game->isGameOver() && $task->advancesPosition()) {
            $next = $position->next();
            if ($next !== null) {
                $game->setPhase($next->phase, $next->step);
            }
        }

        // 319.2 — see `#phase-et-pas-position`. It comes after the advance because the rule says
        // "after the game transitions", and `EndingExpiration` is covered too: 317.3 has already
        // moved the pointer back to Awaken, which is a Phase change like any other.
        $this->cleanupIfPhaseChanged($game, $phaseBefore);

        return new TurnTaskOutcome(
            actionId: $task->value,
            rule: $task->rule(),
            seatIndex: $seatIndex,
            phase: $position->phase,
            step: $position->step,
            detail: $detail,
            endsTurn: $task === TurnTaskId::EndingExpiration,
        );
    }

    /**
     * Rule 305 — the Turn Player takes no more Discretionary Actions and the Main Phase ends.
     *
     * **A seat that is not the Turn Player is refused, not ignored.** 316.5.b gives the Main Phase
     * to the Turn Player alone; an opponent passing it would be an opponent ending someone else's
     * phase. The session layer refuses across seats for the same reason it does at rule 117, and
     * this refusal is the engine's own so the simulator gets it too.
     *
     * **And a phase does not end while a Chain exists**, which is the first half of 305 and is
     * checked before anything else. It cannot fire today — nothing puts an item on the Chain until
     * task-03 — and it is written now because the day something does, the seat holding Priority
     * would otherwise be able to end the phase from inside a Closed State. Passing Priority on a
     * Chain is `ChainProcess::passPriority()` (338.1.b), a different rule and a different action.
     *
     * @throws TurnRuleViolationException
     */
    public function pass(Boardgame $game, int $seatIndex): TurnTaskOutcome
    {
        if (!$game->chainIsEmpty()) {
            throw new TurnRuleViolationException(
                'Rule 305: a phase ends only when there are no items on the Chain.',
                '305',
                RefusalCode::ChainNotEmpty,
            );
        }

        $awaited = $this->awaitedSeat($game);

        if ($awaited === null) {
            throw new TurnRuleViolationException(
                'Nothing is waiting on a player right now, so there is no phase to pass.',
                '305',
                RefusalCode::NobodyIsAwaited,
            );
        }

        if ($awaited !== $seatIndex) {
            throw new TurnRuleViolationException(sprintf(
                'Rule 316.5.b: the Main Phase belongs to seat %d, not seat %d.',
                $awaited,
                $seatIndex,
            ), '316.5.b', RefusalCode::NotYourSeat);
        }

        $position = TurnPosition::of($game);
        $phaseBefore = $game->currentPhase();
        $next = $position->next();
        if ($next !== null) {
            $game->setPhase($next->phase, $next->step);
        }

        // 319.2 — la Main Phase se termine et l'Ending Phase commence : c'est une transition de
        // Phase comme celles de `perform()`, et elle rend un Cleanup Outstanding de la même façon.
        $this->cleanupIfPhaseChanged($game, $phaseBefore);

        // La Main Phase se termine : plus rien n'est repris. Voir `Boardgame::$floatingRunes` —
        // c'est une annulation d'interface et non une règle, et sa borne est celle que le
        // règlement fournit, la 317.2.d vidant le Rune Pool juste après.
        $game->clearFloatingRunes();

        return new TurnTaskOutcome(
            actionId: self::PASS,
            rule: '305',
            seatIndex: $seatIndex,
            phase: $position->phase,
            step: $position->step,
        );
    }

    /**
     * Rule 118 — play has begun, so a turn has structure to walk.
     *
     * Two things stop it, and they are different in kind: a finished game (474) has no next
     * position at all, while an unfinished Setup Process (117) has one it may not reach yet.
     */
    private function hasBegun(Boardgame $game): bool
    {
        return !$game->isGameOver() && $game->seatsAwaitingMulligan() === [];
    }

    /**
     * Rule 319.2 — "After the game transitions between **Phases**, unless specified otherwise".
     *
     * <a id="phase-et-pas-position"></a>
     * **The Phase, not the position**, read literally: a turn has eight positions and six Phases,
     * and moving from the Beginning Step to the Scoring Step is not a transition between Phases.
     * The consequence is visible and intended — the points of a Hold (315.2.b.2) are only noticed
     * on entering the Channel Phase, one position later — and that is what the rule says.
     *
     * **This is where the Victory Check changed seats.** `ScoreHolds` used to call it itself, "where
     * one thinks of it"; it no longer does, because this Cleanup does it for it and for everything
     * that comes next. The one direct call left is `BurnOut`'s, and it cites the rule that allows it
     * (432.3.c.1 — see `Cleanup::victoryCheck()` `#deux-exceptions`).
     */
    private function cleanupIfPhaseChanged(Boardgame $game, Phase $before): void
    {
        if ($game->currentPhase() !== $before) {
            $this->cleanup->becomesOutstanding($game, CleanupTrigger::PhaseChanged);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function carryOut(Boardgame $game, TurnTaskId $task): array
    {
        $turnPlayer = $game->turnPlayerIndex();

        return match ($task) {
            TurnTaskId::AwakenReady => ['readied' => $this->readyAll->controlledBy($game, $turnPlayer)],
            TurnTaskId::BeginningHold => ['held' => $this->scoreHolds->forTurnPlayer($game)],
            TurnTaskId::ChannelRunes => $this->channelPhase($game, $turnPlayer),
            TurnTaskId::DrawCard => $this->drawPhase($game, $turnPlayer),
            TurnTaskId::MainRunePool => $this->openMainPhase($game),
            TurnTaskId::EndingExpiration => $this->expireTurn->apply($game),
            TurnTaskId::BeginningEffects => $this->beginningEffects($game, $turnPlayer),
            TurnTaskId::EndingEffects => $this->endingEffects($game, $turnPlayer),
        };
    }

    /**
     * <a id="la-pioche-sautee"></a>
     * **315.4.b — the Turn Player draws 1, unless the Draw Phase is SKIPPED** (444.2, task-202 —
     * `ProcedureReplacements` `#sauter-la-pioche`). A skipped phase is replaced with nothing: no draw, no Burn
     * Out, and nothing cried (444.2.a). The task itself stays in the walk — the procedure is read when it is
     * carried out, never removed from the queue — and its detail says so (`skipped`).
     *
     * @return array<string, mixed>
     */
    private function drawPhase(Boardgame $game, int $seatIndex): array
    {
        if ($this->procedures?->skipsDrawPhase($game, $seatIndex) === true) {
            return ['drawn' => [], 'burnOuts' => [], 'skipped' => true];
        }

        return $this->turnDraw->forTurnPlayer($game);
    }

    /**
     * Rule 315.2.a.1 — "game effects take place", and this is where one finally does.
     *
     * <a id="le-premier-cri-de-phase"></a>
     * ## The task stops being empty, and it is the FIRST of the two to do so (task-57)
     *
     * `TurnTaskId::hasProducer()` answered `false` for both `BeginningEffects` and `EndingEffects`
     * since task-03, and `.agent/moteur.md` said since task-04 that they were waiting for "an
     * emitter of their family". This one got it first: rule 816.1.c makes the start of the
     * controller's Beginning Phase the Trigger Condition of `[Temporary]`, so the fact has to be
     * cried for the keyword to have anything to hear. `EndingEffects` got its own at task-60, so
     * **the turn has no empty task left**.
     *
     * **It cries for the TURN PLAYER and no one else** (`GameEvent::BeginningPhaseStarted`
     * `#le-siege-est-celui-du-TOUR`): 315.2 opens one phase, that of one seat. Emitting per seat
     * would fire every `role: controller` listener twice a turn.
     *
     * **The detail names the seat rather than staying empty**, the stance of `openMainPhase()`: a
     * replayed game must be able to say whose phase started without deriving it from a turn number
     * that an extra-turn effect would one day make wrong.
     *
     * @return array{seatIndex: int}
     */
    private function beginningEffects(Boardgame $game, int $turnPlayer): array
    {
        $game->emit(new EmittedEvent(GameEvent::BeginningPhaseStarted, $turnPlayer));

        return ['seatIndex' => $turnPlayer];
    }

    /**
     * Rule 317.1.a — "At the end of the turn Game Effects take place", and the turn's LAST empty
     * task stops being empty (task-60).
     *
     * <a id="pas-le-cleanup"></a>
     * ## The corpus DOES listen to the end of a turn, and it was mis-labelled
     *
     * `.agent/moteur.md` said since task-04 that "no corpus ability listens to the end of a turn".
     * Ten cards do — `Sona, Harmonious`, `Dazzling Aurora`, `Glowstone` and seven others say "at
     * the end of your turn" — and the grammar filed them under `cleanup_started` (rule 318). Rule
     * 319 makes a Cleanup Outstanding after EVERY Move, resolution and transition, so emitting
     * there would have readied Sona's runes on every step of the turn. The moment those cards name
     * is this one, and task-60's T1 moved them to `ending_step_started`
     * (`GameEvent::EndingStepStarted` `#pas-le-cleanup`).
     *
     * **It cries for the TURN PLAYER and no one else**, and **names no object**: both are
     * `beginningEffects()`'s reasoning, applied at the other end of the turn.
     *
     * <a id="la-fenetre-se-ferme"></a>
     * **317 / 420.1.a — and the turn player's "*until your next Ending Phase*" windows close here** (task-210,
     * `Runeblade Anvil`, `Akali, Brash`): a card banished with the permission to be played from Banishment loses it
     * as that seat's Ending Phase begins (`CardInstance` `#jouable-depuis-le-bannissement`). A permission another
     * seat holds is untouched — its own next Ending Phase is still to come.
     *
     * @return array{seatIndex: int}
     */
    private function endingEffects(Boardgame $game, int $turnPlayer): array
    {
        foreach ($game->players() as $owner) {
            foreach ($owner->banishment->cards() as $card) {
                if ($card->playableFromBanishmentBy() === $turnPlayer) {
                    $card->permitPlayFromBanishment(null);
                }
            }
        }

        $game->emit(new EmittedEvent(GameEvent::EndingStepStarted, $turnPlayer));

        return ['seatIndex' => $turnPlayer];
    }

    /**
     * Rules 316.3 AND 316.4 — every player's Rune Pool empties, and the Main Phase is open.
     *
     * **It reports what it emptied and not merely that it ran**, because 166.3 says Energy and
     * Power have no physical marker: the only way to reread a game and know what a player had to
     * spend at the top of their phase is to have written it down when it was lost. Two empty pools
     * is the ordinary answer and it is still the answer, not an absence of one.
     *
     * `Boardgame::openMainPhase()` does the work: the rule is about every player, and a task
     * carried out here for "the Turn Player" would quietly become wrong in a Mode with teams.
     *
     * <a id="et-la-316-4"></a>
     * ## Rule 316.4 is cried HERE, and it is not a task of its own (task-60)
     *
     * 316.2 makes both Tasks Outstanding "in the specified order", so 316.4 does come after 316.3 —
     * but **no window opens between them**, and that is the criterion for splitting a step
     * (ADR 0008): a step ends where an opportunity window opens, never in the middle of an imposed
     * task. `ChannelRunes` channels two runes in one step for the same reason. A snapshot per turn
     * for one cry would not justify itself, and `TurnTaskId::advancesPosition()` does not move.
     *
     * The cry names no object and goes to the turn player alone
     * (`GameEvent::MainPhaseStarted` `#dans-la-tache-du-pool`).
     *
     * @return array{emptied: array<int, array{energy: int, power: array<string, int>}>, seatIndex: int}
     */
    private function openMainPhase(Boardgame $game): array
    {
        $emptied = [];
        foreach ($game->players() as $player) {
            $emptied[$player->index] = ['energy' => $player->energy(), 'power' => $player->powerPool()];
        }

        $game->openMainPhase();

        // 316.4 — after 316.3, in the order the rule specifies.
        $turnPlayer = $game->turnPlayerIndex();
        $game->emit(new EmittedEvent(GameEvent::MainPhaseStarted, $turnPlayer));

        return ['emptied' => $emptied, 'seatIndex' => $turnPlayer];
    }

    /**
     * Rule 315.3.b, and rule 487.7 on top of it.
     *
     * **The extra Rune is a Mode adjustment, not a turn-engine special case** (485.7): the seat
     * going second channels one more in its FIRST Channel Phase. `Boardgame` answers how many and
     * records that the phase happened, so the "first" is a fact the state carries rather than a
     * test on `turnNumber` — which would be right until something granted an extra turn.
     *
     * It is reported separately (`extra`) rather than only through the count: three runes and a
     * short Rune Deck that yielded three are the same number and not the same event, and 431.3
     * makes the second perfectly legal.
     *
     * @return array{channeled: list<string>, extra: bool}
     */
    private function channelPhase(Boardgame $game, int $seatIndex): array
    {
        $perTurn = $this->procedures?->channelCount($game, $seatIndex, self::RUNES_PER_TURN) ?? self::RUNES_PER_TURN;
        $count = $game->runesToChannel($seatIndex, $perTurn);
        $game->markChannelled($seatIndex);

        return [
            // 431.3 lets it be fewer than asked when the Rune Deck is short.
            'channeled' => array_map(
                static fn (CardInstance $rune): string => $rune->cardId,
                // 431.4.a / 370.1.b (task-232) — par le point d'interception du Channel (`Channel` `#le-point-dinterception`).
                $this->channel->forSeat($game, $seatIndex, $count),
            ),
            'extra' => $count > $perTurn,
        ];
    }
}
