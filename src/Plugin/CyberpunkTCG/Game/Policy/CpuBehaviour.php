<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Policy;

use App\Plugin\CyberpunkTCG\Game\Request\Offer;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * The CLOSED list of the behaviours a CPU seat of this plugin may receive — the opaque `game_session_seats.behaviour`
 * of the Core, owned here. A name outside it is refused ({@see fromName()}), never interpreted.
 *
 * <a id="baseline"></a>
 * **`baseline` is the default** (ADR 0663, ADR 0693): a complete profile (ADR 0087), one named admission per request
 * — `go_first` (7.5.2), `keep_hand` (7.9.2), `roll_smallest_gig` (8.6.5.1), `sell_call_play_activate_attack_pass`
 * (8.10), `end_react_step` (9.12), `steal_first_gig` (11.5.1.4.2), and to the effects (ADR 0698) `apply_effect`
 * (2.1.1), `first_targets` (10.31.2), `first_option` (10.31), `highest_number` (10.31.3) and `first_arrived_effect`
 * (10.12), and `first_met_replacement` (10.28.1, E8/2.23.4) (`PolicyName#aveux`). Each palier adds the policies of
 * its requests to it; a behaviour that reads a hand enters with its measure, under its own name.
 *
 * <a id="random"></a>
 * **`random` draws a legal action** to every request (cyberpunk E12/2.3, ADR 0898), from the seed of the game and the
 * state it is asked in ([`RandomLegalAction`](RandomLegalAction.php#la-source)): it exercises what `baseline` never
 * does. It has no profile of policies — {@see answer()} is how a seat answers, whatever its behaviour.
 *
 * <a id="ce-que-la-4-1-lit"></a>
 * What fiche 4.1 serves through the Core's `seatBehaviours()` and `defaultSeatBehaviour()`: `cases()` with their
 * `value`, `label()` and `description()`, and `default()`. This enum does not implement the Core's contract — `Game/`
 * imports no Core (ADR 0662).
 */
enum CpuBehaviour: string
{
    case Baseline = 'baseline';
    case Random = 'random';

    /** The behaviour a CPU seat receives when none is named. */
    public static function default(): self
    {
        return self::Baseline;
    }

    /** @throws UnknownCpuBehaviour */
    public static function fromName(string $name): self
    {
        return self::tryFrom($name) ?? throw UnknownCpuBehaviour::named(
            $name,
            array_map(static fn (self $case): string => $case->value, self::cases()),
        );
    }

    public function label(): string
    {
        return match ($this) {
            self::Baseline => 'Baseline',
            self::Random => 'Random',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Baseline => 'Joue premier, garde sa main, puis joue la première action légale dans un ordre écrit, '
                . 'applique tout effet et prend le premier choix servi : un aveu nommé, sans score ni seuil.',
            self::Random => 'Tire au hasard une action légale à chaque demande, par la graine de la partie : il '
                . 'bloque, réagit, refuse un effet et prend un mulligan, sans préférence.',
        };
    }

    /**
     * What a seat of this behaviour answers to the offer made in this state. The policies of `baseline` are handed the
     * offer alone; only `random` receives the state.
     *
     * @throws NoPolicyForRequest
     */
    public function answer(GameState $state, Offer $offer): PolicyAnswer
    {
        return match ($this) {
            self::Baseline => $this->profile()->answer($offer),
            self::Random => RandomLegalAction::answer($state, $offer),
        };
    }

    /**
     * The complete profile this behaviour designates: one policy per request kind.
     *
     * @throws \LogicException for `random`, which has none: one draw answers every request
     */
    public function profile(): SeatProfile
    {
        return match ($this) {
            self::Baseline => new SeatProfile(
                $this,
                new GivesAnswer(PolicyName::GoFirst),
                new GivesAnswer(PolicyName::KeepHand),
                new FirstDie(PolicyName::RollSmallestGig),
                new SellCallPlayActivateAttackPass(),
                new GivesAnswer(PolicyName::EndReactStep),
                new FirstDie(PolicyName::StealFirstGig),
                new GivesAnswer(PolicyName::ApplyEffect),
                new FirstServed(PolicyName::FirstTargets),
                new FirstServed(PolicyName::FirstOption),
                new HighestNumber(),
                new FirstServed(PolicyName::FirstArrivedEffect),
                new FirstServed(PolicyName::FirstMetReplacement),
            ),
            self::Random => throw new \LogicException(
                'The behaviour `random` has no profile of policies: it draws from the state it is asked in.',
            ),
        };
    }
}
