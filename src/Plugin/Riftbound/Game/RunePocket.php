<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game;

use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\Play\Payable;
use App\Plugin\Riftbound\Game\Play\ResourcePurpose;

/**
 * <a id="une-poche"></a>
 * **UNE POCHE FLÉCHÉE DU RUNE POOL** — de l'Energy ou du Power qu'un `[Add]` a mis là et que la
 * carte ne laisse dépenser que pour certaines choses (377.2.b, 430.1, 002 ; schéma Boardgame 1.45).
 *
 * ```
 * 166.1.   Each player has a Rune Pool.
 * 316.3. Each player's Rune Pool empties. Any unspent Energy and Power are lost.
 * 430.1.   Adding is the action of putting resources into a player's Rune Pool.
 * ```
 *
 * **Le Rune Pool reste UN pool**, et une poche n'est pas une seconde zone : c'est une part de
 * celui-ci dont l'usage est borné. La 316.3 la vide avec le reste, sans une ligne de plus — ce que
 * `Player::clearExpiringResources()` fait en une instruction.
 *
 * <a id="anypower"></a>
 * **`anyPower` porte le Power UNIVERSEL de cette poche** (163.2.b, task-112) — « *[Add] [A]. Use
 * only to play spells* » (`Daughter of the Void` ×3) et « *… to play gear or use gear abilities* »
 * (`Fire Below the Mountain` ×2). Il était écrit par la task-104 **sans producteur**, parce que le
 * compilateur refusait le nœud par son nom (`add_resource:power_without_domain`) ; il en a un
 * depuis le schéma 1.47.
 *
 * <a id="une-seule-place"></a>
 * **UN SEUL ENDROIT, et c'est ce que l'API cache** : `Player::$powerPool` range l'universel sous
 * la clef {@see AddAbility::UNIVERSAL_POWER}, cette poche le range dans ce champ-ci — et
 * {@see self::addPower()}, {@see self::powerAvailable()} et {@see self::takePower()} l'adressent
 * par la MÊME clef que les domaines. Aucun appelant ne branche donc sur « est-ce universel »
 * ({@see \App\Plugin\Riftbound\Game\Action\AddAbilities::add()} et
 * {@see AddAbility::stillInPool()} n'ont pas une ligne de plus), et le porter dans `$power`
 * l'aurait écrit à deux places dans le même objet.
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

    /** `#une-seule-place` — par clef de POOL, donc l'universel (163.2.b) sous son nom. */
    public function powerAvailable(string $poolKey): int
    {
        return $poolKey === AddAbility::UNIVERSAL_POWER
            ? $this->anyPower
            : ($this->power[$poolKey] ?? 0);
    }

    /**
     * Tout le Power de cette poche **par clef de pool**, l'universel compris — la forme de
     * `Player::$powerPool`, pour que `Player::spendablePower()` les additionne sans rien savoir
     * de la façon dont cette poche range les siens.
     *
     * `$power` reste ce qui est **sérialisé** ({@see self::power()}) : le payload garde `power` et
     * `anyPower` séparés depuis la 1.45, et cette vue-ci ne les mélange que pour l'arithmétique.
     *
     * @return array<string, int>
     */
    public function powerByPoolKey(): array
    {
        return $this->anyPower === 0
            ? $this->power
            : $this->power + [AddAbility::UNIVERSAL_POWER => $this->anyPower];
    }

    public function isEmpty(): bool
    {
        return $this->energy === 0 && $this->anyPower === 0 && array_sum($this->power) === 0;
    }

    public function addEnergy(int $amount): void
    {
        $this->energy = max(0, $this->energy + $amount);
    }

    /** `#une-seule-place` — par clef de POOL, donc l'universel (163.2.b) sous son nom. */
    public function addPower(string $poolKey, int $amount): void
    {
        if ($poolKey === AddAbility::UNIVERSAL_POWER) {
            $this->anyPower = max(0, $this->anyPower + $amount);

            return;
        }

        $this->power[$poolKey] = max(0, ($this->power[$poolKey] ?? 0) + $amount);
    }

    /** Ce que cette poche peut réellement donner sur `$amount` — jamais plus qu'elle ne porte. */
    public function takeEnergy(int $amount): int
    {
        $taken = min($amount, $this->energy);
        $this->energy -= $taken;

        return $taken;
    }

    /** `#une-seule-place` — par clef de POOL, donc l'universel (163.2.b) sous son nom. */
    public function takePower(string $poolKey, int $amount): int
    {
        $taken = min($amount, $this->powerAvailable($poolKey));

        if ($poolKey === AddAbility::UNIVERSAL_POWER) {
            $this->anyPower -= $taken;

            return $taken;
        }

        $this->power[$poolKey] = $this->powerAvailable($poolKey) - $taken;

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
