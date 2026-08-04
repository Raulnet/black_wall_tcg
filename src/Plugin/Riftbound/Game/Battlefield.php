<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game;

/**
 * A Battlefield in the shared Battlefield Zone (rule 172: their COUNT
 * is dictated by Mode of Play, e.g. rule 485.4's "2" for the 1v1 Duel MVP
 * mode). Wraps a CardInstance (a Battlefield IS a card, per
 * GameStructure.json's cardTypes list) rather than duplicating identity/zone
 * tracking, adding only the battlefield-specific state rule 190 describes:
 * Control (nullable - rule 190.2.b, "Controlled by no one" is a legal
 * state), Contested status (rule 190.3), and its own Facedown Zone (rule
 * GameStructure.json: "Each Battlefield has a Facedown Zone with a maximum
 * occupancy of one card").
 */
final class Battlefield implements \JsonSerializable
{
    public readonly Zone $facedownZone;

    public function __construct(
        public readonly CardInstance $card,
        private ?int $controllerIndex = null,
        private bool $contested = false,
    ) {
        $this->facedownZone = new Zone(ZoneId::FacedownZone, ordered: false);
    }

    /** Rule 190.2.b: null means "Controlled by no one", a legal state. */
    public function controllerIndex(): ?int
    {
        return $this->controllerIndex;
    }

    public function setController(?int $playerIndex): void
    {
        $this->controllerIndex = $playerIndex;
    }

    /** Rule 190.3: temporary status while a Unit not belonging to the current controller is present. */
    public function isContested(): bool
    {
        return $this->contested;
    }

    public function setContested(bool $contested): void
    {
        $this->contested = $contested;
    }

    public function jsonSerialize(): array
    {
        return [
            'card' => $this->card,
            'controllerIndex' => $this->controllerIndex,
            'contested' => $this->contested,
            'facedownZone' => $this->facedownZone,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $battlefield = new self(
            card: CardInstance::fromArray($data['card']),
            controllerIndex: $data['controllerIndex'] ?? null,
            contested: $data['contested'] ?? false,
        );
        foreach (Zone::fromArray($data['facedownZone'])->cards() as $card) {
            $battlefield->facedownZone->add($card);
        }

        return $battlefield;
    }
}
