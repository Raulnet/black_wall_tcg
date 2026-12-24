<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

/**
 * The CLOSED list of the behaviours a CPU seat of this plugin may receive — the opaque `game_session_seats.behaviour`
 * of the Core, owned here: `CyberpunkSessionSetup` serves it through `seatBehaviours()` and `defaultSeatBehaviour()`. A
 * name outside it is refused ({@see fromName()}), never interpreted.
 *
 * <a id="qui-repond"></a>
 * **What a behaviour answers is the Rust engine's** (`native/cyberpunk/src/policy/behaviour.rs`, the route `decide`): the
 * same names, no rule here. `baseline` is the default (ADR 0663, ADR 0693), a complete profile (ADR 0087) of one named
 * policy per request; `random` draws a legal action from the seed of the game and the state (ADR 0898).
 */
enum CyberpunkCpuBehaviour: string
{
    case Baseline = 'baseline';
    case Random = 'random';

    /** The behaviour a CPU seat receives when none is named. */
    public static function default(): self
    {
        return self::Baseline;
    }

    /** @throws CyberpunkUnknownBehaviour */
    public static function fromName(string $name): self
    {
        return self::tryFrom($name) ?? throw CyberpunkUnknownBehaviour::named(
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
}
