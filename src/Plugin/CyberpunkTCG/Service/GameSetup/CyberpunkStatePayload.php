<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Core\Session\Entity\GameSnapshot;

/**
 * A state as it is stored — its version and its JSON payload, decoded — and the few facts the session reads in it,
 * without building the engine's `GameState` (cyberpunk E12/4.1). It is also the form a state has in the HTTP contract
 * of the Rust engine (`document/engine/http.md#l-etat`).
 */
final readonly class CyberpunkStatePayload
{
    /** @param array<string, mixed> $payload */
    public function __construct(public string $version, public array $payload)
    {
    }

    public static function of(GameSnapshot $snapshot): self
    {
        return new self($snapshot->getSchemaVersion(), $snapshot->getState());
    }

    public function turn(): int
    {
        return $this->payload['turn'] ?? throw new \UnexpectedValueException('A state payload carries its turn.');
    }

    /** `null` before the first turn, and in a payload written before the phase existed. */
    public function phase(): ?string
    {
        return $this->payload['phase'] ?? null;
    }

    public function firstPlayer(): ?int
    {
        return $this->payload['firstPlayer'] ?? null;
    }

    /** @return array{winner: int|null, cause: string}|null `null` while the game goes on */
    public function result(): ?array
    {
        return $this->payload['result'] ?? null;
    }

    /** The seat whose answer the open request waits for, `null` when none is open. */
    public function asked(): ?int
    {
        return $this->payload['request']['seat'] ?? null;
    }

    /** @return array{version: string, payload: array<string, mixed>} */
    public function toArray(): array
    {
        return ['version' => $this->version, 'payload' => $this->payload];
    }
}
