<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game;

/**
 * A specific physical card IN PLAY - distinct from CardAst (the parsed,
 * static rules text of a card definition) and from CardKnowledge (offline
 * metrics/synergy, per PROJECT_GUIDELINES.md principle 5's offline/runtime
 * split). Two copies of the same named card are two different CardInstances
 * sharing the same $cardId.
 *
 * Deliberately thin for the MVP: identity, location, and the handful of
 * state flags every card type needs (exhausted, buffs). Layer-resolved
 * effective stats (rule 468-475, e.g. current Might after Attached
 * modifiers) are NOT stored here - PROJECT_GUIDELINES §7.3 requires a
 * separate LayersResolver component to compute those on demand from this
 * object plus whatever is Attached to it, never a cached/stale number
 * sitting on the instance itself.
 */
final class CardInstance implements \JsonSerializable
{
    /** @var list<string> free-form status/buff markers (rule GameStructure.json "Buffs and status markers") - kept as opaque strings for the MVP; a real Buff value object comes later once LayersResolver needs to interpret them, not before. */
    private array $statusMarkers = [];

    public function __construct(
        public readonly string $instanceId,
        public readonly string $cardId,
        private int $ownerIndex,
        private int $controllerIndex,
        private ZoneId $zone,
        private bool $exhausted = false,
        private ?string $attachedToInstanceId = null,
    ) {
    }

    public function ownerIndex(): int
    {
        return $this->ownerIndex;
    }

    /**
     * Rule 186: Control, distinct from Owner (rule 127.1) - can change
     * during play (e.g. a Battlefield becoming Contested/re-Controlled,
     * rule 187) while ownership never does.
     */
    public function controllerIndex(): int
    {
        return $this->controllerIndex;
    }

    public function setController(int $playerIndex): void
    {
        $this->controllerIndex = $playerIndex;
    }

    public function zone(): ZoneId
    {
        return $this->zone;
    }

    public function moveTo(ZoneId $zone): void
    {
        $this->zone = $zone;
    }

    public function isExhausted(): bool
    {
        return $this->exhausted;
    }

    /**
     * Rule 415 (Ready) / the many "exhaust"/"ready" CostNode and
     * ActionEffectNode kinds CardAst already models - this is the single
     * flag both of those ultimately flip at runtime.
     */
    public function setExhausted(bool $exhausted): void
    {
        $this->exhausted = $exhausted;
    }

    public function attachedToInstanceId(): ?string
    {
        return $this->attachedToInstanceId;
    }

    public function attachTo(?string $instanceId): void
    {
        $this->attachedToInstanceId = $instanceId;
    }

    /** @return list<string> */
    public function statusMarkers(): array
    {
        return $this->statusMarkers;
    }

    public function addStatusMarker(string $marker): void
    {
        if (!in_array($marker, $this->statusMarkers, true)) {
            $this->statusMarkers[] = $marker;
        }
    }

    public function removeStatusMarker(string $marker): void
    {
        $this->statusMarkers = array_values(array_filter(
            $this->statusMarkers,
            static fn (string $m): bool => $m !== $marker,
        ));
    }

    public function jsonSerialize(): array
    {
        return [
            'instanceId' => $this->instanceId,
            'cardId' => $this->cardId,
            'ownerIndex' => $this->ownerIndex,
            'controllerIndex' => $this->controllerIndex,
            'zone' => $this->zone->value,
            'exhausted' => $this->exhausted,
            'attachedToInstanceId' => $this->attachedToInstanceId,
            'statusMarkers' => $this->statusMarkers,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $instance = new self(
            instanceId: $data['instanceId'],
            cardId: $data['cardId'],
            ownerIndex: $data['ownerIndex'],
            controllerIndex: $data['controllerIndex'],
            zone: ZoneId::from($data['zone']),
            exhausted: $data['exhausted'] ?? false,
            attachedToInstanceId: $data['attachedToInstanceId'] ?? null,
        );
        foreach ($data['statusMarkers'] ?? [] as $marker) {
            $instance->addStatusMarker($marker);
        }

        return $instance;
    }
}
