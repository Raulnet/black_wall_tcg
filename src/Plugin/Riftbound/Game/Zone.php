<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game;

use App\Plugin\Riftbound\Game\Random\RandomOperations;

/**
 * A generic, ordered collection of CardInstances - one Zone class serves
 * every zone in GameStructure.json's "zones" list (Hand, Trash, Main Deck,
 * ...) rather than a subclass per zone, since they differ only in $id
 * (ZoneId) and a couple of rule-driven properties (ordered vs not, public
 * vs private), not in behavior the engine needs to special-case.
 *
 * $ordered mirrors GameStructure.json's per-zone "ordered" field (e.g. Main
 * Deck/Rune Deck/Chain are ordered; Trash/Banishment are not, rule-grounded
 * per zone description) - kept here rather than re-derived from ZoneId every
 * time, since a Trash's "unordered" status is itself a rule fact about that
 * zone, not a computation.
 */
final class Zone implements \JsonSerializable
{
    /** @var list<CardInstance> */
    private array $cards = [];

    public function __construct(
        public readonly ZoneId $id,
        public readonly bool $ordered,
    ) {
    }

    /** @return list<CardInstance> */
    public function cards(): array
    {
        return $this->cards;
    }

    public function count(): int
    {
        return count($this->cards);
    }

    public function contains(string $instanceId): bool
    {
        return $this->indexOf($instanceId) !== null;
    }

    public function find(string $instanceId): ?CardInstance
    {
        foreach ($this->cards as $card) {
            if ($card->instanceId === $instanceId) {
                return $card;
            }
        }

        return null;
    }

    /**
     * Appends to the end (the "top" for an ordered deck-like zone, per
     * convention - callers needing "bottom" use insertAt(0, ...) instead).
     */
    public function add(CardInstance $card): void
    {
        $this->cards[] = $card;
    }

    public function insertAt(int $position, CardInstance $card): void
    {
        array_splice($this->cards, $position, 0, [$card]);
    }

    public function remove(string $instanceId): ?CardInstance
    {
        $index = $this->indexOf($instanceId);
        if ($index === null) {
            return null;
        }
        $card = $this->cards[$index];
        array_splice($this->cards, $index, 1);

        return $card;
    }

    /**
     * Rule pattern behind every "shuffle your Main Deck" effect
     * (GrammarDefinition.json). Takes an explicit seeded generator rather
     * than calling PHP's global shuffle/mt_rand - PROJECT_GUIDELINES.md
     * principle 1 (determinism): every RNG use in this engine must trace
     * back to Boardgame's own seeded source, never an unseeded global, or
     * two runs of the same snapshot (§9) would diverge.
     *
     * The order comes from the game's {@see RandomOperations} (task 3.5), under the
     * qualified name of this occurrence - seeded or declared, the zone does not know which.
     */
    public function shuffle(RandomOperations $random, string $operation): void
    {
        $this->cards = $random->shuffle($operation, $this->cards);
    }

    private function indexOf(string $instanceId): ?int
    {
        foreach ($this->cards as $i => $card) {
            if ($card->instanceId === $instanceId) {
                return $i;
            }
        }

        return null;
    }

    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id->value,
            'ordered' => $this->ordered,
            'cards' => $this->cards,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $zone = new self(ZoneId::from($data['id']), $data['ordered']);
        foreach ($data['cards'] ?? [] as $cardData) {
            $zone->add(CardInstance::fromArray($cardData));
        }

        return $zone;
    }
}
