<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Lexing;

/**
 * Answers three questions about an event id: **what does it happen to**, **who does it**, and
 * **where**.
 *
 * `EventDictionary.json` already declares the parameters of each of its 48 events —
 * `card_played` carries a `controller` and a `card`, `chosen` carries a `chooser` and an
 * `object`, `conquered` carries a `player` and a `battlefield` and no object at all. That is
 * the closed vocabulary `docs/PROJECT_GUIDELINES.md` asks for, and it was sitting unused:
 * nothing in the grammar read it, so neither pronoun of "When a player plays a unit here,
 * **they** may pay [E]1 to [Buff] **it**" could be pointed at anything.
 *
 * Read from the JSON rather than restated as a PHP map. A second copy of the same knowledge
 * is how one of them goes stale, and this session already made that mistake once (the
 * `[NO TEXT]` placeholder, duplicated between the generator and a report before being pulled
 * back to a single source).
 *
 * **What counts as the object**: a parameter whose type is `card`, or one literally named
 * `object`. The dictionary keeps that distinction itself, and keeps it consistently — seven
 * events declare an `object` (`required: true`, the thing the event happens to) and eight
 * declare a `source` (`required: false`, the thing that caused it).
 *
 * The first version of this class filtered on the **type** alone and threw away every
 * `game_object` parameter, on the reasoning that they were all sources. They are not: that
 * type covers both roles, and it is the *name* that separates them. `chosen`, `unit_readied`
 * and `move_completed` all declare their object that way, and all three were being refused —
 * "When you ready a friendly unit, give **it** +1 Might" had its antecedent sitting in the
 * dictionary the whole time.
 *
 * **What counts as the actor**: type `player`, and nothing else. No name test is needed here
 * and none should be added — the dictionary spells the role out in the name (`controller`,
 * `chooser`, `attacker`, `responsible_player`) precisely because the type alone does not say
 * *which* player, which is why an event declaring two of them answers `null` below.
 *
 * **What counts as the place**: type `location`. Added after the object and the actor, and
 * the delay is the interesting part — `docs/CARDAST.md` recorded the WHERE slot as
 * unanswerable, "no event in the dictionary carries the place it happened at". That was read
 * off `unit_stunned`, which indeed carries none, and generalised. It does not generalise:
 * `conquered` and `held` each declare a `battlefield` of type `location`, `required: true`,
 * and have since the dictionary was written. Nine cards whose pronoun is a place — "replace
 * THAT BATTLEFIELD" (Green Father), "play a token THERE" (Deceiver), "move me THERE" (Loyal
 * Pup) — were left dangling by a reader that had no notion of the type, not by a dictionary
 * that lacked the data. Same shape of mistake as the `game_object` filter before it: the
 * dictionary was complete and the index was too narrow.
 *
 * An event declaring **two or more** parameters of either kind answers `null` for that kind:
 * `attach` carries both an `attached_card` and a `top_most_card`, `combat_opened` both an
 * `attacker` and a `defender`, and choosing between them is exactly the guess this pipeline
 * refuses to make. The two kinds are independent — `move_completed` has one object and one
 * actor, `combat_opened` has one location and two actors, and each question is answered on
 * its own.
 */
final class EventParameterIndex
{
    /** A parameter of this type names something a pronoun can refer to. */
    private const OBJECT_TYPE = 'card';

    /**
     * …and so does one with this name, whatever its type. `game_object` covers both the
     * object of an event and its `source`; only the name tells them apart.
     */
    private const OBJECT_NAME = 'object';

    /** The type of a parameter naming *who* an event happened by. */
    private const ACTOR_TYPE = 'player';

    /** The type of a parameter naming *where* an event happened. */
    private const LOCATION_TYPE = 'location';

    /** @var array<string, string> event id => the name of its single object parameter */
    private array $objectParameters = [];

    /** @var array<string, string> event id => the name of its single player parameter */
    private array $actorParameters = [];

