<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State;

/**
 * The version of the state contract (cyberpunk E8/1.3, ADR 0662), and the one re-read that knows it.
 *
 * <a id="version"></a>
 * **`CURRENT` is what `game_snapshots.schema_version` receives**, BESIDE the payload and never inside it: the payload
 * is `GameState::toArray()` as it is, the contract of `document/engine/state.md` and of
 * `Resources/Schema/GameState.schema.json`, whose `$comment` names the same version.
 *
 * <a id="relecture"></a>
 * **`read()` THROWS `UnreadableState` on a version it does not know, and on a payload it would not write back
 * identically.** `GameState::fromArray()` already refuses a missing key, a key the state does not carry, a wrong type
 * and a value outside a closed vocabulary; the comparison of the state read with the payload is the second guard, the
 * one a later version's reading would need — maps compared key-sorted, a database storing an object's keys in any
 * order, and a list keeping its own.
 *
 * It does NOT validate against the JSON schema — `Game/` imports no Core contract (ADR 0662): that is
 * `Schema/GameStateSchema`, through `JsonSchemaValidatorInterface` — and it does not check the invariants, which say
 * whether the rules allow a state and not whether it reads (`GameStateInvariants`).
 */
final class GameStateVersion
{
    /**
     * A MINOR rise (1.x) lets a payload carry one more key or one more value, a payload of the version before still
     * reading the same; a MAJOR one (2.0) removes a key or changes what one means.
     */
    public const int MAJOR = 1;
    public const int MINOR = 0;
    public const string CURRENT = self::MAJOR . '.' . self::MINOR;

    /** The versions this engine reads: the first, and only, one. */
    public const array READ = [self::CURRENT];

    /** @param array<mixed> $payload the stored state, decoded */
    public static function read(string $version, array $payload): GameState
    {
        if (!in_array($version, self::READ, true)) {
            throw new UnreadableState(sprintf(
                'State contract version "%s" is unknown: this engine reads %s.',
                $version,
                implode(', ', self::READ),
            ));
        }
        try {
            $state = GameState::fromArray($payload);
        } catch (\InvalidArgumentException|\ValueError $refusal) {
            $message = sprintf('Not a %s state payload: %s', $version, $refusal->getMessage());

            throw new UnreadableState($message, 0, $refusal);
        }
        if (self::canonical($state->toArray()) !== self::canonical($payload)) {
            throw new UnreadableState(sprintf(
                'A state payload carries a key or a value the state does not write: it is not a %s payload.',
                $version,
            ));
        }

        return $state;
    }

    private static function canonical(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }
        $value = array_map(self::canonical(...), $value);
        if (!array_is_list($value)) {
            ksort($value, SORT_STRING);
        }

        return $value;
    }
}
