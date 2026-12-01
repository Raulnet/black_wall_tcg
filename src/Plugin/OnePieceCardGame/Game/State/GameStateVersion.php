<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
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
 *
 * <a id="artefacts"></a>
 * **`resume()` is `read()` that also asks whether the artefacts served are those that played** (ADR 0366). A state
 * names the version of the CardAst artefacts of its cards (`GameState::$artefacts`); its effects are named by the
 * identifiers those artefacts give them. `read()` re-reads any 1.0, 1.1 or 1.2 payload whatever its artefacts — a snapshot is
 * always readable —, `resume()` THROWS `OtherArtefacts` when the artefacts on disk are not those the state names: the
 * game re-reads, it does not resume, and it says so instead of mis-reading an effect.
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
    public const int MINOR = 2;
    public const string CURRENT = self::MAJOR . '.' . self::MINOR;

    /** The version before the current one, still read ([below](#un-etat-1-1)). */
    public const string PREVIOUS = self::MAJOR . '.' . (self::MINOR - 1);

    /** The first version, still read ([below](#un-etat-1-0)). */
    public const string FIRST = self::MAJOR . '.' . 0;

    /**
     * <a id="un-etat-1-0"></a>
     * **A 1.0 payload reads as a 1.1 one whose count of turns passed is ZERO** (one-piece E5/4.36): it has no
     * `lastGestureTurn`, which the re-read writes as the turn before its own (`turn − 1`, 0 before the first) — the
     * turns before it are not known passed, the turn in progress may still be. Everything else reads as before: the
     * payload compared without that one key.
     *
     * <a id="un-etat-1-1"></a>
     * **A 1.1 payload — and a 1.0 one — reads as a 1.2 one whose seed is an integer** (one-piece E5/5.4, ADR 0495):
     * the 1.2 lets `seed` be `null`, a game whose draws are declared ({@see Chance}); a payload of an earlier version
     * carrying `seed: null` is not one, and THROWS.
     *
     * @param array<mixed> $payload the stored state, decoded
     */
    public static function read(string $version, array $payload): GameState
    {
        if (!in_array($version, [self::FIRST, self::PREVIOUS, self::CURRENT], true)) {
            throw new \UnexpectedValueException(sprintf(
                'State contract version "%s" is unknown: this engine reads %s, %s and %s.',
                $version,
                self::FIRST,
                self::PREVIOUS,
                self::CURRENT,
            ));
        }
        if (self::CURRENT !== $version && !is_int($payload['seed'] ?? null)) {
            throw new \UnexpectedValueException(sprintf('A %s payload carries an integer seed.', $version));
        }
        $read = $payload;
        if (self::FIRST === $version) {
            if (array_key_exists('lastGestureTurn', $payload)) {
                throw new \UnexpectedValueException('A 1.0 payload carries no lastGestureTurn.');
            }
            $read['lastGestureTurn'] = max(0, (is_int($payload['turn'] ?? null) ? $payload['turn'] : 0) - 1);
        }
        $state = GameState::fromArray($read);
        if (self::canonical($state->toArray()) !== self::canonical($read)) {
            throw new \UnexpectedValueException(sprintf(
                'A state payload carries a key or a value the state does not write: it is not a %s payload.',
                $version,
            ));
        }

        return $state;
    }

    /**
     * The state re-read (`read()`), then checked against the artefacts served: the same version for the same cards,
     * or `OtherArtefacts`.
     *
     * @param array<mixed> $payload
     */
    public static function resume(
        string $version,
        array $payload,
        ArtefactFiles $served = new ArtefactFiles(),
    ): GameState {
        $state = self::read($version, $payload);
        $current = $served->version(self::numbers($state));
        if ($current !== $state->artefacts) {
            throw new OtherArtefacts($state->artefacts, $current);
        }

        return $state;
    }

    /** @return list<string> the card number of every card of the game: its zones, and the cards held in no zone */
    private static function numbers(GameState $state): array
    {
        $numbers = [];
        foreach ([...$state->seats[0]->cardsById(), ...$state->seats[1]->cardsById()] as $card) {
            $numbers[] = $card->cardNumber;
        }
        foreach ($state->resolution->outside as $card) {
            $numbers[] = $card->cardNumber;
        }

        return $numbers;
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