    /** @var array<string, string> event id => the name of its single location parameter */
    private array $locationParameters = [];

    public function __construct(string $eventDictionaryPath)
    {
        $decoded = json_decode((string) file_get_contents($eventDictionaryPath), true);
        $events = is_array($decoded) ? ($decoded['events'] ?? []) : [];

        foreach (is_array($events) ? $events : [] as $event) {
            if (!is_array($event) || !is_string($event['id'] ?? null)) {
                continue;
            }

            $objects = [];
            $actors = [];
            $locations = [];
            foreach (is_array($event['parameters'] ?? null) ? $event['parameters'] : [] as $parameter) {
                if (!is_array($parameter) || !is_string($parameter['name'] ?? null)) {
                    continue;
                }

                if (($parameter['type'] ?? null) === self::ACTOR_TYPE) {
                    $actors[] = $parameter['name'];
                    continue;
                }

                if (($parameter['type'] ?? null) === self::LOCATION_TYPE) {
                    $locations[] = $parameter['name'];
                    continue;
                }

                if (($parameter['type'] ?? null) === self::OBJECT_TYPE
                    || $parameter['name'] === self::OBJECT_NAME
                ) {
                    $objects[] = $parameter['name'];
                }
            }

            if (count($objects) === 1) {
                $this->objectParameters[$event['id']] = $objects[0];
            }

            if (count($actors) === 1) {
                $this->actorParameters[$event['id']] = $actors[0];
            }

            if (count($locations) === 1) {
                $this->locationParameters[$event['id']] = $locations[0];
            }
        }
    }

    /**
     * The name of the object this event happens to, or null when it has none, has more than
     * one, or is not in the dictionary at all.
     */
    public function objectParameter(string $eventId): ?string
    {
        return $this->objectParameters[$eventId] ?? null;
    }

    /**
     * The name of the player this event happens by, under the same three nulls.
     */
    public function actorParameter(string $eventId): ?string
    {
        return $this->actorParameters[$eventId] ?? null;
    }

    /**
     * The name of the place this event happened at, under the same three nulls.
     */
    public function locationParameter(string $eventId): ?string
    {
        return $this->locationParameters[$eventId] ?? null;
    }

    /**
     * The object shared by a whole trigger, which may fire on several events ("When you play
     * or discard a card…").
     *
     * Requires **every** event to name the same object: two events whose objects are called
     * differently cannot both be "it" in one sentence, and a trigger with one event that has
     * an object and one that does not would leave the pronoun meaningless half the time.
     *
     * @param list<string> $eventIds
     */
    public function sharedObjectParameter(array $eventIds): ?string
    {
        return $this->shared($eventIds, fn (string $id): ?string => $this->objectParameter($id));
    }

    /**
     * The actor shared by a whole trigger, under the same unanimity rule.
     *
     * @param list<string> $eventIds
     */
    public function sharedActorParameter(array $eventIds): ?string
    {
        return $this->shared($eventIds, fn (string $id): ?string => $this->actorParameter($id));
    }

    /**
     * The place shared by a whole trigger, under the same unanimity rule. "When you conquer
     * OR HOLD, … replace that battlefield" (Green Father) is exactly why it must hold: both
     * events name their place `battlefield`, so the pronoun has one meaning either way.
     *
     * @param list<string> $eventIds
     */
    public function sharedLocationParameter(array $eventIds): ?string
    {
        return $this->shared($eventIds, fn (string $id): ?string => $this->locationParameter($id));
    }

    /**
     * @param list<string>            $eventIds
     * @param callable(string): ?string $of
     */
    private function shared(array $eventIds, callable $of): ?string
    {
        if ($eventIds === []) {
            return null;
        }

        $shared = null;
        foreach ($eventIds as $eventId) {
            $parameter = $of($eventId);
            if ($parameter === null || ($shared !== null && $parameter !== $shared)) {
                return null;
            }

            $shared = $parameter;
        }

        return $shared;
    }
}
