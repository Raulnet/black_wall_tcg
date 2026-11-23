<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * The version of the state contract (one-piece E5/1.4, ADR 0365), and the one re-read that knows it.
 *
 * <a id="version"></a>
 * **`CURRENT` is what `game_snapshots.schema_version` receives**, BESIDE the payload and never inside it: the payload
 * is `GameState::toArray()` as it is, the contract of `document/engine/state.md` and of
 * `Resources/Schema/GameState.schema.json`, whose `$comment` names the same version.
 *
 * <a id="relecture"></a>
 * **`read()` THROWS on a version it does not know, and on a payload it would not write back identically.**
 * `GameState::fromArray()` already throws on a missing key, a wrong type and an unknown value of a closed vocabulary;
 * what it does not see is a key it does not read (a payload of a later version, a misspelling) or a key written where
 * the state writes nothing (`blocked: false`). Rewriting the state read and comparing it to the payload refuses both,
 * without one rule per class. Maps are compared key-sorted: a database may store an object's keys in any order, a
 * list keeps its own.
 */
#[Draft]
final class GameStateVersion
{
    /**
     * A MINOR rise (1.x) lets a payload carry one more key or one more value, a 1.0 payload still reading the same; a
     * MAJOR one (2.0) removes a key or changes what one means. Written as two numbers so that no string under `Game/`
     * reads as a rule number (`RuleCitationTest`).
     */
    public const int MAJOR = 1;
    public const int MINOR = 0;
    public const string CURRENT = self::MAJOR . '.' . self::MINOR;

    /** @param array<mixed> $payload the stored state, decoded */
    public static function read(string $version, array $payload): GameState
    {
        if (self::CURRENT !== $version) {
            throw new \UnexpectedValueException(sprintf(
                'State contract version "%s" is unknown: this engine reads %s.',
                $version,
                self::CURRENT,
            ));
        }
        $state = GameState::fromArray($payload);
        if (self::canonical($state->toArray()) !== self::canonical($payload)) {
            throw new \UnexpectedValueException(
                'A state payload carries a key or a value the state does not write: it is not a 1.0 payload.',
            );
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
