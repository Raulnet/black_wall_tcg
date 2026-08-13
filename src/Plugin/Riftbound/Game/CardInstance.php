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
 * effective stats (rule 473-480, e.g. current Might after Attached
 * modifiers) are NOT stored here - PROJECT_GUIDELINES §7.3 requires a
 * separate LayersResolver component to compute those on demand from this
 * object plus whatever is Attached to it, never a cached/stale number
 * sitting on the instance itself.
 */
final class CardInstance implements \JsonSerializable
{
    /** @var list<string> free-form status/buff markers (rule GameStructure.json "Buffs and status markers") - kept as opaque strings for the MVP; a real Buff value object comes later once LayersResolver needs to interpret them, not before. */
    private array $statusMarkers = [];

    /**
     * Rule 417.1.b — damage MARKED on this unit, which is the whole of what "dealing damage" does
     * (417.1.c: "Damage is marked on each unit separately").
     *
     * **Marked damage is not lost Might.** Rule 473-480's effective Might is computed by the
     * LayersResolver this class refuses to pre-compute, and comparing the two is the task-05
     * question (does this unit die?), not this property's. What is stored here is exactly the
     * number the rulebook says to mark, and nothing derived from it.
     */
    private int $damage = 0;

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
     * Rule 189: Control, distinct from Owner (rule 127.1) - can change
     * during play (e.g. a Battlefield becoming Contested/re-Controlled,
     * rule 190) while ownership never does.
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

    /**
     * Rule 124.1 — crossing the Board/Non-Board line (106) **clears marked damage**.
     *
     * "Whenever a Game Object changes zones to or from a Non-Board Zone, all Temporary
     * Modifications of all kinds cease to be tracked on it in all capacities. _Examples:_ Damage
     * is cleared." Board-to-board keeps it (a unit moving between Locations is the same object);
     * anything else does not, because 124 makes it a NEW object.
     *
     * **Only damage is cleared, and that is a scope statement rather than a reading of the rule.**
     * 124.1 also names counters, granted keywords and statuses — this engine's `$statusMarkers` are
     * opaque strings with no producer that this rule could adjudicate, so clearing them here would
     * be a behaviour change no caller asked for. Damage is cleared because damage arrived with this
     * rule; the rest joins it when it gets a producer (`.agent/roadmap.md`).
     */
    public function moveTo(ZoneId $zone): void
    {
        if (!$this->zone->isOnBoard() || !$zone->isOnBoard()) {
            $this->damage = 0;
        }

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

    /** Rule 417.1.b — the damage currently marked on this unit. */
    public function damage(): int
    {
        return $this->damage;
    }

    /**
     * Rule 417.1.b — mark damage, which accumulates: 417.1.c keeps it per unit, and nothing in 417
     * caps it. A unit past its Might is a task-05 question (the Cleanup that kills it), not a
     * reason to stop counting here.
     */
    public function markDamage(int $amount): void
    {
        if ($amount < 1) {
            // 417.1.e/417.1.e.1 — only Valid Damage is Dealt, so this is not "mark zero".
            return;
        }

        $this->damage += $amount;
    }

    /**
     * Rule 418.1 — clear damage. `null` clears all of it, which is what "Heal a unit" says; a
     * number clears that much and stops at zero, since negative marked damage is not a thing 417
     * can represent.
     */
    public function healDamage(?int $amount = null): void
    {
        $this->damage = $amount === null ? 0 : max(0, $this->damage - $amount);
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
            'damage' => $this->damage,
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

        // Written directly rather than through `markDamage()`: reading a snapshot is not dealing
        // damage, and 417.1.e's "only Valid Damage is Dealt" would silently drop a stored 0.
        $instance->damage = max(0, (int) ($data['damage'] ?? 0));

        return $instance;
    }
}
