<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game;

use App\Plugin\Riftbound\Game\Play\Payable;
use App\Plugin\Riftbound\Game\Play\ResourcePurpose;

/**
 * <a id="une-poche"></a>
 * **UNE POCHE FLÉCHÉE DU RUNE POOL** — de l'Energy ou du Power qu'un `[Add]` a mis là et que la
 * carte ne laisse dépenser que pour certaines choses (377.2.b, 429.1, 002 ; schéma Boardgame 1.45).
 *
 * ```
 * 166.1.   Each player has a Rune Pool.
 * 316.3.1. Each player's Rune Pool empties. Any unspent Energy and Power are lost.
 * 429.1.   Adding is the action of putting resources into a player's Rune Pool.
 * ```
 *
 * **Le Rune Pool reste UN pool**, et une poche n'est pas une seconde zone : c'est une part de
 * celui-ci dont l'usage est borné. La 316.3 la vide avec le reste, sans une ligne de plus — ce que
 * `Player::clearExpiringResources()` fait en une instruction.
 *
 * <a id="anypower"></a>
 * **`anyPower` est porté et n'a AUCUN producteur**, et c'est dit plutôt que tu : la 163.2.b décrit
 * un Power **Universal** que cinq cartes du corpus produisent (« *[Add] [A]* », `Daughter of the
 * Void` ×3, `Fire Below the Mountain` ×2) et que `RiftboundEffectCompiler` refuse par son nom
 * (`add_resource:power_without_domain`). Le champ est écrit ici parce que c'est **là** que ces
 * cartes arriveront — trois d'entre elles flèchent leur Power —, pas parce qu'un chemin l'écrit.
 */
final class RunePocket implements \JsonSerializable
{
    /** @param array<string, int> $power par domaine, la forme de `Player::$powerPool` */
    public function __construct(
        public readonly ResourcePurpose $purpose,
        private int $energy = 0,
        private array $power = [],
        private int $anyPower = 0,
    ) {
    }

    /** 054 — cette poche a-t-elle le droit de payer CE geste ? */
    public function admits(?Payable $for): bool
    {
        return $for !== null && $this->purpose->admits($for);
    }

    public function energy(): int
    {
        return $this->energy;
    }

    /** @return array<string, int> */
    public function power(): array
    {
        return $this->power;
    }

    public function anyPower(): int
    {
        return $this->anyPower;
    }

    public function powerAvailable(string $domainId): int
    {
        return $this->power[$domainId] ?? 0;
    }

    public function isEmpty(): bool
    {
        return $this->energy === 0 && $this->anyPower === 0 && array_sum($this->power) === 0;
    }

    public function addEnergy(int $amount): void
    {
        $this->energy = max(0, $this->energy + $amount);
    }

    public function addPower(string $domainId, int $amount): void
    {
        $this->power[$domainId] = max(0, ($this->power[$domainId] ?? 0) + $amount);
    }

    /** Ce que cette poche peut réellement donner sur `$amount` — jamais plus qu'elle ne porte. */
    public function takeEnergy(int $amount): int
    {
        $taken = min($amount, $this->energy);
        $this->energy -= $taken;

        return $taken;
    }

    public function takePower(string $domainId, int $amount): int
    {
        $taken = min($amount, $this->powerAvailable($domainId));
        $this->power[$domainId] = $this->powerAvailable($domainId) - $taken;

        return $taken;
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'purpose' => $this->purpose->jsonSerialize(),
            'energy' => $this->energy,
            'power' => $this->power,
            'anyPower' => $this->anyPower,
        ];
    }

    /**
     * La poche relue d'un snapshot — **elle LÈVE sur une borne inconnue**
     * ({@see ResourcePurpose::fromArray()}).
     *
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        /** @var array<string, int> $power */
        $power = is_array($data['power'] ?? null) ? $data['power'] : [];

        return new self(
            ResourcePurpose::fromArray($data['purpose'] ?? null),
            (int) ($data['energy'] ?? 0),
            $power,
            (int) ($data['anyPower'] ?? 0),
        );
    }
}
